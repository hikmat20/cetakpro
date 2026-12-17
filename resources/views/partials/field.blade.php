<div class="f"><label for="{{ $id }}">{{ $label }}</label>
<input class="inp" id="{{ $id }}" name="{{ $id }}" type="{{ $type ?? 'text' }}" placeholder="{{ $ph ?? '' }}" autocomplete="{{ $ac ?? 'off' }}" @if (($type ?? 'text') !== 'password') value="{{ old($id) }}" @endif @error($id) aria-invalid="true" @enderror>
@error($id)<div class="err" role="alert">{{ $message }}</div>@enderror</div>
