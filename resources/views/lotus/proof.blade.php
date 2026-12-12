@extends('layouts.app')
@section('title','Galeri Proof - LOTUS GO')
@section('content')
<section class="container encoer-section bottom-section">
    <div class="section-head"><div><div class="overline">LOTUS GO</div><h2>Galeri Proof</h2><p>Dokumentasi pembelian dan perjalanan barang.</p></div></div>
    <div class="actions">@foreach(\App\Support\Lotus::PROOF_STAGES as $key=>$label)<a class="btn {{ $stage===$key ? 'btn-primary' : 'btn-soft' }}" href="{{ route('lotus.proof',['stage'=>$key]) }}">{{ $label }}</a>@endforeach</div>
    <div class="grid grid-3" style="margin-top:20px">
        @forelse($proofs as $proof)
            <figure class="card"><img class="testimony-photo" src="{{ asset(str_starts_with($proof->image_path,'images/') ? $proof->image_path : 'storage/'.$proof->image_path) }}" alt="{{ $proof->caption }}" loading="lazy"><figcaption>{{ $proof->caption }}</figcaption></figure>
        @empty <div class="card empty">Belum ada foto pada album ini.</div> @endforelse
    </div>
    @include('partials.pagination',['paginator'=>$proofs])
</section>
@endsection
