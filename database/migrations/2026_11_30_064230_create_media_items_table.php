<?php

use App\Models\MediaItem;
use App\Models\Product;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('media_items', function (Blueprint $table): void {
            $table->id();
            $table->string('title', 200);
            $table->string('file_path', 255)->unique();
            $table->string('folder', 50)->default('general')->index();
            $table->string('mime_type', 100)->nullable();
            $table->unsignedBigInteger('file_size')->default(0);
            $table->foreignId('uploaded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        // Index existing uploaded assets into media_items library
        $uploadsRoot = public_path('uploads');
        if (File::isDirectory($uploadsRoot)) {
            foreach (File::allFiles($uploadsRoot) as $file) {
                $ext = strtolower($file->getExtension());
                if (! in_array($ext, ['jpg', 'jpeg', 'png', 'webp', 'gif', 'svg'], true)) {
                    continue;
                }

                $relative = 'uploads/'.str_replace('\\', '/', $file->getRelativePathname());
                $parts = explode('/', $file->getRelativePathname());
                $folder = count($parts) > 1 ? $parts[0] : 'general';
                if ($folder === 'placeholders') {
                    continue;
                }

                MediaItem::query()->firstOrCreate(
                    ['file_path' => $relative],
                    [
                        'title' => pathinfo($file->getFilename(), PATHINFO_FILENAME),
                        'folder' => $folder,
                        'mime_type' => $ext === 'svg' ? 'image/svg+xml' : 'image/'.($ext === 'jpg' ? 'jpeg' : $ext),
                        'file_size' => $file->getSize(),
                    ]
                );
            }
        }

        // Populate gallery arrays on key featured products using uploaded Shivam's images
        Product::query()->where('sku', 'SHV-NB-101')->update([
            'gallery' => json_encode([
                'uploads/banners/hero-nb30.jpg',
                'uploads/products/prod-sh-nb25.jpg',
            ]),
        ]);

        Product::query()->where('sku', 'SHV-NB-102')->update([
            'gallery' => json_encode([
                'uploads/products/prod-sh-nb30.jpg',
                'uploads/banners/hero-nb30.jpg',
            ]),
        ]);

        Product::query()->where('sku', 'SHV-TWS-001')->update([
            'gallery' => json_encode([
                'uploads/products/prod-tws-pro.svg',
                'uploads/products/prod-tws-air.svg',
            ]),
        ]);
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('media_items');
    }
};
