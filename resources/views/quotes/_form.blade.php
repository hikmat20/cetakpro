{{-- Formulir minta penawaran. $product opsional; $modal true untuk tampilan dialog di halaman produk. --}}
@php $modal = $modal ?? false; @endphp
<form class="{{ $modal ? 'mbox' : 'box' }}" method="post" action="{{ route('quotes.store') }}" enctype="multipart/form-data" novalidate @if ($modal) role="dialog" aria-modal="true" aria-labelledby="rfq-title" @endif>
@csrf
<input type="hidden" name="form" value="quote">
@if ($product)<input type="hidden" name="product" value="{{ $product->slug }}"><input type="hidden" name="spec" value="{{ old('spec') }}" data-rfq-spec>@endif
<div style="position:absolute;left:-9999px" aria-hidden="true"><label>Website<input name="website" tabindex="-1" autocomplete="off"></label></div>
@if ($modal)<h2 style="font-size:18.5px;font-weight:700" id="rfq-title">Minta penawaran</h2><p style="font-size:12.5px;color:var(--text)" data-rfq-label>{{ $product->name }}. Tim kami membalas dalam 1 hari kerja.</p>@endif
<div class="f"><label for="q-name">Nama</label><input class="inp" id="q-name" name="name" value="{{ old('name', auth()->user()?->name) }}" autocomplete="name" placeholder="Nama lengkap Anda">@error('name')<div class="err" role="alert">{{ $message }}</div>@enderror</div>
<div class="f"><label for="q-wa">No. WhatsApp</label><input class="inp" id="q-wa" name="whatsapp" type="tel" value="{{ old('whatsapp', auth()->user()?->phone) }}" autocomplete="tel" placeholder="08xxxxxxxxxx">@error('whatsapp')<div class="err" role="alert">{{ $message }}</div>@enderror</div>
<div class="f"><label for="q-email">Alamat email</label><input class="inp" id="q-email" name="email" type="email" value="{{ old('email', auth()->user()?->email) }}" autocomplete="email" placeholder="nama@email.com">@error('email')<div class="err" role="alert">{{ $message }}</div>@enderror</div>
<div class="f"><label for="q-needs">Jumlah &amp; kebutuhan</label><textarea class="txt" id="q-needs" name="needs" rows="3" placeholder="Contoh: 2.000 lembar, ukuran custom, butuh cepat.">{{ old('needs') }}</textarea>@error('needs')<div class="err" role="alert">{{ $message }}</div>@enderror</div>
<div class="f"><label for="q-file">Lampiran desain atau referensi (opsional)</label><input class="inp" id="q-file" name="file" type="file" accept=".pdf,.ai,.psd,.jpg,.jpeg,.png,.zip"><small style="color:var(--muted)">PDF, AI, PSD, JPG, PNG, atau ZIP, maksimal 50 MB.</small>@error('file')<div class="err" role="alert">{{ $message }}</div>@enderror</div>
@if ($modal)<div class="row"><button type="button" class="btn btn-soft" data-close-modal style="flex:1">Batal</button><button type="submit" class="btn btn-blue" style="flex:1">Kirim Permintaan</button></div>
@else<button class="btn btn-blue" type="submit">Kirim Permintaan</button>@endif
</form>
