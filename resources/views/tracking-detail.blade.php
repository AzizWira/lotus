@extends('layouts.app')
@section('title', 'Timeline tracking | Jajanan Lotus')
@section('content')
<section class="section"><div class="container">
    <div class="page-head">
        <div><div class="eyebrow">TRACKING PUBLIK</div><h1>{{ $shipment->reference }}</h1><p class="muted">{{ $shipment->item_details }}</p></div>
        <a class="btn btn-neutral" href="{{ route('tracking') }}">Kembali ke Lacak</a>
    </div>
    <div class="card">
        <div class="summary-row"><span>Tracking Number</span><strong>{{ $shipment->tracking_number ?: 'Belum tersedia' }}</strong></div>
        @include('partials.tracking-timeline')
    </div>
</div></section>
@endsection
