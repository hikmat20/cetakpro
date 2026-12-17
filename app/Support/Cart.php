<?php

namespace App\Support;

use App\Models\Product;
use Illuminate\Contracts\Session\Session;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

/**
 * Keranjang berbasis sesi. Setiap baris menyimpan pilihan produk; harga selalu
 * dihitung ulang dari database sehingga tidak bisa dimanipulasi dari browser.
 * Pada Fase 2 isi keranjang dipindah ke tabel saat pengguna masuk.
 */
class Cart
{
    private const KEY = 'cart.items';

    public function __construct(private Session $session) {}

    /** @return array<int, array<string, mixed>> */
    private function raw(): array
    {
        return array_values($this->session->get(self::KEY, []));
    }

    private function save(array $items): void
    {
        $this->session->put(self::KEY, array_values($items));
    }

    public function count(): int
    {
        return count($this->raw());
    }

    /**
     * Baris keranjang lengkap dengan produk dan harga.
     *
     * @return Collection<int, array<string, mixed>>
     */
    public function items(): Collection
    {
        $raw = $this->raw();
        $products = Product::with('category')
            ->whereIn('id', collect($raw)->pluck('product_id'))
            ->get()
            ->keyBy('id');

        return collect($raw)->map(function (array $row) use ($products) {
            $product = $products->get($row['product_id']);
            if (! $product || ! $product->hasOptions($row['material'], $row['finish'], $row['quantity'])) {
                return null;
            }

            $category = $product->category;

            return $row + [
                'product' => $product,
                'price' => $product->priceFor($row['material'], $row['finish'], $row['quantity']),
                'spec' => $category->materials()[$row['material']]
                    .' · '.$category->finishes()[$row['finish']]
                    .' · '.$category->quantities()[$row['quantity']]['label'],
            ];
        })->filter()->values();
    }

    public function add(Product $product, int $material, int $finish, int $quantity, ?string $filePath = null, ?string $fileName = null, ?string $note = null, bool $buyNow = false): void
    {
        $items = $this->raw();

        if ($buyNow) {
            $items = array_map(fn ($row) => ['selected' => false] + $row, $items);
        }

        $items[] = [
            'id' => (string) Str::uuid(),
            'product_id' => $product->id,
            'material' => $material,
            'finish' => $finish,
            'quantity' => $quantity,
            'file_path' => $filePath,
            'file_name' => $fileName,
            'note' => $note,
            'selected' => true,
        ];

        $this->save($items);
    }

    /** Hanya baris dengan id di daftar yang tercentang; sisanya tidak. */
    public function select(array $ids): void
    {
        $this->save(array_map(
            fn ($row) => ['selected' => in_array($row['id'], $ids, true)] + $row,
            $this->raw()
        ));
    }

    public function remove(string $id): void
    {
        $this->save(array_filter($this->raw(), fn ($row) => $row['id'] !== $id));
    }

    public function removeSelected(): void
    {
        $this->save(array_filter($this->raw(), fn ($row) => ! ($row['selected'] ?? true)));
    }

    /** Dipanggil setelah pesanan dibuat (Fase 2): hanya baris terpilih yang dikeluarkan. */
    public function selected(): Collection
    {
        return $this->items()->filter(fn ($row) => $row['selected'] ?? true)->values();
    }
}
