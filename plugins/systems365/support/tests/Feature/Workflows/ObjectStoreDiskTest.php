<?php

use Aws\CommandInterface;
use Aws\Result;
use Aws\S3\S3Client;
use BladeUI\Icons\Factory as IconFactory;
use GuzzleHttp\Promise\Create;
use Illuminate\Support\Facades\Storage;
use Systems365\Support\Support\ObjectStoreDisk;

/**
 * 2026-12-20: the icon picker made and checked a folder in object storage on
 * every start of the application, background jobs included. Storage is
 * replaced by a handler that counts calls; nothing leaves this machine.
 */
beforeEach(function (): void {
    $this->calls = $calls = new ArrayObject;

    config(['filesystems.disks.public' => [
        'driver'  => 'tenant-s3',
        'key'     => 'test',
        'secret'  => 'test',
        'region'  => 'eu-central-1',
        'bucket'  => 'test',
        'handler' => function (CommandInterface $command) use ($calls) {
            $calls->append($command->getName());

            return Create::promiseFor(new Result([]));
        },
    ]]);
    Storage::forgetDisk('public');
});

afterEach(fn () => Storage::forgetDisk('public'));

it('starts the icon library without asking object storage', function (): void {
    expect(Storage::disk('public'))->toBeInstanceOf(ObjectStoreDisk::class)
        ->and(Storage::disk('public')->getClient())->toBeInstanceOf(S3Client::class);

    app()->forgetInstance(IconFactory::class);

    expect(app(IconFactory::class)->all())->toHaveKey('icon-picker-icons')
        ->and($this->calls->getArrayCopy())->toBe([]);
});

it('still asks object storage about files and writes them', function (): void {
    $disk = Storage::disk('public');
    $disk->makeDirectory('reports');

    expect($disk->exists('reports/one.pdf'))->toBeTrue()
        ->and($this->calls->getArrayCopy())->toBe(['HeadObject']);

    $disk->put('reports/two.pdf', 'x');

    expect($this->calls->getArrayCopy())->toContain('PutObject');
});
