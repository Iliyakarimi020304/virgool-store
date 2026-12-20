<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Product;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ProductController extends Controller
{
    public function suggestions(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'q' => ['required', 'string', 'min:2', 'max:100'],
        ]);
        $searchPattern = '%'.trim($validated['q']).'%';

        $products = Product::query()
            ->published()
            ->with('images')
            ->where(function (Builder $query) use ($searchPattern): void {
                $query->where('name', 'like', $searchPattern)
                    ->orWhere('category', 'like', $searchPattern);
            })
            ->orderByDesc('id')
            ->limit(5)
            ->get()
            ->map(fn (Product $product): array => [
                'name' => $product->name,
                'category' => $product->category,
                'price' => number_format($product->price_toman).' تومان',
                'image' => $product->images->first()?->url() ?? $product->image_url,
                'url' => route('products.show', $product),
            ]);

        $categories = Category::query()
            ->with('parent')
            ->where('name', 'like', $searchPattern)
            ->orderBy('sort_order')
            ->orderBy('name')
            ->limit(5)
            ->get()
            ->map(fn (Category $category): array => [
                'name' => $category->name,
                'parent' => $category->parent?->name,
                'url' => route('home', ['category' => $category->name]).'#collection',
            ]);

        return response()->json([
            'products' => $products,
            'categories' => $categories,
        ]);
    }

    public function index(Request $request): View
    {
        $category = $request->query('category');
        $search = is_string($request->query('q')) ? trim($request->query('q')) : '';
        $showAllCategories = $request->query('categories') === 'all';
        $categoryNames = is_string($category) && $category !== '' ? [$category] : [];

        if ($categoryNames !== []) {
            $selectedCategory = Category::query()
                ->with('children')
                ->where('name', $category)
                ->first();

            if ($selectedCategory !== null) {
                $categoryNames = $selectedCategory->children
                    ->pluck('name')
                    ->push($selectedCategory->name)
                    ->all();
            }
        }

        $products = Product::query()
            ->published()
            ->with(['variants', 'images'])
            ->when($categoryNames !== [], function (Builder $query) use ($categoryNames): void {
                $query->whereIn('category', $categoryNames);
            })
            ->when($search !== '', function (Builder $query) use ($search): void {
                $searchQuery = '%'.$search.'%';

                $query->where(function (Builder $query) use ($searchQuery): void {
                    $query->where('name', 'like', $searchQuery)
                        ->orWhere('category', 'like', $searchQuery)
                        ->orWhere('description', 'like', $searchQuery);
                });
            })
            ->orderByDesc('id')
            ->paginate(16)
            ->withQueryString();

        $categories = Category::query()
            ->with('children')
            ->whereNull('parent_id')
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get();

        $allCategories = $categories->flatMap(fn (Category $storeCategory) => collect([$storeCategory])
            ->concat($storeCategory->children))
            ->values();

        return view('welcome', [
            'products' => $products,
            'categories' => $categories,
            'allCategories' => $allCategories,
            'selectedCategory' => is_string($category) ? $category : '',
            'searchTerm' => $search,
            'showAllCategories' => $showAllCategories,
        ]);
    }

    public function show(Product $product): View
    {
        abort_unless($product->is_published, 404);

        $product->load(['variants', 'images']);

        return view('products.show', [
            'product' => $product,
            'availableVariants' => $product->variants
                ->filter(fn ($variant): bool => $variant->availableStock() > 0)
                ->values(),
        ]);
    }
}
