<?php

namespace App\Http\Controllers;

use App\Mail\QuoteReceived;
use App\Models\Product;
use App\Models\QuoteRequest;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;

class QuoteController extends Controller
{
    public function create(Request $request)
    {
        return view('quotes.create', ['product' => Product::active()->where('slug', $request->query('produk'))->first()]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'whatsapp' => ['required', 'regex:/^[0-9+\s-]{9,16}$/'],
            'email' => ['required', 'email', 'max:150'],
            'needs' => ['required', 'string', 'min:10', 'max:3000'],
            'product' => ['nullable', 'string', 'max:120'],
            'spec' => ['nullable', 'string', 'max:200'],
            'file' => ['nullable', 'file', 'extensions:pdf,ai,psd,jpg,jpeg,png,zip', 'max:51200'],
            'website' => ['prohibited'], // jebakan bot: kolom tersembunyi harus kosong
        ], [
            'required' => ':attribute wajib diisi.', 'regex' => 'Masukkan nomor WhatsApp yang valid.', 'email' => 'Masukkan email yang valid.',
            'needs.min' => 'Ceritakan kebutuhan Anda sedikit lebih lengkap.', 'file.extensions' => 'Format file: PDF, AI, PSD, JPG, PNG, atau ZIP.',
            'file.max' => 'Ukuran file maksimal 50 MB.',
        ], ['name' => 'Nama', 'whatsapp' => 'No. WhatsApp', 'email' => 'Email', 'needs' => 'Jumlah & kebutuhan']);

        $product = filled($data['product'] ?? null) ? Product::active()->where('slug', $data['product'])->first() : null;
        $path = $request->file('file')?->store('quotes', 'local');

        $quote = DB::transaction(fn () => QuoteRequest::create([
            'number' => QuoteRequest::nextNumber(),
            'product_id' => $product?->id,
            'user_id' => $request->user()?->id,
            'product_name' => $product?->name,
            'spec' => $product ? ($data['spec'] ?? null) : null,
            'name' => $data['name'],
            'whatsapp' => $data['whatsapp'],
            'email' => $data['email'],
            'needs' => $data['needs'],
            'file_path' => $path,
            'file_name' => $request->file('file')?->getClientOriginalName(),
        ]));

        $owners = User::where('role', 'owner')->pluck('email')->all();
        if ($owners) {
            Mail::to($owners)->queue(new QuoteReceived($quote));
        }

        return redirect()->route('quotes.create', array_filter(['produk' => $product?->slug]))
            ->with('quote_number', $quote->number);
    }
}
