<?php

namespace Tests\Feature;

use App\Models\CartItem;
use App\Models\Category;
use App\Models\HomepageSection;
use App\Models\ImportBatch;
use App\Models\Order;
use App\Models\PriceGroup;
use App\Models\Product;
use App\Models\Reel;
use App\Models\SiteSetting;
use App\Models\User;
use App\Models\VisitorPageView;
use App\Services\MediaUploadService;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\File;
use PhpOffice\PhpSpreadsheet\IOFactory;
use Tests\TestCase;

class ShivamsWorkflowTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_homepage_shows_active_products_and_hides_inactive_products(): void
    {
        $category = Category::query()->first();
        $hiddenProduct = Product::factory()->create([
            'category_id' => $category->id,
            'name' => 'Secret Inactive Charger',
            'sku' => 'SHV-HID-999',
            'is_active' => false,
            'is_featured' => true,
        ]);

        $response = $this->get(route('home'));
        $response->assertStatus(200);
        $response->assertSee("Shivam's");
        $response->assertSee('Shop by Category');
        $response->assertSee('New Launches');
        $response->assertDontSee($hiddenProduct->name);

        $catalogResponse = $this->get(route('products.index'));
        $catalogResponse->assertStatus(200);
        $catalogResponse->assertDontSee($hiddenProduct->name);
    }

    public function test_price_visibility_is_hidden_for_guests_and_unapproved_users_but_shown_after_admin_approval(): void
    {
        SiteSetting::setValue('price_visibility_mode', 'approved_only', 'pricing');
        $product = Product::query()->where('sku', 'SHV-CHG-045')->firstOrFail();

        $this->get(route('products.show', $product->slug))
            ->assertStatus(200)
            ->assertSee('Price Visible to Approved Accounts')
            ->assertDontSee('₹499');

        $unapproved = User::factory()->create([
            'mobile' => '9988776655',
            'price_access' => false,
        ]);

        $this->actingAs($unapproved)
            ->get(route('products.show', $product->slug))
            ->assertStatus(200)
            ->assertSee('Request Price Access')
            ->assertDontSee('₹499');

        $admin = User::query()->where('role', 'admin')->firstOrFail();
        $this->actingAs($admin)
            ->patch(route('admin.customers.toggle-price-access', $unapproved))
            ->assertRedirect();

        $this->assertTrue($unapproved->fresh()->price_access);

        $this->actingAs($unapproved->fresh())
            ->get(route('products.show', $product->slug))
            ->assertStatus(200)
            ->assertSee('₹499');
    }

    public function test_customer_can_register_with_mobile_only_login_and_place_order_with_pdf_generation(): void
    {
        $product = Product::query()->where('sku', 'SHV-CBL-065')->firstOrFail();

        $this->get(route('login'))
            ->assertStatus(200)
            ->assertSee('shv-auth-card', false)
            ->assertSee('shv-auth-hero-icon', false)
            ->assertSee('data-toggle-pw', false)
            ->assertSee('Create an Account')
            ->assertDontSee('Retailer &amp; Customer', false)
            ->assertDontSee('New retailer or wholesaler');

        $this->get(route('register'))
            ->assertStatus(200)
            ->assertSee('shv-auth-card', false)
            ->assertSee('ACCOUNT REGISTRATION')
            ->assertSee('data-toggle-pw', false)
            ->assertDontSee('name="business_type"', false)
            ->assertDontSee('RETAILER &amp; WHOLESALER', false);

        $registerRes = $this->post(route('register.submit'), [
            'name' => 'Aman Verma',
            'mobile' => '9123456780',
            'shop_name' => 'Verma Mobile Point',
            'address' => '12 Market Road',
            'city' => 'Lucknow',
            'password' => 'secret123',
            'password_confirmation' => 'secret123',
            'request_price_access' => '1',
        ]);

        $registerRes->assertRedirect(route('account.dashboard'));
        $customer = User::query()->where('mobile', '9123456780')->firstOrFail();
        $this->assertFalse($customer->price_access);

        $this->actingAs($customer)
            ->post(route('cart.add'), [
                'product_id' => $product->id,
                'quantity' => 10,
            ])
            ->assertRedirect();

        $orderRes = $this->actingAs($customer)->post(route('checkout.store'), [
            'customer_name' => 'Aman Verma',
            'shop_name' => 'Verma Mobile Point',
            'mobile' => '9123456780',
            'address' => '12 Market Road, Lucknow',
            'city' => 'Lucknow',
            'order_notes' => 'Urgent dispatch',
        ]);

        $order = Order::query()->where('user_id', $customer->id)->latest('id')->firstOrFail();
        $orderRes->assertRedirect(route('orders.success', $order->order_number));

        $this->assertNotNull($order->pdf_path);
        $this->assertTrue(File::exists(storage_path('app/'.$order->pdf_path)));
        $this->assertFalse($order->price_authorized);

        $this->actingAs($customer)
            ->get(route('orders.pdf', $order->order_number))
            ->assertStatus(200)
            ->assertHeader('content-type', 'application/pdf');

        $admin = User::query()->where('role', 'admin')->firstOrFail();
        $this->actingAs($admin)
            ->patch(route('admin.orders.status', $order), [
                'status' => 'Dispatched',
                'admin_notes' => 'Sent via BlueDart',
            ])
            ->assertRedirect();

        $this->assertSame('Dispatched', $order->fresh()->status);

        File::delete(storage_path('app/'.$order->pdf_path));
    }

    public function test_bulk_csv_import_validation_pending_review_approval_and_rollback(): void
    {
        $admin = User::query()->where('role', 'admin')->firstOrFail();
        $charger = Product::query()->where('sku', 'SHV-CHG-045')->firstOrFail();
        $originalPrice = (float) $charger->price;

        $csvContent = implode("\n", [
            'sku,name,category,price,mrp,stock,unit',
            'SHV-CHG-045,Shivam 45W GaN Fast Charger Updated,Chargers,549,1499,450,Piece',
            'SHV-NEW-777,Shivam MagSafe Powerbank,Powerbanks,1199,2499,60,Piece',
            'SHV-CHG-045,Duplicate SKU Row,Chargers,999,1499,10,Piece',
            ',Missing SKU Row,Chargers,199,499,10,Piece',
            'SHV-BAD-PRICE,Negative Price Product,Chargers,-50,200,10,Piece',
        ]);

        $file = UploadedFile::fake()->createWithContent('price_update.csv', $csvContent);

        $previewRes = $this->actingAs($admin)->post(route('admin.imports.preview'), [
            'file' => $file,
            'import_mode' => 'mixed',
            'notes' => 'Test bulk update',
        ]);

        $previewRes->assertStatus(200);
        $previewRes->assertSee('Duplicate SKU in uploaded file');
        $previewRes->assertSee('Missing SKU / Product Code');
        $previewRes->assertSee('Invalid price value');
        $previewRes->assertSee('SHV-NEW-777');

        preg_match('/name="token"\s+value="([^"]+)"/', $previewRes->getContent(), $matches);
        $this->assertNotEmpty($matches[1] ?? null);

        $stageRes = $this->actingAs($admin)->post(route('admin.imports.confirm-stage'), [
            'token' => $matches[1],
        ]);

        $batch = ImportBatch::query()->latest('id')->firstOrFail();
        $stageRes->assertRedirect(route('admin.imports.pending', ['batch_id' => $batch->id]));

        $this->assertSame(2, $batch->valid_rows);
        $this->assertSame(3, $batch->error_rows);
        $this->assertEquals($originalPrice, (float) $charger->fresh()->price);
        $this->assertNull(Product::query()->where('sku', 'SHV-NEW-777')->first());

        $this->actingAs($admin)
            ->post(route('admin.imports.batch.approve', $batch))
            ->assertRedirect();

        $this->assertSame('approved', $batch->fresh()->status);
        $this->assertEquals(549.00, (float) $charger->fresh()->price);
        $this->assertNotNull(Product::query()->where('sku', 'SHV-NEW-777')->first());

        $this->actingAs($admin)
            ->post(route('admin.imports.batch.rollback', $batch))
            ->assertRedirect();

        $this->assertSame('rolled_back', $batch->fresh()->status);
        $this->assertEquals($originalPrice, (float) $charger->fresh()->price);
        $this->assertFalse(Product::query()->where('sku', 'SHV-NEW-777')->firstOrFail()->is_active);
    }

    public function test_admin_can_download_sample_xlsx_manage_reels_sections_and_block_customer(): void
    {
        $admin = User::query()->where('role', 'admin')->firstOrFail();
        $customer = User::factory()->create(['mobile' => '9000012345', 'is_active' => true]);

        // Download sample XLSX
        $this->actingAs($admin)
            ->get(route('admin.imports.sample', 'xlsx'))
            ->assertStatus(200);

        // Admin adds a Reel
        $this->actingAs($admin)->post(route('admin.reels.store'), [
            'title' => 'New 65W Cable Reel',
            'caption' => 'Bend test demo',
            'video_type' => 'youtube',
            'video_url' => 'https://www.youtube.com/watch?v=dQw4w9WgXcQ',
            'sort_order' => 10,
            'is_active' => '1',
        ])->assertRedirect(route('admin.reels.index'));

        $this->assertDatabaseHas('reels', ['title' => 'New 65W Cable Reel']);

        // Admin blocks customer, customer cannot log in
        $this->actingAs($admin)
            ->patch(route('admin.customers.toggle-active', $customer))
            ->assertRedirect();

        $this->assertFalse($customer->fresh()->is_active);

        $this->post(route('login.submit'), [
            'login' => '9000012345',
            'password' => 'password',
        ])->assertSessionHasErrors('login');

        // Admin toggles homepage section visibility
        $reelsSection = HomepageSection::query()->where('section_key', 'reels')->firstOrFail();
        $allSections = HomepageSection::query()->get();
        $orders = $allSections->pluck('sort_order', 'id')->all();
        $actives = $allSections->where('id', '!=', $reelsSection->id)->pluck('id')->mapWithKeys(fn ($id) => [$id => '1'])->all();

        $this->actingAs($admin)
            ->post(route('admin.cms.sections.order'), [
                'orders' => $orders,
                'actives' => $actives,
            ])
            ->assertRedirect();

        $this->assertFalse($reelsSection->fresh()->is_active);
    }

    public function test_admin_can_toggle_product_status_and_update_site_settings(): void
    {
        $admin = User::query()->where('role', 'admin')->firstOrFail();
        $product = Product::query()->firstOrFail();

        $this->actingAs($admin)
            ->patch(route('admin.products.toggle-status', $product))
            ->assertRedirect();

        $this->assertFalse($product->fresh()->is_active);

        $this->actingAs($admin)
            ->post(route('admin.cms.settings.update'), [
                'site_name' => "Shivam's Pro",
                'site_tagline' => 'Quality Mobile Accessories',
                'price_visibility_mode' => 'hidden_all',
                'currency_symbol' => '₹',
                'whatsapp_number' => '919999999999',
                'instagram_url' => 'https://www.instagram.com/shivams/',
                'allow_orders_without_price_access' => '1',
                'show_floating_social' => '1',
            ])
            ->assertRedirect();

        $this->assertSame('hidden_all', SiteSetting::getValue('price_visibility_mode'));
        $this->assertSame('919999999999', SiteSetting::getValue('whatsapp_number'));
    }

    public function test_admin_media_gallery_upload_list_and_product_gallery_rendering(): void
    {
        $admin = User::query()->where('role', 'admin')->firstOrFail();

        $fakeImage = UploadedFile::fake()->image('gallery-shot.jpg', 400, 400);

        $uploadRes = $this->actingAs($admin)
            ->postJson(route('admin.media.upload'), [
                'folder' => 'products',
                'files' => [$fakeImage],
            ]);

        $uploadRes->assertStatus(200)->assertJsonCount(1, 'items');
        $uploadedPath = $uploadRes->json('items.0.file_path');
        $this->assertNotEmpty($uploadedPath);

        $this->actingAs($admin)
            ->getJson(route('admin.media.list-json', ['folder' => 'products']))
            ->assertStatus(200)
            ->assertJsonFragment(['file_path' => $uploadedPath]);

        $product = Product::query()->where('sku', 'SHV-CHG-045')->firstOrFail();
        $this->actingAs($admin)
            ->put(route('admin.products.update', $product), [
                'category_id' => $product->category_id,
                'sku' => $product->sku,
                'name' => $product->name,
                'price' => $product->price,
                'stock' => $product->stock,
                'min_order_qty' => $product->min_order_qty,
                'unit' => $product->unit,
                'selected_image' => $uploadedPath,
                'gallery_images' => ['uploads/products/prod-sh-nb30.jpg'],
                'is_active' => '1',
            ])
            ->assertRedirect(route('admin.products.index'));

        $product->refresh();
        $this->assertSame($uploadedPath, $product->image);
        $this->assertContains('uploads/products/prod-sh-nb30.jpg', $product->gallery);

        $this->get(route('products.show', $product->slug))
            ->assertStatus(200)
            ->assertSee($uploadedPath)
            ->assertSee('prod-sh-nb30.jpg');

        File::delete(public_path($uploadedPath));
    }

    public function test_cart_quantity_can_increase_and_decrease_down_to_moq_but_not_below_moq(): void
    {
        $product = Product::query()->where('sku', 'SHV-CBL-065')->firstOrFail();
        $this->assertSame(10, $product->min_order_qty);

        $customer = User::factory()->priceApproved()->create();

        $this->actingAs($customer)
            ->post(route('cart.add'), [
                'product_id' => $product->id,
                'quantity' => 5, // below MOQ of 10 -> clamped to 10
            ])
            ->assertRedirect();

        $cartItem = CartItem::query()->whereHas('cart', fn ($q) => $q->where('user_id', $customer->id))->firstOrFail();
        $this->assertSame(10, $cartItem->quantity);

        // Decreasing below MOQ (e.g. 5) must fail validation
        $this->actingAs($customer)
            ->patch(route('cart.update', $cartItem), ['quantity' => 5])
            ->assertSessionHasErrors('quantity');
        $this->assertSame(10, $cartItem->fresh()->quantity);

        // Increasing above MOQ (e.g. 15) succeeds via JSON
        $this->actingAs($customer)
            ->patchJson(route('cart.update', $cartItem), ['quantity' => 15])
            ->assertStatus(200)
            ->assertJson(['quantity' => 15, 'moq' => 10, 'total_quantity' => 15]);
        $this->assertSame(15, $cartItem->fresh()->quantity);

        // Decreasing down to exact MOQ (10) succeeds
        $this->actingAs($customer)
            ->patchJson(route('cart.update', $cartItem), ['quantity' => 10])
            ->assertStatus(200)
            ->assertJson(['quantity' => 10, 'total_quantity' => 10]);
        $this->assertSame(10, $cartItem->fresh()->quantity);
    }

    public function test_order_now_page_lists_three_collections_and_filters_each_collection(): void
    {
        $this->get(route('order.categories'))
            ->assertStatus(200)
            ->assertSee('SHIVAMS ALL ACCESSORIES')
            ->assertSee('SHIVAMS RUNNING SCHEMES')
            ->assertSee('SHIVAMS BATTERY');

        $this->get(route('collections.show', 'shivams-all-accessories'))
            ->assertStatus(200)
            ->assertSee('SHIVAMS ALL ACCESSORIES')
            ->assertSee('All Mobile')
            ->assertSee('shvAllAccCategorySelect', false)
            ->assertSee('shv-all-acc-band', false)
            ->assertSee('shv-all-acc-track', false)
            ->assertDontSee('Price: Low to High')
            ->assertDontSee('01 —')
            ->assertDontSee('shvCatalogCategoriesCollapse', false);

        $this->get(route('collections.show', 'shivams-running-schemes'))
            ->assertStatus(200)
            ->assertSee('shv-col-slider-wrap', false)
            ->assertSee('shv-col-ribbon-pill', false)
            ->assertSee('Sort: Featured &amp; Latest', false);

        // Admin can add a 2nd scrollable banner slide to Running Schemes without affecting Homepage
        $admin = User::query()->where('role', 'admin')->firstOrFail();
        $schemesGroup = PriceGroup::query()->where('slug', 'shivams-running-schemes')->firstOrFail();
        $this->actingAs($admin)->post(route('admin.cms.banners.store'), [
            'price_group_id' => $schemesGroup->id,
            'title' => 'Monsoon Festive Bonus Scheme',
            'sort_order' => 2,
            'selected_image' => 'uploads/banners/running-schemes-banner.svg',
            'is_active' => '1',
        ])->assertRedirect(route('admin.cms.banners'));

        $this->get(route('collections.show', 'shivams-running-schemes'))
            ->assertStatus(200)
            ->assertSee('data-shv-slider-dots', false)
            ->assertSee('Monsoon Festive Bonus Scheme');

        $this->get(route('home'))
            ->assertStatus(200)
            ->assertDontSee('Monsoon Festive Bonus Scheme');

        $this->get(route('products.index'))
            ->assertStatus(200)
            ->assertSee('shvCatalogCategoriesCollapse', false)
            ->assertSee('shv-cat-collapse-toggle', false)
            ->assertSee('aria-expanded="false"', false);

        $this->get(route('collections.show', 'shivams-battery'))
            ->assertStatus(200)
            ->assertSee("Shivam's High-Capacity Mobile Replacement Battery")
            ->assertDontSee("Shivam's 45W GaN Super Fast PD Charger");

        $this->get(route('collections.show', 'shivams-running-schemes'))
            ->assertStatus(200)
            ->assertSee("Shivam's 20000mAh Mega Powerbank LED Display");
    }

    public function test_independent_category_price_toggles_control_prices_independently(): void
    {
        $admin = User::query()->where('role', 'admin')->firstOrFail();
        $allAccessoriesGroup = PriceGroup::query()->where('slug', 'shivams-all-accessories')->firstOrFail();
        $batteryGroup = PriceGroup::query()->where('slug', 'shivams-battery')->firstOrFail();

        $charger = Product::query()->where('sku', 'SHV-CHG-045')->firstOrFail();
        $schemePowerbank = Product::query()->where('sku', 'SHV-PB-20K')->firstOrFail();
        $battery = Product::query()->where('sku', 'SHV-BAT-500')->firstOrFail();

        // All 3 OFF by default -> all prices hidden, Add to Cart stays visible
        $this->get(route('products.show', $charger->slug))
            ->assertStatus(200)
            ->assertDontSee('₹499')
            ->assertSee('Add to Order Cart');

        $this->get(route('products.show', $schemePowerbank->slug))
            ->assertStatus(200)
            ->assertDontSee('₹989');

        $this->get(route('products.show', $battery->slug))
            ->assertStatus(200)
            ->assertDontSee('₹240');

        // Turn ON All Accessories ONLY -> Charger shows price, Scheme & Battery remain hidden
        $this->actingAs($admin)
            ->patch(route('admin.price-control.toggle', $allAccessoriesGroup))
            ->assertRedirect();

        $this->assertTrue($allAccessoriesGroup->fresh()->price_visible);
        $this->assertFalse($batteryGroup->fresh()->price_visible);

        auth()->logout();

        $this->get(route('products.show', $charger->slug))
            ->assertStatus(200)
            ->assertSee('₹499');

        $this->get(route('products.show', $schemePowerbank->slug))
            ->assertStatus(200)
            ->assertDontSee('₹989');

        $this->get(route('products.show', $battery->slug))
            ->assertStatus(200)
            ->assertDontSee('₹240');

        // Admin edits Battery price in Price Control and turns Battery toggle ON independently
        $this->actingAs($admin)
            ->put(route('admin.price-control.update-prices', $batteryGroup), [
                'prices' => [
                    $battery->id => 275.00,
                ],
                'mrps' => [
                    $battery->id => 650.00,
                ],
            ])
            ->assertRedirect();

        $this->actingAs($admin)
            ->patch(route('admin.price-control.toggle', $batteryGroup))
            ->assertRedirect();

        auth()->logout();

        $this->get(route('products.show', $battery->slug))
            ->assertStatus(200)
            ->assertSee('₹275');

        $this->get(route('products.show', $schemePowerbank->slug))
            ->assertStatus(200)
            ->assertDontSee('₹989');
    }

    public function test_homepage_v2_layout_compact_cards_ajax_cart_moq_and_collapsible_partner(): void
    {
        $response = $this->get(route('home'));
        $response->assertStatus(200)
            ->assertSee('Order Now')
            ->assertDontSee('shv-order-top-btn', false)
            ->assertSee('Retailer')
            ->assertSee('Wholesaler?')
            ->assertDontSee('shv-retailer-contact', false)
            ->assertSee('Get Best Prices & Dedicated Business Support.')
            ->assertDontSee('Bulk Deals')
            ->assertSee('shvCategoryLoopTrack', false)
            ->assertSee('WhatsApp Enquiry')
            ->assertSee('Trusted Brand')
            ->assertSee('Pan India Supply')
            ->assertSee('Products')
            ->assertSee('ADD TO CART')
            ->assertSee('shv-stock-badge', false)
            ->assertSee('shv-wave-line', false)
            ->assertSee('shv-kdm-carousel', false)
            ->assertSee('shvReelPrev', false)
            ->assertSee('shvReelNext', false)
            ->assertSee('demo-reel-1.mp4', false)
            ->assertSee('Pan India Delivery')
            ->assertSee('After-Sales Support')
            ->assertSee('shvPartnerToggle', false)
            ->assertSee('shv-partner-badge', false)
            ->assertDontSee('MOQ:');

        // AJAX Add-to-Cart returns MOQ quantity & inline stepper endpoints (no page reload/scroll jump)
        $cable = Product::query()->where('sku', 'SHV-CBL-065')->firstOrFail();
        $cartCustomer = User::factory()->priceApproved()->create();
        $addRes = $this->actingAs($cartCustomer)->postJson(route('cart.add'), [
            'product_id' => $cable->id,
            'quantity' => $cable->min_order_qty,
        ])
            ->assertStatus(200)
            ->assertJson([
                'ok' => true,
                'product_id' => $cable->id,
                'quantity' => 10,
                'min_order_qty' => 10,
            ])
            ->assertJsonStructure(['item_id', 'update_url', 'remove_url', 'cart_count']);

        // When product is in cart at MOQ, card & cart decrement buttons show delete icon with remove URL
        $removeUrl = $addRes->json('remove_url');
        $cable->load('category');
        $this->actingAs($cartCustomer)->get(route('categories.show', $cable->category->slug))
            ->assertStatus(200)
            ->assertSee('data-remove-url="'.$removeUrl.'"', false)
            ->assertSee('Remove from cart (Min 10)')
            ->assertSee('fa-trash-alt');

        $this->actingAs($cartCustomer)->get(route('cart.index'))
            ->assertStatus(200)
            ->assertSee('shv-cart-hero', false)
            ->assertSee('shv-cart-add-more-btn', false)
            ->assertSee('shv-cart-card', false)
            ->assertSee('shv-cart-summary-card', false)
            ->assertSee('data-remove-url="'.$removeUrl.'"', false)
            ->assertSee('Remove from cart (Min 10)')
            ->assertSee('fa-trash-alt');

        // Clicking minus below MOQ deletes item cleanly via JSON remove_url
        $this->actingAs($cartCustomer)->deleteJson($removeUrl)
            ->assertStatus(200)
            ->assertJson([
                'ok' => true,
                'removed' => true,
                'cart_count' => 0,
                'item_count' => 0,
            ]);
    }

    public function test_category_wise_order_pdf_groups_items_and_hides_empty_categories(): void
    {
        $admin = User::query()->where('role', 'admin')->firstOrFail();
        $allAccessoriesGroup = PriceGroup::query()->where('slug', 'shivams-all-accessories')->firstOrFail();

        // Turn ON All Accessories; leave Battery OFF
        $this->actingAs($admin)
            ->patch(route('admin.price-control.toggle', $allAccessoriesGroup))
            ->assertRedirect();

        $customer = User::factory()->create(['mobile' => '9333444555', 'is_active' => true]);
        $charger = Product::query()->where('sku', 'SHV-CHG-045')->firstOrFail();
        $battery = Product::query()->where('sku', 'SHV-BAT-500')->firstOrFail();

        $this->actingAs($customer)->post(route('cart.add'), ['product_id' => $charger->id, 'quantity' => 5]);
        $this->actingAs($customer)->post(route('cart.add'), ['product_id' => $battery->id, 'quantity' => 5]);

        $this->actingAs($customer)->post(route('checkout.store'), [
            'customer_name' => 'Rajesh Mobile Shop',
            'shop_name' => 'Rajesh Telecom',
            'mobile' => '9333444555',
            'address' => '21 Station Road, Pune',
            'city' => 'Pune',
        ])->assertRedirect();

        $order = Order::query()->where('user_id', $customer->id)->latest('id')->firstOrFail();
        $order->load('items.product.category', 'user');

        // Only Charger price is visible (499 * 5 = 2495); Battery price is hidden (0)
        $this->assertEquals(2495.00, (float) $order->total_amount);

        $html = view('pdf.order', [
            'order' => $order,
            'settings' => SiteSetting::getAllCached(),
        ])->render();

        $this->assertStringContainsString('CATEGORY 01', $html);
        $this->assertStringContainsString('CHARGERS', $html);
        $this->assertStringContainsString('CATEGORY 02', $html);
        $this->assertStringContainsString('BATTERIES', $html);
        $this->assertStringNotContainsString('EARPHONES', $html);
        $this->assertStringContainsString('Subtotal', $html);
        $this->assertStringContainsString('Discount / Other Charges', $html);
        $this->assertStringContainsString('GRAND TOTAL', $html);
        $this->assertStringContainsString('Rs. 499.00', $html);
        $this->assertStringContainsString('Hidden', $html);
    }

    public function test_storefront_search_placeholder_hero_buttons_and_model_number_display(): void
    {
        $product = Product::query()->where('sku', 'SHV-TWS-001')->firstOrFail();
        $product->update(['model_number' => 'SH-EB30']);

        $home = $this->get(route('home'))->assertStatus(200);
        $home->assertSee('Search products or Model number');
        $home->assertSee('Explore Products');
        $home->assertSee('Order Now');
        $home->assertDontSee('Order Bulk Now');
        $home->assertSee('SH-EB30');
        $home->assertDontSee('shv-product-sku', false);

        $detail = $this->get(route('products.show', $product->slug))->assertStatus(200);
        $detail->assertSee('Model No: SH-EB30');
        $detail->assertDontSee('SKU: SHV-TWS-001');

        $this->getJson(route('products.suggestions', ['q' => 'SH-EB30']))
            ->assertStatus(200)
            ->assertJsonFragment(['model_number' => 'SH-EB30']);
    }

    public function test_admin_can_reveal_prices_edit_order_items_add_gst_and_regenerate_pdf(): void
    {
        $admin = User::query()->where('role', 'admin')->firstOrFail();
        $customer = User::factory()->create(['mobile' => '9444555666', 'is_active' => true]);
        $charger = Product::query()->where('sku', 'SHV-CHG-045')->firstOrFail();

        // Place order while prices are hidden (price_visible = false, total = 0)
        $this->actingAs($customer)->post(route('cart.add'), ['product_id' => $charger->id, 'quantity' => 5]);
        $this->actingAs($customer)->post(route('checkout.store'), [
            'customer_name' => 'Aman Telecom',
            'mobile' => '9444555666',
            'address' => '10 Station Road, Gaya',
        ])->assertRedirect();

        $order = Order::query()->where('user_id', $customer->id)->latest('id')->firstOrFail();
        $item = $order->items()->firstOrFail();
        $this->assertFalse($order->price_authorized);
        $this->assertEquals(0.0, (float) $order->total_amount);

        // Admin reveals prices, updates qty & unit_price, applies discount, 18% GST & other charges, and regenerates PDF
        $this->actingAs($admin)
            ->put(route('admin.orders.update', $order), [
                'status' => 'Confirmed',
                'admin_notes' => 'Prices revealed with 18% GST',
                'reveal_all_prices' => '1',
                'discount_amount' => '100.00',
                'gst_percent' => '18',
                'other_charges' => '150.00',
                'items' => [
                    $item->id => [
                        'quantity' => 10,
                        'unit_price' => '450.00',
                        'price_visible' => '1',
                    ],
                ],
            ])
            ->assertRedirect();

        $order->refresh();
        $item->refresh();

        // Subtotal = 10 * 450 = 4500; taxable = 4500 - 100 = 4400; GST 18% = 792; Grand Total = 4400 + 792 + 150 = 5342
        $this->assertTrue($order->price_authorized);
        $this->assertSame('Confirmed', $order->status);
        $this->assertSame(10, $order->total_quantity);
        $this->assertEquals(4500.00, (float) $order->subtotal);
        $this->assertEquals(100.00, (float) $order->discount_amount);
        $this->assertEquals(18.00, (float) $order->gst_percent);
        $this->assertEquals(792.00, (float) $order->gst_amount);
        $this->assertEquals(150.00, (float) $order->other_charges);
        $this->assertEquals(5342.00, (float) $order->total_amount);
        $this->assertTrue((bool) $item->price_visible);
        $this->assertEquals(450.00, (float) $item->unit_price);
        $this->assertEquals(4500.00, (float) $item->line_total);
        $this->assertTrue(File::exists(storage_path('app/'.$order->pdf_path)));

        $this->actingAs($admin)
            ->post(route('admin.orders.regenerate-pdf', $order))
            ->assertRedirect();

        File::delete(storage_path('app/'.$order->pdf_path));
    }

    public function test_admin_can_toggle_gst_off_per_order_and_globally_from_settings(): void
    {
        $admin = User::query()->where('role', 'admin')->firstOrFail();
        $customer = User::factory()->create(['mobile' => '9333444555', 'is_active' => true]);
        $charger = Product::query()->where('sku', 'SHV-CHG-045')->firstOrFail();

        $this->actingAs($customer)->post(route('cart.add'), ['product_id' => $charger->id, 'quantity' => 2]);
        $this->actingAs($customer)->post(route('checkout.store'), [
            'customer_name' => 'Rohan Mobile Hub',
            'mobile' => '9333444555',
            'address' => '22 Market Lane, Patna',
        ])->assertRedirect();

        $order = Order::query()->where('user_id', $customer->id)->latest('id')->firstOrFail();
        $item = $order->items()->firstOrFail();

        // 1. Enable GST on the order first (18% on 2 * 500 = 1000 => GST 180, Total 1180)
        $this->actingAs($admin)
            ->put(route('admin.orders.update', $order), [
                'status' => 'Confirmed',
                'reveal_all_prices' => '1',
                'gst_toggle_submitted' => '1',
                'gst_enabled' => '1',
                'gst_percent' => '18',
                'items' => [
                    $item->id => ['quantity' => 2, 'unit_price' => '500.00', 'price_visible' => '1'],
                ],
            ])
            ->assertRedirect();

        $order->refresh();
        $this->assertEquals(18.0, (float) $order->gst_percent);
        $this->assertEquals(180.0, (float) $order->gst_amount);
        $this->assertEquals(1180.0, (float) $order->total_amount);

        // 2. Turn GST OFF on this specific order via the toggle
        $this->actingAs($admin)
            ->put(route('admin.orders.update', $order), [
                'status' => 'Confirmed',
                'reveal_all_prices' => '1',
                'gst_toggle_submitted' => '1',
                'gst_percent' => '18',
                'items' => [
                    $item->id => ['quantity' => 2, 'unit_price' => '500.00', 'price_visible' => '1'],
                ],
            ])
            ->assertRedirect();

        $order->refresh();
        $this->assertEquals(0.0, (float) $order->gst_percent);
        $this->assertEquals(0.0, (float) $order->gst_amount);
        $this->assertEquals(1000.0, (float) $order->total_amount);

        // 3. Turn GST OFF globally from Admin Website Settings
        $this->actingAs($admin)
            ->get(route('admin.cms.settings'))
            ->assertStatus(200)
            ->assertSee('Enable GST Billing Option on Orders &amp; PDFs', false)
            ->assertSee('Default GST (%) for New Orders');

        $this->actingAs($admin)
            ->post(route('admin.cms.settings.update'), [
                'site_name' => "Shivam's",
                'price_visibility_mode' => 'category_toggle',
                'currency_symbol' => '₹',
                'default_gst_percent' => '18',
            ])
            ->assertRedirect();

        $this->assertSame('0', SiteSetting::getValue('gst_enabled'));

        $this->actingAs($admin)
            ->get(route('admin.orders.show', $order))
            ->assertStatus(200)
            ->assertSee('GST is turned OFF globally.');

        $pdfHtml = view('pdf.order', [
            'order' => $order->fresh()->load('items.product.category', 'user'),
            'settings' => SiteSetting::getAllCached(),
        ])->render();
        $this->assertStringNotContainsString('GST (', $pdfHtml);

        // Attempting to submit GST while global setting is OFF keeps GST at 0
        $this->actingAs($admin)
            ->put(route('admin.orders.update', $order), [
                'status' => 'Confirmed',
                'reveal_all_prices' => '1',
                'gst_toggle_submitted' => '1',
                'gst_enabled' => '1',
                'gst_percent' => '18',
                'items' => [
                    $item->id => ['quantity' => 2, 'unit_price' => '500.00', 'price_visible' => '1'],
                ],
            ])
            ->assertRedirect();

        $order->refresh();
        $this->assertEquals(0.0, (float) $order->gst_percent);
        $this->assertEquals(0.0, (float) $order->gst_amount);

        // 4. Turn GST back ON globally from Admin Website Settings
        $this->actingAs($admin)
            ->post(route('admin.cms.settings.update'), [
                'site_name' => "Shivam's",
                'price_visibility_mode' => 'category_toggle',
                'currency_symbol' => '₹',
                'default_gst_percent' => '0',
                'gst_enabled' => '1',
            ])
            ->assertRedirect();

        $this->assertSame('1', SiteSetting::getValue('gst_enabled'));

        $this->actingAs($admin)
            ->get(route('admin.orders.show', $order))
            ->assertStatus(200)
            ->assertSee('Apply GST');

        File::delete(storage_path('app/'.$order->pdf_path));
    }

    public function test_new_bulk_upload_format_supports_model_no_wp_rp_and_warranty(): void
    {
        $admin = User::query()->where('role', 'admin')->firstOrFail();

        $sampleCsvRes = $this->actingAs($admin)
            ->get(route('admin.imports.sample', 'csv'))
            ->assertStatus(200);
        $samplePath = $sampleCsvRes->getFile()->getPathname();
        $sampleContents = File::get($samplePath);
        $this->assertStringContainsString('sku', $sampleContents);
        $this->assertStringContainsString('model No.', $sampleContents);
        $this->assertStringContainsString('wp', $sampleContents);
        $this->assertStringContainsString('rp', $sampleContents);
        $this->assertStringContainsString('warranty', $sampleContents);

        $csvContent = implode("\n", [
            "sku\tmodel No.\tname\tcategory\twp\trp\twarranty\tstock\tmin_order_qty\tunit\tshort_description\tis_new_launch\tis_featured\tis_active",
            "SHV-CHG-045\tSH-GAN45\tShivam 45W GaN Charger Updated\tChargers\t520\t1299\t1 Year Replacement\t300\t2\tPiece\tFast PD GaN charger\t1\t1\t1",
            "SHV-NEW-888\tSH-WAR88\tShivam Pro Neckband\tNeckbands\t399\t899\t6 Months Warranty\t120\t5\tPiece\tMagnetic wireless neckband\t1\t0\t1",
        ]);
        // PhpSpreadsheet auto-detects CSV by extension; use commas in CSV
        $csvContent = str_replace("\t", ',', $csvContent);

        $file = UploadedFile::fake()->createWithContent('new_format_products.csv', $csvContent);

        $previewRes = $this->actingAs($admin)->post(route('admin.imports.preview'), [
            'file' => $file,
            'import_mode' => 'mixed',
            'notes' => 'New format with model No., wp, rp, warranty',
        ])->assertStatus(200);

        $previewRes->assertSee('SH-GAN45')
            ->assertSee('1 Year Replacement')
            ->assertSee('520.00')
            ->assertSee('1,299.00');

        preg_match('/name="token"\s+value="([^"]+)"/', $previewRes->getContent(), $matches);
        $this->assertNotEmpty($matches[1] ?? null);

        $this->actingAs($admin)->post(route('admin.imports.confirm-stage'), [
            'token' => $matches[1],
        ])->assertRedirect();

        $batch = ImportBatch::query()->latest('id')->firstOrFail();

        $this->actingAs($admin)
            ->post(route('admin.imports.batch.approve', $batch))
            ->assertRedirect();

        $charger = Product::query()->where('sku', 'SHV-CHG-045')->firstOrFail();
        $this->assertSame('SH-GAN45', $charger->model_number);
        $this->assertEquals(520.00, (float) $charger->price);
        $this->assertEquals(1299.00, (float) $charger->mrp);
        $this->assertSame('1 Year Replacement', $charger->warranty);

        $newProd = Product::query()->where('sku', 'SHV-NEW-888')->firstOrFail();
        $this->assertSame('SH-WAR88', $newProd->model_number);
        $this->assertEquals(399.00, (float) $newProd->price);
        $this->assertEquals(899.00, (float) $newProd->mrp);
        $this->assertSame('6 Months Warranty', $newProd->warranty);

        $this->get(route('products.show', $newProd->slug))
            ->assertStatus(200)
            ->assertSee('Model No: SH-WAR88')
            ->assertSee('6 Months Warranty');
    }

    public function test_wp_rp_both_permissions_display_and_settings_override(): void
    {
        $admin = User::query()->where('role', 'admin')->firstOrFail();
        $product = Product::query()->where('sku', 'SHV-CHG-045')->firstOrFail();
        $product->update([
            'price' => 450.00,
            'mrp' => 999.00,
            'warranty' => '1 Year Brand Warranty',
        ]);

        SiteSetting::setValue('price_visibility_mode', 'approved_only', 'pricing');
        SiteSetting::setValue('system_price_tier_mode', 'per_customer', 'pricing');

        $wpUser = User::factory()->create(['mobile' => '9111111111', 'is_active' => true]);
        $rpUser = User::factory()->create(['mobile' => '9222222222', 'is_active' => true]);
        $bothUser = User::factory()->create(['mobile' => '9333333333', 'is_active' => true]);

        // Admin sets per-customer tiers: WP only, RP only, Both (WP + RP)
        $this->actingAs($admin)->patch(route('admin.customers.price-tier', $wpUser), ['price_tier' => 'wp'])->assertRedirect();
        $this->actingAs($admin)->patch(route('admin.customers.price-tier', $rpUser), ['price_tier' => 'rp'])->assertRedirect();
        $this->actingAs($admin)->patch(route('admin.customers.price-tier', $bothUser), ['price_tier' => 'both'])->assertRedirect();

        // WP only sees ₹450, does NOT see ₹999
        $this->actingAs($wpUser->fresh())
            ->get(route('products.show', $product->slug))
            ->assertStatus(200)
            ->assertSee('₹450')
            ->assertSee('1 Year Brand Warranty')
            ->assertDontSee('₹999');

        // RP only sees ₹999, does NOT see ₹450
        $this->actingAs($rpUser->fresh())
            ->get(route('products.show', $product->slug))
            ->assertStatus(200)
            ->assertSee('₹999')
            ->assertDontSee('₹450');

        // Both sees wholesale price in red and retail price in brackets (.shv-price-rp-inline) as ₹450(₹999)
        $this->actingAs($bothUser->fresh())
            ->get(route('products.show', $product->slug))
            ->assertStatus(200)
            ->assertSee('shv-price-rp-inline', false)
            ->assertSeeText('₹450(₹999)');

        // RP-only catalog card also uses the WP .shv-price-current red design without .shv-price-rp-inline
        $this->actingAs($rpUser->fresh())
            ->get(route('products.index'))
            ->assertStatus(200)
            ->assertSee('<span class="shv-price-current">₹999</span>', false)
            ->assertDontSee('shv-price-rp-inline', false);

        // RP user adding product to cart & placing order gets billed at RP (MOQ 5 * 999 = 4995)
        $this->actingAs($rpUser->fresh())->post(route('cart.add'), ['product_id' => $product->id, 'quantity' => 5]);
        $this->actingAs($rpUser->fresh())->post(route('checkout.store'), [
            'customer_name' => 'Retail Buyer',
            'mobile' => '9222222222',
            'address' => '15 MG Road',
        ])->assertRedirect();

        $rpOrder = Order::query()->where('user_id', $rpUser->id)->latest('id')->firstOrFail();
        $this->assertEquals(4995.00, (float) $rpOrder->subtotal);
        File::delete(storage_path('app/'.$rpOrder->pdf_path));

        // System-wide adjustment from Admin Website Settings overrides all customers to RP only
        $this->actingAs($admin)
            ->post(route('admin.cms.settings.update'), [
                'site_name' => "Shivam's",
                'price_visibility_mode' => 'approved_only',
                'system_price_tier_mode' => 'rp',
                'default_price_tier' => 'rp',
                'currency_symbol' => '₹',
            ])
            ->assertRedirect();

        $this->actingAs($bothUser->fresh())
            ->get(route('products.show', $product->slug))
            ->assertStatus(200)
            ->assertSee('₹999')
            ->assertDontSee('₹450');
    }

    public function test_approved_customer_sees_prices_even_when_default_category_toggles_are_off(): void
    {
        $admin = User::query()->where('role', 'admin')->firstOrFail();
        $product = Product::query()->where('sku', 'SHV-CHG-045')->firstOrFail();

        // Default seeded state: price_visibility_mode = category_toggle, all category groups OFF
        $this->assertSame('category_toggle', SiteSetting::getValue('price_visibility_mode'));
        $this->assertFalse(PriceGroup::query()->where('price_visible', true)->exists());

        $customer = User::factory()->create(['mobile' => '9555666777', 'is_active' => true, 'price_access' => false]);

        // Unapproved customer sees locked price state
        $this->actingAs($customer)
            ->get(route('products.show', $product->slug))
            ->assertStatus(200)
            ->assertDontSee('₹499');

        // Admin approves customer price access (or WP / RP / Both)
        $this->actingAs($admin)
            ->patch(route('admin.customers.toggle-price-access', $customer))
            ->assertRedirect();

        // Approved customer now sees prices on product page, catalog, and dashboard even while category toggles are OFF
        $this->actingAs($customer->fresh())
            ->get(route('products.show', $product->slug))
            ->assertStatus(200)
            ->assertSee('₹499');

        $this->actingAs($customer->fresh())
            ->get(route('products.index'))
            ->assertStatus(200)
            ->assertSee('₹499')
            ->assertDontSee('Wholesale Prices Hidden');

        $this->actingAs($customer->fresh())
            ->get(route('account.dashboard'))
            ->assertStatus(200)
            ->assertSee('Price Access Enabled');

        // Also logged_in_only and public modes show prices regardless of category toggles being OFF
        SiteSetting::setValue('price_visibility_mode', 'logged_in_only', 'pricing');
        $unapproved = User::factory()->create(['mobile' => '9666777888', 'is_active' => true, 'price_access' => false]);
        $this->actingAs($unapproved)
            ->get(route('products.show', $product->slug))
            ->assertStatus(200)
            ->assertSee('₹499');
    }

    public function test_granular_user_blocks_admin_control_center_and_my_account_sections(): void
    {
        $admin = User::query()->where('role', 'admin')->firstOrFail();
        $product = Product::query()->where('sku', 'SHV-CHG-045')->firstOrFail();
        $customer = User::factory()->create([
            'name' => 'Suresh Mobile Center',
            'mobile' => '9777888999',
            'is_active' => true,
            'price_access' => true,
            'price_tier' => 'both',
        ]);

        // Recreated Admin Customer pages load cleanly
        $this->actingAs($admin)->get(route('admin.customers.index'))->assertStatus(200)->assertSee('Blocked / Restricted');
        $this->actingAs($admin)->get(route('admin.customers.show', $customer))->assertStatus(200)->assertSee('Task Restrictions');
        $this->actingAs($admin)->get(route('admin.customers.edit', $customer))->assertStatus(200)->assertSee('Allowed Price Tier');

        // Section-wise My Account pages load independently instead of everything on one page
        $this->actingAs($customer)
            ->get(route('account.dashboard'))
            ->assertStatus(200)
            ->assertSee('shv-acct-hero-card', false)
            ->assertSee('shv-acct-kpi-tile', false)
            ->assertSee('Registered Business Summary')
            ->assertDontSee('shv-acct-type-badge', false)
            ->assertDontSee('Business Type')
            ->assertDontSee('Confirm New Password');

        $this->actingAs($customer)
            ->get(route('account.section', 'orders'))
            ->assertStatus(200)
            ->assertSee('shv-acct-hero-card', false)
            ->assertSee('My Orders &amp; Invoices', false)
            ->assertSee('Orders List')
            ->assertSee('shv-acct-filter-select', false)
            ->assertSee('Total Quantity')
            ->assertDontSee('Registered Business Summary');

        $this->actingAs($customer)
            ->get(route('account.section', 'price-access'))
            ->assertStatus(200)
            ->assertSee('Account Permissions &amp; Restrictions', false)
            ->assertDontSee('Confirm New Password');

        $this->actingAs($customer)
            ->get(route('account.section', 'profile'))
            ->assertStatus(200)
            ->assertSee('Business, GST &amp; Delivery Details', false)
            ->assertDontSee('name="business_type"', false)
            ->assertDontSee('Confirm New Password');

        $this->actingAs($customer)
            ->get(route('account.section', 'security'))
            ->assertStatus(200)
            ->assertSee('Confirm New Password')
            ->assertDontSee('Registered Business Summary');

        // 1. Only Login Block
        $this->actingAs($admin)->patch(route('admin.customers.restrictions', $customer), [
            'preset' => 'login_only',
            'block_reason' => 'Verify KYC documents',
        ])->assertRedirect();

        $customer->refresh();
        $this->assertTrue($customer->is_active);
        $this->assertTrue($customer->block_login);
        auth()->logout();

        $this->post(route('login.submit'), [
            'login' => '9777888999',
            'password' => 'password',
        ])->assertSessionHasErrors('login');

        // Middleware logs out active session if login is blocked
        $this->actingAs($customer)
            ->get(route('account.dashboard'))
            ->assertRedirect(route('login'));

        // 2. New Order Place Block (can still log in & view dashboard, cannot add/checkout)
        $this->actingAs($admin)->patch(route('admin.customers.restrictions', $customer), [
            'preset' => 'orders_only',
            'block_reason' => 'Pending invoice dues',
        ])->assertRedirect();

        $customer->refresh();
        $this->assertFalse($customer->block_login);
        $this->assertTrue($customer->block_orders);

        $this->actingAs($customer)
            ->get(route('account.dashboard'))
            ->assertStatus(200)
            ->assertSee('New Order Place Blocked')
            ->assertSee('Pending invoice dues');

        $this->actingAs($customer)
            ->postJson(route('cart.add'), ['product_id' => $product->id, 'quantity' => 5])
            ->assertStatus(403)
            ->assertJsonFragment(['ok' => false]);

        $this->actingAs($customer)
            ->get(route('checkout.index'))
            ->assertRedirect(route('account.dashboard'))
            ->assertSessionHas('error');

        $this->actingAs($customer)
            ->post(route('checkout.store'), [
                'customer_name' => 'Suresh Mobile Center',
                'mobile' => '9777888999',
                'address' => '10 Main Road',
            ])
            ->assertRedirect(route('account.dashboard'))
            ->assertSessionHas('error');

        // 3. Price Viewing Block hides prices even when public/approved
        SiteSetting::setValue('price_visibility_mode', 'public', 'pricing');
        $this->actingAs($admin)->patch(route('admin.customers.restrictions', $customer), [
            'preset' => 'price_only',
            'block_reason' => 'Rates temporarily locked',
        ])->assertRedirect();

        $this->actingAs($customer->fresh())
            ->get(route('products.show', $product->slug))
            ->assertStatus(200)
            ->assertDontSee('₹499');

        // 4. Custom Profile Edit & Inquiry Block
        $this->actingAs($admin)->patch(route('admin.customers.restrictions', $customer), [
            'preset' => 'custom',
            'block_profile_edit' => '1',
            'block_inquiry' => '1',
            'block_reason' => 'Locked for audit',
        ])->assertRedirect();

        $this->actingAs($customer->fresh())
            ->put(route('account.profile.update'), [
                'name' => 'Changed Name',
                'business_type' => 'retailer',
                'mobile' => '9777888999',
            ])
            ->assertSessionHas('error');
        $this->assertSame('Suresh Mobile Center', $customer->fresh()->name);

        $this->actingAs($customer->fresh())
            ->post(route('wholesale.inquiry'), [
                'name' => 'Suresh',
                'mobile' => '9777888999',
                'business_type' => 'retailer',
            ])
            ->assertSessionHas('error');

        // 5. Full Block suspends account; Unblock All restores access
        $this->actingAs($admin)->patch(route('admin.customers.restrictions', $customer), [
            'preset' => 'full_block',
            'block_reason' => 'Account suspended',
        ])->assertRedirect();
        $this->assertFalse($customer->fresh()->is_active);

        $this->actingAs($admin)->patch(route('admin.customers.restrictions', $customer), [
            'preset' => 'unblock_all',
        ])->assertRedirect();

        $unblocked = $customer->fresh();
        $this->assertTrue($unblocked->is_active);
        $this->assertFalse($unblocked->hasAnyRestriction());
    }

    public function test_moq_setting_toggles_moq_enforcement_and_storefront_display(): void
    {
        $admin = User::query()->where('role', 'admin')->firstOrFail();
        $customer = User::factory()->priceApproved()->create();
        $cable = Product::query()->where('sku', 'SHV-CBL-065')->firstOrFail(); // min_order_qty = 10
        $cable->load('category');

        // When MOQ is required (default ON): card shows qty box beside Add to Cart & product page shows Min Order Qty
        $this->actingAs($customer)->get(route('categories.show', $cable->category->slug))
            ->assertStatus(200)
            ->assertSee('shv-card-qty-input', false)
            ->assertSee('data-moq="10"', false);

        $this->actingAs($customer)->get(route('products.show', $cable->slug))
            ->assertStatus(200)
            ->assertSee('Min Order Qty');

        // Turn MOQ OFF from Website Settings
        $this->actingAs($admin)->post(route('admin.cms.settings.update'), [
            'site_name' => "Shivam's",
            'price_visibility_mode' => 'category_toggle',
            'currency_symbol' => '₹',
            'moq_toggle_submitted' => '1',
        ])->assertRedirect();

        $this->assertSame('0', SiteSetting::getValue('moq_required'));

        // Card hides MOQ qty box and uses effective MOQ = 1; detail page & cart hide MOQ info
        $this->actingAs($customer)->get(route('categories.show', $cable->category->slug))
            ->assertStatus(200)
            ->assertDontSee('shv-card-qty-input', false)
            ->assertSee('data-moq="1"', false);

        $this->actingAs($customer)->get(route('products.show', $cable->slug))
            ->assertStatus(200)
            ->assertDontSee('Min Order Qty');

        // Adding 1 pc succeeds when MOQ is OFF
        $addRes = $this->actingAs($customer)->postJson(route('cart.add'), [
            'product_id' => $cable->id,
            'quantity' => 1,
        ])
            ->assertStatus(200)
            ->assertJson([
                'ok' => true,
                'quantity' => 1,
                'min_order_qty' => 1,
            ]);

        $this->actingAs($customer)->get(route('cart.index'))
            ->assertStatus(200)
            ->assertDontSee('MOQ: 10');

        // Re-enable MOQ from Settings
        $this->actingAs($admin)->post(route('admin.cms.settings.update'), [
            'site_name' => "Shivam's",
            'price_visibility_mode' => 'category_toggle',
            'currency_symbol' => '₹',
            'moq_toggle_submitted' => '1',
            'moq_required' => '1',
        ])->assertRedirect();

        $this->assertSame('1', SiteSetting::getValue('moq_required'));
        CartItem::query()->where('id', $addRes->json('item_id'))->delete();
    }

    public function test_admin_can_configure_category_scroll_speed(): void
    {
        $admin = User::query()->where('role', 'admin')->firstOrFail();

        $this->actingAs($admin)->post(route('admin.cms.settings.update'), [
            'site_name' => "Shivam's",
            'price_visibility_mode' => 'category_toggle',
            'currency_symbol' => '₹',
            'category_scroll_speed' => '15',
        ])->assertRedirect();

        $this->assertSame('15', SiteSetting::getValue('category_scroll_speed'));

        $this->get(route('home'))
            ->assertStatus(200)
            ->assertSee('data-scroll-speed="15"', false);
    }

    public function test_bulk_import_verify_by_model_no_with_column_and_row_selection(): void
    {
        $admin = User::query()->where('role', 'admin')->firstOrFail();
        $charger = Product::query()->where('sku', 'SHV-CHG-045')->firstOrFail();
        $charger->update(['model_number' => 'MOD-CHG-45']);
        $originalChargerPrice = (float) $charger->price;

        // Cable has empty model_number -> should match via SKU fallback in model_number mode
        $cable = Product::query()->where('sku', 'SHV-CBL-065')->firstOrFail();
        $cable->update(['model_number' => null]);
        $originalCableStock = (int) $cable->stock;

        $csvContent = implode("\n", [
            'model No.,wp,stock,warranty',
            'MOD-CHG-45,999,750,2 Years Warranty',
            'SHV-CBL-065,125,999,6 Months Replace',
            'UNKNOWN-MODEL,200,10,1 Year',
        ]);

        $file = UploadedFile::fake()->createWithContent('model_no_update.csv', $csvContent);

        $previewRes = $this->actingAs($admin)->post(route('admin.imports.preview'), [
            'file' => $file,
            'import_mode' => 'price_update',
            'verify_by' => 'model_number',
            'notes' => 'Model No selective update',
        ])->assertStatus(200);

        $previewRes->assertSee('By Model No.')
            ->assertSee('shv-row-affected', false)
            ->assertSee('selected_fields[]', false)
            ->assertSee('selected_rows[]', false)
            ->assertSee('Model No. not found in catalog for update.');

        preg_match('/name="token"\s+value="([^"]+)"/', $previewRes->getContent(), $matches);
        $this->assertNotEmpty($matches[1] ?? null);

        // Admin keeps ONLY row 2 (MOD-CHG-45), unchecks row 3 (SHV-CBL-065),
        // and updates ONLY stock + warranty while leaving wp unchecked
        $stageRes = $this->actingAs($admin)->post(route('admin.imports.confirm-stage'), [
            'token' => $matches[1],
            'selection_submitted' => '1',
            'selected_rows' => [2],
            'selected_fields' => ['stock', 'warranty'],
        ]);

        $batch = ImportBatch::query()->latest('id')->firstOrFail();
        $stageRes->assertRedirect(route('admin.imports.pending', ['batch_id' => $batch->id]));
        $this->assertSame(1, $batch->valid_rows);
        $this->assertSame(1, $batch->error_rows);

        $this->actingAs($admin)
            ->post(route('admin.imports.batch.approve', $batch))
            ->assertRedirect();

        // Charger updated ONLY stock & warranty; price remained untouched
        $chargerFresh = $charger->fresh();
        $this->assertSame(750, (int) $chargerFresh->stock);
        $this->assertSame('2 Years Warranty', $chargerFresh->warranty);
        $this->assertEquals($originalChargerPrice, (float) $chargerFresh->price);

        // Unchecked Cable row stayed completely untouched
        $this->assertSame($originalCableStock, (int) $cable->fresh()->stock);
    }

    public function test_admin_can_rearrange_products_and_order_applies_everywhere(): void
    {
        $admin = User::query()->where('role', 'admin')->firstOrFail();

        $this->actingAs($admin)
            ->get(route('admin.products.arrange'))
            ->assertStatus(200)
            ->assertSee('Arrange Product Display Order')
            ->assertSee('ordered_ids[]', false);

        $cable = Product::query()->where('sku', 'SHV-CBL-065')->firstOrFail();
        $charger = Product::query()->where('sku', 'SHV-CHG-045')->firstOrFail();
        $tws1 = Product::query()->where('sku', 'SHV-TWS-001')->firstOrFail();
        $tws2 = Product::query()->where('sku', 'SHV-TWS-002')->firstOrFail();

        $allIds = Product::query()->ordered()->pluck('id')->all();
        $remaining = array_values(array_diff($allIds, [$cable->id, $charger->id, $tws2->id, $tws1->id]));
        $customOrder = array_merge([$cable->id, $charger->id, $tws2->id, $tws1->id], $remaining);

        $this->actingAs($admin)
            ->post(route('admin.products.arrange.save'), [
                'ordered_ids' => $customOrder,
            ])
            ->assertRedirect(route('admin.products.arrange'));

        $this->assertSame(1, $cable->fresh()->sort_order);
        $this->assertSame(2, $charger->fresh()->sort_order);

        // Homepage All Products follows Categories dropdown sort (Earbuds -> Chargers -> Cables),
        // while honoring custom arrangement within each category
        $homeHtml = $this->get(route('home'))->assertStatus(200)->getContent();
        $gridOffset = strpos($homeHtml, 'id="shvHomeProductsGrid"');
        $this->assertNotFalse($gridOffset);
        $homeTws2Pos = strpos($homeHtml, $tws2->display_model_number, $gridOffset);
        $homeTws1Pos = strpos($homeHtml, $tws1->display_model_number, $gridOffset);
        $homeChargerPos = strpos($homeHtml, $charger->display_model_number, $gridOffset);
        $homeCablePos = strpos($homeHtml, $cable->display_model_number, $gridOffset);
        $this->assertNotFalse($homeTws2Pos);
        $this->assertNotFalse($homeTws1Pos);
        $this->assertNotFalse($homeChargerPos);
        $this->assertNotFalse($homeCablePos);
        $this->assertLessThan($homeTws1Pos, $homeTws2Pos);
        $this->assertLessThan($homeCablePos, $homeChargerPos);

        $catalogHtml = $this->get(route('products.index'))->assertStatus(200)->getContent();
        $this->assertLessThan(strpos($catalogHtml, $charger->sku), strpos($catalogHtml, $cable->sku));

        $suggestions = $this->getJson(route('products.suggestions', ['q' => 'SHV-']))
            ->assertStatus(200)
            ->json();
        $this->assertSame($cable->id, $suggestions[0]['id']);
        $this->assertSame($charger->id, $suggestions[1]['id']);

        $adminHtml = $this->actingAs($admin)->get(route('admin.products.index', ['sort' => 'arranged']))->assertStatus(200)->getContent();
        $this->assertLessThan(strpos($adminHtml, $charger->sku), strpos($adminHtml, $cable->sku));

        $arrangeHtml = $this->actingAs($admin)->get(route('admin.products.arrange'))->assertStatus(200)->getContent();
        $arrangeGridOffset = strpos($arrangeHtml, 'id="shvArrangeGrid"');
        $this->assertNotFalse($arrangeGridOffset);
        $this->assertLessThan(
            strpos($arrangeHtml, $tws1->display_model_number, $arrangeGridOffset),
            strpos($arrangeHtml, $tws2->display_model_number, $arrangeGridOffset)
        );
        $this->assertLessThan(
            strpos($arrangeHtml, $cable->display_model_number, $arrangeGridOffset),
            strpos($arrangeHtml, $charger->display_model_number, $arrangeGridOffset)
        );
    }

    public function test_stock_quantity_visibility_hidden_by_default_and_controlled_by_admin(): void
    {
        $admin = User::query()->where('role', 'admin')->firstOrFail();
        $charger = Product::query()->where('sku', 'SHV-CHG-045')->firstOrFail();
        $charger->update(['stock' => 275]);

        // Guest sees "In Stock" without quantity or "Hidden" label
        $this->get(route('home'))
            ->assertStatus(200)
            ->assertSee('In Stock')
            ->assertDontSee('In Stock (275)')
            ->assertDontSee('Stock Hidden');

        $this->get(route('products.show', $charger->slug))
            ->assertStatus(200)
            ->assertSee('In Stock')
            ->assertDontSee('In Stock (275')
            ->assertDontSee('Stock Hidden');

        // Default customer (even with price_access=true) has stock_access=false -> quantity hidden
        $customer = User::factory()->priceApproved()->create(['stock_access' => false]);

        $this->actingAs($customer)
            ->get(route('products.index'))
            ->assertStatus(200)
            ->assertSee('In Stock')
            ->assertDontSee('In Stock (275)');

        $this->actingAs($customer)
            ->get(route('products.show', $charger->slug))
            ->assertStatus(200)
            ->assertSee('In Stock')
            ->assertDontSee('In Stock (275');

        // Admin enables stock quantity access for customer
        $this->actingAs($admin)
            ->patch(route('admin.customers.toggle-stock-access', $customer))
            ->assertRedirect();

        $this->assertTrue($customer->fresh()->stock_access);

        // Customer now sees In Stock (275) on cards and In Stock (275 Piece) on detail page
        $this->actingAs($customer->fresh())
            ->get(route('products.index'))
            ->assertStatus(200)
            ->assertSee('In Stock (275)');

        $this->actingAs($customer->fresh())
            ->get(route('products.show', $charger->slug))
            ->assertStatus(200)
            ->assertSee('In Stock (275 '.$charger->unit.')');

        // Admin always sees stock quantity on storefront
        $this->actingAs($admin)
            ->get(route('home'))
            ->assertStatus(200)
            ->assertSee('In Stock (275)');
    }

    public function test_product_detail_page_layout_hot_tag_highlights_and_pricing_format(): void
    {
        $sdCard = Product::query()->where('sku', 'SHV-SD-128')->firstOrFail();
        $sdCard->update(['is_hot' => true]);
        $approvedUser = User::factory()->priceApproved()->create(['price_tier' => 'both']);

        $res = $this->actingAs($approvedUser)
            ->get(route('products.show', $sdCard->slug))
            ->assertStatus(200);

        $res->assertSee('shv-pd-hot-badge', false)
            ->assertSee('HOT')
            ->assertSee('High Speed')
            ->assertSee('Up to 100MB/s')
            ->assertSee('Class 10 UHS-I')
            ->assertSee('Waterproof & Shockproof')
            ->assertSeeText('₹480(₹1199)')
            ->assertDontSee('% OFF')
            ->assertSee('shvDescAccordion', false)
            ->assertSee('shvPdTrack', false)
            ->assertSee('data-ajax-cart-box="1"', false)
            ->assertDontSee('shv-pd-dots', false)
            ->assertSee($sdCard->description);

        $sdCard->update(['gallery' => ['uploads/products/prod-charger-45w.svg']]);
        $this->actingAs($approvedUser)
            ->get(route('products.show', $sdCard->slug))
            ->assertStatus(200)
            ->assertSee('shv-pd-dots', false)
            ->assertSee('shv-pd-slide', false);
    }

    public function test_homepage_updates_and_admin_can_toggle_order_now_collections(): void
    {
        // Homepage renders retailer subtitle, tightened New Launches spacing, and updated mobile drawer
        $this->get(route('home'))
            ->assertStatus(200)
            ->assertSee('Get Best Prices &amp; Dedicated Business Support.', false)
            ->assertSee('shv-home-products-section', false)
            ->assertSee('shv-new-launches-section', false)
            ->assertSee('shv-drawer-header', false)
            ->assertSee('shv-drawer-profile', false)
            ->assertSee('Orders')
            ->assertSee(route('account.section', 'orders'), false)
            ->assertSee('shv-drawer-new-badge', false)
            ->assertDontSee('shv-drawer-cart-pill', false)
            ->assertSee('shv-drawer-cat-ribbon', false)
            ->assertSee('shv-drawer-cat-toggle', false)
            ->assertSee('shvDrawerCategoriesCollapse', false)
            ->assertSee('shv-drawer-cat-item', false);

        $admin = User::factory()->admin()->create();
        $this->actingAs($admin)
            ->get(route('home'))
            ->assertStatus(200)
            ->assertSee(route('admin.orders.index'), false);

        // /order-now initially shows all 3 collections
        $this->get(route('order.categories'))
            ->assertStatus(200)
            ->assertSee('ALL ACCESSORIES')
            ->assertSee('Running Schemes')
            ->assertSee('Battery');
        $batteryGroup = PriceGroup::query()->where('slug', 'shivams-battery')->firstOrFail();

        // Admin toggles Battery OFF for /order-now
        $this->actingAs($admin)
            ->patch(route('admin.price-control.toggle-active', $batteryGroup))
            ->assertRedirect();

        $this->assertFalse($batteryGroup->fresh()->is_active);

        // /order-now hides Battery while keeping Accessories and Schemes visible
        $this->get(route('order.categories'))
            ->assertStatus(200)
            ->assertSee('ALL ACCESSORIES')
            ->assertSee('Running Schemes')
            ->assertDontSee('Battery');

        $this->get(route('collections.show', $batteryGroup->slug))
            ->assertStatus(404);

        // Admin toggles Battery back ON
        $this->actingAs($admin)
            ->patch(route('admin.price-control.toggle-active', $batteryGroup))
            ->assertRedirect();

        $this->assertTrue($batteryGroup->fresh()->is_active);

        $this->get(route('order.categories'))
            ->assertStatus(200)
            ->assertSee('Battery');
    }

    public function test_account_ajax_orders_filter_order_detail_profile_photo_and_pdf_design(): void
    {
        $customer = User::factory()->priceApproved()->create([
            'name' => 'Kunal Enterprise',
            'mobile' => '8210614578',
            'email' => 'kunal@example.com',
        ]);

        // Upload profile photo cleanly
        $photo = UploadedFile::fake()->image('avatar.png', 200, 200);
        $this->actingAs($customer)
            ->put(route('account.profile.update'), [
                'name' => 'Kunal Enterprise',
                'mobile' => '8210614578',
                'email' => 'kunal@example.com',
                'business_type' => 'retailer',
                'profile_photo' => $photo,
            ])
            ->assertRedirect();

        $customer->refresh();
        $this->assertNotNull($customer->profile_photo);
        $this->assertFileExists(public_path($customer->profile_photo));

        $this->actingAs($customer)
            ->get(route('account.dashboard'))
            ->assertStatus(200)
            ->assertSee($customer->profile_photo_url, false);

        // Place an order for this customer so /account/orders and /account/orders/{id} render items
        $charger = Product::query()->where('sku', 'SHV-CHG-045')->firstOrFail();
        $this->actingAs($customer)->post(route('cart.add'), ['product_id' => $charger->id, 'quantity' => 5])->assertRedirect();
        $this->actingAs($customer)->post(route('checkout.store'), [
            'customer_name' => 'Kunal Enterprise',
            'shop_name' => 'Kunal Mobile',
            'mobile' => '8210614578',
            'address' => '12 Main Market',
            'city' => 'Patna',
        ])->assertRedirect();

        $order = Order::query()->where('user_id', $customer->id)->latest('id')->firstOrFail();

        // Live AJAX order status filter returns JSON fragment without full layout
        $ajaxRes = $this->actingAs($customer)
            ->getJson(route('account.section', ['section' => 'orders', 'status' => 'Pending', 'ajax' => 1]))
            ->assertStatus(200)
            ->assertJson(['ok' => true, 'count' => 1]);
        $this->assertStringContainsString($order->order_number, $ajaxRes->json('html'));

        // Order detail page matches redesigned Account / Order UI
        $this->actingAs($customer)
            ->get(route('account.orders.show', $order))
            ->assertStatus(200)
            ->assertSee('shv-acct-hero-card', false)
            ->assertSee('shv-acct-kpi-tile', false)
            ->assertSee('Ordered Products')
            ->assertSee('Order Total Summary');

        // PDF renders Customer Details + Order Summary + Category Bar without errors
        $order->load('items.product.category', 'user');
        $pdfHtml = view('pdf.order', [
            'order' => $order,
            'settings' => SiteSetting::getAllCached(),
        ])->render();
        $this->assertStringContainsString('Customer Details', $pdfHtml);
        $this->assertStringContainsString('Order Summary', $pdfHtml);
        $this->assertStringContainsString('CATEGORY 01', $pdfHtml);

        // Remove profile photo works cleanly
        $oldPath = public_path($customer->profile_photo);
        $this->actingAs($customer)
            ->put(route('account.profile.update'), [
                'name' => 'Kunal Enterprise',
                'mobile' => '8210614578',
                'email' => 'kunal@example.com',
                'business_type' => 'retailer',
                'remove_profile_photo' => '1',
            ])
            ->assertRedirect();

        $this->assertNull($customer->fresh()->profile_photo);
        $this->assertFileDoesNotExist($oldPath);
    }

    public function test_about_page_and_navigation_links_in_footer_and_side_menu(): void
    {
        $aboutUrl = route('about');

        $homeResponse = $this->get(route('home'))
            ->assertStatus(200)
            ->assertSee($aboutUrl)
            ->assertSee('About Us');

        $html = $homeResponse->getContent();
        $drawerPos = strpos($html, 'id="shvMobileDrawer"');
        $footerPos = strpos($html, 'id="contact-footer"');
        $this->assertNotFalse($drawerPos);
        $this->assertNotFalse($footerPos);

        $drawerHtml = substr($html, $drawerPos, $footerPos - $drawerPos);
        $footerHtml = substr($html, $footerPos);

        // Verify About Us sits directly after New Launches in both side drawer and footer
        $drawerNewLaunches = strpos($drawerHtml, 'New Launches');
        $drawerAbout = strpos($drawerHtml, 'About Us');
        $this->assertNotFalse($drawerNewLaunches);
        $this->assertNotFalse($drawerAbout);
        $this->assertGreaterThan($drawerNewLaunches, $drawerAbout);

        $footerNewLaunches = strpos($footerHtml, 'New Launches');
        $footerAbout = strpos($footerHtml, 'About Us');
        $this->assertNotFalse($footerNewLaunches);
        $this->assertNotFalse($footerAbout);
        $this->assertGreaterThan($footerNewLaunches, $footerAbout);

        $this->get($aboutUrl)
            ->assertStatus(200)
            ->assertSee("Shivam's")
            ->assertSee('A.N Road Dukh Harni Mandir Gaya 823001')
            ->assertSee('10ABCCS5349C1ZT')
            ->assertSee('SHIVAMS ALL ACCESSORIES')
            ->assertSee('Earbuds / TWS')
            ->assertSee('6 Months Replacement Support');
    }

    public function test_admin_can_configure_banner_sizes_and_checkout_uses_new_design(): void
    {
        $admin = User::query()->where('role', 'admin')->firstOrFail();

        $this->actingAs($admin)
            ->get(route('admin.cms.banners'))
            ->assertStatus(200)
            ->assertSee('Banner Size Controls (Mobile / Tablet / Desktop)')
            ->assertSee('hero_banner_height_mobile', false)
            ->assertSee('collection_banner_height_desktop', false);

        $this->actingAs($admin)
            ->post(route('admin.cms.banners.sizes'), [
                'hero_banner_height_mobile' => 245,
                'hero_banner_height_tablet' => 360,
                'hero_banner_height_desktop' => 500,
                'collection_banner_height_mobile' => 260,
                'collection_banner_height_tablet' => 340,
                'collection_banner_height_desktop' => 420,
            ])
            ->assertRedirect();

        $this->get(route('home'))
            ->assertStatus(200)
            ->assertSee('--shv-hero-h-mobile: 245px;', false)
            ->assertSee('--shv-hero-h-tablet: 360px;', false)
            ->assertSee('--shv-hero-h-desktop: 500px;', false)
            ->assertSee('--shv-col-banner-h-mobile: 260px;', false)
            ->assertSee('--shv-col-banner-h-desktop: 420px;', false);

        $this->get(route('collections.show', 'shivams-all-accessories'))
            ->assertStatus(200)
            ->assertSee('data-dd-title="Filter Category"', false);

        $this->get(route('collections.show', 'shivams-running-schemes'))
            ->assertStatus(200)
            ->assertSee('data-dd-title="Sort Products"', false);

        $customer = User::factory()->create([
            'mobile' => '8111222333',
            'price_access' => true,
            'price_tier' => 'both',
        ]);
        $product = Product::query()->where('sku', 'SHV-TWS-001')->firstOrFail();
        $this->actingAs($customer)
            ->post(route('cart.add'), [
                'product_id' => $product->id,
                'quantity' => 2,
            ])
            ->assertRedirect();

        $this->actingAs($customer)
            ->get(route('checkout.index'))
            ->assertStatus(200)
            ->assertSee('shv-checkout-shell', false)
            ->assertSee('Submit Your Order')
            ->assertDontSee('(No Online Payment)')
            ->assertSee('Continue to Order Items')
            ->assertSee('Confirm &amp; Submit Order', false)
            ->assertSee('shv-chk-total-bar', false);

        $css = file_get_contents(public_path('css/shivams.css'));
        $this->assertNotFalse($css);
        $this->assertStringNotContainsString("@media (max-width: 375px) {\n    .shv-hero-media", $css);
    }

    public function test_orders_hidden_kpi_explore_categories_and_category_page_header(): void
    {
        // 1. Explore Categories showcase linked from Homepage Explore Products
        $exploreUrl = route('explore.categories');
        $this->get(route('home'))
            ->assertStatus(200)
            ->assertSee($exploreUrl)
            ->assertSee('shv-home-cat-section', false);

        $this->get($exploreUrl)
            ->assertStatus(200)
            ->assertSee('Shop by Category')
            ->assertSee('shv-explore-cat-grid', false)
            ->assertSee('Earbuds / TWS')
            ->assertSee('Neckbands');

        // 2. Category page removes collapsible Categories sidebar card and shows slim Category Hero
        $this->get(route('categories.show', 'neckbands'))
            ->assertStatus(200)
            ->assertDontSee('shvCatalogCategoriesCollapse', false)
            ->assertDontSee("SHIVAM'S CATEGORY SHOWCASE")
            ->assertDontSee('Active Product(s)')
            ->assertSee('shv-cat-page-hero', false)
            ->assertSee('Neckbands');

        // 3. Orders page removes "placed with your account" and hides Quantity & Total Amount when any price is hidden
        $customer = User::factory()->create([
            'mobile' => '8122334455',
            'price_access' => false,
        ]);
        $product = Product::query()->where('sku', 'SHV-CHG-045')->firstOrFail();

        $this->actingAs($customer)
            ->post(route('cart.add'), ['product_id' => $product->id, 'quantity' => 5])
            ->assertRedirect();

        $this->actingAs($customer)
            ->post(route('checkout.store'), [
                'customer_name' => 'Hidden Price User',
                'mobile' => '8122334455',
                'address' => '10 Market Lane',
            ])
            ->assertRedirect();

        $ordersRes = $this->actingAs($customer)
            ->get(route('account.section', 'orders'))
            ->assertStatus(200)
            ->assertDontSee('order(s) placed with your account')
            ->assertSee('Total Quantity')
            ->assertSee('Total Amount')
            ->assertSee('Hidden');

        $html = $ordersRes->getContent();
        $this->assertEquals(2, substr_count($html, 'text-muted">Hidden</div>'));

        // Once Admin enables WP & RP Both on this customer, KPI totals display even with an older Quote Pending order
        $admin = User::query()->where('role', 'admin')->firstOrFail();
        $this->actingAs($admin)
            ->patch(route('admin.customers.price-tier', $customer), [
                'price_tier' => 'both',
            ])
            ->assertRedirect();

        $approvedRes = $this->actingAs($customer->fresh())
            ->get(route('account.section', 'orders'))
            ->assertStatus(200)
            ->assertSee($exploreUrl)
            ->assertSee('Browse Catalog');
        $this->assertEquals(0, substr_count($approvedRes->getContent(), 'text-muted">Hidden</div>'));

        // Product detail page does not display Wholesale Price (WP) or Retail Price (RP) badge pills beside the price
        $this->actingAs($admin)
            ->patch(route('admin.customers.price-tier', $customer), ['price_tier' => 'wp'])
            ->assertRedirect();
        $this->actingAs($customer->fresh())
            ->get(route('products.show', $product->slug))
            ->assertStatus(200)
            ->assertDontSee('Wholesale Price (WP)')
            ->assertDontSee('Retail Price (RP)');
    }

    public function test_explore_products_banner_slider_order_success_design_and_multi_photo_upload(): void
    {
        $admin = User::query()->where('role', 'admin')->firstOrFail();

        // 1. Explore Products Top Slider Banner creation + rendering
        $this->actingAs($admin)
            ->post(route('admin.cms.banners.store'), [
                'target_placement' => 'explore_products',
                'title' => 'Explore Top Slide 1',
                'selected_image' => 'uploads/banners/hero-eb30.jpg',
                'sort_order' => 1,
                'is_active' => '1',
            ])
            ->assertRedirect(route('admin.cms.banners'));

        $this->actingAs($admin)
            ->post(route('admin.cms.banners.store'), [
                'target_placement' => 'explore_products',
                'title' => 'Explore Top Slide 2',
                'selected_image' => 'uploads/banners/hero-nb30.jpg',
                'sort_order' => 2,
                'is_active' => '1',
            ])
            ->assertRedirect(route('admin.cms.banners'));

        $this->actingAs($admin)
            ->get(route('admin.cms.banners'))
            ->assertStatus(200)
            ->assertSee('Explore Products Top Slider');

        $this->get(route('explore.categories'))
            ->assertStatus(200)
            ->assertSee('data-shv-slider', false)
            ->assertSee('data-shv-slider-dots', false)
            ->assertSee('hero-eb30.jpg')
            ->assertSee('hero-nb30.jpg');

        // 2. Redesigned Order Submitted Success Page
        $customer = User::factory()->priceApproved()->create([
            'name' => 'Kunal',
            'shop_name' => 'shop',
            'mobile' => '8210614578',
            'address' => 'gaya',
        ]);
        $product = Product::query()->where('sku', 'SHV-TWS-001')->firstOrFail();
        $this->actingAs($customer)
            ->post(route('cart.add'), ['product_id' => $product->id, 'quantity' => 2])
            ->assertRedirect();
        $this->actingAs($customer)
            ->post(route('checkout.store'), [
                'customer_name' => 'Kunal',
                'shop_name' => 'shop',
                'mobile' => '8210614578',
                'address' => 'gaya',
            ])
            ->assertRedirect();

        $order = Order::query()->where('user_id', $customer->id)->latest('id')->firstOrFail();
        $this->actingAs($customer)
            ->get(route('orders.success', $order->order_number))
            ->assertStatus(200)
            ->assertSee('shv-success-shell', false)
            ->assertSee('Order Submitted')
            ->assertSee('Successfully!')
            ->assertSee('Order Reference')
            ->assertSee($order->order_number)
            ->assertSee('Download Order PDF')
            ->assertSee('View Order Details')
            ->assertSee('Continue Browsing')
            ->assertSee('Delivery Address:');

        // 3. Multi-photo upload on Product form (direct gallery_files[] + existing gallery_images[])
        $this->actingAs($admin)
            ->get(route('admin.products.edit', $product))
            ->assertStatus(200)
            ->assertSee('name="gallery_files[]"', false)
            ->assertSee('multiple', false);

        $file1 = UploadedFile::fake()->image('angle1.png', 300, 300);
        $file2 = UploadedFile::fake()->image('angle2.png', 300, 300);

        $this->actingAs($admin)
            ->put(route('admin.products.update', $product), [
                'category_id' => $product->category_id,
                'price_group_id' => $product->price_group_id,
                'sku' => $product->sku,
                'name' => $product->name,
                'price' => $product->price,
                'stock' => $product->stock,
                'min_order_qty' => $product->min_order_qty,
                'unit' => $product->unit,
                'is_active' => '1',
                'gallery_files' => [$file1, $file2],
            ])
            ->assertRedirect(route('admin.products.index'));

        $product->refresh();
        $this->assertIsArray($product->gallery);
        $this->assertCount(2, $product->gallery);

        $showRes = $this->get(route('products.show', $product->slug))->assertStatus(200);
        foreach ($product->gallery as $path) {
            $showRes->assertSee($path, false);
            @unlink(public_path($path));
        }
    }

    public function test_view_all_link_explore_and_live_unique_visitor_counter(): void
    {
        // Homepage "View All" pill links directly to Explore Products page
        $homeHtml = $this->get(route('home'))
            ->assertStatus(200)
            ->assertSee('visitor-ping-url', false)
            ->getContent();
        $this->assertStringContainsString(
            '<a href="'.route('explore.categories').'" class="shv-btn-outline shv-view-all-pill">',
            $homeHtml
        );

        // Two distinct unique visitors tracked once each across repeated hits & ping
        $this->withCookie('shv_vid', 'visitor-alpha-1')->get(route('home'))->assertStatus(200);
        $this->withCookie('shv_vid', 'visitor-alpha-1')->get(route('products.index'))->assertStatus(200);
        $this->withCookie('shv_vid', 'visitor-beta-2')
            ->postJson(route('visitor.ping'))
            ->assertStatus(200)
            ->assertJson(['ok' => true]);

        $admin = User::query()->where('role', 'admin')->firstOrFail();

        $this->actingAs($admin)
            ->get(route('admin.dashboard'))
            ->assertStatus(200)
            ->assertSee('Live Visitors:')
            ->assertSee('id="shvLiveVisitorsCount"', false);

        $liveRes = $this->actingAs($admin)
            ->getJson(route('admin.live-visitors'))
            ->assertStatus(200);
        $this->assertGreaterThanOrEqual(2, (int) $liveRes->json('count'));
    }

    public function test_homepage_category_filter_loads_category_products_beyond_page_one_and_supports_partial_ajax(): void
    {
        $otherCategory = Category::query()->firstOrFail();
        $keypadCategory = Category::factory()->create([
            'name' => 'Keypad Charger',
            'slug' => 'keypad-charger',
            'is_active' => true,
        ]);
        $emptyCategory = Category::factory()->create([
            'name' => 'Empty Category',
            'slug' => 'empty-category',
            'is_active' => true,
        ]);

        // Ensure at least 12 featured products exist ahead of the new Keypad Charger products
        Product::factory()->count(13)->create([
            'category_id' => $otherCategory->id,
            'is_active' => true,
            'is_featured' => true,
            'sort_order' => 1,
        ]);

        // Create 14 active Keypad Charger products (sort_order=0 so they sit after page 1 of All Products)
        $keypadProducts = Product::factory()->count(14)->create([
            'category_id' => $keypadCategory->id,
            'is_active' => true,
            'is_featured' => true,
            'sort_order' => 0,
        ]);
        $firstKeypad = $keypadProducts->first();
        $lastKeypad = $keypadProducts->last();

        // Unfiltered page 1 does NOT include the newly added Keypad Charger products
        $this->get(route('home'))
            ->assertStatus(200)
            ->assertDontSee($firstKeypad->sku);

        // Selecting Keypad Charger on homepage queries that category server-side and shows them on page 1
        $filteredRes = $this->get(route('home', ['category' => $keypadCategory->slug]))
            ->assertStatus(200)
            ->assertSee('id="shvHomeProductsGrid"', false)
            ->assertSee($firstKeypad->sku)
            ->assertSee('category=keypad-charger&amp;page=2#home-products', false)
            ->assertDontSee($lastKeypad->sku);

        // AJAX partial endpoint returns just the #home-products inner markup cleanly
        $this->get(route('home', ['category' => $keypadCategory->slug]), [
            'X-Home-Products-Partial' => '1',
            'X-Requested-With' => 'XMLHttpRequest',
        ])
            ->assertStatus(200)
            ->assertSee('id="shvHomeProductsGrid"', false)
            ->assertSee($firstKeypad->sku)
            ->assertDontSee('<!DOCTYPE html>', false);

        // Page 2 of Keypad Charger shows the remaining 2 products
        $this->get(route('home', ['category' => $keypadCategory->slug, 'page' => 2]))
            ->assertStatus(200)
            ->assertSee($lastKeypad->sku);

        // Empty category keeps the #home-products section and filter strip visible with empty notice
        $this->get(route('home', ['category' => $emptyCategory->slug]))
            ->assertStatus(200)
            ->assertSee('id="shvHomeCatFilter"', false)
            ->assertSee('id="shvHomeFilterEmpty"', false)
            ->assertSee('No active products found in '.$emptyCategory->name.'.');
    }

    public function test_admin_products_catalog_defaults_to_newly_added_products_last_with_sort_options(): void
    {
        $admin = User::query()->where('role', 'admin')->firstOrFail();
        $firstCategory = Category::query()->orderBy('sort_order')->orderBy('id')->firstOrFail();
        $lastCategory = Category::query()->orderByDesc('sort_order')->orderByDesc('id')->firstOrFail();
        $firstInCategory = Product::query()
            ->where('category_id', $firstCategory->id)
            ->orderBy('created_at')
            ->orderBy('id')
            ->firstOrFail();
        $firstInLastCategory = Product::query()
            ->where('category_id', $lastCategory->id)
            ->orderBy('created_at')
            ->orderBy('id')
            ->first();

        // Add enough products in the last category + first category so page 2 contains newer products
        Product::factory()->count(15)->create([
            'category_id' => $firstCategory->id,
            'is_active' => true,
            'sort_order' => 0,
        ]);

        $newestProduct = Product::factory()->create([
            'category_id' => $lastCategory->id,
            'sku' => 'SHV-NEW-LAST-999',
            'name' => 'Newest Product Should Appear Last',
            'is_active' => true,
            'is_featured' => true,
            'sort_order' => 1,
            'created_at' => now()->addMinute(),
            'updated_at' => now()->addMinute(),
        ]);

        // Default admin products listing follows Categories dropdown order, with newer products later
        $page1 = $this->actingAs($admin)
            ->get(route('admin.products.index'))
            ->assertStatus(200)
            ->assertSee('Category Order (Default)')
            ->assertSee($firstInCategory->sku)
            ->assertDontSee($newestProduct->sku);

        $this->assertStringContainsString('<option value="category_order" selected>', $page1->getContent());

        // Switching sort option to Newly Added Last puts oldest across all categories first and newest on page 2
        $this->actingAs($admin)
            ->get(route('admin.products.index', ['sort' => 'oldest', 'page' => 2]))
            ->assertStatus(200)
            ->assertSee($newestProduct->sku);

        // Switching sort option to Newest First shows the newly added product first on page 1
        $this->actingAs($admin)
            ->get(route('admin.products.index', ['sort' => 'latest']))
            ->assertStatus(200)
            ->assertSee($newestProduct->sku)
            ->assertDontSee($firstInCategory->sku);

        // Switching sort option to Custom Arrangement respects sort_order=1 first
        $this->actingAs($admin)
            ->get(route('admin.products.index', ['sort' => 'arranged']))
            ->assertStatus(200)
            ->assertSee($newestProduct->sku);

        // Homepage All Products also sorts by Categories dropdown order even when later category has sort_order=1
        $homeHtml = $this->get(route('home'))->assertStatus(200)->getContent();
        $gridOffset = strpos($homeHtml, 'id="shvHomeProductsGrid"');
        $this->assertNotFalse($gridOffset);
        $this->assertNotFalse(strpos($homeHtml, $firstInCategory->display_model_number, $gridOffset));
        if ($firstInLastCategory) {
            $posFirst = strpos($homeHtml, $firstInCategory->display_model_number, $gridOffset);
            $posLast = strpos($homeHtml, $firstInLastCategory->display_model_number, $gridOffset);
            if ($posLast !== false) {
                $this->assertLessThan($posLast, $posFirst);
            }
        }
        $this->assertFalse(strpos($homeHtml, $newestProduct->display_model_number, $gridOffset));
    }

    public function test_bulk_import_keeps_unmatched_category_null_without_auto_creating_and_category_merge_works(): void
    {
        $admin = User::query()->where('role', 'admin')->firstOrFail();
        $existingCharger = Product::query()->where('sku', 'SHV-CHG-045')->firstOrFail();
        $originalCategoryId = $existingCharger->category_id;

        $csvContent = implode("\n", [
            'sku,name,category,wp,rp,stock,unit',
            'SHV-UNMATCHED-1,Mystery Unmatched Charger,AC ANDROID SERIES,120,150,50,Piece',
            'SHV-CHG-045,Shivam 45W GaN Charger Updated,UNKNOWN SERIES,510,1399,420,Piece',
        ]);
        $file = UploadedFile::fake()->createWithContent('unmatched_categories.csv', $csvContent);

        $previewRes = $this->actingAs($admin)
            ->post(route('admin.imports.preview'), [
                'file' => $file,
                'import_mode' => 'mixed',
            ])
            ->assertStatus(200)
            ->assertSee('Unmatched');

        preg_match('/name="token"\s+value="([^"]+)"/', $previewRes->getContent(), $matches);
        $this->assertNotEmpty($matches[1] ?? null);

        $this->actingAs($admin)
            ->post(route('admin.imports.confirm-stage'), ['token' => $matches[1]])
            ->assertRedirect();

        $batch = ImportBatch::query()->latest('id')->firstOrFail();
        $this->actingAs($admin)
            ->post(route('admin.imports.batch.approve', $batch))
            ->assertRedirect();

        // Neither unmatched category was auto-created
        $this->assertFalse(Category::query()->where('slug', 'ac-android-series')->exists());
        $this->assertFalse(Category::query()->where('slug', 'unknown-series')->exists());

        // New product has null category_id; existing product keeps its original category_id
        $newProduct = Product::query()->where('sku', 'SHV-UNMATCHED-1')->firstOrFail();
        $this->assertNull($newProduct->category_id);
        $this->assertSame($originalCategoryId, $existingCharger->fresh()->category_id);

        // Admin Products filter "uncategorized" lists only null-category products
        $this->actingAs($admin)
            ->get(route('admin.products.index', ['category_id' => 'uncategorized']))
            ->assertStatus(200)
            ->assertSee('SHV-UNMATCHED-1')
            ->assertDontSee('SHV-CHG-045');

        // Admin Category Merge moves products into target category and removes the duplicate category
        $dupCat = Category::factory()->create(['name' => 'Duplicate Cat', 'slug' => 'duplicate-cat']);
        $targetCat = Category::query()->where('slug', 'chargers')->firstOrFail();
        $newProduct->update(['category_id' => $dupCat->id]);

        $this->actingAs($admin)
            ->post(route('admin.categories.merge', $dupCat), ['target_category_id' => $targetCat->id])
            ->assertRedirect(route('admin.categories.index'));

        $this->assertFalse(Category::query()->where('id', $dupCat->id)->exists());
        $this->assertSame($targetCat->id, $newProduct->fresh()->category_id);

        // Cleanup migration merges ac-android-series -> ac-android-charger, power-bank -> powerbanks, dc-android-series -> null
        $acChargerCat = Category::factory()->create(['name' => 'AC Android Charger', 'slug' => 'ac-android-charger']);
        $acSeriesCat = Category::factory()->create(['name' => 'AC ANDROID SERIES', 'slug' => 'ac-android-series']);
        $powerBankDupCat = Category::factory()->create(['name' => 'POWER BANK', 'slug' => 'power-bank']);
        $dcSeriesCat = Category::factory()->create(['name' => 'DC ANDROID SERIES', 'slug' => 'dc-android-series']);

        $acProd = Product::factory()->create(['category_id' => $acSeriesCat->id]);
        $pbProd = Product::factory()->create(['category_id' => $powerBankDupCat->id]);
        $dcProd = Product::factory()->create(['category_id' => $dcSeriesCat->id]);

        $migration = require database_path('migrations/2026_12_14_074616_merge_auto_created_categories_into_existing.php');
        $migration->up();

        $powerbanksCat = Category::query()->where('slug', 'powerbanks')->firstOrFail();
        $this->assertFalse(Category::query()->whereIn('slug', ['ac-android-series', 'power-bank', 'dc-android-series'])->exists());
        $this->assertSame($acChargerCat->id, $acProd->fresh()->category_id);
        $this->assertSame($powerbanksCat->id, $pbProd->fresh()->category_id);
        $this->assertNull($dcProd->fresh()->category_id);
    }

    public function test_admin_products_export_page_and_custom_exports_in_xlsx_csv_pdf_xls_and_json(): void
    {
        $admin = User::query()->where('role', 'admin')->firstOrFail();
        $chargersCat = Category::query()->where('slug', 'chargers')->firstOrFail();
        $cablesCat = Category::query()->where('slug', 'cables')->firstOrFail();

        $chargerProduct = Product::query()->where('category_id', $chargersCat->id)->firstOrFail();
        $cableProduct = Product::query()->where('category_id', $cablesCat->id)->firstOrFail();
        $uncatProduct = Product::factory()->create([
            'category_id' => null,
            'sku' => 'SHV-UNCAT-EXP',
            'name' => 'Uncategorized Export Item',
            'price' => 199.00,
        ]);

        // Products catalog shows Export button linking to export page
        $this->actingAs($admin)
            ->get(route('admin.products.index'))
            ->assertStatus(200)
            ->assertSee(route('admin.products.export.index'), false)
            ->assertSee('Export');

        // Export builder page renders categories, customizable fields, and Export As formats
        $this->actingAs($admin)
            ->get(route('admin.products.export.index'))
            ->assertStatus(200)
            ->assertSee('Export Excel (.xlsx)')
            ->assertSee('Export As')
            ->assertSee('CSV (.csv)')
            ->assertSee('PDF (.pdf)')
            ->assertSee('Excel 97-2003 (.xls)')
            ->assertSee('JSON (.json)');

        // Live preview endpoint filters to selected category + uncategorized and honors field order
        $previewJson = $this->actingAs($admin)
            ->postJson(route('admin.products.export.preview'), [
                'category_scope' => 'selected',
                'categories' => [(string) $chargersCat->id, 'uncategorized'],
                'fields' => ['name', 'sku', 'price'],
                'header_style' => 'import',
                'include_serial' => '1',
            ])
            ->assertStatus(200)
            ->json();

        $this->assertSame(['s_no', 'name', 'sku', 'wp'], $previewJson['headers']);
        $expectedCount = Product::query()
            ->where('category_id', $chargersCat->id)
            ->orWhereNull('category_id')
            ->count();
        $this->assertSame($expectedCount, $previewJson['count']);

        $basePayload = [
            'category_scope' => 'selected',
            'categories' => [(string) $chargersCat->id],
            'fields' => ['sku', 'name', 'price'],
            'header_style' => 'import',
            'boolean_format' => 'binary',
            'filename' => 'custom-chargers-export',
        ];

        // 1. Excel (.xlsx) download contains selected category & custom column order
        $xlsxRes = $this->actingAs($admin)
            ->post(route('admin.products.export.download'), array_merge($basePayload, ['format' => 'xlsx']))
            ->assertStatus(200);
        $xlsxPath = $xlsxRes->getFile()->getPathname();
        $spreadsheet = IOFactory::load($xlsxPath);
        $sheetRows = $spreadsheet->getActiveSheet()->toArray(null, true, true, false);
        $this->assertSame(['sku', 'name', 'wp'], $sheetRows[0]);
        $skusInXlsx = array_column(array_slice($sheetRows, 1), 0);
        $this->assertContains($chargerProduct->sku, $skusInXlsx);
        $this->assertNotContains($cableProduct->sku, $skusInXlsx);
        $this->assertNotContains($uncatProduct->sku, $skusInXlsx);

        // 2. CSV (.csv) download
        $csvRes = $this->actingAs($admin)
            ->post(route('admin.products.export.download'), array_merge($basePayload, ['format' => 'csv']))
            ->assertStatus(200);
        $csvContent = File::get($csvRes->getFile()->getPathname());
        $this->assertStringContainsString($chargerProduct->sku, $csvContent);
        $this->assertStringNotContainsString($cableProduct->sku, $csvContent);

        // 3. PDF (.pdf) download
        $pdfRes = $this->actingAs($admin)
            ->post(route('admin.products.export.download'), array_merge($basePayload, ['format' => 'pdf', 'header_style' => 'readable']))
            ->assertStatus(200)
            ->assertHeader('Content-Type', 'application/pdf');
        $this->assertStringStartsWith('%PDF', $pdfRes->getContent());

        // 4. Legacy Excel (.xls) download
        $this->actingAs($admin)
            ->post(route('admin.products.export.download'), array_merge($basePayload, ['format' => 'xls']))
            ->assertStatus(200);

        // 5. JSON (.json) download
        $jsonRes = $this->actingAs($admin)
            ->post(route('admin.products.export.download'), array_merge($basePayload, ['format' => 'json', 'header_style' => 'readable']))
            ->assertStatus(200);
        $decoded = json_decode($jsonRes->getContent(), true);
        $this->assertIsArray($decoded);
        $this->assertNotEmpty($decoded);
        $this->assertSame(['sku', 'name', 'price'], array_keys($decoded[0]));
        $this->assertContains($chargerProduct->sku, array_column($decoded, 'sku'));
        $this->assertNotContains($cableProduct->sku, array_column($decoded, 'sku'));
    }

    public function test_hot_tag_is_non_default_and_controlled_via_admin_product_edit(): void
    {
        $admin = User::factory()->admin()->create();
        $category = Category::query()->firstOrFail();

        // Creating a featured product without selecting HOT keeps is_hot = false by default
        $this->actingAs($admin)
            ->post(route('admin.products.store'), [
                'name' => 'HOT Tag Controlled Charger',
                'sku' => 'SHV-HOT-CTRL-01',
                'category_id' => $category->id,
                'price' => 199,
                'stock' => 25,
                'unit' => 'Piece',
                'min_order_qty' => 1,
                'is_featured' => 1,
                'is_active' => 1,
            ])
            ->assertRedirect(route('admin.products.index'));

        $product = Product::query()->where('sku', 'SHV-HOT-CTRL-01')->firstOrFail();
        $this->assertFalse($product->is_hot);
        $this->assertTrue($product->is_featured);

        // Storefront product detail & category page must NOT render HOT by default even when featured
        $this->get(route('products.show', $product->slug))
            ->assertStatus(200)
            ->assertDontSee('shv-pd-hot-badge', false);

        $this->get(route('categories.show', $category->slug))
            ->assertStatus(200)
            ->assertSee($product->name)
            ->assertDontSee('shv-ribbon-hot', false);

        // Admin edit page renders the HOT Tag Badge switch
        $this->actingAs($admin)
            ->get(route('admin.products.edit', $product))
            ->assertStatus(200)
            ->assertSee('HOT Tag Badge')
            ->assertSee('name="is_hot"', false);

        // Enabling HOT in product edit displays HOT tag on card, detail page, and admin catalog
        $this->actingAs($admin)
            ->put(route('admin.products.update', $product), [
                'name' => $product->name,
                'sku' => $product->sku,
                'category_id' => $category->id,
                'price' => 199,
                'stock' => 25,
                'unit' => 'Piece',
                'min_order_qty' => 1,
                'is_featured' => 1,
                'is_hot' => 1,
                'is_active' => 1,
            ])
            ->assertRedirect(route('admin.products.index'));

        $this->assertTrue($product->fresh()->is_hot);

        $this->get(route('products.show', $product->slug))
            ->assertStatus(200)
            ->assertSee('shv-pd-hot-badge', false)
            ->assertSee('HOT');

        $this->get(route('categories.show', $category->slug))
            ->assertStatus(200)
            ->assertSee('shv-ribbon-hot', false);

        $this->actingAs($admin)
            ->get(route('admin.products.index', ['search' => $product->sku]))
            ->assertStatus(200)
            ->assertSee('badge-danger">HOT<', false);

        // Disabling HOT in product edit removes the HOT badge again
        $this->actingAs($admin)
            ->put(route('admin.products.update', $product), [
                'name' => $product->name,
                'sku' => $product->sku,
                'category_id' => $category->id,
                'price' => 199,
                'stock' => 25,
                'unit' => 'Piece',
                'min_order_qty' => 1,
                'is_featured' => 1,
                'is_active' => 1,
            ])
            ->assertRedirect(route('admin.products.index'));

        $this->assertFalse($product->fresh()->is_hot);

        $this->get(route('products.show', $product->slug))
            ->assertStatus(200)
            ->assertDontSee('shv-pd-hot-badge', false);

        $this->get(route('categories.show', $category->slug))
            ->assertStatus(200)
            ->assertDontSee('shv-ribbon-hot', false);
    }

    public function test_admin_meta_data_settings_favicon_social_cards_sitemap_and_seo_rendering(): void
    {
        $admin = User::factory()->admin()->create();
        $category = Category::query()->active()->firstOrFail();
        $activeProduct = Product::query()->active()->firstOrFail();
        $inactiveProduct = Product::factory()->create([
            'category_id' => $category->id,
            'is_active' => false,
        ]);

        // Admin Site Settings shows the Meta Data & SEO Settings tab, WhatsApp/X, Favicon, and Sitemap Copy box
        $this->actingAs($admin)
            ->get(route('admin.cms.settings', ['tab' => 'seo']))
            ->assertStatus(200)
            ->assertSee('Meta Data &amp; SEO Settings', false)
            ->assertSee('WhatsApp / Open Graph Title')
            ->assertSee('X (Twitter) Card')
            ->assertSee('Browser Tab Favicon')
            ->assertSee('XML Sitemap &amp; Crawlers', false)
            ->assertSee(url('/sitemap.xml'), false);

        $favicon = UploadedFile::fake()->image('favicon.png', 32, 32);
        $ogImage = UploadedFile::fake()->image('og-banner.jpg', 1200, 630);
        $twImage = UploadedFile::fake()->image('tw-banner.jpg', 1200, 628);

        try {
            $this->actingAs($admin)
                ->post(route('admin.cms.settings.update'), [
                    'active_tab' => 'seo',
                    'site_name' => "Shivam's",
                    'price_visibility_mode' => 'category_toggle',
                    'currency_symbol' => '₹',
                    'seo_toggles_submitted' => '1',
                    'seo_meta_title' => 'Shivams India Wholesale Hub',
                    'seo_title_suffix' => 'Shivams B2B',
                    'seo_meta_description' => 'Fast chargers, cables, earphones and accessories direct from Shivams factory supply.',
                    'seo_meta_keywords' => 'fast charger, data cable, mobile accessories',
                    'seo_robots_index' => 'index',
                    'seo_theme_color' => '#D91E2A',
                    'seo_canonical_enabled' => '1',
                    'seo_schema_enabled' => '1',
                    'seo_auto_product_meta' => '1',
                    'og_title' => 'Shivams WhatsApp Catalog',
                    'og_description' => 'Tap to browse wholesale accessories directly on Shivams.',
                    'og_type' => 'website',
                    'og_locale' => 'en_IN',
                    'twitter_card_type' => 'summary_large_image',
                    'twitter_site' => '@shivamsglobe',
                    'twitter_title' => 'Shivams Official X Showcase',
                    'twitter_description' => 'Explore latest mobile accessories on X.',
                    'seo_google_verification' => 'google-verify-abc123',
                    'seo_bing_verification' => 'bing-verify-xyz789',
                    'site_favicon' => $favicon,
                    'og_image' => $ogImage,
                    'twitter_image' => $twImage,
                ])
                ->assertRedirect(route('admin.cms.settings', ['tab' => 'seo']));

            $faviconPath = SiteSetting::getValue('site_favicon');
            $ogPath = SiteSetting::getValue('og_image');
            $twPath = SiteSetting::getValue('twitter_image');

            $this->assertNotEmpty($faviconPath);
            $this->assertNotEmpty($ogPath);
            $this->assertNotEmpty($twPath);

            // Homepage renders core SEO, WhatsApp/Open Graph, X/Twitter, Favicon, Verification, Canonical & Organization Schema
            $homeRes = $this->get(route('home'))->assertStatus(200);
            $homeRes->assertSee('<title>Shivams India Wholesale Hub</title>', false)
                ->assertSee('content="Fast chargers, cables, earphones and accessories direct from Shivams factory supply."', false)
                ->assertSee('name="google-site-verification" content="google-verify-abc123"', false)
                ->assertSee('name="msvalidate.01" content="bing-verify-xyz789"', false)
                ->assertSee('<link rel="icon" href="'.asset($faviconPath).'"', false)
                ->assertSee('<link rel="canonical" href="'.route('home').'"', false)
                ->assertSee('property="og:title" content="Shivams WhatsApp Catalog"', false)
                ->assertSee('property="og:image" content="'.asset($ogPath).'"', false)
                ->assertSee('name="twitter:site" content="@shivamsglobe"', false)
                ->assertSee('name="twitter:title" content="Shivams Official X Showcase"', false)
                ->assertSee('name="twitter:image" content="'.asset($twPath).'"', false)
                ->assertSee('"@type":"Organization"', false)
                ->assertSee('"@type":"WebSite"', false);

            // Product page auto-overrides + custom meta_title/meta_description & Schema.org Product JSON-LD
            $activeProduct->update([
                'meta_title' => 'Custom Product SEO Title',
                'meta_description' => 'Custom Product WhatsApp & Google snippet description.',
            ]);

            $pdRes = $this->get(route('products.show', $activeProduct->slug))->assertStatus(200);
            $pdRes->assertSee('<title>Custom Product SEO Title</title>', false)
                ->assertSee('content="Custom Product WhatsApp &amp; Google snippet description."', false)
                ->assertSee('property="og:type" content="product"', false)
                ->assertSee('<link rel="canonical" href="'.route('products.show', $activeProduct->slug).'"', false)
                ->assertSee('"@type":"Product"', false)
                ->assertSee('"@type":"BreadcrumbList"', false);

            // Dynamic XML Sitemap includes active products & categories, excludes inactive products
            $sitemapRes = $this->get(route('seo.sitemap'))->assertStatus(200);
            $this->assertStringContainsString('xml', (string) $sitemapRes->headers->get('Content-Type'));
            $sitemapXml = $sitemapRes->getContent();
            $this->assertStringContainsString(route('home'), $sitemapXml);
            $this->assertStringContainsString(route('categories.show', $category->slug), $sitemapXml);
            $this->assertStringContainsString(route('products.show', $activeProduct->slug), $sitemapXml);
            $this->assertStringNotContainsString(route('products.show', $inactiveProduct->slug), $sitemapXml);

            // Dynamic robots.txt serves Sitemap URL and switches to Disallow: / on noindex
            $robotsRes = $this->get(route('seo.robots'))->assertStatus(200);
            $this->assertStringContainsString('Sitemap: '.url('/sitemap.xml'), $robotsRes->getContent());

            SiteSetting::setValue('seo_robots_index', 'noindex', 'seo');
            $robotsNoIndex = $this->get(route('seo.robots'))->assertStatus(200);
            $this->assertStringContainsString('Disallow: /', $robotsNoIndex->getContent());
            $this->get(route('home'))->assertStatus(200)->assertSee('content="noindex, nofollow"', false);
        } finally {
            foreach ([SiteSetting::getValue('site_favicon'), SiteSetting::getValue('og_image'), SiteSetting::getValue('twitter_image')] as $uploadedPath) {
                if (! empty($uploadedPath) && File::exists(public_path(ltrim($uploadedPath, '/')))) {
                    File::delete(public_path(ltrim($uploadedPath, '/')));
                }
            }
        }
    }

    public function test_analytics_excludes_unverified_js_less_hits_and_reconciles_state_visitors(): void
    {
        $admin = User::factory()->admin()->create();
        VisitorPageView::query()->delete();

        // 1. JS-less single GET (no cookie, no visitor.ping) stays unverified and is excluded from Unique Visitors & Live Visitors
        $this->get(route('home'))->assertStatus(200);
        $this->assertEquals(1, VisitorPageView::query()->where('is_verified', false)->count());
        $this->assertEquals(0, VisitorPageView::query()->where('is_verified', true)->count());

        // 2. Real browser GET + JS heartbeat (with Cloudflare proxy state header) marks session verified
        $resWb = $this->withUnencryptedCookie('shv_vid', 'wb-human-1')
            ->withHeaders(['CF-IPCountry' => 'IN', 'CF-Region' => 'West Bengal'])
            ->get(route('home'))
            ->assertStatus(200);

        $wbView = VisitorPageView::query()->where('visitor_id', 'wb-human-1')->latest('id')->firstOrFail();
        $this->withUnencryptedCookie('shv_vid', 'wb-human-1')
            ->withHeaders(['CF-IPCountry' => 'IN', 'CF-Region' => 'West Bengal'])
            ->postJson(route('visitor.ping'), ['view_id' => $wbView->id, 'delta_seconds' => 15])
            ->assertStatus(200);

        // 3. Verified human visitor without resolved GeoIP state still appears under Unknown / Outside India
        $this->flushHeaders();
        $this->withUnencryptedCookie('shv_vid', 'unknown-human-2')->get(route('products.index'))->assertStatus(200);
        $unkView = VisitorPageView::query()->where('visitor_id', 'unknown-human-2')->latest('id')->firstOrFail();
        $this->withUnencryptedCookie('shv_vid', 'unknown-human-2')
            ->postJson(route('visitor.ping'), ['view_id' => $unkView->id, 'delta_seconds' => 10])
            ->assertStatus(200);

        $dashboardRes = $this->actingAs($admin)
            ->get(route('admin.analytics.index', ['range' => 'today']))
            ->assertStatus(200);

        // Unique Visitors = 2 (wb-human-1 + unknown-human-2), bot hit excluded, and Unknown row shown in State-Wise Visitors
        $dashboardRes->assertSee('1 bot hits filtered')
            ->assertSee('West Bengal')
            ->assertSee('Unknown / Outside India')
            ->assertSee('1 Indian state(s)')
            ->assertSee('+1 unresolved');

        // Clicking __unknown__ filters to only the unresolved visitor
        $this->actingAs($admin)
            ->get(route('admin.analytics.index', ['range' => 'today', 'state' => '__unknown__']))
            ->assertStatus(200)
            ->assertSee('State: Unknown / Outside India');
    }

    public function test_security_hardening_headers_rate_limits_svg_sanitization_and_export_safety(): void
    {
        // 1. setup-db.php must not exist in public web root & uploads/.htaccess protects uploads/
        $this->assertFileDoesNotExist(public_path('setup-db.php'));
        $this->assertFileExists(public_path('uploads/.htaccess'));

        // 2. Security headers applied on storefront and admin pages
        $this->get(route('home'))
            ->assertStatus(200)
            ->assertHeader('X-Frame-Options', 'SAMEORIGIN')
            ->assertHeader('X-Content-Type-Options', 'nosniff')
            ->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin');

        // 3. Password minimum length is 8 characters
        $this->post(route('register.submit'), [
            'name' => 'Short Pass User',
            'mobile' => '9876543210',
            'password' => 'abc123',
            'password_confirmation' => 'abc123',
        ])->assertSessionHasErrors('password');

        // 4. Rate limiter blocks brute-force login attempts
        for ($i = 0; $i < 10; $i++) {
            $this->post(route('admin.login.submit'), [
                'email' => 'brute@shivamsglobe.com',
                'password' => 'wrongpass123',
            ])->assertStatus(302);
        }
        $this->post(route('admin.login.submit'), [
            'email' => 'brute@shivamsglobe.com',
            'password' => 'wrongpass123',
        ])->assertStatus(429);

        // 5. Malicious SVG script/event payload is stripped by MediaUploadService
        $dirtySvg = UploadedFile::fake()->createWithContent(
            'evil.svg',
            '<svg xmlns="http://www.w3.org/2000/svg"><script>alert(1)</script><rect width="10" height="10" onload="alert(2)"/></svg>'
        );
        $mediaService = app(MediaUploadService::class);
        $storedPath = $mediaService->upload($dirtySvg, 'settings');
        try {
            $cleanSvg = File::get(public_path($storedPath));
            $this->assertStringNotContainsString('<script', $cleanSvg);
            $this->assertStringNotContainsString('onload', $cleanSvg);
        } finally {
            $mediaService->deleteIfCustom($storedPath);
        }

        // 6. JSON-LD escapes closing </script> tags & CSV export neutralizes leading formula characters
        $category = Category::query()->active()->firstOrFail();
        $product = Product::factory()->create([
            'category_id' => $category->id,
            'name' => '=SUM(1,2) </script><script>alert(9)</script>',
            'sku' => 'SHV-SEC-01',
            'is_active' => true,
        ]);

        $pdHtml = $this->get(route('products.show', $product->slug))->assertStatus(200)->getContent();
        $this->assertStringNotContainsString('</script><script>alert(9)', $pdHtml);
        $this->assertStringContainsString('\u003C/script\u003E', $pdHtml);

        $admin = User::factory()->admin()->create();
        $csvRes = $this->actingAs($admin)
            ->post(route('admin.products.export.download'), [
                'format' => 'csv',
                'category_scope' => 'selected',
                'categories' => [(string) $category->id],
                'fields' => ['sku', 'name'],
                'header_style' => 'import',
            ])
            ->assertStatus(200);
        $csvContent = File::get($csvRes->getFile()->getPathname());
        $this->assertStringContainsString("'=SUM(1,2)", $csvContent);
    }
}
