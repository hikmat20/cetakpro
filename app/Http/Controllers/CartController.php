<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Support\Cart;
use Illuminate\Http\Request;

class CartController extends Controller
{
    public function index(Cart $cart)
    {
        $items = $cart->items();
        $selected = $items->filter(fn ($row) => $row['selected'] ?? true);

        return view('cart.index', [
            'items' => $items,
            'selectedCount' => $selected->count(),
            'subtotal' => $selected->sum('price'),
        ]);
    }

    public function store(Request $request, Cart $cart)
    {
        $data = $request->validate([
            'product' => ['required', 'string', 'exists:products,slug'],
            'material' => ['required', 'integer', 'min:0'],
            'finish' => ['required', 'integer', 'min:0'],
            'quantity' => ['required', 'integer', 'min:0'],
            'note' => ['nullable', 'string', 'max:1000'],
            'design' => ['nullable', 'file', 'max:51200', 'extensions:pdf,ai,psd,jpg,jpeg,png'],
        ], [
            'design.max' => 'File desain maksimal 50 MB.',
            'design.extensions' => 'Format file harus PDF, AI, PSD, JPG, atau PNG.',
        ]);

        $product = Product::active()->with('category')->where('slug', $data['product'])->firstOrFail();

        abort_unless($product->hasOptions($data['material'], $data['finish'], $data['quantity']), 422, 'Pilihan produk tidak valid.');

        $path = $name = null;
        if ($request->hasFile('design')) {
            $file = $request->file('design');
            $name = $file->getClientOriginalName();
            $path = $file->store('designs', 'local');
        }

        $buyNow = $request->input('action') === 'buy';

        $cart->add($product, $data['material'], $data['finish'], $data['quantity'], $path, $name, $data['note'] ?? null, $buyNow);

        if ($buyNow) {
            return redirect()->route('checkout');
        }

        return redirect()->back()->with('toast', 'Ditambahkan ke keranjang. <a href="'.e(route('cart.index')).'">Lihat keranjang</a>');
    }

    /** Simpan produk mana yang dicentang. */
    public function select(Request $request, Cart $cart)
    {
        $cart->select(array_map('strval', (array) $request->input('selected', [])));

        return redirect()->route('cart.index');
    }

    public function remove(string $id, Cart $cart)
    {
        $cart->remove($id);

        return redirect()->route('cart.index');
    }

    public function removeSelected(Cart $cart)
    {
        $cart->removeSelected();

        return redirect()->route('cart.index');
    }
}
