<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\MenuItem;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class MenuController extends Controller
{
    public function index()
    {
        return view('admin.menu.index', [
            'items' => MenuItem::where('location', 'header')->whereNull('parent_id')->orderBy('sort_order')->with('category')->get(),
            'categories' => Category::orderBy('sort_order')->get(),
        ]);
    }

    public function store(Request $request)
    {
        $data = $this->validated($request);
        $data['location'] = 'header';
        $data['sort_order'] = (int) MenuItem::where('location', 'header')->max('sort_order') + 1;
        MenuItem::create($data);

        return back()->with('toast', 'Menu ditambahkan.');
    }

    public function update(Request $request, MenuItem $item)
    {
        $item->update($this->validated($request));

        return back()->with('toast', 'Menu tersimpan.');
    }

    public function move(MenuItem $item, string $direction)
    {
        $siblings = MenuItem::where('location', $item->location)->whereNull('parent_id')->orderBy('sort_order')->orderBy('id')->get()->values();
        $i = $siblings->search(fn ($m) => $m->id === $item->id);
        $j = $direction === 'naik' ? $i - 1 : $i + 1;

        if ($j >= 0 && $j < $siblings->count()) {
            $order = $siblings->pluck('id')->all();
            [$order[$i], $order[$j]] = [$order[$j], $order[$i]];
            DB::transaction(fn () => collect($order)->each(fn ($id, $pos) => MenuItem::whereKey($id)->update(['sort_order' => $pos + 1])));
        }

        return back();
    }

    public function destroy(MenuItem $item)
    {
        $item->delete();

        return back()->with('toast', 'Menu dihapus.');
    }

    private function validated(Request $request): array
    {
        $data = $request->validate([
            'label' => ['required', 'string', 'max:40'],
            'type' => ['required', 'in:category,url'],
            'category_id' => ['nullable', 'required_if:type,category', 'exists:categories,id'],
            'url' => ['nullable', 'required_if:type,url', 'string', 'max:255'],
        ], ['required' => ':attribute wajib diisi.', 'required_if' => ':attribute wajib diisi.'], ['label' => 'Label', 'category_id' => 'Kategori', 'url' => 'Alamat tautan']);

        return [
            'label' => $data['label'], 'type' => $data['type'],
            'category_id' => $data['type'] === 'category' ? $data['category_id'] : null,
            'url' => $data['type'] === 'url' ? $data['url'] : null,
            'is_active' => $request->boolean('is_active'),
            'open_in_new_tab' => $request->boolean('open_in_new_tab'),
        ];
    }
}
