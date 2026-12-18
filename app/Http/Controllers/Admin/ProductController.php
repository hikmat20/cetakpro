<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Product;
use App\Support\Seo;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class ProductController extends Controller
{
    public function index(Request $request)
    {
        $q = trim((string) $request->query('q'));
        $cat = $request->query('kategori');

        $products = Product::with('category')
            ->when($q !== '', fn ($query) => $query->where('name', 'like', "%$q%"))
            ->when($cat, fn ($query) => $query->whereHas('category', fn ($c) => $c->where('slug', $cat)))
            ->orderBy('category_id')->orderBy('sort_order')->orderBy('id')
            ->paginate(25)->withQueryString();

        $scores = Seo::all()->where('type', 'product')->pluck('score', 'id');

        return view('admin.products.index', [
            'products' => $products, 'categories' => Category::orderBy('sort_order')->get(),
            'q' => $q, 'cat' => $cat, 'scores' => $scores,
        ]);
    }

    public function create()
    {
        return $this->form(new Product(['is_active' => true]));
    }

    public function edit(Product $product)
    {
        return $this->form($product->load('category'));
    }

    private function form(Product $product)
    {
        $seo = $product->exists ? Seo::audited(Seo::page('product', $product)) : null;

        return view('admin.products.form', [
            'product' => $product,
            'categories' => Category::orderBy('sort_order')->get(),
            'seo' => $seo,
        ]);
    }

    public function store(Request $request)
    {
        $product = new Product;
        $this->save($request, $product);

        return redirect()->route('admin.products.edit', $product)->with('toast', 'Produk ditambahkan.');
    }

    public function update(Request $request, Product $product)
    {
        $this->save($request, $product);

        return back()->with('toast', 'Produk tersimpan.');
    }

    public function toggle(Product $product)
    {
        $product->update(['is_active' => ! $product->is_active]);

        return back()->with('toast', $product->is_active ? 'Produk ditampilkan di toko.' : 'Produk disembunyikan dari toko.');
    }

    private function save(Request $request, Product $product): void
    {
        $request->merge(['slug' => Str::slug($request->input('slug') ?: $request->input('name'))]);

        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'slug' => ['required', 'string', 'max:80', 'regex:/^[a-z0-9-]+$/', Rule::unique('products', 'slug')->ignore($product->id)],
            'category_id' => ['required', 'exists:categories,id'],
            'price' => ['required', 'integer', 'min:500'],
            'spec' => ['nullable', 'string', 'max:160'],
            'size' => ['nullable', 'string', 'max:60'],
            'tag' => ['nullable', 'string', 'max:20'],
            'description' => ['nullable', 'string', 'max:5000'],
            'image_alt' => ['nullable', 'string', 'max:150'],
            'meta_title' => ['nullable', 'string', 'max:90'],
            'meta_description' => ['nullable', 'string', 'max:300'],
            'focus_keyword' => ['nullable', 'string', 'max:80'],
            'sort_order' => ['nullable', 'integer'],
            'image' => [$product->exists ? 'nullable' : 'required', 'image', 'mimes:jpg,jpeg,png,webp,svg', 'max:2048'],
        ], [
            'required' => ':attribute wajib diisi.', 'unique' => 'Slug sudah dipakai produk lain.',
            'image.image' => 'File harus gambar.', 'image.max' => 'Gambar maksimal 2 MB.',
        ], ['name' => 'Nama', 'price' => 'Harga', 'image' => 'Gambar', 'category_id' => 'Kategori']);

        if ($request->hasFile('image')) {
            $file = $request->file('image');
            $name = $data['slug'].'-'.Str::lower(Str::random(6)).'.'.$file->extension();
            $file->move(public_path('images/produk'), $name);
            $data['image'] = $name;
        } else {
            unset($data['image']);
        }

        $data['is_active'] = $request->boolean('is_active');
        $data['is_bestseller'] = $request->boolean('is_bestseller');
        $data['sort_order'] ??= 0;

        $product->fill($data)->save();
    }
}
