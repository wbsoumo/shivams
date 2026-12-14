<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Product;
use App\Models\SiteSetting;
use Illuminate\Http\Response;

class SeoController extends Controller
{
    /**
     * Serve dynamic XML sitemap covering pages, active categories, and active products.
     */
    public function sitemap(): Response
    {
        $categories = Category::query()->active()->get(['id', 'name', 'slug', 'image', 'updated_at']);
        $products = Product::query()->active()->orderBy('sort_order')->orderBy('id')->get(['id', 'name', 'slug', 'image', 'updated_at']);

        $now = now()->toAtomString();

        $urls = [
            [
                'loc' => route('home'),
                'lastmod' => $now,
                'changefreq' => 'daily',
                'priority' => '1.0',
            ],
            [
                'loc' => route('products.index'),
                'lastmod' => $now,
                'changefreq' => 'daily',
                'priority' => '0.9',
            ],
            [
                'loc' => route('order.categories'),
                'lastmod' => $now,
                'changefreq' => 'weekly',
                'priority' => '0.8',
            ],
            [
                'loc' => route('explore.categories'),
                'lastmod' => $now,
                'changefreq' => 'weekly',
                'priority' => '0.8',
            ],
            [
                'loc' => route('about'),
                'lastmod' => $now,
                'changefreq' => 'monthly',
                'priority' => '0.6',
            ],
        ];

        foreach ($categories as $category) {
            $entry = [
                'loc' => route('categories.show', $category->slug),
                'lastmod' => ($category->updated_at ?? now())->toAtomString(),
                'changefreq' => 'weekly',
                'priority' => '0.8',
            ];
            if (! empty($category->image)) {
                $entry['image'] = $category->image_url;
                $entry['image_title'] = $category->name;
            }
            $urls[] = $entry;
        }

        foreach ($products as $product) {
            $entry = [
                'loc' => route('products.show', $product->slug),
                'lastmod' => ($product->updated_at ?? now())->toAtomString(),
                'changefreq' => 'weekly',
                'priority' => '0.7',
            ];
            if (! empty($product->image)) {
                $entry['image'] = $product->image_url;
                $entry['image_title'] = $product->name;
            }
            $urls[] = $entry;
        }

        $xmlLines = [
            '<?xml version="1.0" encoding="UTF-8"?>',
            '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9" xmlns:image="http://www.google.com/schemas/sitemap-image/1.1">',
        ];

        foreach ($urls as $item) {
            $xmlLines[] = '  <url>';
            $xmlLines[] = '    <loc>'.$this->xmlEscape($item['loc']).'</loc>';
            $xmlLines[] = '    <lastmod>'.$this->xmlEscape($item['lastmod']).'</lastmod>';
            $xmlLines[] = '    <changefreq>'.$this->xmlEscape($item['changefreq']).'</changefreq>';
            $xmlLines[] = '    <priority>'.$this->xmlEscape($item['priority']).'</priority>';
            if (! empty($item['image'])) {
                $xmlLines[] = '    <image:image>';
                $xmlLines[] = '      <image:loc>'.$this->xmlEscape($item['image']).'</image:loc>';
                $xmlLines[] = '      <image:title>'.$this->xmlEscape($item['image_title'] ?? '').'</image:title>';
                $xmlLines[] = '    </image:image>';
            }
            $xmlLines[] = '  </url>';
        }

        $xmlLines[] = '</urlset>';

        return response(implode("\n", $xmlLines), 200)
            ->header('Content-Type', 'application/xml; charset=utf-8');
    }

    /**
     * Serve dynamic robots.txt based on Admin SEO settings.
     */
    public function robots(): Response
    {
        $settings = SiteSetting::getAllCached();

        if (($settings['seo_robots_index'] ?? 'index') === 'noindex') {
            $content = "User-agent: *\nDisallow: /\n";

            return response($content, 200)
                ->header('Content-Type', 'text/plain; charset=utf-8');
        }

        $custom = trim((string) ($settings['seo_robots_txt'] ?? ''));
        if ($custom !== '') {
            $content = str_replace("\r\n", "\n", $custom)."\n";
        } else {
            $content = implode("\n", [
                'User-agent: *',
                'Disallow: /admin',
                'Disallow: /cart',
                'Disallow: /checkout',
                'Disallow: /account',
                'Disallow: /login',
                'Disallow: /register',
                'Disallow: /api/',
                'Sitemap: '.url('/sitemap.xml'),
                '',
            ]);
        }

        return response($content, 200)
            ->header('Content-Type', 'text/plain; charset=utf-8');
    }

    private function xmlEscape(string $value): string
    {
        return htmlspecialchars($value, ENT_XML1 | ENT_QUOTES, 'UTF-8');
    }
}
