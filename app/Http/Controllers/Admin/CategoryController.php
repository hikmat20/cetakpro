<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Category;
use Illuminate\Http\Request;

class CategoryController extends Controller
{
    public function edit(?Category $category = null)
    {
        $categories = Category::orderBy('sort_order')->get();
        $category ??= $categories->first();

        return view('admin.categories.edit', compact('categories', 'category'));
    }

    /**
     * Bahan, finishing, dan jumlah diisi satu per baris. Jumlah memakai format
     * "label | pengali", contoh "2 box (200) | 1.8".
     */
    public function update(Request $request, Category $category)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:80'],
            'description' => ['nullable', 'string', 'max:1000'],
            'note' => ['nullable', 'string', 'max:500'],
            'weight' => ['required', 'integer', 'min:1', 'max:100000'],
            'production_days' => ['required', 'string', 'max:40'],
            'materials' => ['required', 'string'],
            'finishes' => ['required', 'string'],
            'quantities' => ['required', 'string'],
        ], ['required' => ':attribute wajib diisi.'], [
            'name' => 'Nama', 'weight' => 'Berat', 'production_days' => 'Lama produksi',
            'materials' => 'Bahan', 'finishes' => 'Finishing', 'quantities' => 'Jumlah',
        ]);

        $lines = fn (string $text) => array_values(array_filter(array_map('trim', preg_split('/\R/', $text)), 'strlen'));

        $quantities = [];
        foreach ($lines($data['quantities']) as $i => $line) {
            [$label, $mult] = array_pad(array_map('trim', explode('|', $line, 2)), 2, '1');
            $mult = (float) str_replace(',', '.', $mult);
            if ($mult <= 0) {
                return back()->withInput()->withErrors(['quantities' => 'Pengali di baris '.($i + 1).' harus lebih dari 0.']);
            }
            preg_match('/\d[\d.]*/', $label, $m);
            $quantities[] = ['label' => $label, 'amount' => (int) str_replace('.', '', $m[0] ?? '1'), 'multiplier' => $mult];
        }

        $category->update([
            'name' => $data['name'],
            'options' => array_merge($category->options ?? [], [
                'description' => $data['description'] ?? null,
                'note' => $data['note'] ?? null,
                'weight' => (int) $data['weight'],
                'production_days' => $data['production_days'],
                'materials' => $lines($data['materials']),
                'finishes' => $lines($data['finishes']),
                'quantities' => $quantities,
            ]),
        ]);

        return back()->with('toast', 'Kategori tersimpan.');
    }
}
