<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Product;
use Illuminate\Http\Request;

class ProductController extends Controller
{
    private const PER_PAGE = 20;

    public function index(Request $request)
    {
        $search = trim((string) $request->query('q', ''));
        $sort = in_array($request->query('urut'), ['murah', 'mahal'], true) ? $request->query('urut') : 'laris';
        $min = is_numeric($request->query('min')) ? max(0, (int) $request->query('min')) : null;
        $max = is_numeric($request->query('max')) ? max(0, (int) $request->query('max')) : null;

        $categories = Category::active()
            ->withCount(['products' => fn ($query) => $query->where('is_active', true)])
            ->get();
        $current = $categories->firstWhere('slug', $request->query('kategori'));

        $query = Product::active()->with('category');

        if ($current) {
            $query->where('category_id', $current->id);
        }

        if ($search !== '') {
            $like = '%'.addcslashes($search, '%_\\').'%';
            $query->where(fn ($q) => $q->where('name', 'like', $like)->orWhere('spec', 'like', $like));
        }

        if ($min !== null) {
            $query->where('price', '>=', $min);
        }
        if ($max !== null) {
            $query->where('price', '<=', $max);
        }

        match ($sort) {
            'murah' => $query->orderBy('price')->orderBy('id'),
            'mahal' => $query->orderByDesc('price')->orderBy('id'),
            default => $query->orderBy('sort_order')->orderBy('id'),
        };

        $products = $query->paginate(self::PER_PAGE)->withQueryString();

        if ($request->boolean('partial')) {
            return response()->json([
                'html' => view('partials.product-cards', ['products' => $products])->render(),
                'next' => $products->nextPageUrl(),
            ]);
        }

        return view('products.index', [
            'products' => $products,
            'categories' => $categories,
            'current' => $current,
            'totalAll' => $categories->sum('products_count'),
            'search' => $search,
            'sort' => $sort,
            'min' => $min,
            'max' => $max,
        ]);
    }

    public function show(Product $product)
    {
        abort_unless($product->is_active, 404);
        $product->load('category');

        return view('products.show', [
            'product' => $product,
            'category' => $product->category,
            'recommendations' => $this->recommendations($product),
        ]);
    }

    /** Endpoint JSON untuk infinite load rekomendasi di halaman detail. */
    public function recommendationsPage(Product $product)
    {
        $paginator = $this->recommendations($product);

        return response()->json([
            'html' => view('partials.product-cards', ['products' => $paginator])->render(),
            'next' => $paginator->nextPageUrl(),
        ]);
    }

    private function recommendations(Product $product)
    {
        return Product::active()
            ->with('category')
            ->where('id', '!=', $product->id)
            ->orderByRaw('category_id = ? desc', [$product->category_id])
            ->orderBy('sort_order')
            ->orderBy('id')
            ->paginate(8)
            ->withPath(route('products.recommendations', $product));
    }
}
