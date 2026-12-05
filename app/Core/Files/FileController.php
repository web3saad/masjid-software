<?php

namespace App\Core\Files;

use App\Models\User;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Serves private files after an access check. Jamaat admins may open any file;
 * teachers may only open resident photos (for their students' profiles).
 */
class FileController
{
    public function show(File $file): StreamedResponse
    {
        $this->authorize($file);

        return Storage::disk($file->disk)->response($file->path, $file->original_name, [
            'Content-Type' => $file->mime_type,
            'Cache-Control' => 'private, max-age=300',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    public function download(File $file): StreamedResponse
    {
        $this->authorize($file);

        return Storage::disk($file->disk)->download($file->path, $file->original_name);
    }

    private function authorize(File $file): void
    {
        /** @var User $user */
        $user = auth()->user();

        $allowed = $user->isAdmin() || ($user->isTeacher() && $file->collection === 'photos');

        abort_unless($allowed && Storage::disk($file->disk)->exists($file->path), 404);
    }
}
