<?php

namespace App\Http\Controllers;

use App\Models\Product;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ProductController extends Controller
{
    public function index(Request $request): View
    {
        $products = Product::query()
            ->published()
            ->with(['variants', 'images'])
            ->when(is_string($request->query('category')) && $request->query('category') !== '', function (Builder $query) use ($request): void {
                $query->where('category', $request->query('category'));
            })
            ->when(is_string($request->query('q')) && $request->query('q') !== '', function (Builder $query) use ($request): void {
                $searchQuery = '%'.$request->query('q').'%';

                $query->where(function (Builder $query) use ($searchQuery): void {
                    $query->where('name', 'like', $searchQuery)
                        ->orWhere('category', 'like', $searchQuery);
                });
            })
            ->orderByDesc('id')
            ->paginate(16)
            ->withQueryString();

        return view('welcome', ['products' => $products]);
    }

    public function show(Product $product): View
    {
        abort_unless($product->is_published, 404);

        $product->load(['variants', 'images']);

        return view('products.show', [
            'product' => $product,
            'availableVariants' => $product->variants
                ->filter(fn ($variant): bool => $variant->stock_quantity > 0)
                ->values(),
        ]);
    }
}
