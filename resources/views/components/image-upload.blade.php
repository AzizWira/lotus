@props([
    'id', 'label', 'name' => 'image', 'path' => null, 'help' => null,
    'accept' => 'image/jpeg,image/png,image/webp', 'multiple' => false, 'required' => false,
])

@php($current = \App\Support\LotusArtwork::url($path))
<div class="field image-upload" data-image-upload>
    <span class="image-upload-label" id="{{ $id }}-label" data-field-label>{{ $label }}</span>
    <div class="image-picker">
        <input class="image-picker-input" id="{{ $id }}" type="file" name="{{ $name }}" accept="{{ $accept }}"
            aria-labelledby="{{ $id }}-label" @if($help) aria-describedby="{{ $id }}-help" @endif
            @required($required) @if($multiple) multiple @endif {{ $attributes }}>
        <label class="image-picker-button" for="{{ $id }}">{{ $multiple ? 'Pilih atau tambah foto' : ($current ? 'Pilih gambar pengganti' : 'Pilih foto') }}</label>
        <span class="small muted image-picker-status" data-image-filename aria-live="polite">Belum ada file dipilih</span>
    </div>
    @if($help)<div class="help" id="{{ $id }}-help">{{ $help }}</div>@endif
    @if($current)
        <figure class="image-upload-preview">
            <a href="{{ $current }}" target="_blank" rel="noopener noreferrer" aria-label="Lihat {{ $label }} ukuran asli">
                <img src="{{ $current }}" alt="{{ $label }} tersimpan" loading="lazy" decoding="async">
            </a>
            <figcaption>Gambar tersimpan</figcaption>
        </figure>
    @elseif($path)
        <p class="small muted">File gambar tersimpan tidak tersedia.</p>
    @endif
    @unless($multiple)
        <figure class="image-upload-preview" data-image-preview hidden>
            <img alt="Preview gambar baru">
            <figcaption>Preview gambar baru</figcaption>
        </figure>
    @endunless
</div>
