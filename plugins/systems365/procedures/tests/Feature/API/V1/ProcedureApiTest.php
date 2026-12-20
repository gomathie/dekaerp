<?php

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Testing\TestResponse;
use Systems365\Procedure\Enums\Difficulty;
use Systems365\Procedure\Models\Procedure;
use Systems365\Procedure\Services\ProcedureFiles;
use Systems365\Procedure\Services\ProcedureWriter;
use Systems365\Procedure\Services\Publisher;
use Systems365\Procedure\Support\ProceduresAccess;
use Systems365\Support\Models\Company;
use Systems365\Support\Support\CompanyStorage;

require_once __DIR__.'/../../../Helpers/ProcedureHelper.php';

/**
 * Published procedures for the mobile app (2026-12-19): the published
 * version only, one company only, plain text turned into safe HTML.
 */
beforeEach(function (): void {
    ProcedureHelper::install();
    Storage::fake('public');
    Storage::fake(CompanyStorage::PRIVATE_DISK);

    $this->company = ProcedureHelper::company();
});

function phoneProcedure(Company $company, array $overrides = [], bool $publish = true, ?UploadedFile $file = null): Procedure
{
    $folder = ProcedureHelper::folder($company);
    $editor = ProcedureHelper::actingAsMember($company, [
        ProceduresAccess::READ_PERMISSION,
        ProceduresAccess::CREATE_PERMISSION,
        ProceduresAccess::EDIT_PERMISSION,
        ProceduresAccess::PUBLISH_PERMISSION,
    ]);

    $procedure = app(ProcedureWriter::class)->save(null, [
        'folder_id'   => $folder->id,
        'title'       => 'Install a tracker',
        'difficulty'  => Difficulty::EASY,
        'tags'        => [],
        'product_ids' => [],
        'steps'       => [['title' => 'Open the glovebox', 'body' => 'Two clips at the back.']],
        ...$overrides,
    ], $editor);

    if ($file) {
        ProcedureFiles::attach($procedure, $file, $editor);
    }

    if ($publish) {
        app(Publisher::class)->publish($procedure, $editor);
    }

    return $procedure->fresh();
}

function phoneToken(Company $company, array $permissions = [ProceduresAccess::READ_PERMISSION]): string
{
    return SecurityHelper::appToken(ProcedureHelper::actingAsMember($company, $permissions));
}

function phoneGet(string $token, Company $company, string $route, array $parameters = []): TestResponse
{
    return test()->withToken($token)
        ->withHeaders(['X-Company-Id' => (string) $company->id])
        ->getJson(route('admin.api.v1.procedures.'.$route, $parameters));
}

it('lists the company\'s published procedures by title, and searches them', function (): void {
    $wiring = phoneProcedure($this->company, ['title' => 'Wiring', 'steps' => [['title' => 'Find the ignition', 'body' => 'Brown cable.']]]);
    $apn = phoneProcedure($this->company, ['title' => 'APN settings']);
    phoneProcedure($this->company, ['title' => 'Not ready'], publish: false);
    phoneProcedure(ProcedureHelper::company(), ['title' => 'Another company']);

    $token = phoneToken($this->company);

    $rows = phoneGet($token, $this->company, 'index')->assertOk()->json('data');

    expect(array_column($rows, 'title'))->toBe(['APN settings', 'Wiring'])
        ->and($rows[0])->toMatchArray(['id' => $apn->id, 'folder' => 'Toyota', 'version' => 1])
        ->and($rows[0]['published_at'])->not->toBeNull();

    expect(phoneGet($token, $this->company, 'index', ['filter' => ['search' => 'ignition']])->assertOk()->json('data.*.id'))->toBe([$wiring->id]);
});

it('gives the published text, never the draft, with everything typed escaped', function (): void {
    $procedure = phoneProcedure($this->company, [
        'title' => 'Set the <b>APN</b>',
        'steps' => [['title' => 'Send <script>alert(1)</script>', 'body' => "First & second\n<img src=x onerror=alert(1)>", 'command' => 'SETPARAM 2001:"internet"']],
    ]);

    DB::table('procedures_procedures')->where('id', $procedure->id)->update(['title' => 'Unpublished title']);

    $data = phoneGet(phoneToken($this->company), $this->company, 'show', ['id' => $procedure->id])->assertOk()->json('data');

    expect($data['title'])->toBe('Set the <b>APN</b>')
        ->and($data['version'])->toBe(1)
        ->and($data['body_html'])->toContain('<h2>1. Send &lt;script&gt;alert(1)&lt;/script&gt;</h2>')
        ->toContain('<li>First &amp; second</li>')
        ->toContain('<pre><code>SETPARAM 2001:&quot;internet&quot;</code></pre>')
        ->not->toContain('<script')
        ->not->toContain('<img')
        ->and($data['attachments'])->toBe([]);
});

it('puts a step photo in the text as a small JPEG', function (): void {
    ProcedureHelper::actingAsMember($this->company, [ProceduresAccess::EDIT_PERMISSION]);
    $path = ProcedureFiles::storePhoto(UploadedFile::fake()->image('step.png', 1800, 1200), $this->company->id);
    $procedure = phoneProcedure($this->company, [
        'steps' => [['title' => 'Find the plug', 'body' => 'Behind the panel.', 'photos' => [['path' => $path, 'caption' => 'The white plug']]]],
    ]);

    $html = phoneGet(phoneToken($this->company), $this->company, 'show', ['id' => $procedure->id])->assertOk()->json('data.body_html');

    expect(preg_match('#<img src="data:image/jpeg;base64,([^"]+)" alt="The white plug"><figcaption>The white plug</figcaption>#', $html, $match))->toBe(1);

    $size = getimagesizefromstring(base64_decode($match[1]));

    expect([$size[0], $size[1], $size['mime']])->toBe([900, 600, 'image/jpeg']);
});

it('answers 404 for a draft and for another company\'s procedure, and 403 without the read permission', function (): void {
    $published = phoneProcedure($this->company);
    $draft = phoneProcedure($this->company, publish: false);
    $foreign = phoneProcedure(ProcedureHelper::company());

    $token = phoneToken($this->company);

    phoneGet($token, $this->company, 'show', ['id' => $draft->id])->assertNotFound();
    phoneGet($token, $this->company, 'show', ['id' => $foreign->id])->assertNotFound();

    $outsider = phoneToken($this->company, []);

    phoneGet($outsider, $this->company, 'index')->assertForbidden();
    phoneGet($outsider, $this->company, 'show', ['id' => $published->id])->assertForbidden();
});

it('opens a file through a short-lived link, until the person loses access', function (): void {
    $procedure = phoneProcedure($this->company, file: UploadedFile::fake()->createWithContent('wiring.txt', 'red to red'));
    $reader = ProcedureHelper::actingAsMember($this->company, [ProceduresAccess::READ_PERMISSION]);
    $token = SecurityHelper::appToken($reader);

    $file = phoneGet($token, $this->company, 'show', ['id' => $procedure->id])->assertOk()->json('data.attachments.0');

    expect($file)->toMatchArray(['name' => 'wiring.txt', 'size' => 10]);

    // The phone's browser: no token, no session.
    $this->flushHeaders();
    auth()->forgetGuards();

    expect($this->get($file['url'])->assertOk()->assertHeader('X-Content-Type-Options', 'nosniff')->streamedContent())->toBe('red to red');

    $this->get($file['url'].'0')->assertNotFound();
    $this->get(str_replace('reader='.$reader->id, 'reader=1', $file['url']))->assertNotFound();

    $this->travel(11)->minutes();
    $this->get($file['url'])->assertNotFound();
    $this->travelBack();

    $reader->forceFill(['is_active' => false])->saveQuietly();
    ProcedureHelper::flush();

    $this->get($file['url'])->assertNotFound();
});
