@props(['path' => null, 'fallback', 'alt' => ''])
@php($source = \App\Support\LotusArtwork::url($path))
<img src="{{ $source ?? asset($fallback) }}" alt="{{ $alt }}" @if($source && $source !== asset($fallback)) data-artwork-fallback="{{ asset($fallback) }}" @endif {{ $attributes }}>
