<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\MediaItem;
use App\Services\MediaUploadService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\File;
use Illuminate\View\View;

class MediaController extends Controller
{
    public function __construct(public MediaUploadService $mediaService) {}

    /**
     * Display the Admin Media Gallery page.
     */
    public function index(Request $request): View
    {
        $this->syncUploadsDirectory();

        $query = MediaItem::query()->latest();

        if ($request->filled('folder') && $request->input('folder') !== 'all') {
            $query->where('folder', $request->string('folder'));
        }

        if ($request->filled('q')) {
            $term = trim((string) $request->input('q'));
            $query->where(function ($sub) use ($term): void {
                $sub->where('title', 'like', "%{$term}%")
                    ->orWhere('file_path', 'like', "%{$term}%");
            });
        }

        $items = $query->paginate(30)->withQueryString();
        $folders = MediaItem::query()->distinct()->pluck('folder')->sort()->values();

        return view('admin.media.index', [
            'items' => $items,
            'folders' => $folders,
        ]);
    }

    /**
     * Return JSON list of media items for the Media Picker modal.
     */
    public function listJson(Request $request): JsonResponse
    {
        $this->syncUploadsDirectory();

        $query = MediaItem::query()->latest();

        if ($request->filled('folder') && $request->input('folder') !== 'all') {
            $query->where('folder', $request->string('folder'));
        }

        if ($request->filled('q')) {
            $term = trim((string) $request->input('q'));
            $query->where(function ($sub) use ($term): void {
                $sub->where('title', 'like', "%{$term}%")
                    ->orWhere('file_path', 'like', "%{$term}%");
            });
        }

        $items = $query->limit(120)->get()->map(fn (MediaItem $item): array => [
            'id' => $item->id,
            'title' => $item->title,
            'file_path' => $item->file_path,
            'url' => $item->url,
            'folder' => $item->folder,
            'size' => $item->formatted_size,
        ]);

        return response()->json(['items' => $items]);
    }

    /**
     * Handle AJAX single or multi-image upload with real progress support.
     */
    public function upload(Request $request): JsonResponse|RedirectResponse
    {
        $validated = $request->validate([
            'files' => ['required', 'array', 'min:1'],
            'files.*' => ['required', 'file', 'mimes:jpg,jpeg,png,webp,gif,svg', 'max:10240'],
            'folder' => ['nullable', 'in:products,categories,banners,reels,settings,gallery'],
        ]);

        $folder = $validated['folder'] ?? 'gallery';
        $uploaded = [];

        foreach ($request->file('files', []) as $file) {
            $originalName = pathinfo($file->getClientOriginalName(), PATHINFO_FILENAME);
            $mime = $file->getClientMimeType();
            $size = $file->getSize();
            $relativePath = $this->mediaService->upload($file, $folder);

            $item = MediaItem::query()->firstOrCreate(
                ['file_path' => $relativePath],
                [
                    'title' => $originalName ?: basename($relativePath),
                    'folder' => $folder,
                    'mime_type' => $mime,
                    'file_size' => (int) $size,
                    'uploaded_by' => Auth::id(),
                ]
            );

            $uploaded[] = [
                'id' => $item->id,
                'title' => $item->title,
                'file_path' => $item->file_path,
                'url' => $item->url,
                'folder' => $item->folder,
                'size' => $item->formatted_size,
            ];
        }

        if ($request->expectsJson() || $request->ajax()) {
            return response()->json([
                'message' => count($uploaded).' image(s) uploaded to gallery.',
                'items' => $uploaded,
            ]);
        }

        return back()->with('success', count($uploaded).' image(s) uploaded to Media Gallery.');
    }

    /**
     * Delete a media item and its file if not a protected seed/placeholder asset.
     */
    public function destroy(MediaItem $medium): RedirectResponse|JsonResponse
    {
        $this->mediaService->deleteIfCustom($medium->file_path);
        $medium->delete();

        if (request()->expectsJson()) {
            return response()->json(['deleted' => true]);
        }

        return back()->with('success', 'Image removed from Media Gallery.');
    }

    /**
     * Ensure any files on disk in public/uploads/ are indexed in media_items.
     */
    private function syncUploadsDirectory(): void
    {
        $uploadsRoot = public_path('uploads');
        if (! File::isDirectory($uploadsRoot)) {
            return;
        }

        $existingPaths = MediaItem::query()->pluck('file_path')->flip()->all();

        foreach (File::allFiles($uploadsRoot) as $file) {
            $ext = strtolower($file->getExtension());
            if (! in_array($ext, ['jpg', 'jpeg', 'png', 'webp', 'gif', 'svg'], true)) {
                continue;
            }

            $relative = 'uploads/'.str_replace('\\', '/', $file->getRelativePathname());
            if (isset($existingPaths[$relative])) {
                continue;
            }

            $parts = explode('/', $file->getRelativePathname());
            $folder = count($parts) > 1 ? $parts[0] : 'general';
            if ($folder === 'placeholders') {
                continue;
            }

            MediaItem::query()->create([
                'title' => pathinfo($file->getFilename(), PATHINFO_FILENAME),
                'file_path' => $relative,
                'folder' => $folder,
                'mime_type' => $ext === 'svg' ? 'image/svg+xml' : 'image/'.($ext === 'jpg' ? 'jpeg' : $ext),
                'file_size' => $file->getSize(),
            ]);
        }
    }
}
