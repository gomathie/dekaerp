<?php

use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Systems365\Procedure\Exceptions\ProceduresNotEnabledException;
use Systems365\Procedure\Models\Attachment;
use Systems365\Procedure\Models\Procedure;
use Systems365\Procedure\Models\Step;
use Systems365\Procedure\Services\ProcedureFiles;
use Systems365\Procedure\Services\Publisher;
use Systems365\Procedure\Support\ProceduresAccess;
use Systems365\Support\Services\CompanyContext;
use Systems365\Support\Support\CompanyFiles;
use Systems365\Support\Support\CompanyStorage;

require_once __DIR__.'/../Helpers/ProcedureHelper.php';

/**
 * Step photos and attachments (plan 14 Task 3, D-SOP-10; Review Focus 3):
 * one support rule for company files (CompanyFiles), the type read from the
 * bytes, a random name, the company prefix, and a stored path accepted back
 * only in our own shape. Attachments are served only as downloads through
 * `procedures.attachment`, and every refusal there is one 404.
 */
beforeEach(function (): void {
    ProcedureHelper::install();

    Storage::fake('public');
    Storage::fake(CompanyStorage::PRIVATE_DISK);
});

/**
 * Every file stored on either company disk, so a refusal is shown to have
 * written nothing anywhere.
 *
 * @return array<int, string>
 */
function procedureStoredFiles(): array
{
    return [...Storage::disk('public')->allFiles(), ...Storage::disk(CompanyStorage::PRIVATE_DISK)->allFiles()];
}

/**
 * The fields a refusal names.
 *
 * @return array<int, string>
 */
function procedureFileErrors(callable $store): array
{
    try {
        $store();
    } catch (ValidationException $exception) {
        return array_keys($exception->errors());
    }

    throw new RuntimeException('Expected a validation error.');
}

function procedureFilesPdf(string $name, int $extraBytes = 0): UploadedFile
{
    return UploadedFile::fake()->createWithContent($name, "%PDF-1.4\n1 0 obj << /Type /Catalog >> endobj\n".str_repeat('a', $extraBytes)."\n%%EOF\n");
}

/**
 * A procedure of the company with an attachment added by an editor of that
 * company. Published means published through the Publisher after the file
 * was added, so the file is in the version readers see.
 *
 * @return array{0: Procedure, 1: Attachment}
 */
function procedureWithAttachment($company, UploadedFile $file, bool $published = true): array
{
    $folder = ProcedureHelper::folder($company);

    $procedure = CompanyHelper::asNobody(function () use ($folder): Procedure {
        $procedure = Procedure::factory()->create(['folder_id' => $folder->id]);

        Step::factory()->create(['procedure_id' => $procedure->id, 'title' => 'Open the glovebox']);

        return $procedure;
    });

    $editor = ProcedureHelper::actingAsMember($company, [
        ProceduresAccess::READ_PERMISSION,
        ProceduresAccess::CREATE_PERMISSION,
        ProceduresAccess::EDIT_PERMISSION,
        ProceduresAccess::PUBLISH_PERMISSION,
    ]);

    $attachment = ProcedureFiles::attach($procedure, $file, $editor);

    if ($published) {
        app(Publisher::class)->publish($procedure, $editor);
    }

    return [$procedure->fresh(), $attachment];
}

it('stores a real photo under the company prefix with a random name', function (): void {
    $company = ProcedureHelper::company();
    $elsewhere = ProcedureHelper::company();

    // A member of both, working in the other company right now: the file
    // must still go under the record's company, and the session is left
    // alone. (CompanyStorage::run refuses a company the actor is not in.)
    ProcedureHelper::actingAsMember([$company, $elsewhere], [ProceduresAccess::READ_PERMISSION, ProceduresAccess::EDIT_PERMISSION]);
    CompanyHelper::setActive([$elsewhere->id]);
    $activeBefore = app(CompanyContext::class)->activeIds();

    $path = ProcedureFiles::storePhoto(UploadedFile::fake()->image('Hilux dashboard.jpg'), $company->id);

    expect($path)->toMatch('#^procedures/photos/[A-Za-z0-9]{40}\.jpg$#')
        ->and($path)->not->toContain('dashboard')
        ->and(Storage::disk('public')->exists($path))->toBeTrue()
        ->and(ProcedureFiles::isPath($path, ProcedureFiles::PHOTO))->toBeTrue()
        ->and(app(CompanyContext::class)->activeIds())->toBe($activeBefore);

    // A PNG named .jpg is stored as what its bytes are.
    // Kept in a variable: the fake's temporary file goes with the object.
    $source = UploadedFile::fake()->image('source.png', 20, 20);
    $pngBytes = $source->get();
    $png = ProcedureFiles::storePhoto(UploadedFile::fake()->createWithContent('photo.jpg', $pngBytes), $company->id);

    expect($png)->toMatch('#^procedures/photos/[A-Za-z0-9]{40}\.png$#');

    // On the tenant disk the file is served from that company's prefix.
    config(['filesystems.disks.public.driver' => 'tenant-s3']);

    expect((string) ProcedureFiles::urlFor($company->id, $path))
        ->toContain('companies/'.$company->id.'/procedures/photos/');
});

it('refuses a script named photo.jpg and an svg', function (): void {
    $company = ProcedureHelper::company();
    ProcedureHelper::actingAsMember($company, [ProceduresAccess::READ_PERMISSION, ProceduresAccess::EDIT_PERMISSION]);

    $svg = '<?xml version="1.0"?><svg xmlns="http://www.w3.org/2000/svg"><script>alert(document.cookie)</script></svg>';
    $html = "<!DOCTYPE html>\n<html><head><script>alert(1)</script></head><body>settings</body></html>";

    expect(procedureFileErrors(fn () => ProcedureFiles::storePhoto(UploadedFile::fake()->createWithContent('photo.jpg', '<?php echo shell_exec($_GET["c"]);'), $company->id)))->toBe(['photo'])
        ->and(procedureFileErrors(fn () => ProcedureFiles::storePhoto(UploadedFile::fake()->createWithContent('logo.svg', $svg), $company->id)))->toBe(['photo'])
        ->and(procedureFileErrors(fn () => ProcedureFiles::storePhoto(UploadedFile::fake()->createWithContent('logo.png', $svg), $company->id)))->toBe(['photo'])
        // A PDF is a fine attachment but not a photo.
        ->and(procedureFileErrors(fn () => ProcedureFiles::storePhoto(procedureFilesPdf('scan.jpg'), $company->id)))->toBe(['photo'])
        // Attachments refuse SVG, HTML and scripts too, even named .txt.
        ->and(procedureFileErrors(fn () => ProcedureFiles::storeAttachment(UploadedFile::fake()->createWithContent('logo.svg', $svg), $company->id)))->toBe(['attachment'])
        ->and(procedureFileErrors(fn () => ProcedureFiles::storeAttachment(UploadedFile::fake()->createWithContent('notes.txt', $html), $company->id)))->toBe(['attachment'])
        ->and(procedureFileErrors(fn () => ProcedureFiles::storeAttachment(UploadedFile::fake()->createWithContent('config.txt', "<?php\nsystem('id');\n"), $company->id)))->toBe(['attachment'])
        ->and(procedureFileErrors(fn () => ProcedureFiles::storeAttachment(UploadedFile::fake()->createWithContent('empty.txt', ''), $company->id)))->toBe(['attachment'])
        ->and(procedureStoredFiles())->toBe([]);

    // Support refuses a type a browser runs even when a caller lists it.
    expect(fn () => CompanyFiles::storeFile(UploadedFile::fake()->createWithContent('logo.svg', $svg), $company->id, 'procedures/photos', ['image/svg+xml' => 'svg'], 100, 'photo'))
        ->toThrow(InvalidArgumentException::class)
        ->and(fn () => CompanyFiles::storeFile(UploadedFile::fake()->image('a.jpg'), $company->id, 'procedures/../../photos', ['image/jpeg' => 'jpg'], 100, 'photo'))
        ->toThrow(InvalidArgumentException::class)
        ->and(procedureStoredFiles())->toBe([]);

    // A company without Procedures stores nothing.
    $pluginId = DB::table('plugins')->where('name', 'procedures')->value('id');
    DB::table('company_plugin')->where('company_id', $company->id)->where('plugin_id', $pluginId)->delete();
    ProcedureHelper::flush();

    expect(fn () => ProcedureFiles::storePhoto(UploadedFile::fake()->image('a.jpg'), $company->id))->toThrow(ProceduresNotEnabledException::class)
        ->and(procedureStoredFiles())->toBe([]);
});

it('refuses an attachment over 20 MB', function (): void {
    $company = ProcedureHelper::company();
    ProcedureHelper::actingAsMember($company, [ProceduresAccess::READ_PERMISSION, ProceduresAccess::EDIT_PERMISSION]);

    expect(procedureFileErrors(fn () => ProcedureFiles::storeAttachment(procedureFilesPdf('manual.pdf', ProcedureFiles::ATTACHMENT_MAX_KB * 1024), $company->id)))->toBe(['attachment'])
        ->and(procedureStoredFiles())->toBe([]);

    // Attachments accepted by content: a PDF, text and a CSV keep our own
    // extension for the type read.
    $pdf = ProcedureFiles::storeAttachment(procedureFilesPdf('manual.pdf'), $company->id);
    $txt = ProcedureFiles::storeAttachment(UploadedFile::fake()->createWithContent('settings.txt', "apn=internet\nport=5027\n"), $company->id);
    $csv = ProcedureFiles::storeAttachment(UploadedFile::fake()->createWithContent('vehicles.csv', "plate,model\nGR-1234-20,Hilux\n"), $company->id);

    expect($pdf)->toMatch('#^procedures/files/[A-Za-z0-9]{40}\.pdf$#')
        ->and($txt)->toMatch('#^procedures/files/[A-Za-z0-9]{40}\.txt$#')
        ->and($csv)->toMatch('#^procedures/files/[A-Za-z0-9]{40}\.csv$#')
        ->and(ProcedureFiles::isPath($pdf, ProcedureFiles::ATTACHMENT))->toBeTrue();
});

it('never accepts a stored path it did not write', function (): void {
    $random = str_repeat('a', 40);

    expect(ProcedureFiles::isPath('../../.env', ProcedureFiles::PHOTO))->toBeFalse()
        ->and(ProcedureFiles::isPath('procedures/photos/../../.env', ProcedureFiles::PHOTO))->toBeFalse()
        ->and(ProcedureFiles::isPath('procedures/photos/sub/'.$random.'.jpg', ProcedureFiles::PHOTO))->toBeFalse()
        ->and(ProcedureFiles::isPath('/procedures/photos/'.$random.'.jpg', ProcedureFiles::PHOTO))->toBeFalse()
        ->and(ProcedureFiles::isPath('procedures/photos/'.$random.'.svg', ProcedureFiles::PHOTO))->toBeFalse()
        ->and(ProcedureFiles::isPath('procedures/photos/'.$random.'.JPG', ProcedureFiles::PHOTO))->toBeFalse()
        ->and(ProcedureFiles::isPath('procedures/photos/'.$random.'.pdf', ProcedureFiles::PHOTO))->toBeFalse()
        ->and(ProcedureFiles::isPath('procedures/photos/short.jpg', ProcedureFiles::PHOTO))->toBeFalse()
        ->and(ProcedureFiles::isPath('fleet/documents/'.$random.'.jpg', ProcedureFiles::PHOTO))->toBeFalse()
        ->and(ProcedureFiles::isPath('procedures/files/'.$random.'.html', ProcedureFiles::ATTACHMENT))->toBeFalse()
        ->and(ProcedureFiles::isPath(['procedures/photos/'.$random.'.jpg'], ProcedureFiles::PHOTO))->toBeFalse()
        ->and(ProcedureFiles::isPath(null, ProcedureFiles::PHOTO))->toBeFalse()
        ->and(ProcedureFiles::isPath('procedures/photos/'.$random.'.jpg', 'other'))->toBeFalse()
        ->and(ProcedureFiles::isPath('procedures/photos/'.$random.'.jpg', ProcedureFiles::PHOTO))->toBeTrue()
        ->and(ProcedureFiles::isPath('procedures/files/'.$random.'.zip', ProcedureFiles::ATTACHMENT))->toBeTrue();

    // The models refuse a path in any other shape, whichever code saves it.
    $company = ProcedureHelper::company();
    $folder = ProcedureHelper::folder($company);
    $procedure = CompanyHelper::asNobody(fn (): Procedure => Procedure::factory()->create(['folder_id' => $folder->id]));

    $attachment = new Attachment(['path' => '../../.env', 'original_name' => 'env', 'size' => 1]);
    $attachment->forceFill(['procedure_id' => $procedure->id]);

    expect(fn () => CompanyHelper::asNobody(fn () => $attachment->save()))->toThrow(ValidationException::class)
        ->and(Attachment::withoutGlobalScopes()->count())->toBe(0);
});

it('serves an attachment as a download, never inline', function (): void {
    $company = ProcedureHelper::company();

    [$procedure, $attachment] = procedureWithAttachment($company, procedureFilesPdf('../Hilux wiring "v2".pdf'));

    expect((int) $attachment->company_id)->toBe($company->id)
        ->and($attachment->original_name)->toBe('Hilux wiring _v2_.pdf');

    $reader = ProcedureHelper::actingAsMember($company, [ProceduresAccess::READ_PERMISSION]);

    $response = $this->actingAs($reader, 'web')->get(route('procedures.attachment', $attachment->id));

    $response->assertOk()
        ->assertHeader('X-Content-Type-Options', 'nosniff')
        ->assertHeader('Content-Type', 'application/pdf');

    expect($response->headers->get('Content-Disposition'))->toStartWith('attachment;')
        ->toContain('Hilux wiring _v2_.pdf')
        // Sandboxed if a browser opens it anyway, and never kept by a cache.
        ->and($response->headers->get('Content-Security-Policy'))->toBe("default-src 'none'; sandbox")
        ->and($response->headers->get('Cache-Control'))->toContain('no-store')->toContain('private')
        ->and($response->streamedContent())->toStartWith('%PDF-1.4');

    // Attaching is for editors, repeated in the service (Gate::before skips
    // the policy): a reader is refused and nothing is stored.
    $before = count(procedureStoredFiles());

    expect(fn () => ProcedureFiles::attach($procedure, procedureFilesPdf('x.pdf'), $reader))->toThrow(AuthorizationException::class)
        ->and(count(procedureStoredFiles()))->toBe($before)
        ->and(Attachment::withoutGlobalScopes()->where('procedure_id', $procedure->id)->count())->toBe(1);
});

it('downloads a text file named as HTML as text, under its own extension', function (): void {
    $company = ProcedureHelper::company();

    [, $attachment] = procedureWithAttachment($company, UploadedFile::fake()->createWithContent('evil.html', "just some notes\n"));

    $reader = ProcedureHelper::actingAsMember($company, [ProceduresAccess::READ_PERMISSION]);

    $response = $this->actingAs($reader, 'web')->get(route('procedures.attachment', $attachment->id));

    $response->assertOk()->assertHeader('X-Content-Type-Options', 'nosniff');

    expect($response->headers->get('Content-Type'))->toStartWith('text/plain')
        ->and($response->headers->get('Content-Disposition'))->toStartWith('attachment;')
        ->toContain('evil.txt')
        ->not->toContain('.html');
});

it('refuses a download of another company\'s attachment with 404', function (): void {
    $mine = ProcedureHelper::company();
    $theirs = ProcedureHelper::company();

    [, $attachment] = procedureWithAttachment($mine, procedureFilesPdf('manual.pdf'));
    [, $draftAttachment] = procedureWithAttachment($mine, procedureFilesPdf('draft.pdf'), published: false);

    // A reader of another company, holding the same permission.
    $outsider = ProcedureHelper::actingAsMember($theirs, [ProceduresAccess::READ_PERMISSION]);
    $this->actingAs($outsider, 'web')->get(route('procedures.attachment', $attachment->id))->assertNotFound();

    // A member without the read permission.
    $member = ProcedureHelper::actingAsMember($mine, []);
    $this->actingAs($member, 'web')->get(route('procedures.attachment', $attachment->id))->assertNotFound();

    // A reader of the company: the published one downloads, a draft's
    // attachment is a 404 (drafts are for editors), and so is a missing id.
    $reader = ProcedureHelper::actingAsMember($mine, [ProceduresAccess::READ_PERMISSION]);
    $this->actingAs($reader, 'web')->get(route('procedures.attachment', $attachment->id))->assertOk();
    $this->actingAs($reader, 'web')->get(route('procedures.attachment', $draftAttachment->id))->assertNotFound();
    $this->actingAs($reader, 'web')->get(route('procedures.attachment', 999999))->assertNotFound();

    // The company loses Procedures: nobody downloads, even its reader.
    $pluginId = DB::table('plugins')->where('name', 'procedures')->value('id');
    DB::table('company_plugin')->where('company_id', $mine->id)->where('plugin_id', $pluginId)->delete();
    ProcedureHelper::flush();

    $this->actingAs($reader, 'web')->get(route('procedures.attachment', $attachment->id))->assertNotFound();
});

it('sends a guest to sign in and gives no file', function (): void {
    $company = ProcedureHelper::company();

    [, $attachment] = procedureWithAttachment($company, procedureFilesPdf('manual.pdf'));

    $response = CompanyHelper::asNobody(fn () => $this->get(route('procedures.attachment', $attachment->id)));

    $response->assertRedirect(route('login'));

    expect($response->headers->get('Content-Disposition'))->toBeNull()
        ->and((string) $response->getContent())->not->toContain('%PDF');
});

it('stores a zip named .docx as .docx, and a zip named .zip as .zip', function (): void {
    $company = ProcedureHelper::company();
    ProcedureHelper::actingAsMember($company, [ProceduresAccess::READ_PERMISSION, ProceduresAccess::EDIT_PERMISSION]);

    // A plain zip: older content readers report every Office file this way.
    $zipPath = tempnam(sys_get_temp_dir(), 'sop');
    $zip = new ZipArchive;
    $zip->open($zipPath, ZipArchive::OVERWRITE);
    $zip->addFromString('settings/apn.txt', "apn=internet\n");
    $zip->close();
    $bytes = (string) file_get_contents($zipPath);
    unlink($zipPath);

    $docx = ProcedureFiles::storeAttachment(UploadedFile::fake()->createWithContent('Wiring notes.docx', $bytes), $company->id);
    $plain = ProcedureFiles::storeAttachment(UploadedFile::fake()->createWithContent('settings.zip', $bytes), $company->id);
    // The name only picks among the content's own extensions: a zip named
    // .pdf is still a zip.
    $misnamed = ProcedureFiles::storeAttachment(UploadedFile::fake()->createWithContent('manual.pdf', $bytes), $company->id);

    expect($docx)->toMatch('#^procedures/files/[A-Za-z0-9]{40}\.docx$#')
        ->and($plain)->toMatch('#^procedures/files/[A-Za-z0-9]{40}\.zip$#')
        ->and($misnamed)->toMatch('#^procedures/files/[A-Za-z0-9]{40}\.zip$#');
});

it('removes the stored file when the attachment row is refused', function (): void {
    $company = ProcedureHelper::company();
    $folder = ProcedureHelper::folder($company);
    $procedure = CompanyHelper::asNobody(fn (): Procedure => Procedure::factory()->published()->create(['folder_id' => $folder->id]));

    // A trial that has ended makes the company read-only (platform billing):
    // the file can be written, the row cannot.
    DB::table('companies')->where('id', $company->id)->update([
        'account_type' => 'test',
        'test_ends_at' => now()->subDay(),
    ]);

    $editor = ProcedureHelper::actingAsMember($company, [
        ProceduresAccess::READ_PERMISSION,
        ProceduresAccess::CREATE_PERMISSION,
        ProceduresAccess::EDIT_PERMISSION,
    ]);

    expect(fn () => ProcedureFiles::attach($procedure, procedureFilesPdf('manual.pdf'), $editor))->toThrow(ValidationException::class)
        ->and(Attachment::withoutGlobalScopes()->count())->toBe(0)
        ->and(procedureStoredFiles())->toBe([]);
});

it('keeps attachments on the private company disk, out of the public one', function (): void {
    $company = ProcedureHelper::company();

    [, $attachment] = procedureWithAttachment($company, procedureFilesPdf('manual.pdf'));

    // On tenant-s3 the public disk's keys are served by /secure-storage to
    // any member of the company holding the key, which skipped the
    // Procedures permission and the draft rule (review of f057d4b8d). The
    // private disk is reached only through procedures.attachment.
    expect(Storage::disk(CompanyStorage::PRIVATE_DISK)->exists($attachment->path))->toBeTrue()
        ->and(Storage::disk('public')->allFiles())->toBe([])
        ->and(config('filesystems.disks.'.CompanyStorage::PRIVATE_DISK.'.url'))->toBeNull()
        ->and(config('filesystems.disks.'.CompanyStorage::PRIVATE_DISK.'.visibility'))->toBe('private');
});
