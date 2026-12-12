@extends('layouts.app')
@section('title', $title.' - LOTUS GO')
@section('content')
<section class="container encoer-section bottom-section">
    <div class="section-head"><div><div class="overline">LOTUS GO</div><h2>{{ $title }}</h2></div></div>
    <div class="card lotus-policy">{{ $body }}</div>
</section>
@endsection
