<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Product;
use App\Models\Reel;
use App\Services\MediaUploadService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ReelController extends Controller
{
    public function __construct(public MediaUploadService $mediaService) {}

    public function index(): View
    {
        $reels = Reel::query()->with('product')->orderBy('sort_order')->orderByDesc('id')->get();

        return view('admin.reels.index', ['reels' => $reels]);
    }

    public function create(): View
    {
        return view('admin.reels.form', [
            'reel' => new Reel(['video_type' => 'instagram', 'is_active' => true, 'sort_order' => (int) Reel::query()->max('sort_order') + 1]),
            'products' => Product::query()->orderBy('name')->get(['id', 'name', 'sku']),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'title' => ['required', 'string', 'max:160'],
            'caption' => ['nullable', 'string', 'max:255'],
            'video_type' => ['required', 'in:upload,instagram,youtube,mp4_url'],
            'video_url' => ['nullable', 'url', 'max:500'],
            'video_file' => ['nullable', 'file', 'mimes:mp4,webm,mov', 'max:51200'],
            'thumbnail' => ['nullable', 'image', 'max:5120'],
            'selected_thumbnail' => ['nullable', 'string', 'max:255'],
            'product_id' => ['nullable', 'exists:products,id'],
            'sort_order' => ['required', 'integer', 'min:0'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        $videoFile = $request->hasFile('video_file')
            ? $this->mediaService->upload($request->file('video_file'), 'reels')
            : null;

        $thumbnail = $request->hasFile('thumbnail')
            ? $this->mediaService->upload($request->file('thumbnail'), 'reels')
            : (! empty($validated['selected_thumbnail']) ? ltrim($validated['selected_thumbnail'], '/') : null);

        Reel::query()->create([
            'title' => $validated['title'],
            'caption' => $validated['caption'] ?? null,
            'video_type' => $validated['video_type'],
            'video_url' => $validated['video_url'] ?? null,
            'video_file' => $videoFile,
            'thumbnail' => $thumbnail,
            'product_id' => $validated['product_id'] ?? null,
            'sort_order' => $validated['sort_order'],
            'is_active' => $request->boolean('is_active'),
        ]);

        return redirect()->route('admin.reels.index')->with('success', 'Reel added successfully.');
    }

    public function edit(Reel $reel): View
    {
        return view('admin.reels.form', [
            'reel' => $reel,
            'products' => Product::query()->orderBy('name')->get(['id', 'name', 'sku']),
        ]);
    }

    public function update(Request $request, Reel $reel): RedirectResponse
    {
        $validated = $request->validate([
            'title' => ['required', 'string', 'max:160'],
            'caption' => ['nullable', 'string', 'max:255'],
            'video_type' => ['required', 'in:upload,instagram,youtube,mp4_url'],
            'video_url' => ['nullable', 'url', 'max:500'],
            'video_file' => ['nullable', 'file', 'mimes:mp4,webm,mov', 'max:51200'],
            'thumbnail' => ['nullable', 'image', 'max:5120'],
            'selected_thumbnail' => ['nullable', 'string', 'max:255'],
            'product_id' => ['nullable', 'exists:products,id'],
            'sort_order' => ['required', 'integer', 'min:0'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        $videoFile = $reel->video_file;
        if ($request->hasFile('video_file')) {
            $videoFile = $this->mediaService->upload($request->file('video_file'), 'reels', $reel->video_file);
        }

        $thumbnail = $reel->thumbnail;
        if ($request->hasFile('thumbnail')) {
            $thumbnail = $this->mediaService->upload($request->file('thumbnail'), 'reels');
        } elseif (! empty($validated['selected_thumbnail'])) {
            $thumbnail = ltrim($validated['selected_thumbnail'], '/');
        }

        $reel->update([
            'title' => $validated['title'],
            'caption' => $validated['caption'] ?? null,
            'video_type' => $validated['video_type'],
            'video_url' => $validated['video_url'] ?? null,
            'video_file' => $videoFile,
            'thumbnail' => $thumbnail,
            'product_id' => $validated['product_id'] ?? null,
            'sort_order' => $validated['sort_order'],
            'is_active' => $request->boolean('is_active'),
        ]);

        return redirect()->route('admin.reels.index')->with('success', 'Reel updated successfully.');
    }

    public function destroy(Reel $reel): RedirectResponse
    {
        $this->mediaService->deleteIfCustom($reel->video_file);
        $this->mediaService->deleteIfCustom($reel->thumbnail);
        $reel->delete();

        return redirect()->route('admin.reels.index')->with('success', 'Reel deleted.');
    }
}
