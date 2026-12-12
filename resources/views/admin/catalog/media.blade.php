<div class="field">
<label for="{{ $field }}">{{ $label }}</label>
@if($record?->{$field})<img class="mini-poster" src="{{ \App\Services\Catalog\Media::renderUrl($record->{$field}) }}" alt="{{ $label }}">@endif
<input id="{{ $field }}" name="{{ $field }}" value="{{ old($field,$record?->{$field}) }}" placeholder="https://...">
<span class="help">Or upload an image (JPG, PNG, WebP, up to 5 MB).</span>
<input aria-label="Upload {{ $label }}" type="file" name="{{ $field }}_file" accept="image/jpeg,image/png,image/webp">
</div>
