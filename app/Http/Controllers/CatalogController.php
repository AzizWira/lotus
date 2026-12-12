<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Support\{Lotus, Search};
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class CatalogController extends Controller
{
    public function event(Request $request, \App\Models\LotusEvent $event)
    {
        abort_unless($event->active, 404);
        return $this->index($request, $event);
    }

    public function index(Request $request, ?\App\Models\LotusEvent $event = null)
    {
        $data = $request->validate([
            'fandom' => ['nullable', Rule::in(\App\Support\Lotus::FANDOMS)],
            'merch_type' => ['nullable', Rule::in(array_keys(\App\Support\Lotus::MERCH))],
            'ready_location' => ['nullable', Rule::in(array_keys(Lotus::CATALOG_LOCATIONS))],
            'q' => ['nullable', 'string', 'max:180'],
            'type' => ['nullable', Rule::in(['po', 'ready'])],
        ]);

        $query = Search::term($data['q'] ?? null);

        $products = Product::with(['country', 'variants', 'preorder'])
            ->where('active', true)
            ->when($event?->exists, fn ($q) => $q->where('lotus_event_id', $event->id))
            ->when($data['fandom'] ?? null, fn ($q, $value) => $q->where('fandom', $value))
            ->when($data['merch_type'] ?? null, fn ($q, $value) => $q->where('merch_type', $value))
            ->when($data['ready_location'] ?? null,
                fn ($q, $value) => $value === 'PO' ? $q->where('type', 'po') : $q->where('type', 'ready')->where('ready_location', $value),
                fn ($q) => $q->when($data['type'] ?? null, fn ($filter, $type) => $filter->where('type', $type))
            )
            ->when($query !== '', fn ($builder) => $builder->where(function ($sub) use ($query) {
                $sub->where('name', 'like', '%' . $query . '%')
                    ->orWhere('description', 'like', '%' . $query . '%')
                    ->orWhereHas('country', fn ($country) => $country->where('name', 'like', '%' . $query . '%'))
                    ->orWhereHas('variants', fn ($variant) => $variant
                        ->where('name', 'like', '%' . $query . '%')
                        ->orWhere('sku', 'like', '%' . $query . '%')
                        ->orWhere('source_label', 'like', '%' . $query . '%'));
            }))
            ->latest()
            ->paginate(\App\Support\Listing::perPage($request, 20))
            ->withQueryString();

        return view('catalog.index', compact('products', 'event'));
    }

    public function show(Product $product)
    {
        abort_unless($product->active, 404);
        $product->load(['country', 'variants' => fn ($q) => $q->where('active', true), 'preorder']);

        return view('catalog.show', compact('product'));
    }
}
