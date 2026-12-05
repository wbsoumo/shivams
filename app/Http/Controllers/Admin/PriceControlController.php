<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\PriceGroup;
use App\Models\Product;
use App\Models\ProductUpdateLog;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class PriceControlController extends Controller
{
    /**
     * Display the 3 independent Category Price ON/OFF controls and per-category price editor.
     */
    public function index(Request $request): View
    {
        $groups = PriceGroup::query()
            ->withCount(['products' => fn ($q) => $q->where('is_active', true)])
            ->orderBy('sort_order')
            ->get();

        $activeGroupId = $request->integer('group_id') ?: ($groups->first()?->id ?? 0);
        $activeGroup = $groups->firstWhere('id', $activeGroupId) ?? $groups->first();

        $products = $activeGroup
            ? Product::query()
                ->where('price_group_id', $activeGroup->id)
                ->with('category')
                ->orderBy('category_id')
                ->orderBy('name')
                ->get()
            : collect();

        return view('admin.price-control.index', [
            'groups' => $groups,
            'activeGroup' => $activeGroup,
            'products' => $products,
        ]);
    }

    /**
     * Independently toggle Price ON/OFF for a single category group without affecting others.
     */
    public function toggleGroup(PriceGroup $priceGroup): RedirectResponse
    {
        $priceGroup->update(['price_visible' => ! $priceGroup->price_visible]);

        return back()->with(
            'success',
            $priceGroup->name.' price visibility turned '.($priceGroup->price_visible ? 'ON (Visible)' : 'OFF (Hidden)').'.'
        );
    }

    /**
     * Independently show or hide an Order Catalog option on /order-now without affecting others.
     */
    public function toggleActive(PriceGroup $priceGroup): RedirectResponse
    {
        $priceGroup->update(['is_active' => ! $priceGroup->is_active]);

        return back()->with(
            'success',
            $priceGroup->name.' on Order Now page turned '.($priceGroup->is_active ? 'ON (Visible)' : 'OFF (Hidden)').'.'
        );
    }

    /**
     * Save updated prices for products inside a category group.
     */
    public function updatePrices(Request $request, PriceGroup $priceGroup): RedirectResponse
    {
        $validated = $request->validate([
            'prices' => ['required', 'array'],
            'prices.*' => ['required', 'numeric', 'min:0'],
            'mrps' => ['nullable', 'array'],
            'mrps.*' => ['nullable', 'numeric', 'min:0'],
        ]);

        $updatedCount = 0;

        DB::transaction(function () use ($validated, $priceGroup, &$updatedCount): void {
            foreach ($validated['prices'] as $productId => $newPrice) {
                $product = Product::query()
                    ->where('id', (int) $productId)
                    ->where('price_group_id', $priceGroup->id)
                    ->first();

                if (! $product) {
                    continue;
                }

                $newMrp = isset($validated['mrps'][$productId]) && $validated['mrps'][$productId] !== ''
                    ? round((float) $validated['mrps'][$productId], 2)
                    : $product->mrp;

                $roundedPrice = round((float) $newPrice, 2);

                if ((float) $product->price !== $roundedPrice || (float) ($product->mrp ?? 0) !== (float) ($newMrp ?? 0)) {
                    $old = ['price' => (float) $product->price, 'mrp' => $product->mrp !== null ? (float) $product->mrp : null];
                    $product->update([
                        'price' => $roundedPrice,
                        'mrp' => $newMrp,
                    ]);

                    ProductUpdateLog::query()->create([
                        'product_id' => $product->id,
                        'user_id' => Auth::id(),
                        'sku' => $product->sku,
                        'action' => 'price_updated',
                        'old_values' => $old,
                        'new_values' => ['price' => $roundedPrice, 'mrp' => $newMrp],
                        'description' => 'Updated from '.$priceGroup->name.' Price Control panel',
                    ]);
                    $updatedCount++;
                }
            }
        });

        return back()->with('success', $updatedCount.' product price(s) updated in '.$priceGroup->name.'.');
    }
}
