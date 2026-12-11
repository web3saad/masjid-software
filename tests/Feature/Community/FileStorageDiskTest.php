<?php

use App\Core\Files\FileStorage;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

it('defines a private Cloudflare R2 disk from the R2_ settings', function () {
    $disk = config('filesystems.disks.r2');

    expect($disk['driver'])->toBe('s3')
        ->and($disk['region'])->toBe('auto')
        ->and($disk['use_path_style_endpoint'])->toBeTrue()
        ->and($disk['visibility'])->toBe('private')
        ->and(class_exists(\League\Flysystem\AwsS3V3\AwsS3V3Adapter::class))->toBeTrue(); // the driver is installed
});

it('stores an upload on the configured disk, remembers it, and serves it from there after an access check', function () {
    Storage::fake('r2');
    config(['filesystems.default' => 'r2']);
    $admin = User::factory()->admin()->create();
    $this->actingAs($admin);

    $file = app(FileStorage::class)->store(UploadedFile::fake()->image('photo.jpg', 40, 40), null, 'photos');

    expect($file->disk)->toBe('r2');
    Storage::disk('r2')->assertExists($file->path);

    $this->get(route('files.show', $file))->assertOk()->assertHeader('X-Content-Type-Options', 'nosniff');
    $this->get(route('files.download', $file))->assertOk();
});

it('still serves older files from the disk they were stored on after the default disk changes', function () {
    Storage::fake('local');
    Storage::fake('r2');
    $admin = User::factory()->admin()->create();
    $this->actingAs($admin);

    config(['filesystems.default' => 'local']);
    $old = app(FileStorage::class)->store(UploadedFile::fake()->image('old.jpg'), null, 'photos');

    config(['filesystems.default' => 'r2']);
    $new = app(FileStorage::class)->store(UploadedFile::fake()->image('new.jpg'), null, 'photos');

    expect([$old->disk, $new->disk])->toBe(['local', 'r2']);
    $this->get(route('files.show', $old))->assertOk();
    $this->get(route('files.show', $new))->assertOk();
});
