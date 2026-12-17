<?php

namespace App\Http\Controllers;

use App\Models\FlashDeal;
use App\Models\HomeTile;
use App\Models\Product;

class HomeController extends Controller
{
    public function __invoke()
    {
        return view('home', [
            'flashDeals' => FlashDeal::with('product')->where('is_active', true)->orderBy('sort_order')->get()
                ->filter(fn ($deal) => $deal->product && $deal->product->is_active),
            'tiles' => HomeTile::where('is_active', true)->orderBy('sort_order')->with('category')->get(),
            'bestsellers' => Product::active()->where('is_bestseller', true)->orderBy('sort_order')->limit(8)->get(),
        ]);
    }
}
