@extends('layouts.app')
@php
    $catalogDescription = 'Cari album, photocard, dan merchandise fandom. Saring katalog Jajanan Lotus berdasarkan fandom, pre-order, atau lokasi barang ready stock.';
    $eventDescription = \Illuminate\Support\Str::squish($event?->description ?? '');
@endphp
@section('title', ($event?->name ?? 'Katalog') . ' | Jajanan Lotus')
@section('description', $event ? \Illuminate\Support\Str::limit($eventDescription ?: 'Lihat koleksi pre-order dan ketersediaan produk untuk event ' . $event->name . ' di Jajanan Lotus.', 155) : $catalogDescription)
@section('content')
<section class="section"><div class="container">
<div class="section-head"><div><div class="eyebrow">SHOP</div><h2>{{ $event?->name ?? "PO & Ready Stock" }}</h2><p>{{ $event ? ($eventDescription ?: 'Lihat koleksi produk dalam event pre-order ini.') : $catalogDescription }}</p></div></div>
<form class="filters"><input class="input" name="q" value="{{ request('q') }}" placeholder="Cari produk, versi, website, atau negara"><select class="select" name="type" data-catalog-type><option value="">Semua jenis</option><option value="po" @selected(request('type')==='po')>PO</option><option value="ready" @selected(request('type')==='ready')>Ready Stock</option></select><select class="select" name="fandom" aria-label="Fandom"><option value="">Semua fandom</option>@foreach(\App\Support\Lotus::FANDOMS as $value)<option @selected(request('fandom')===$value)>{{ $value }}</option>@endforeach</select>
<select class="select" name="merch_type" aria-label="Jenis merchandise"><option value="">Semua merchandise</option>@foreach(\App\Support\Lotus::MERCH as $value=>$label)<option value="{{ $value }}" @selected(request('merch_type')===$value)>{{ $label }}</option>@endforeach</select>
<select class="select" name="ready_location" data-catalog-location aria-label="Pre-order atau lokasi stok"><option value="">Semua lokasi</option>@foreach(\App\Support\Lotus::CATALOG_LOCATIONS as $value => $label)<option value="{{ $value }}" @selected(request('ready_location') === $value)>{{ $label }}</option>@endforeach</select>
@include('partials.filter-actions')</form>
<div class="grid grid-3">@forelse($products as $product)<a class="card product-card" href="{{ route('catalog.show',$product) }}"><div class="product-img"><x-lotus-artwork :path="$product->image_path" :fallback="\App\Support\LotusArtwork::product($product)" loading="lazy" decoding="async"/></div><div class="product-body"><div class="status-line"><span class="badge">{{ strtoupper($product->type) }}</span><span class="badge gray">{{ $product->country->name }}</span>@if($product->type==='po' && !$product->preorder?->isOpen())<span class="badge danger">Closed</span>@endif</div><div class="card-title" style="margin-top:10px">{{ $product->name }}</div>@if($product->variants->count())<div class="price">Mulai {{ $product->variants->whereNotNull('price_idr')->count()?'Rp'.number_format($product->variants->whereNotNull('price_idr')->min('price_idr'),0,',','.'):$product->country->moneySymbol().number_format($product->variants->min('price_foreign'),0,',','.') }}</div>@endif</div></a>@empty<div class="card empty">Tidak ada produk yang cocok.</div>@endforelse</div>
@include('partials.pagination',['paginator'=>$products])
</div></section>
@endsection
