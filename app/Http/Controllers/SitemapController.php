<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Product;

class SitemapController extends Controller
{
    public function sitemap()
    {
        $urls = collect([[route('home'), now()], [route('products.index'), now()], [route('quotes.create'), null]])
            ->concat(\App\Models\Page::active()->get()->map(fn ($p) => [route('pages.show', $p), $p->updated_at]))
            ->concat(Category::active()->get()->map(fn ($c) => [route('products.index', ['kategori' => $c->slug]), $c->updated_at]))
            ->concat(Product::active()->get()->map(fn ($p) => [route('products.show', $p), $p->updated_at]));

        $xml = '<?xml version="1.0" encoding="UTF-8"?>'."\n".'<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">';
        foreach ($urls as [$loc, $at]) {
            $xml .= '<url><loc>'.e($loc).'</loc>'.($at ? '<lastmod>'.$at->toAtomString().'</lastmod>' : '').'</url>';
        }

        return response($xml.'</urlset>', 200, ['Content-Type' => 'application/xml']);
    }

    public function robots()
    {
        $lines = ['User-agent: *'];
        foreach (['/admin', '/keranjang', '/checkout', '/pembayaran', '/pesanan', '/masuk', '/akun', '/lacak', '/lupa-sandi', '/reset-sandi', '/webhook', '/mockup'] as $path) {
            $lines[] = 'Disallow: '.$path;
        }
        $lines[] = 'Sitemap: '.url('/sitemap.xml');

        return response(implode("\n", $lines)."\n", 200, ['Content-Type' => 'text/plain']);
    }
}
