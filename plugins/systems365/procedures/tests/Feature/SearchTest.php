<?php

use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Systems365\Procedure\Enums\Difficulty;
use Systems365\Procedure\Filament\Clusters\Procedures\Pages\Library;
use Systems365\Procedure\Models\Folder;
use Systems365\Procedure\Models\Procedure;
use Systems365\Procedure\Services\ProcedureSearch;
use Systems365\Procedure\Services\ProcedureWriter;
use Systems365\Procedure\Services\Publisher;
use Systems365\Procedure\Support\ProceduresAccess;
use Systems365\Security\Models\User;
use Systems365\Support\Models\Company;
use Systems365\Support\Support\CompanyStorage;

require_once __DIR__.'/../Helpers/ProcedureHelper.php';

/**
 * Search (plan 12 Task 6, D-SOP-5, Review Focus 5): titles, step text, tags,
 * product names and model years, one company only, best first.
 *
 * A reader matches only what was published: a word that is only in the
 * draft (title, step, tag or product) never finds a procedure for them and
 * never changes its rank (protected decision "Procedure search").
 */
beforeEach(function (): void {
    ProcedureHelper::install();
    Storage::fake('public');
    Storage::fake(CompanyStorage::PRIVATE_DISK);
});

function searchEditor(Company $company): User
{
    return ProcedureHelper::actingAsMember($company, [
        ProceduresAccess::READ_PERMISSION,
        ProceduresAccess::CREATE_PERMISSION,
        ProceduresAccess::EDIT_PERMISSION,
        ProceduresAccess::PUBLISH_PERMISSION,
    ]);
}

/**
 * A procedure saved by the signed-in editor, published unless asked not to.
 */
function searchProcedure(Folder $folder, array $overrides = [], bool $publish = true): Procedure
{
    $procedure = app(ProcedureWriter::class)->save(null, array_merge([
        'folder_id'   => $folder->id,
        'title'       => 'Install a tracker',
        'difficulty'  => Difficulty::EASY,
        'tags'        => [],
        'product_ids' => [],
        'steps'       => [['title' => 'Open the glovebox', 'body' => 'Two clips at the back.']],
    ], $overrides), auth()->user());

    if ($publish) {
        app(Publisher::class)->publish($procedure, auth()->user());
    }

    return $procedure->fresh();
}

/**
 * Change the draft of a procedure, keeping everything not given.
 */
function searchEditDraft(Procedure $procedure, array $changes): void
{
    app(ProcedureWriter::class)->save($procedure->fresh(), array_merge([
        'folder_id'   => $procedure->folder_id,
        'title'       => $procedure->title,
        'difficulty'  => Difficulty::EASY,
        'tags'        => $procedure->tags()->withoutGlobalScopes()->pluck('name')->all(),
        'product_ids' => $procedure->products()->allRelatedIds()->all(),
        'steps'       => [['title' => 'Open the glovebox', 'body' => 'Two clips at the back.']],
    ], $changes), auth()->user());
}

/**
 * @return list<int>
 */
function searchIds(int $companyId, string $query, bool $includeDrafts = false, array $tags = []): array
{
    return ProcedureSearch::search($companyId, $query, null, $tags, $includeDrafts)
        ->map(fn (Procedure $procedure): int => (int) $procedure->id)
        ->all();
}

function searchProductNamed(Company $company, string $name): int
{
    $product = ProcedureHelper::product($company);
    DB::table('products_products')->where('id', $product->id)->update(['name' => $name]);

    return (int) $product->id;
}

it('finds "hilux 2018" in a procedure tagged Hilux and 2016–2020', function (): void {
    $company = ProcedureHelper::company();
    $folder = ProcedureHelper::folder($company);
    searchEditor($company);

    $fits = searchProcedure($folder, ['title' => 'Tracker behind the glovebox', 'tags' => ['Hilux', '2016–2020']]);
    $newer = searchProcedure($folder, ['title' => 'Tracker under the seat', 'tags' => ['Hilux', '2021–2024']]);
    $otherModel = searchProcedure($folder, ['title' => 'Tracker in the dash', 'tags' => ['Corolla', '2016–2020']]);
    $exactYear = searchProcedure($folder, ['title' => 'Tracker by the fuse box', 'tags' => ['Hilux', '2018']]);

    $found = searchIds($company->id, 'hilux 2018');

    expect($found)->toContain($fits->id, $exactYear->id)
        ->not->toContain($newer->id)
        ->not->toContain($otherModel->id);

    // A year outside every range finds nothing.
    expect(searchIds($company->id, 'hilux 2030'))->toBe([]);
});

it('still finds a tag that only contains the year, such as "Hilux 2018"', function (): void {
    $company = ProcedureHelper::company();
    $folder = ProcedureHelper::folder($company);
    searchEditor($company);

    // Tags are not in search_text, so the year word must still match a tag
    // that merely contains it (review of Task 6).
    $combined = searchProcedure($folder, ['title' => 'Tracker install', 'tags' => ['Hilux 2018']]);
    $modelYear = searchProcedure($folder, ['title' => 'Hilux tracker', 'tags' => ['MY2018']]);
    $draft = searchProcedure($folder, ['title' => 'Draft tracker', 'tags' => ['Hilux 2018']], publish: false);

    expect(searchIds($company->id, 'hilux 2018'))->toContain($combined->id, $modelYear->id)
        ->not->toContain($draft->id)
        ->and(searchIds($company->id, 'hilux 2018', includeDrafts: true))->toContain($combined->id, $draft->id);
});

it('accepts a hyphen, an en dash and an em dash in a year range', function (): void {
    expect(ProcedureSearch::yearInRange(2018, '2016–2020'))->toBeTrue()
        ->and(ProcedureSearch::yearInRange(2018, '2016-2020'))->toBeTrue()
        ->and(ProcedureSearch::yearInRange(2018, '2016—2020'))->toBeTrue()
        ->and(ProcedureSearch::yearInRange(2018, '2016 – 2020'))->toBeTrue()
        ->and(ProcedureSearch::yearInRange(2016, '2016-2020'))->toBeTrue()
        ->and(ProcedureSearch::yearInRange(2020, '2016–2020'))->toBeTrue()
        ->and(ProcedureSearch::yearInRange(2021, '2016-2020'))->toBeFalse()
        ->and(ProcedureSearch::yearInRange(2018, '2020-2016'))->toBeFalse()
        ->and(ProcedureSearch::yearInRange(2018, '2018'))->toBeTrue()
        ->and(ProcedureSearch::yearInRange(2018, 'Hilux'))->toBeFalse();

    $company = ProcedureHelper::company();
    $folder = ProcedureHelper::folder($company);
    searchEditor($company);

    $hyphen = searchProcedure($folder, ['title' => 'Hyphen range', 'tags' => ['Ranger', '2012-2015']]);
    $dash = searchProcedure($folder, ['title' => 'Dash range', 'tags' => ['Ranger', '2012–2015']]);
    $emDash = searchProcedure($folder, ['title' => 'Em dash range', 'tags' => ['Ranger', '2012—2015']]);

    expect(searchIds($company->id, 'ranger 2014'))->toContain($hyphen->id, $dash->id, $emDash->id);
});

it('can never return a shared procedure, because the schema refuses one', function (): void {
    $company = ProcedureHelper::company();
    $folder = ProcedureHelper::folder($company);
    searchEditor($company);

    $own = searchProcedure($folder, ['title' => 'Sharedword install']);

    // CompanyScope would let a null company_id through to every company, so
    // the search filters company_id explicitly; the columns are also NOT
    // NULL, so a shared procedure or version cannot be stored at all. Each
    // insert runs in its own savepoint so the refusal does not abort the
    // test's transaction.
    expect(fn () => DB::transaction(fn () => DB::table('procedures_procedures')->insert([
        'company_id'  => null,
        'folder_id'   => $folder->id,
        'title'       => 'Sharedword shared',
        'state'       => 'published',
        'search_text' => 'sharedword',
        'created_at'  => now(),
        'updated_at'  => now(),
    ])))->toThrow(QueryException::class);

    expect(fn () => DB::transaction(fn () => DB::table('procedures_versions')->insert([
        'company_id'   => null,
        'procedure_id' => $own->id,
        'number'       => 99,
        'snapshot'     => json_encode(['title' => 'Sharedword shared', 'tags' => ['Sharedword']]),
        'published_at' => now(),
        'created_at'   => now(),
        'updated_at'   => now(),
    ])))->toThrow(QueryException::class);

    expect(searchIds($company->id, 'sharedword'))->toBe([$own->id])
        ->and(searchIds($company->id, 'sharedword', includeDrafts: true))->toBe([$own->id])
        ->and(ProcedureSearch::search(0, 'sharedword')->all())->toBe([]);
});

it('matches words in step text and linked product names', function (): void {
    $company = ProcedureHelper::company();
    $folder = ProcedureHelper::folder($company);
    searchEditor($company);

    $byStep = searchProcedure($folder, [
        'title' => 'Wire the tracker',
        'steps' => [['title' => 'Find the ignition', 'body' => 'Tap the orange ignition wire.', 'command' => 'setparam 2001:internet']],
    ]);
    $byProduct = searchProcedure($folder, [
        'title'       => 'Configure the device',
        'product_ids' => [searchProductNamed($company, 'Teltonika FMC130')],
    ]);

    expect(searchIds($company->id, 'orange'))->toBe([$byStep->id])
        ->and(searchIds($company->id, 'setparam'))->toBe([$byStep->id])
        ->and(searchIds($company->id, 'fmc130'))->toBe([$byProduct->id])
        // Every word must be found.
        ->and(searchIds($company->id, 'orange fmc130'))->toBe([]);
});

it('never returns another company\'s procedure with the same tag', function (): void {
    $mine = ProcedureHelper::company();
    $theirs = ProcedureHelper::company();

    searchEditor($theirs);
    $foreign = searchProcedure(ProcedureHelper::folder($theirs), ['title' => 'Hilux install', 'tags' => ['Hilux', '2016–2020']]);

    searchEditor($mine);
    $own = searchProcedure(ProcedureHelper::folder($mine), ['title' => 'Our Hilux install', 'tags' => ['Hilux', '2016–2020']]);

    expect(searchIds($mine->id, 'hilux 2018'))->toBe([$own->id])
        ->and(searchIds($mine->id, 'hilux', includeDrafts: true))->toBe([$own->id])
        ->and(searchIds($theirs->id, 'hilux'))->toBe([$foreign->id]);

    // Another company's folder id finds nothing in mine.
    expect(ProcedureSearch::search($mine->id, 'hilux', $foreign->folder_id)->all())->toBe([]);
});

it('ranks a title match above a step-text match', function (): void {
    $company = ProcedureHelper::company();
    $folder = ProcedureHelper::folder($company);
    searchEditor($company);

    // "Aaa" sorts first by title, so only the score can put the other first.
    $inStep = searchProcedure($folder, [
        'title' => 'Aaa wiring',
        'steps' => [['title' => 'Check the relay', 'body' => 'The relay clicks.']],
    ]);
    $inTitle = searchProcedure($folder, ['title' => 'Zzz relay install']);

    expect(searchIds($company->id, 'relay'))->toBe([$inTitle->id, $inStep->id]);
});

it('never lets a reader match a word that is only in the draft, nor changes the rank', function (): void {
    $company = ProcedureHelper::company();
    $folder = ProcedureHelper::folder($company);
    searchEditor($company);

    $procedure = searchProcedure($folder, ['title' => 'Published title', 'tags' => ['Hilux']]);

    searchEditDraft($procedure, [
        'title'       => 'Secretword title',
        'tags'        => ['Hilux', 'Drafttag', '2030–2032'],
        'product_ids' => [searchProductNamed($company, 'Draftonly gadget')],
        'steps'       => [['title' => 'Stepword step', 'body' => 'Bodyword text.']],
    ]);

    foreach (['secretword', 'drafttag', 'draftonly', 'stepword', 'bodyword', 'hilux 2031'] as $word) {
        expect(searchIds($company->id, $word))->toBe([], "reader matched draft-only '{$word}'")
            // An editor matches a published procedure on what is published too.
            ->and(searchIds($company->id, $word, includeDrafts: true))->toBe([], "editor matched draft-only '{$word}' of a published procedure");
    }

    expect(searchIds($company->id, 'published'))->toBe([$procedure->id]);

    // The rank does not move either: both match "clips" in a step only, and
    // an unpublished title containing the word must not lift the second.
    $other = searchProcedure($folder, ['title' => 'Alpha procedure']);
    $zulu = searchProcedure($folder, ['title' => 'Zulu procedure']);

    searchEditDraft($zulu, ['title' => 'Clips everywhere']);

    $order = array_values(array_intersect(searchIds($company->id, 'clips'), [$other->id, $zulu->id]));

    expect($order)->toBe([$other->id, $zulu->id]);
});

it('lets an editor find a draft by its draft title, step, tag and product, and never a reader', function (): void {
    $company = ProcedureHelper::company();
    $folder = ProcedureHelper::folder($company);
    searchEditor($company);

    $draft = searchProcedure($folder, [
        'title'       => 'Unpublished bracket fitting',
        'tags'        => ['Landcruiser', '2008-2014'],
        'product_ids' => [searchProductNamed($company, 'Bracket kit BK7')],
        'steps'       => [['title' => 'Drill the panel', 'body' => 'Use a stepdrill.']],
    ], publish: false);

    foreach (['bracket', 'landcruiser 2010', 'bk7', 'stepdrill'] as $query) {
        expect(searchIds($company->id, $query, includeDrafts: true))->toBe([$draft->id], "editor missed '{$query}'")
            ->and(searchIds($company->id, $query))->toBe([], "reader found draft by '{$query}'");
    }
});

it('takes wildcard characters in the query literally', function (): void {
    $company = ProcedureHelper::company();
    $folder = ProcedureHelper::folder($company);
    searchEditor($company);

    $percent = searchProcedure($folder, ['title' => 'Set the fan', 'steps' => [['title' => 'Duty', 'body' => 'Run it at 50% duty.']]]);
    $plain = searchProcedure($folder, ['title' => 'Set the pump', 'steps' => [['title' => 'Duty', 'body' => 'Run it at 500 rpm, axb mode.']]]);

    expect(searchIds($company->id, '50%'))->toBe([$percent->id])
        ->and(searchIds($company->id, 'a_b'))->toBe([])
        ->and(searchIds($company->id, '%'))->toBe([$percent->id])
        ->and(searchIds($company->id, '\\'))->toBe([])
        ->and($plain->id)->toBeInt();
});

it('caps the query, the words and the results', function (): void {
    expect(ProcedureSearch::words(str_repeat('a', 300)))->toBe([str_repeat('a', ProcedureSearch::MAX_LENGTH)])
        ->and(ProcedureSearch::words('one two three four five six seven eight nine ten'))->toHaveCount(ProcedureSearch::MAX_WORDS)
        ->and(ProcedureSearch::words('Hilux hilux  HILUX'))->toBe(['hilux']);

    $company = ProcedureHelper::company();
    $folder = ProcedureHelper::folder($company);
    searchEditor($company);

    foreach (range(1, ProcedureSearch::MAX_RESULTS + 2) as $number) {
        searchProcedure($folder, ['title' => "Manyhits {$number}"], publish: false);
    }

    expect(ProcedureSearch::search($company->id, 'manyhits', includeDrafts: true))->toHaveCount(ProcedureSearch::MAX_RESULTS);
});

it('searches the library through ProcedureSearch, best first', function (): void {
    FilamentHelper::bootAdminPanel();
    $company = ProcedureHelper::company();
    $folder = ProcedureHelper::folder($company);
    searchEditor($company);

    searchProcedure($folder, ['title' => 'Aaa wiring', 'tags' => ['Hilux', '2016–2020'], 'steps' => [['title' => 'Relay', 'body' => 'Check the relay.']]]);
    searchProcedure($folder, ['title' => 'Zzz relay install', 'tags' => ['Hilux', '2016-2020']]);
    searchProcedure($folder, ['title' => 'Newer model install', 'tags' => ['Hilux', '2021–2024']]);

    ProcedureHelper::actingAsMember($company, [ProceduresAccess::READ_PERMISSION]);

    // A year inside a range tag: the plain title filter found nothing here.
    Livewire::test(Library::class)
        ->set('q', 'hilux 2018')
        ->assertSee('Aaa wiring')
        ->assertSee('Zzz relay install')
        ->assertDontSee('Newer model install');

    // Best first: the title match above the step match.
    Livewire::test(Library::class)
        ->set('q', 'relay')
        ->assertSeeInOrder(['Zzz relay install', 'Aaa wiring']);
});

it('keeps the other tag chips while a tag is chosen during a search', function (): void {
    FilamentHelper::bootAdminPanel();
    $company = ProcedureHelper::company();
    $folder = ProcedureHelper::folder($company);
    searchEditor($company);

    searchProcedure($folder, ['title' => 'Chipword hilux install', 'tags' => ['Hilux']]);
    searchProcedure($folder, ['title' => 'Chipword corolla install', 'tags' => ['Corolla']]);

    ProcedureHelper::actingAsMember($company, [ProceduresAccess::READ_PERMISSION]);

    // The chips are counted before the tag filter, as when browsing; with the
    // tag inside the search, "Corolla" disappeared once "Hilux" was chosen.
    Livewire::test(Library::class)
        ->set('q', 'chipword')
        ->call('toggleTag', 'Hilux')
        ->assertSee('Chipword hilux install')
        ->assertDontSee('Chipword corolla install')
        ->assertSee('Corolla');
});
