<?php

namespace App\Services;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;

class MediaUploadService
{
    /**
     * Upload a file directly to public/uploads/{folder} for cPanel shared hosting compatibility.
     */
    public function upload(UploadedFile $file, string $folder, ?string $oldRelativePath = null): string
    {
        $targetDir = public_path('uploads/'.trim($folder, '/'));
        if (! File::exists($targetDir)) {
            File::makeDirectory($targetDir, 0775, true);
        }

        $extension = strtolower($file->getClientOriginalExtension() ?: $file->guessExtension() ?: 'bin');
        $filename = date('YmdHis').'_'.Str::random(10).'.'.$extension;
        $file->move($targetDir, $filename);

        if ($oldRelativePath && $this->isDeletableUpload($oldRelativePath)) {
            $oldFullPath = public_path(ltrim($oldRelativePath, '/'));
            if (File::exists($oldFullPath)) {
                File::delete($oldFullPath);
            }
        }

        return 'uploads/'.trim($folder, '/').'/'.$filename;
    }

    /**
     * Delete an uploaded file if it is not a seeded or placeholder asset.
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
