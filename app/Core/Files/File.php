<?php

namespace App\Core\Files;

use App\Core\Tenancy\BelongsToMasjid;
use App\Models\User;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\RouteKey;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;

/**
 * Metadata for every uploaded or generated file. The object itself lives in
 * private storage (Cloudflare R2 in production) and is only reachable through
 * an authorised, short-lived link.
 */
#[Table('files')]
#[RouteKey('ulid')]
#[Fillable(['fileable_type', 'fileable_id', 'collection', 'document_type', 'disk', 'path', 'original_name', 'mime_type', 'size_bytes', 'checksum_sha256', 'width', 'height', 'uploaded_by'])]
class File extends Model
{
    use BelongsToMasjid, SoftDeletes;

    protected static function booted(): void
    {
        static::creating(function (File $file): void {
            $file->ulid ??= (string) Str::ulid();
        });
    }

    protected function casts(): array
    {
        return [
            'size_bytes' => 'integer',
            'width' => 'integer',
            'height' => 'integer',
        ];
    }

    public function fileable(): MorphTo
    {
        return $this->morphTo();
    }

    public function uploader(): BelongsTo
    {
        return $this->belongsTo(User::class, 'uploaded_by');
    }

    public function isImage(): bool
    {
        return str_starts_with($this->mime_type, 'image/');
    }
}
