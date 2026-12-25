@extends('layouts.app')
@section('title', $title.' - Jajanan Lotus')
@section('description', 'Baca ' . strtolower($title) . ' seputar pemesanan, pembayaran, dan pengiriman di Jajanan Lotus.')
@section('content')
<section class="container encoer-section bottom-section">
    <div class="section-head"><div><div class="overline">Jajanan Lotus</div><h2>{{ $title }}</h2></div></div>
    <div class="card lotus-policy">{{ $body }}</div>
</section>
@endsection
