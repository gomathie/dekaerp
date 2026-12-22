<?php

use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;
use Systems365\Procedure\Enums\ProcedureState;
use Systems365\Procedure\Exceptions\ProceduresNotEnabledException;
use Systems365\Procedure\Filament\Clusters\Procedures\Pages\ImportGoogleDoc;
use Systems365\Procedure\Models\Procedure;
use Systems365\Procedure\Models\Step;
use Systems365\Procedure\Models\StepPhoto;
use Systems365\Procedure\Models\Version;
use Systems365\Procedure\Services\GoogleDocImport;
use Systems365\Procedure\Services\ProcedureWriter;
use Systems365\Procedure\Support\GoogleDocHtml;
use Systems365\Procedure\Support\ProcedureDocument;
use Systems365\Procedure\Support\ProceduresAccess;
use Systems365\Security\Models\User;
use Systems365\Support\Models\Company;
use Systems365\Support\Support\CompanyStorage;

require_once __DIR__.'/../Helpers/ProcedureHelper.php';

/**
 * Import from Google Docs (plan 12 Task 10, D-SOP-13): the "Web page (.html,
 * zipped)" export becomes drafts, through ProcedureWriter and
 * ProcedureFiles only. The archive is hostile until proven otherwise, and
 * only plain text is ever taken from it.
 *
 * The archives are built here, in Google's shape, so what each one holds is
 * readable in the test.
 */
beforeEach(function (): void {
    ProcedureHelper::install();
    Storage::fake('public');
    Storage::fake(CompanyStorage::PRIVATE_DISK);
    FilamentHelper::bootAdminPanel();
});

/**
 * @param  array<string, string>  $entries  name => content
 */
function googleDocZip(array $entries, string $name = 'Installs.zip'): UploadedFile
{
    $path = tempnam(sys_get_temp_dir(), 'gdoc');
    $zip = new ZipArchive;
    $zip->open($path, ZipArchive::OVERWRITE);

    foreach ($entries as $entry => $content) {
        $zip->addFromString($entry, $content);
    }

    $zip->close();

    return UploadedFile::fake()->createWithContent($name, (string) file_get_contents($path));
}

function googleDocImage(int $size = 20): string
{
    return (string) UploadedFile::fake()->image('photo.png', $size, $size)->get();
}

/**
 * Two main headings, four numbered items and two pictures, as Google writes
 * them: every list run is its own <ol>, the links go through google.com, and
 * a nested level is a separate list with the level in its class.
 */
function googleDocTwoSections(): string
{
    return <<<'HTML'
        <html><head><meta content="text/html; charset=UTF-8" http-equiv="content-type"><style>.c1{color:#000}</style></head>
        <body class="c5 doc-content">
        <p class="c1 title" id="h.t"><span>Vehicle installs</span></p>
        <p class="c1"><span><a class="c3" href="#h.aaa">Toyota Hilux</a></span><span>&nbsp; &nbsp; 1</span></p>
        <h1 class="c2" id="h.aaa"><span>Toyota Hilux</span></h1>
        <p class="c1"><span>For the 2016 model &amp; later.</span></p>
        <ol class="c0 lst-kix_abc-0 start" start="1"><li class="c1"><span>Remove the lower dash panel</span><sup><a href="#cmnt1" id="cmnt_ref1">[a]</a></sup></li></ol>
        <p class="c1"><span><img alt="" src="images/image1.png" title=""></span></p>
        <ol class="c0 lst-kix_abc-0" start="2"><li class="c1"><span>Connect the wires</span></li></ol>
        <ul class="c0 lst-kix_abc-1 start"><li class="c1"><span>Red to permanent 12V</span></li><li class="c1"><span>Black to ground</span></li></ul>
        <h1 class="c2"><span>Teltonika FMB120</span></h1>
        <ol class="c0 lst-kix_def-0 start" start="1"><li class="c1"><span>Set the APN, see </span><span><a href="https://www.google.com/url?q=https://example.com">the guide</a></span></li></ol>
        <p class="c1"><span><img alt="" src="images/image2.png" title=""></span></p>
        <ol class="c0 lst-kix_def-0" start="2"><li class="c1"><span>Vérifier l’état</span></li></ol>
        <div class="c9"><p class="c1"><a href="#cmnt_ref1" id="cmnt1">[a]</a><span>Is this still right, Kofi?</span></p></div>
        </body></html>
        HTML;
}

function googleDocFile(): UploadedFile
{
    return googleDocZip([
        'Installs.html'     => googleDocTwoSections(),
        'images/image1.png' => googleDocImage(20),
        'images/image2.png' => googleDocImage(30),
    ]);
}

function googleDocEditor(Company $company): User
{
    return ProcedureHelper::actingAsMember($company, [ProceduresAccess::READ_PERMISSION, ProceduresAccess::CREATE_PERMISSION]);
}

/**
 * The message a refused file is answered with.
 */
function googleDocRefusal(UploadedFile $file, Company $company, User $actor): string
{
    try {
        app(GoogleDocImport::class)->preview($file, $company->id, $actor);
    } catch (ValidationException $exception) {
        return (string) collect($exception->errors())->flatten()->first();
    }

    return 'accepted';
}

it('turns each tab or main heading of the export into a draft with its steps and photos', function (): void {
    $company = ProcedureHelper::company();
    $folder = ProcedureHelper::folder($company);
    $editor = googleDocEditor($company);

    expect(app(GoogleDocImport::class)->preview(googleDocFile(), $company->id, $editor))->toBe([
        ['title' => 'Toyota Hilux', 'steps' => 2, 'photos' => 1, 'skipped' => 0],
        ['title' => 'Teltonika FMB120', 'steps' => 2, 'photos' => 1, 'skipped' => 0],
    ])->and(Procedure::withoutGlobalScopes()->where('company_id', $company->id)->count())->toBe(0);

    [$hilux, $teltonika] = app(GoogleDocImport::class)->import(googleDocFile(), $folder, $editor);

    $steps = Step::withoutGlobalScopes()->where('procedure_id', $hilux->id)->orderBy('sort')->get();
    $photos = fn (Step $step): array => StepPhoto::withoutGlobalScopes()->where('step_id', $step->id)->pluck('path')->all();

    expect($hilux->title)->toBe('Toyota Hilux')
        ->and($hilux->summary)->toBe('For the 2016 model & later.')
        ->and($hilux->folder_id)->toBe($folder->id)
        ->and($hilux->company_id)->toBe($company->id)
        ->and($hilux->owner_id)->toBe($editor->id)
        ->and($steps->pluck('title')->all())->toBe(['Remove the lower dash panel', 'Connect the wires'])
        ->and($steps[1]->body)->toBe("Red to permanent 12V\nBlack to ground")
        ->and($photos($steps[0]))->toHaveCount(1)
        ->and($photos($steps[1]))->toBe([])
        ->and(Storage::disk('public')->exists($photos($steps[0])[0]))->toBeTrue()
        ->and(Step::withoutGlobalScopes()->where('procedure_id', $teltonika->id)->orderBy('sort')->pluck('title')->all())
        ->toBe(['Set the APN, see the guide', 'Vérifier l’état']);

    // The reviewer's comment and the table of contents stay behind.
    expect(Step::withoutGlobalScopes()->where('company_id', $company->id)->pluck('body')->implode(' '))->not->toContain('Kofi');
});

it('makes one procedure for each page when every tab is its own page', function (): void {
    $company = ProcedureHelper::company();

    expect(app(GoogleDocImport::class)->preview(googleDocZip([
        'Tab 1.html' => '<body><p>Just read this.</p></body>',
        'Tab 2.html' => '<body><h2>Install</h2><h3>Open</h3><p>Use a spudger.</p><h3>Close</h3></body>',
    ]), $company->id, googleDocEditor($company)))->toBe([
        ['title' => 'Tab 1', 'steps' => 1, 'photos' => 0, 'skipped' => 0],
        ['title' => 'Install', 'steps' => 2, 'photos' => 0, 'skipped' => 0],
    ]);
});

it('keeps each file as one procedure named after the file when asked, its headings the steps', function (): void {
    $company = ProcedureHelper::company();
    $folder = ProcedureHelper::folder($company);
    $editor = googleDocEditor($company);
    $file = fn (): UploadedFile => googleDocZip([
        '02 HOWO CAN.html'  => '<body><h2>Access the dashboard</h2><p>Open it.</p><h2>Connect</h2><p>Brown to blue.</p></body>',
        '01 Requests.html'  => '<body><p>Dear Sir,</p><p>We request 50 SIM cards.</p></body>',
        'images/image1.png' => googleDocImage(20),
    ]);

    expect(app(GoogleDocImport::class)->preview($file(), $company->id, $editor, onePerFile: true))->toBe([
        ['title' => 'Requests', 'steps' => 1, 'photos' => 0, 'skipped' => 0],
        ['title' => 'HOWO CAN', 'steps' => 2, 'photos' => 0, 'skipped' => 0],
    ]);

    [, $howo] = app(GoogleDocImport::class)->import($file(), $folder, $editor, onePerFile: true);

    expect(Step::withoutGlobalScopes()->where('procedure_id', $howo->id)->orderBy('sort')->pluck('title')->all())
        ->toBe(['Access the dashboard', 'Connect'])
        ->and($howo->state)->toBe(ProcedureState::DRAFT);
});

it('keeps a table\'s empty cells so its columns line up, and draws it as a table', function (): void {
    $sections = GoogleDocHtml::whole('<body><table><tr><td>Function</td><td>Command</td><td>Notes</td></tr><tr><td>Set APN</td><td>0000,109,APN</td><td></td></tr><tr><td></td><td></td><td></td></tr></table></body>', 'ISTARTEK');
    $lines = $sections[0]['steps'][0]['lines'];

    expect($lines)->toBe(['Function | Command | Notes', 'Set APN | 0000,109,APN |'])
        ->and(ProcedureDocument::blocks([...$lines, 'Restart after saving.']))->toBe([
            ['type' => 'table', 'rows' => [['Function', 'Command', 'Notes'], ['Set APN', '0000,109,APN', '']]],
            ['type' => 'lines', 'lines' => ['Restart after saving.']],
        ])
        ->and(ProcedureDocument::blocks(['Red | black is ground']))
        ->toBe([['type' => 'lines', 'lines' => ['Red | black is ground']]]);
});

it('never publishes anything on import', function (): void {
    $company = ProcedureHelper::company();
    $publisher = ProcedureHelper::actingAsMember($company, [
        ProceduresAccess::READ_PERMISSION,
        ProceduresAccess::CREATE_PERMISSION,
        ProceduresAccess::EDIT_PERMISSION,
        ProceduresAccess::PUBLISH_PERMISSION,
    ]);

    $drafts = app(GoogleDocImport::class)->import(googleDocFile(), ProcedureHelper::folder($company), $publisher);

    foreach ($drafts as $draft) {
        expect($draft->fresh()->state)->toBe(ProcedureState::DRAFT)
            ->and($draft->fresh()->published_at)->toBeNull();
    }

    expect($drafts)->toHaveCount(2)
        ->and(Version::withoutGlobalScopes()->where('company_id', $company->id)->count())->toBe(0);
});

it('drops scripts, styles and links from the imported text', function (): void {
    $sections = GoogleDocHtml::sections(<<<'HTML'
        <html><head><style>p{color:red}</style><script>steal()</script></head><body onload="steal()">
        <h1 onclick="steal()">Fit the tracker<script>steal('title')</script></h1>
        <ol><li onclick="steal()">Open <a href="javascript:steal()">the panel</a><style>b{}</style></li></ol>
        <p>Use &lt;b&gt;two&lt;/b&gt; screws<iframe src="https://evil.example">frame</iframe><svg><text>svg</text></svg></p>
        <form><input value="x">form text</form>
        <p>&#8238;abc</p>
        </body></html>
        HTML, 'Doc');

    expect($sections)->toBe([[
        'title' => 'Fit the tracker',
        'intro' => [],
        'steps' => [[
            'title'  => 'Open the panel',
            // Typed angle brackets are text; the screens escape them.
            'lines'  => ['Use <b>two</b> screws', 'abc'],
            'images' => [],
        ]],
    ]]);
});

it('refuses a zip with a path outside the archive, a file over 50 MB, or no html', function (): void {
    $company = ProcedureHelper::company();
    $editor = googleDocEditor($company);
    $error = fn (string $key, array $replace = []): string => __('procedures::google-docs.errors.'.$key, $replace);
    $page = ['Doc.html' => '<body><h1>A</h1><p>b</p></body>'];

    foreach (['../evil.html', 'images/../../evil.png', '/etc/cron.d/evil', 'C:/evil.png', 'images\\..\\evil.png'] as $name) {
        expect(googleDocRefusal(googleDocZip([...$page, $name => 'x']), $company, $editor))->toBe($error('unsafe'));
    }

    expect(googleDocRefusal(UploadedFile::fake()->create('big.zip', GoogleDocImport::MAX_ZIP_KB + 1, 'application/zip'), $company, $editor))->toBe($error('too-large', ['max' => 50]))
        ->and(googleDocRefusal(googleDocZip(['images/image1.png' => googleDocImage()]), $company, $editor))->toBe($error('no-html'))
        ->and(googleDocRefusal(UploadedFile::fake()->createWithContent('doc.zip', '<html>not a zip</html>'), $company, $editor))->toBe($error('not-a-zip'))
        ->and(googleDocRefusal(googleDocZip(['Doc.html' => '<body><script>x</script></body>']), $company, $editor))->toBe($error('empty'))
        // A small archive that unpacks into a huge page.
        ->and(googleDocRefusal(googleDocZip(['Doc.html' => str_repeat('a', GoogleDocImport::MAX_HTML_BYTES + 1)]), $company, $editor))->toBe($error('unpacks-too-large'));
});

it('counts the pictures it cannot use, and never fetches one from the web', function (): void {
    $company = ProcedureHelper::company();
    $folder = ProcedureHelper::folder($company);
    $editor = googleDocEditor($company);
    $file = fn (): UploadedFile => googleDocZip([
        'Doc.html' => '<body><h1>Fit</h1><ol><li>Open'
            .'<img src="https://example.com/a.png"><img src="//example.com/a.png"><img src="data:image/png;base64,AAAA">'
            .'<img src="images/fake.png"><img src="images/../Doc.html"><img src="images/missing.png"><img src="images/real.png"></li></ol></body>',
        'images/fake.png' => '<svg onload="steal()"></svg>',
        'images/real.png' => googleDocImage(),
    ]);

    expect(app(GoogleDocImport::class)->preview($file(), $company->id, $editor))
        ->toBe([['title' => 'Fit', 'steps' => 1, 'photos' => 1, 'skipped' => 6]]);

    app(GoogleDocImport::class)->import($file(), $folder, $editor);

    expect(Storage::disk('public')->allFiles())->toHaveCount(1);
});

it('splits a step with more photos or text than a step holds instead of losing them', function (): void {
    $company = ProcedureHelper::company();
    $folder = ProcedureHelper::folder($company);
    $editor = googleDocEditor($company);
    $count = ProcedureWriter::MAX_PHOTOS_PER_STEP + 2;

    [$draft] = app(GoogleDocImport::class)->import(googleDocZip([
        'Doc.html'     => '<body><h1>Fit</h1><h2>Open</h2>'.str_repeat('<p><img src="images/a.png"></p>', $count).'<p>'.str_repeat('word ', 6000).'</p></body>',
        'images/a.png' => googleDocImage(),
    ]), $folder, $editor);

    $steps = Step::withoutGlobalScopes()->where('procedure_id', $draft->id)->orderBy('sort')->get();

    expect($steps->pluck('title')->all())->toBe(['Open', 'Open (2)'])
        ->and(StepPhoto::withoutGlobalScopes()->whereIn('step_id', $steps->modelKeys())->count())->toBe($count)
        ->and(substr_count($steps->pluck('body')->implode(' '), 'word'))->toBeGreaterThanOrEqual(6000);
});

it('imports only into a company where the person may write procedures', function (): void {
    $mine = ProcedureHelper::company();
    $theirs = ProcedureHelper::company();
    $theirFolder = ProcedureHelper::folder($theirs);
    $myFolder = ProcedureHelper::folder($mine);
    $import = app(GoogleDocImport::class);

    // Another company's folder looks like one that does not exist.
    $editor = googleDocEditor($mine);
    expect(fn () => $import->import(googleDocFile(), $theirFolder, $editor))->toThrow(ValidationException::class)
        ->and(fn () => $import->preview(googleDocFile(), $theirs->id, $editor))->toThrow(AuthorizationException::class);

    $reader = ProcedureHelper::actingAsMember($mine, [ProceduresAccess::READ_PERMISSION, ProceduresAccess::EDIT_PERMISSION]);
    expect(fn () => $import->import(googleDocFile(), $myFolder, $reader))->toThrow(AuthorizationException::class);
    Livewire::test(ImportGoogleDoc::class)->assertForbidden();

    // Without the module nobody imports.
    $editor = googleDocEditor($mine);
    DB::table('company_plugin')->where('company_id', $mine->id)->delete();
    ProcedureHelper::flush();
    expect(fn () => $import->import(googleDocFile(), $myFolder, $editor))->toThrow(ProceduresNotEnabledException::class);

    expect(Procedure::withoutGlobalScopes()->whereIn('company_id', [$mine->id, $theirs->id])->count())->toBe(0)
        ->and(Storage::disk('public')->allFiles())->toBe([]);
});

it('leaves no draft and no photo behind when one of them is refused', function (): void {
    $company = ProcedureHelper::company();
    $folder = ProcedureHelper::folder($company);
    $editor = googleDocEditor($company);

    $saved = 0;
    Procedure::creating(function () use (&$saved): void {
        if (++$saved === 2) {
            throw new RuntimeException('refused');
        }
    });

    expect(fn () => app(GoogleDocImport::class)->import(googleDocFile(), $folder, $editor))->toThrow(RuntimeException::class, 'refused')
        ->and(Procedure::withoutGlobalScopes()->where('company_id', $company->id)->count())->toBe(0)
        ->and(Storage::disk('public')->allFiles())->toBe([]);
});

it('shows what was found before importing, then makes the drafts', function (): void {
    $company = ProcedureHelper::company();
    $folder = ProcedureHelper::folder($company);
    googleDocEditor($company);

    $file = googleDocZip([
        'Doc.html' => '<body><h1>Fit &lt;script&gt;steal()&lt;/script&gt;</h1><ol><li>Open</li></ol></body>',
    ]);

    $page = Livewire::test(ImportGoogleDoc::class)
        ->assertOk()
        ->fillForm(['file' => $file, 'folder_id' => $folder->id])
        ->call('check')
        ->assertHasNoErrors()
        ->assertSee('Fit <script>steal()</script>')
        ->assertDontSee('<script>steal()</script>', escape: false);

    expect(Procedure::withoutGlobalScopes()->where('company_id', $company->id)->count())->toBe(0);

    $page->call('import')->assertHasNoErrors()->assertRedirect();

    expect(Procedure::withoutGlobalScopes()->where('company_id', $company->id)->pluck('title')->all())->toBe(['Fit <script>steal()</script>']);

    // A refused file is named under the file field.
    Livewire::test(ImportGoogleDoc::class)
        ->fillForm(['file' => googleDocZip(['a.png' => 'x']), 'folder_id' => $folder->id])
        ->call('check')
        ->assertHasErrors(['data.file'])
        ->assertSet('preview', null);
});
