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

        if ($extension === 'svg') {
            $this->sanitizeSvgFile($targetDir.'/'.$filename);
        }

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

    /**
     * Strip active scripts, inline event handlers, and unsafe URIs from uploaded SVGs.
     */
    private function sanitizeSvgFile(string $fullPath): void
    {
        $raw = File::get($fullPath);
        if (! is_string($raw) || trim($raw) === '') {
            return;
        }

        $dom = new \DOMDocument;
        $prevUseErrors = libxml_use_internal_errors(true);
        $loaded = @$dom->loadXML($raw, LIBXML_NONET | LIBXML_NOBLANKS);
        libxml_clear_errors();
        libxml_use_internal_errors($prevUseErrors);

        if (! $loaded || ! $dom->documentElement) {
            // Fall back to safe empty SVG wrapper if XML cannot be parsed safely
            File::put($fullPath, '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 1 1"/>');

            return;
        }

        $blockedTags = ['script', 'foreignObject', 'iframe', 'object', 'embed', 'applet', 'base', 'meta', 'link'];
        foreach ($blockedTags as $tag) {
            $nodes = $dom->getElementsByTagName($tag);
            for ($i = $nodes->length - 1; $i >= 0; $i--) {
                $node = $nodes->item($i);
                $node?->parentNode?->removeChild($node);
            }
        }

        $xpath = new \DOMXPath($dom);
        foreach ($xpath->query('//*') ?: [] as $element) {
            if (! $element instanceof \DOMElement || ! $element->hasAttributes()) {
                continue;
            }
            $toRemove = [];
            foreach ($element->attributes as $attr) {
                $attrName = strtolower($attr->nodeName);
                $attrVal = strtolower(trim($attr->nodeValue));
                if (str_starts_with($attrName, 'on')) {
                    $toRemove[] = $attr->nodeName;

                    continue;
                }
                if (in_array($attrName, ['href', 'xlink:href', 'src'], true)) {
                    $compact = preg_replace('/\s+/', '', $attrVal) ?? $attrVal;
                    if (str_starts_with($compact, 'javascript:') || str_starts_with($compact, 'vbscript:') || (str_starts_with($compact, 'data:') && ! str_starts_with($compact, 'data:image/png;base64,') && ! str_starts_with($compact, 'data:image/jpeg;base64,'))) {
                        $toRemove[] = $attr->nodeName;
                    }
                }
            }
            foreach ($toRemove as $attrName) {
                $element->removeAttribute($attrName);
            }
        }

        $cleanXml = $dom->saveXML();
        if (is_string($cleanXml) && $cleanXml !== '') {
            File::put($fullPath, $cleanXml);
        }
    }
}
