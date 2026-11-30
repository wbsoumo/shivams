<?php

namespace App\Services;

use App\Models\MediaItem;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

class MediaUploadService
{
    /**
     * Upload a file directly to public/uploads/{folder} and register images in MediaItem.
     */
    public function upload(UploadedFile $file, string $folder, ?string $oldRelativePath = null): string
    {
        $cleanFolder = trim($folder, '/');
        $targetDir = public_path('uploads/'.$cleanFolder);
        if (! File::exists($targetDir)) {
            File::makeDirectory($targetDir, 0775, true);
        }

        $originalTitle = pathinfo($file->getClientOriginalName(), PATHINFO_FILENAME);
        $mime = $file->getClientMimeType();
        $size = (int) $file->getSize();
        $extension = strtolower($file->getClientOriginalExtension() ?: $file->guessExtension() ?: 'bin');
        $filename = date('YmdHis').'_'.Str::random(10).'.'.$extension;
        $file->move($targetDir, $filename);

        if ($oldRelativePath && $this->isDeletableUpload($oldRelativePath)) {
            $oldFullPath = public_path(ltrim($oldRelativePath, '/'));
            if (File::exists($oldFullPath)) {
                File::delete($oldFullPath);
            }
        }

        $relativePath = 'uploads/'.$cleanFolder.'/'.$filename;

        if (in_array($extension, ['jpg', 'jpeg', 'png', 'webp', 'gif', 'svg'], true) && Schema::hasTable('media_items')) {
            MediaItem::query()->firstOrCreate(
                ['file_path' => $relativePath],
                [
                    'title' => $originalTitle ?: $filename,
                    'folder' => $cleanFolder,
                    'mime_type' => $mime,
                    'file_size' => $size,
                    'uploaded_by' => Auth::id(),
                ]
            );
        }

        return $relativePath;
    }

    /**
     * Delete an uploaded file if it is not a seeded, placeholder, or shared gallery asset.
     */
    public function deleteIfCustom(?string $relativePath): void
    {
        if (! $relativePath || ! $this->isDeletableUpload($relativePath)) {
            return;
        }

        $fullPath = public_path(ltrim($relativePath, '/'));
        if (File::exists($fullPath)) {
            File::delete($fullPath);
        }
    }

    private function isDeletableUpload(string $path): bool
    {
        $normalized = ltrim($path, '/');

        return str_starts_with($normalized, 'uploads/')
            && ! str_starts_with($normalized, 'uploads/seed/')
            && ! str_starts_with($normalized, 'uploads/placeholders/');
    }
}
