<?php

use App\Models\Banner;
use App\Models\PriceGroup;
use Illuminate\Database\Migrations\Migration;

return new class extends Migration
{
    public function up(): void
    {
        $schemesGroup = PriceGroup::query()->where('slug', 'shivams-running-schemes')->first();
        if ($schemesGroup && ! Banner::query()->where('price_group_id', $schemesGroup->id)->exists()) {
            Banner::query()->create([
                'price_group_id' => $schemesGroup->id,
                'eyebrow' => 'SPECIAL OFFERS',
                'title' => "Shivam's Running Schemes",
                'subtitle' => 'Exclusive combo schemes & bulk deals for retailers and wholesalers',
                'cta_text' => 'Explore Schemes',
                'cta_link' => '/collection/shivams-running-schemes',
                'image' => 'uploads/banners/running-schemes-banner.svg',
                'highlights' => [],
                'sort_order' => 1,
                'is_active' => true,
            ]);
        }
    }

    public function down(): void
    {
        $schemesGroup = PriceGroup::query()->where('slug', 'shivams-running-schemes')->first();
        if ($schemesGroup) {
            Banner::query()
                ->where('price_group_id', $schemesGroup->id)
                ->where('image', 'uploads/banners/running-schemes-banner.svg')
                ->delete();
        }
    }
};
