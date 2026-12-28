<?php

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Systems365\Partner\Models\Partner;
use Systems365\Support\Filament\Resources\CompanyResource\Support\CompanyLogoUpload;
use Systems365\Support\Models\Company;

require_once __DIR__.'/../../Helpers/SecurityHelper.php';
require_once __DIR__.'/../../Helpers/TestBootstrapHelper.php';
require_once __DIR__.'/../../Helpers/CompanyHelper.php';

beforeEach(function (): void {
    TestBootstrapHelper::ensureERPInstalled();
});

/**
 * Found 2026-12-26 setting company #10's logo from another company: the
 * tenant disk prefixes the active company, so the logo landed in the
 * editor's folder and the client's printed documents showed none.
 */
it('files a company logo under the edited company even while working in another one', function (): void {
    $root = storage_path('framework/testing/disks/tenant-'.Str::random(12));

    // Local stand-in for tenant-s3 with its prefix rule (companies/<current company>).
    Storage::extend('tenant-s3', fn ($app, array $config) => $app->make('filesystem')->createLocalDriver([
        'root' => $root.'/companies/'.(current_company_id() ?? '_system'),
    ]));
    config(['filesystems.disks.public.driver' => 'tenant-s3', 'filesystems.disks.public.root' => '']);
    Storage::forgetDisk('public');

    try {
        [$mine, $theirs] = Company::factory()->count(2)->create();
        // Staff who may administer both, working in their own company.
        CompanyHelper::actingAsCompanyUser([$mine, $theirs], [], [$mine->id]);

        $partner = Partner::withoutGlobalScopes()->findOrFail($theirs->partner_id);
        $path = CompanyLogoUpload::store(UploadedFile::fake()->image('logo.png', 64, 64), $partner);

        expect($path)->toStartWith(CompanyLogoUpload::DIRECTORY.'/')
            ->and(is_file($root.'/companies/'.$theirs->id.'/'.$path))->toBeTrue()
            ->and(is_file($root.'/companies/'.$mine->id.'/'.$path))->toBeFalse()
            ->and(current_company_id())->toBe($mine->id);
    } finally {
        config(['filesystems.disks.public.driver' => 'local']);
        Storage::forgetDisk('public');
        File::deleteDirectory($root);
    }
});

it('keeps the request company folder when the company is being created', function (): void {
    Storage::fake('public');
    $company = Company::factory()->create();
    CompanyHelper::actingAsCompanyUser($company);

    $path = CompanyLogoUpload::store(UploadedFile::fake()->image('logo.png', 64, 64), null);

    Storage::disk('public')->assertExists($path);
});
