<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\SeoPage;
use App\Support\Seo;
use Illuminate\Http\Request;

class SeoController extends Controller
{
    public function index(Request $request)
    {
        $pages = Seo::all();
        $filter = $request->query('nilai', 'all');
        $group = $request->query('jenis', 'all');

        $list = $pages
            ->when($filter !== 'all', fn ($c) => $c->where('grade', $filter))
            ->when($group !== 'all', fn ($c) => $c->where('type', $group))
            ->sortBy('score')->values();

        return view('admin.seo.index', [
            'list' => $list,
            'average' => (int) round($pages->avg('score')),
            'counts' => $pages->countBy('grade'),
            'total' => $pages->count(),
            'site' => Seo::site(),
            'filter' => $filter, 'group' => $group,
            'issues' => $pages->flatMap(fn ($p) => $p['checks'])->where('status', '!=', 'ok')->countBy('label')->sortDesc()->take(5),
        ]);
    }

    /** Ubah SEO halaman tetap (beranda, semua produk) dan kategori. Produk diubah di form produk. */
    public function edit(string $type, string $key)
    {
        [$page, $model] = $this->resolve($type, $key);

        return view('admin.seo.edit', ['page' => Seo::audited($page), 'type' => $type, 'key' => $key, 'model' => $model]);
    }

    public function update(Request $request, string $type, string $key)
    {
        [, $model] = $this->resolve($type, $key);
        $data = $request->validate([
            'meta_title' => ['nullable', 'string', 'max:90'],
            'meta_description' => ['nullable', 'string', 'max:300'],
            'focus_keyword' => ['nullable', 'string', 'max:80'],
        ]);

        if ($type === 'page') {
            SeoPage::updateOrCreate(['key' => $key], $data);
        } else {
            $model->update($data);
        }

        return back()->with('toast', 'SEO tersimpan.');
    }

    private function resolve(string $type, string $key): array
    {
        if ($type === 'page') {
            abort_unless(array_key_exists($key, SeoPage::PAGES), 404);
            $model = SeoPage::find($key);

            return [Seo::page('page', $model, $key), $model ?? new SeoPage(['key' => $key])];
        }

        abort_unless($type === 'category', 404);
        $model = Category::where('slug', $key)->firstOrFail();

        return [Seo::page('category', $model), $model];
    }
}
