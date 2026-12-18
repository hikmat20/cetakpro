<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Page;
use App\Support\Seo;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class PageController extends Controller
{
    public function index()
    {
        $scores = Seo::all()->where('type', 'info')->pluck('score', 'id');

        return view('admin.pages.index', ['pages' => Page::orderBy('title')->get(), 'scores' => $scores]);
    }

    public function create()
    {
        return view('admin.pages.form', ['page' => new Page(['is_active' => true]), 'seo' => null]);
    }

    public function edit(Page $page)
    {
        return view('admin.pages.form', ['page' => $page, 'seo' => Seo::audited(Seo::page('info', $page))]);
    }

    public function store(Request $request)
    {
        $page = new Page;
        $this->save($request, $page);

        return redirect()->route('admin.pages.edit', $page)->with('toast', 'Halaman dibuat.');
    }

    public function update(Request $request, Page $page)
    {
        $this->save($request, $page);

        return redirect()->route('admin.pages.edit', $page)->with('toast', 'Halaman tersimpan.');
    }

    private function save(Request $request, Page $page): void
    {
        $request->merge(['slug' => Str::slug($request->input('slug') ?: $request->input('title'))]);
        $data = $request->validate([
            'title' => ['required', 'string', 'max:120'],
            'slug' => ['required', 'max:80', 'regex:/^[a-z0-9-]+$/', Rule::unique('pages', 'slug')->ignore($page->id)],
            'body' => ['nullable', 'string', 'max:60000'],
            'meta_title' => ['nullable', 'string', 'max:90'],
            'meta_description' => ['nullable', 'string', 'max:300'],
            'focus_keyword' => ['nullable', 'string', 'max:80'],
        ], ['required' => ':attribute wajib diisi.', 'unique' => 'Slug sudah dipakai halaman lain.'], ['title' => 'Judul']);

        $page->fill($data + ['is_active' => $request->boolean('is_active')])->save();
    }
}
