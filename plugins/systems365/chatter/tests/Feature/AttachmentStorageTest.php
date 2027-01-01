<?php

use Illuminate\Support\Facades\Storage;
use Systems365\Project\Models\Project;

require_once __DIR__.'/../../../support/tests/Helpers/CompanyHelper.php';
require_once __DIR__.'/../../../support/tests/Helpers/TestBootstrapHelper.php';

/**
 * UF-049 review: saving a chatter attachment read its size and type from
 * storage_path(), which does not exist on the tenant-s3 disk production
 * uses. The faked public disk below lives elsewhere, so any local-path read
 * of storage/app/public finds nothing and the test fails.
 */
beforeEach(function () {
    TestBootstrapHelper::ensurePluginInstalled('projects');

    Storage::fake('public');

    $this->company = CompanyHelper::company();
    CompanyHelper::actingAsCompanyUser($this->company);
    $this->project = Project::factory()->create(['company_id' => $this->company->id]);
});

it('reads an attachment size and type through the disk, from its bytes, never its name', function () {
    $path = 'chats-attachments/'.uniqid('storage-test-').'.png';
    $bytes = "%PDF-1.4\n%\xE2\xE3\xCF\xD3\n1 0 obj\n<<>>\nendobj\ntrailer\n<<>>\n%%EOF\n";

    Storage::disk('public')->put($path, $bytes);

    expect(file_exists(storage_path('app/public/'.$path)))->toBeFalse();

    $attachment = $this->project->addAttachments([$path])->first();

    expect($attachment->mime_type)->toBe('application/pdf')
        ->and((int) $attachment->file_size)->toBe(strlen($bytes))
        ->and((int) $attachment->company_id)->toBe($this->company->id);
});

it('saves a missing file as an empty octet-stream instead of failing', function () {
    $attachment = $this->project->addAttachments(['chats-attachments/gone.pdf'])->first();

    expect($attachment->mime_type)->toBe('application/octet-stream')
        ->and((int) $attachment->file_size)->toBe(0);
});
