<?php

namespace Database\Seeders;

use App\Models\Banner;
use App\Models\Category;
use App\Models\HomepageSection;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\PriceGroup;
use App\Models\Product;
use App\Models\Reel;
use App\Models\SiteSetting;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        // 1. Users (Admin + Approved Retailer + Pending Price Access Wholesaler)
        User::query()->updateOrCreate(
            ['email' => 'admin@shivams.in'],
            [
                'name' => 'Shivam Admin',
                'mobile' => '7070521111',
                'password' => Hash::make('Admin@1234'),
                'role' => 'admin',
                'shop_name' => "Shivam's Head Office",
                'business_type' => 'wholesaler',
                'city' => 'Gaya',
                'state' => 'Bihar',
                'pincode' => '823001',
                'is_active' => true,
                'price_access' => true,
                'stock_access' => true,
            ]
        );

        $approvedRetailer = User::query()->updateOrCreate(
            ['email' => 'retailer@shivams.in'],
            [
                'name' => 'Rajesh Sharma',
                'mobile' => '9811111111',
                'password' => Hash::make('Password@123'),
                'role' => 'customer',
                'shop_name' => 'Shree Ganesh Mobile World',
                'business_type' => 'retailer',
                'gst_number' => '27AABCS1429B1Z5',
                'address' => 'Shop 22, Star Mobile Market, Station Road',
                'city' => 'Pune',
                'state' => 'Maharashtra',
                'pincode' => '411001',
                'is_active' => true,
                'price_access' => true,
                'stock_access' => true,
            ]
        );

        User::query()->updateOrCreate(
            ['email' => 'dealer@shivams.in'],
            [
                'name' => 'Vikram Patel',
                'mobile' => '9822222222',
                'password' => Hash::make('Password@123'),
                'role' => 'customer',
                'shop_name' => 'Metro Telecom Hub',
                'business_type' => 'wholesaler',
                'address' => '45 Relief Road, Near City Arcade',
                'city' => 'Ahmedabad',
                'state' => 'Gujarat',
                'pincode' => '380001',
                'is_active' => true,
                'price_access' => false,
                'price_access_requested_at' => now()->subHours(3),
                'price_access_note' => 'Wholesaler looking for bulk chargers and Type-C cables pricing.',
            ]
        );

        // 2. Site Settings
        $settings = [
            ['site_name', "Shivam's", 'branding'],
            ['site_tagline', 'Mobile Accessories • High-Quality • Reliable • Affordable', 'branding'],
            ['site_logo', 'uploads/settings/shivams-logo.jpg', 'branding'],
            ['contact_phone', '+91 70705 21111, +91 89870 17699', 'contact'],
            ['contact_email', 'shivamsglobe@gmail.com', 'contact'],
            ['contact_address', 'A.N Road Dukh Harni Mandir Gaya 823001', 'contact'],
            ['business_hours', '10:00 AM To 9:00 PM', 'contact'],
            ['gst_info', 'GSTIN: 10ABCCS5349C1ZT • Pan India Wholesale Supply', 'contact'],
            ['whatsapp_number', '918987017699', 'social'],
            ['whatsapp_prefill', "Hello Shivam's Team, I would like to inquire about wholesale/retail mobile accessories & price access.", 'social'],
            ['whatsapp_channel_url', 'https://whatsapp.com/channel/0029Vb1Of2q60eBmKXdVMR0x', 'social'],
            ['instagram_url', 'https://www.instagram.com/shivams_mobile_india?hvrq=MXJhZGlzOHZsa2p5cA==', 'social'],
            ['show_floating_social', '1', 'social'],
            ['price_visibility_mode', 'category_toggle', 'pricing'],
            ['stock_visibility_mode', 'approved_only', 'pricing'],
            ['system_price_tier_mode', 'per_customer', 'pricing'],
            ['default_price_tier', 'both', 'pricing'],
            ['moq_required', '1', 'pricing'],
            ['allow_orders_without_price_access', '1', 'pricing'],
            ['gst_enabled', '1', 'pricing'],
            ['default_gst_percent', '0', 'pricing'],
            ['currency_symbol', '₹', 'pricing'],
            ['category_scroll_speed', '22', 'branding'],
            ['footer_about', "Shivam's is a trusted Indian mobile accessories brand delivering high-performance chargers, braided cables, TWS earbuds, powerbanks, and retail bulk solutions nationwide.", 'branding'],
        ];

        foreach ($settings as [$key, $value, $group]) {
            SiteSetting::setValue($key, $value, $group);
        }

        // 2b. Independent Price Control Collections
        $allAccessoriesGroup = PriceGroup::query()->updateOrCreate(
            ['slug' => 'shivams-all-accessories'],
            [
                'code' => '01',
                'name' => 'SHIVAMS ALL ACCESSORIES',
                'description' => 'Complete range of Chargers, Earphones, Neckbands, Cables, Powerbanks & Mobile Accessories.',
                'image' => 'uploads/banners/hero-nb30-wide.jpg',
                'price_visible' => false,
                'sort_order' => 1,
                'is_active' => true,
            ]
        );

        $runningSchemesGroup = PriceGroup::query()->updateOrCreate(
            ['slug' => 'shivams-running-schemes'],
            [
                'code' => '02',
                'name' => 'SHIVAMS RUNNING SCHEMES',
                'description' => 'Special dealer schemes, new launches, and high-margin bulk combo offers.',
                'image' => 'uploads/banners/hero-eb30.jpg',
                'price_visible' => false,
                'sort_order' => 2,
                'is_active' => true,
            ]
        );

        $batteryGroup = PriceGroup::query()->updateOrCreate(
            ['slug' => 'shivams-battery'],
            [
                'code' => '03',
                'name' => 'SHIVAMS BATTERY',
                'description' => 'High-capacity mobile replacement batteries with dual IC protection.',
                'image' => 'uploads/categories/real-batteries.png',
                'price_visible' => false,
                'sort_order' => 3,
                'is_active' => true,
            ]
        );

        // 3. Categories (9 categories with realistic transparent PNG images)
        $categoriesData = [
            ['Earbuds / TWS', 'earbuds-tws', 'uploads/categories/real-earbuds.png', 'fa-headphones', 1],
            ['Neckbands', 'neckbands', 'uploads/categories/real-neckbands.png', 'fa-music', 2],
            ['Chargers', 'chargers', 'uploads/categories/real-chargers.png', 'fa-bolt', 3],
            ['Cables', 'cables', 'uploads/categories/real-cables.png', 'fa-plug', 4],
            ['Powerbanks', 'powerbanks', 'uploads/categories/real-powerbanks.png', 'fa-battery-full', 5],
            ['Batteries', 'batteries', 'uploads/categories/real-batteries.png', 'fa-battery-three-quarters', 6],
            ['Memory Cards', 'memory-cards', 'uploads/categories/real-memory-cards.png', 'fa-sd-card', 7],
            ['Mobile Stands', 'mobile-stands', 'uploads/categories/real-mobile-stands.png', 'fa-mobile-alt', 8],
            ['Car Accessories', 'car-accessories', 'uploads/categories/real-car-accessories.png', 'fa-car', 9],
        ];

        $categoriesBySlug = [];
        foreach ($categoriesData as [$name, $slug, $image, $icon, $order]) {
            $groupId = $slug === 'batteries' ? $batteryGroup->id : $allAccessoriesGroup->id;
            $categoriesBySlug[$slug] = Category::query()->updateOrCreate(
                ['slug' => $slug],
                [
                    'name' => $name,
                    'price_group_id' => $groupId,
                    'description' => "Explore Shivam's premium $name collection for retailers and wholesalers.",
                    'image' => $image,
                    'icon_class' => $icon,
                    'sort_order' => $order,
                    'is_active' => true,
                ]
            );
        }

        // 4. Products (15 realistic mobile accessories)
        $productsData = [
            [
                'category' => 'earbuds-tws',
                'sku' => 'SHV-TWS-001',
                'name' => "Shivam's SH-EB30 Tune TWS Earbuds",
                'slug' => 'shivams-airpro-anc-earbuds-tws',
                'short' => '220 Hour standby, 24 Hours playback, clear voice calls & ergonomic fit.',
                'price' => 699.00,
                'mrp' => 1999.00,
                'stock' => 180,
                'min_qty' => 2,
                'image' => 'uploads/products/prod-sh-eb30.jpg',
                'new' => true,
                'featured' => true,
            ],
            [
                'category' => 'earbuds-tws',
                'sku' => 'SHV-TWS-002',
                'name' => "Shivam's Sonic AirPods Lite TWS",
                'slug' => 'shivams-sonic-airpods-lite-tws',
                'short' => 'Bluetooth 5.3 instant pairing, punchy bass drivers, compact pocket case.',
                'price' => 449.00,
                'mrp' => 1299.00,
                'stock' => 240,
                'min_qty' => 5,
                'image' => 'uploads/products/prod-tws-air.svg',
                'new' => false,
                'featured' => true,
            ],
            [
                'category' => 'neckbands',
                'sku' => 'SHV-NB-101',
                'name' => "Shivam's SH-NB30 Dolby Wireless Neckband",
                'slug' => 'shivams-bassband-x1-wireless-neckband',
                'short' => '250 Hour standby, Dolby sound experience, magnetic earbuds, lightweight comfort.',
                'price' => 349.00,
                'mrp' => 999.00,
                'stock' => 320,
                'min_qty' => 5,
                'image' => 'uploads/products/prod-sh-nb30.jpg',
                'new' => true,
                'featured' => true,
            ],
            [
                'category' => 'neckbands',
                'sku' => 'SHV-NB-102',
                'name' => "Shivam's SH-NB25 Touch Fingerprint Neckband",
                'slug' => 'shivams-prosport-dual-pairing-neckband',
                'short' => '250 Hour standby, Voice Changer, Vibration alert, Fingerprint touch control.',
                'price' => 419.00,
                'mrp' => 1199.00,
                'stock' => 150,
                'min_qty' => 5,
                'image' => 'uploads/products/prod-sh-nb25.jpg',
                'new' => false,
                'featured' => true,
            ],
            [
                'category' => 'chargers',
                'sku' => 'SHV-CHG-045',
                'name' => "Shivam's 45W GaN Super Fast PD Charger",
                'slug' => 'shivams-45w-gan-super-fast-pd-charger',
                'short' => 'PPS + PD 3.0 fast charging with Type-C cable included, BIS certified.',
                'price' => 499.00,
                'mrp' => 1499.00,
                'stock' => 400,
                'min_qty' => 5,
                'image' => 'uploads/products/prod-charger-45w.svg',
                'new' => true,
                'featured' => true,
            ],
            [
                'category' => 'chargers',
                'sku' => 'SHV-CHG-020',
                'name' => "Shivam's 20W QC 3.0 Compact Wall Adapter",
                'slug' => 'shivams-20w-qc-30-compact-wall-adapter',
                'short' => 'Dual output USB-A + Type-C PD with smart IC surge protection.',
                'price' => 215.00,
                'mrp' => 699.00,
                'stock' => 550,
                'min_qty' => 10,
                'image' => 'uploads/products/prod-charger-20w.svg',
                'new' => false,
                'featured' => true,
            ],
            [
                'category' => 'cables',
                'sku' => 'SHV-CBL-065',
                'name' => "Shivam's 65W Braided Type-C to Type-C Cable",
                'slug' => 'shivams-65w-braided-type-c-cable',
                'short' => '1.2m tangle-free nylon braided cord, 10,000+ bend tested, 480Mbps sync.',
                'price' => 89.00,
                'mrp' => 349.00,
                'stock' => 900,
                'min_qty' => 10,
                'image' => 'uploads/products/prod-cable-typec.svg',
                'new' => true,
                'featured' => true,
            ],
            [
                'category' => 'cables',
                'sku' => 'SHV-CBL-3IN1',
                'name' => "Shivam's 3-in-1 Heavy Duty Fast Charging Cable",
                'slug' => 'shivams-3-in-1-heavy-duty-cable',
                'short' => 'Micro USB + Type-C + Lightning connectors in one durable 1.2m cable.',
                'price' => 115.00,
                'mrp' => 399.00,
                'stock' => 620,
                'min_qty' => 10,
                'image' => 'uploads/products/prod-cable-3in1.svg',
                'new' => false,
                'featured' => false,
            ],
            [
                'category' => 'powerbanks',
                'sku' => 'SHV-PB-10K',
                'name' => "Shivam's 10000mAh 22.5W Slim PD Powerbank",
                'slug' => 'shivams-10000mah-22-5w-slim-pd-powerbank',
                'short' => 'Lithium polymer cell, dual USB + Type-C bidirectional fast charging.',
                'price' => 649.00,
                'mrp' => 1799.00,
                'stock' => 210,
                'min_qty' => 2,
                'image' => 'uploads/products/prod-pb-10k.svg',
                'new' => true,
                'featured' => true,
            ],
            [
                'category' => 'powerbanks',
                'sku' => 'SHV-PB-20K',
                'name' => "Shivam's 20000mAh Mega Powerbank LED Display",
                'slug' => 'shivams-20000mah-mega-powerbank-led',
                'short' => 'Digital battery percentage display, 3-device simultaneous fast charge.',
                'price' => 989.00,
                'mrp' => 2499.00,
                'stock' => 130,
                'min_qty' => 2,
                'image' => 'uploads/products/prod-pb-20k.svg',
                'new' => false,
                'featured' => false,
            ],
            [
                'category' => 'batteries',
                'sku' => 'SHV-BAT-500',
                'name' => "Shivam's High-Capacity Mobile Replacement Battery",
                'slug' => 'shivams-high-capacity-mobile-battery',
                'short' => 'True-rated lithium-ion battery with dual IC overcharge protection.',
                'price' => 240.00,
                'mrp' => 599.00,
                'stock' => 340,
                'min_qty' => 5,
                'image' => 'uploads/products/prod-battery-uni.svg',
                'new' => false,
                'featured' => false,
            ],
            [
                'category' => 'batteries',
                'sku' => 'SHV-BAT-600',
                'name' => "Shivam's Ultra-Power 4500mAh Smartphone Battery",
                'slug' => 'shivams-ultra-power-4500mah-battery',
                'short' => 'Zero-cycle A+ Li-Polymer cell for long backup and fast charging.',
                'price' => 295.00,
                'mrp' => 699.00,
                'stock' => 280,
                'min_qty' => 5,
                'image' => 'uploads/products/prod-battery-uni.svg',
                'new' => true,
                'featured' => false,
            ],
            [
                'category' => 'memory-cards',
                'sku' => 'SHV-SD-128',
                'name' => "Shivam's 128GB Class 10 UHS-I microSD Card",
                'slug' => 'shivams-128gb-class10-microsd-card',
                'short' => 'Up to 100MB/s read speed, waterproof & shockproof for phones & cameras.',
                'price' => 480.00,
                'mrp' => 1199.00,
                'stock' => 260,
                'min_qty' => 5,
                'image' => 'uploads/products/prod-sd-128.svg',
                'new' => false,
                'featured' => true,
            ],
            [
                'category' => 'mobile-stands',
                'sku' => 'SHV-STD-360',
                'name' => "Shivam's 360° Rotating Metal Desk Mobile Stand",
                'slug' => 'shivams-360-metal-desk-mobile-stand',
                'short' => 'Foldable carbon-steel base with anti-slip silicone grip for phones & tablets.',
                'price' => 145.00,
                'mrp' => 499.00,
                'stock' => 420,
                'min_qty' => 5,
                'image' => 'uploads/products/prod-stand-alu.svg',
                'new' => true,
                'featured' => false,
            ],
            [
                'category' => 'car-accessories',
                'sku' => 'SHV-CAR-MNT',
                'name' => "Shivam's Gravity Lock Dashboard Car Phone Mount",
                'slug' => 'shivams-gravity-lock-car-phone-mount',
                'short' => 'Strong suction cup + AC vent clip with 360-degree ball joint rotation.',
                'price' => 179.00,
                'mrp' => 549.00,
                'stock' => 290,
                'min_qty' => 5,
                'image' => 'uploads/products/prod-car-mount-v2.svg',
                'new' => false,
                'featured' => false,
            ],
            [
                'category' => 'car-accessories',
                'sku' => 'SHV-CAR-48W',
                'name' => "Shivam's 48W Metal Dual-Port PD Car Charger",
                'slug' => 'shivams-48w-metal-dual-port-car-charger',
                'short' => 'Aluminum alloy body, 30W Type-C PD + 18W QC 3.0 fast car charging.',
                'price' => 225.00,
                'mrp' => 649.00,
                'stock' => 310,
                'min_qty' => 5,
                'image' => 'uploads/products/prod-car-charger.svg',
                'new' => false,
                'featured' => true,
            ],
        ];

        $seededProducts = [];
        $schemeSkus = ['SHV-CBL-3IN1', 'SHV-PB-20K', 'SHV-CAR-MNT'];
        foreach ($productsData as $item) {
            $category = $categoriesBySlug[$item['category']];
            $priceGroupId = in_array($item['sku'], $schemeSkus, true)
                ? $runningSchemesGroup->id
                : $category->price_group_id;

            $seededProducts[] = Product::query()->updateOrCreate(
                ['sku' => $item['sku']],
                [
                    'category_id' => $category->id,
                    'price_group_id' => $priceGroupId,
                    'name' => $item['name'],
                    'slug' => $item['slug'],
                    'short_description' => $item['short'],
                    'description' => $item['short']." Designed for Indian retail counters and wholesale distribution with Shivam's quality assurance and easy replacement support.",
                    'price' => $item['price'],
                    'mrp' => $item['mrp'],
                    'stock' => $item['stock'],
                    'min_order_qty' => $item['min_qty'],
                    'unit' => 'Piece',
                    'image' => $item['image'],
                    'specifications' => [
                        'Brand' => "Shivam's",
                        'Warranty' => '6 Months Replacement',
                        'Packaging' => 'Retail Box Packed',
                        'Origin' => 'India Tested & Packed',
                    ],
                    'is_new_launch' => $item['new'],
                    'is_featured' => $item['featured'],
                    'is_active' => true,
                ]
            );
        }

        // 5. Hero Banners
        Banner::query()->updateOrCreate(
            ['title' => 'Dolby Sound Experience — 250H Standby'],
            [
                'eyebrow' => 'SH-NB30 WIRELESS NECKBAND',
                'subtitle' => 'Stable Wireless Connection • Lightweight • Magnetic Buds',
                'cta_text' => 'Explore Products',
                'cta_link' => '/products',
                'image' => 'uploads/banners/hero-nb30-wide.jpg',
                'highlights' => [
                    ['icon' => 'fa-shield-alt', 'label' => 'Trusted Brand'],
                    ['icon' => 'fa-award', 'label' => 'Wide Range'],
                    ['icon' => 'fa-handshake', 'label' => 'Best Support'],
                    ['icon' => 'fa-truck', 'label' => 'Pan India Supply'],
                ],
                'sort_order' => 1,
                'is_active' => true,
            ]
        );

        Banner::query()->updateOrCreate(
            ['title' => '24 Hours Playback & Crystal Clear Calls'],
            [
                'eyebrow' => 'SH-EB30 TUNE TWS • SINCE 2002',
                'subtitle' => '220 Hour Standby • High-Margin Retailer & Wholesaler Supply',
                'cta_text' => 'Order Bulk Now',
                'cta_link' => '/products?new_launches=1',
                'image' => 'uploads/banners/hero-eb30-wide.jpg',
                'highlights' => [
                    ['icon' => 'fa-boxes', 'label' => 'Ready Stock'],
                    ['icon' => 'fa-tags', 'label' => 'Dealer Pricing'],
                    ['icon' => 'fa-sync-alt', 'label' => 'Easy Replace'],
                    ['icon' => 'fa-headset', 'label' => 'Dedicated Team'],
                ],
                'sort_order' => 2,
                'is_active' => true,
            ]
        );

        // 6. Homepage Sections (manageable visibility & ordering from Admin)
        $sections = [
            [
                'section_key' => 'order_cta',
                'title' => 'Order Now CTA',
                'subtitle' => 'Half-width Order Now bar at top of storefront',
                'sort_order' => 1,
                'is_active' => true,
                'content' => [
                    'button_text' => 'ORDER NOW',
                    'button_link' => '/order-now',
                ],
            ],
            [
                'section_key' => 'hero_banner',
                'title' => 'Hero Banner Carousel',
                'subtitle' => 'Sliding banner carousel at the top of the storefront',
                'sort_order' => 2,
                'is_active' => true,
                'content' => [],
            ],
            [
                'section_key' => 'retailer_banner',
                'title' => 'Retailer or Wholesaler Banner',
                'subtitle' => 'Are You a Retailer or Wholesaler?',
                'sort_order' => 3,
                'is_active' => true,
                'content' => [
                    'prefix_text' => 'Are You a',
                    'highlight_one' => 'Retailer',
                    'middle_text' => 'or',
                    'highlight_two' => 'Wholesaler?',
                    'description' => 'Get Best Prices, Bulk Deals & Dedicated Business Support.',
                    'button_text' => 'Contact Us',
                    'button_link' => '#wholesale-inquiry',
                    'image' => 'uploads/categories/Shivam’s Red-and-White Shopfront.png',
                ],
            ],
            [
                'section_key' => 'categories',
                'title' => 'Shop by Category',
                'subtitle' => 'Browse mobile accessories by category',
                'sort_order' => 4,
                'is_active' => true,
                'content' => [
                    'show_all_card' => true,
                    'all_card_label' => 'All Products',
                ],
            ],
            [
                'section_key' => 'featured_products',
                'title' => 'Products',
                'subtitle' => 'Fast-moving mobile accessories ready for instant ordering',
                'sort_order' => 5,
                'is_active' => true,
                'content' => [
                    'limit' => 12,
                ],
            ],
            [
                'section_key' => 'new_launches',
                'title' => 'New Launches',
                'subtitle' => 'Explore Our Latest & Most Innovative Products.',
                'sort_order' => 6,
                'is_active' => true,
                'content' => [
                    'highlight_word' => 'New',
                    'rest_title' => 'Launches',
                    'description' => 'Explore Our Latest & Most Innovative Products.',
                    'button_text' => 'View All New Launches',
                    'button_link' => '/products?new_launches=1',
                    'image' => 'uploads/banners/hero-eb30.jpg',
                ],
            ],
            [
                'section_key' => 'reels',
                'title' => 'Product Reels & Shorts',
                'subtitle' => 'Watch quick demos, speed tests & unboxing highlights',
                'sort_order' => 7,
                'is_active' => true,
                'content' => [],
            ],
            [
                'section_key' => 'benefits',
                'title' => 'Benefits & Service Highlights',
                'subtitle' => 'Why thousands of dealers trust Shivam’s',
                'sort_order' => 8,
                'is_active' => true,
                'content' => [
                    'items' => [
                        ['icon' => 'fa-shipping-fast', 'title' => 'Pan India Delivery'],
                        ['icon' => 'fa-shield-alt', 'title' => 'Genuine Products'],
                        ['icon' => 'fa-sync-alt', 'title' => 'Easy Replacement'],
                        ['icon' => 'fa-headset', 'title' => 'After-Sales Support'],
                    ],
                ],
            ],
        ];

        foreach ($sections as $section) {
            HomepageSection::query()->updateOrCreate(
                ['section_key' => $section['section_key']],
                $section
            );
        }

        // 7. Reels Section (KDM-style 5/2 looping MP4 carousel)
        $igReelLink = 'https://www.instagram.com/shivams_mobile_india?hvrq=MXJhZGlzOHZsa2p5cA==';
        $reelsData = [
            [
                'title' => 'SH-NB30 Dolby Wireless Neckband',
                'caption' => '250H Standby • Dolby Audio Experience',
                'video_type' => 'upload',
                'video_file' => 'uploads/reels/demo-reel-1.mp4',
                'video_url' => $igReelLink,
                'thumbnail' => 'uploads/products/prod-sh-nb30.jpg',
                'product_id' => $seededProducts[2]->id ?? null,
                'sort_order' => 1,
                'is_active' => true,
            ],
            [
                'title' => 'SH-EB30 Tune TWS Earbuds',
                'caption' => '24H Playback • Clear Voice Calls',
                'video_type' => 'upload',
                'video_file' => 'uploads/reels/demo-reel-2.mp4',
                'video_url' => $igReelLink,
                'thumbnail' => 'uploads/products/prod-sh-eb30.jpg',
                'product_id' => $seededProducts[0]->id ?? null,
                'sort_order' => 2,
                'is_active' => true,
            ],
            [
                'title' => 'SH-NB25 Touch Fingerprint Neckband',
                'caption' => 'Fingerprint Control • Vibration Alert',
                'video_type' => 'upload',
                'video_file' => 'uploads/reels/demo-reel-3.mp4',
                'video_url' => $igReelLink,
                'thumbnail' => 'uploads/products/prod-sh-nb25.jpg',
                'product_id' => $seededProducts[3]->id ?? null,
                'sort_order' => 3,
                'is_active' => true,
            ],
            [
                'title' => 'Dolby Studio Neckband Showcase',
                'caption' => 'Stable Wireless Connection • Magnetic Buds',
                'video_type' => 'upload',
                'video_file' => 'uploads/reels/demo-reel-4.mp4',
                'video_url' => $igReelLink,
                'thumbnail' => 'uploads/banners/hero-nb30.jpg',
                'product_id' => $seededProducts[2]->id ?? null,
                'sort_order' => 4,
                'is_active' => true,
            ],
            [
                'title' => 'Tune TWS Series Launching Highlights',
                'caption' => '220H Standby • Since 2002',
                'video_type' => 'upload',
                'video_file' => 'uploads/reels/demo-reel-5.mp4',
                'video_url' => $igReelLink,
                'thumbnail' => 'uploads/banners/hero-eb30.jpg',
                'product_id' => $seededProducts[0]->id ?? null,
                'sort_order' => 5,
                'is_active' => true,
            ],
            [
                'title' => "Shivam's Pan India Wholesale Supply",
                'caption' => 'Best Dealer Margins & Fast Dispatch',
                'video_type' => 'upload',
                'video_file' => 'uploads/reels/demo-reel-6.mp4',
                'video_url' => $igReelLink,
                'thumbnail' => 'uploads/settings/shivams-logo.jpg',
                'product_id' => null,
                'sort_order' => 6,
                'is_active' => true,
            ],
        ];

        foreach ($reelsData as $reel) {
            Reel::query()->updateOrCreate(['title' => $reel['title']], $reel);
        }

        // 8. Sample Order for immediate verification
        if (Order::query()->count() === 0 && isset($seededProducts[4], $seededProducts[6])) {
            $order = Order::query()->create([
                'order_number' => 'SHV-'.now()->format('Ymd').'-0001',
                'user_id' => $approvedRetailer->id,
                'customer_name' => $approvedRetailer->name,
                'shop_name' => $approvedRetailer->shop_name,
                'mobile' => $approvedRetailer->mobile,
                'email' => $approvedRetailer->email,
                'address' => $approvedRetailer->address,
                'city' => $approvedRetailer->city,
                'state' => $approvedRetailer->state,
                'pincode' => $approvedRetailer->pincode,
                'order_notes' => 'Please pack in master carton with GST bill.',
                'price_authorized' => true,
                'total_items' => 2,
                'total_quantity' => 30,
                'subtotal' => (10 * 499.00) + (20 * 89.00),
                'total_amount' => (10 * 499.00) + (20 * 89.00),
                'status' => 'Confirmed',
            ]);

            OrderItem::query()->create([
                'order_id' => $order->id,
                'product_id' => $seededProducts[4]->id,
                'category_name' => $seededProducts[4]->category?->name ?? 'Chargers',
                'product_name' => $seededProducts[4]->name,
                'sku' => $seededProducts[4]->sku,
                'unit' => $seededProducts[4]->unit,
                'quantity' => 10,
                'unit_price' => 499.00,
                'line_total' => 4990.00,
                'price_visible' => true,
            ]);

            OrderItem::query()->create([
                'order_id' => $order->id,
                'product_id' => $seededProducts[6]->id,
                'category_name' => $seededProducts[6]->category?->name ?? 'Cables',
                'product_name' => $seededProducts[6]->name,
                'sku' => $seededProducts[6]->sku,
                'unit' => $seededProducts[6]->unit,
                'quantity' => 20,
                'unit_price' => 89.00,
                'line_total' => 1780.00,
                'price_visible' => true,
            ]);
        }
    }
}
