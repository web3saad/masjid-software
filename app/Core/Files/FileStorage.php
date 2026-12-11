<?php

namespace App\Core\Files;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Stores uploads in private storage and records their metadata in `files`.
 * The disk is FILESYSTEM_DISK: "local" (the server's private disk) or "r2" (Cloudflare R2).
 * Each file remembers its own disk, so switching later never strands older files.
 * Files are never publicly reachable: they are served through FileController after authorisation.
 */
class FileStorage
{
    public const IMAGE_MIMES = 'jpg,jpeg,png,webp';

    public const DOCUMENT_MIMES = 'pdf,jpg,jpeg,png,webp';

    public function store(UploadedFile $upload, ?Model $owner, string $collection, ?string $documentType = null): File
    {
        $disk = (string) config('filesystems.default', 'local');
        $extension = strtolower($upload->guessExtension() ?: $upload->getClientOriginalExtension() ?: 'bin');
        $path = $collection.'/'.now()->format('Y/m').'/'.Str::ulid().'.'.$extension;

        Storage::disk($disk)->putFileAs(dirname($path), $upload, basename($path));

        [$width, $height] = $this->dimensions($upload);

        return File::create([
            'fileable_type' => $owner?->getMorphClass(),
            'fileable_id' => $owner?->getKey(),
            'collection' => $collection,
            'document_type' => $documentType,
            'disk' => $disk,
            'path' => $path,
            'original_name' => Str::limit($upload->getClientOriginalName(), 250, ''),
            'mime_type' => (string) $upload->getMimeType(),
            'size_bytes' => (int) $upload->getSize(),
            'checksum_sha256' => hash_file('sha256', $upload->getRealPath()),
            'width' => $width,
            'height' => $height,
            'uploaded_by' => Auth::id(),
        ]);
    }

    /** Soft-deletes the record; the object is purged later (30-day recovery window). */
    public function delete(File $file): void
    {
        $file->delete();
    }

    /**
     * @return array{0: int|null, 1: int|null}
     */
    private function dimensions(UploadedFile $upload): array
    {
        if (! str_starts_with((string) $upload->getMimeType(), 'image/')) {
            return [null, null];
        }

        $size = @getimagesize($upload->getRealPath());

        return $size ? [min($size[0], 65535), min($size[1], 65535)] : [null, null];
    }
}
