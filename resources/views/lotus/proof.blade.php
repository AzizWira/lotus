@extends('layouts.app')
@section('title','Galeri Proof - Jajanan Lotus')
@section('description', 'Lihat dokumentasi pembelian dan perjalanan barang Jajanan Lotus, mulai dari bukti checkout sampai barang tiba.')
@section('content')
<section class="container encoer-section bottom-section">
    <div class="section-head"><div><div class="overline">Jajanan Lotus</div><h2>Galeri Proof</h2><p>Dokumentasi pembelian dan perjalanan barang.</p></div></div>
    <div class="actions">@foreach(\App\Support\Lotus::PROOF_STAGES as $key=>$label)<a class="btn {{ $stage===$key ? 'btn-primary' : 'btn-soft' }}" href="{{ route('lotus.proof',['stage'=>$key]) }}">{{ $label }}</a>@endforeach</div>
    <div class="grid grid-3" style="margin-top:20px">
        @forelse($proofs as $proof)
            @php
                $sample = in_array($proof->image_path, [\App\Support\LotusArtwork::LEGACY_EVENT, \App\Support\LotusArtwork::PARCEL], true);
                $caption = $sample ? 'Ilustrasi demo · '.\App\Support\Lotus::PROOF_STAGES[$proof->stage] : $proof->caption;
                $hasImage = $sample || \App\Support\LotusArtwork::url($proof->image_path);
            @endphp
            <figure class="card">
                <x-lotus-artwork :path="$sample ? null : $proof->image_path" :fallback="\App\Support\LotusArtwork::PARCEL" class="testimony-photo" loading="lazy" decoding="async"/>
                <figcaption data-artwork-missing-caption="Foto proof tidak tersedia.">{{ $hasImage ? $caption : 'Foto proof tidak tersedia.' }}</figcaption>
            </figure>
        @empty <div class="card empty">Belum ada foto pada album ini.</div> @endforelse
    </div>
    @include('partials.pagination',['paginator'=>$proofs])
</section>
@endsection
