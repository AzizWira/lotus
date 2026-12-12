<!doctype html>

<html lang="id">

<head>

    <meta charset="utf-8">

    <meta name="viewport" content="width=device-width,initial-scale=1">

    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>@yield('title','ENCOER.ID')</title>

    @php

        $cssVersion = file_exists(public_path('css/app.css')) ? filemtime(public_path('css/app.css')) : '1';

        $jsVersion = file_exists(public_path('js/app.js')) ? filemtime(public_path('js/app.js')) : '1';

    @endphp

    <link rel="stylesheet" href="{{ asset('css/app.css') }}?v={{ $cssVersion }}">

<link rel="stylesheet" href="{{ asset('css/encoer.css') }}?v={{ filemtime(public_path('css/encoer.css')) }}">

<link rel="manifest" href="/manifest.webmanifest"><meta name="theme-color" content="#b194ce"><link rel="apple-touch-icon" href="/images/app-192.png">

</head>

<body>

@if(config('app.demo'))<div class="flash-demo" style="border-radius:0;text-align:center">MODE DEMO · Produk, kurs, rekening, dan pesanan di sini adalah contoh.</div>@endif

<div class="announcement">Dari wishlist, jadi milikmu. <span>Personal shopper untuk hal-hal yang kamu suka.</span></div>

<header class="topbar">

    <div class="container nav">

        <a class="brand" href="{{ route('home') }}" aria-label="ENCOER - ENCOER.ID">

            <img class="brand-logo" src="{{ asset('images/encoer-logo.png') }}" alt="ENCOER.ID"><div class="brand-copy">

                <span class="brand-short">ENCOER.ID</span>

                <span class="brand-sub">a little closer to your wishlist</span>

            </div>

        </a>



        <details class="lotus-menu">
            <summary aria-label="Menu Lotus"><x-encoer-icon name="menu"/></summary>
            <nav aria-label="Kebijakan Lotus">
                <a href="{{ route('lotus.proof') }}">Galeri Proof</a>
                <a href="{{ route('lotus.policy', 'terms') }}">Syarat dan Ketentuan</a>
                <a href="{{ route('lotus.policy', 'refund') }}">Kebijakan Refund</a>
                <a href="{{ route('lotus.policy', 'faq') }}">FAQ</a>
            </nav>
        </details>
        <nav id="main-navigation" class="navlinks" data-nav aria-label="Navigasi utama">
            <span class="mobile-menu-heading">Menu utama</span>

            <a class="{{ request()->routeIs('home') ? 'active' : '' }}" href="{{ route('home') }}">Home</a>

            <a class="{{ request()->routeIs('catalog.*') ? 'active' : '' }}" href="{{ route('catalog.index') }}">Shop</a>

            <a class="{{ request()->routeIs('calculator') ? 'active' : '' }}" href="{{ route('calculator') }}">Kalkulator</a>

            <a class="{{ request()->routeIs('tracking') ? 'active' : '' }}" href="{{ route('tracking') }}">Tracking</a>

            <a href="{{ route('team') }}">Tim admin</a><a href="{{ route('testimonials') }}">Testimoni</a>
<button class="install-mobile" type="button" data-install>Pasang aplikasi</button>

            @auth

                @if(auth()->user()->isCustomerMode())

                    <div class="nav-cart-wrap" data-cart-nav>

                        <a class="{{ request()->routeIs('cart.*') ? 'active' : '' }}" href="{{ route('cart.index') }}">Keranjang <span class="cart-count">{{ array_sum(session('cart', [])) }}</span></a>

                        <div class="nav-cart-popover" data-cart-popover data-url="{{ route('cart.summary') }}" hidden></div>

                    </div>

                @endif

            @endauth

            @auth

                @if(auth()->user()->isOwner() || !auth()->user()->canAccessAdmin() || in_array(session('acting_as'), ['admin', 'customer'], true))

                    <a class="{{ request()->routeIs('customer.*') || request()->routeIs('owner.*') ? 'active' : '' }}" href="{{ auth()->user()->isStaff() ? route('owner.dashboard') : route('customer.dashboard') }}">Dashboard</a>

                @endif

            @endauth
            <div class="mobile-policy-links">
                <span class="mobile-menu-heading">Informasi Lotus</span>
                <a href="{{ route('lotus.proof') }}">Galeri Proof</a>
                <a href="{{ route('lotus.policy', 'terms') }}">Syarat dan Ketentuan</a>
                <a href="{{ route('lotus.policy', 'refund') }}">Kebijakan Refund</a>
                <a href="{{ route('lotus.policy', 'faq') }}">FAQ</a>
            </div>

        </nav>



        <div class="nav-actions">
<button class="btn btn-neutral install-desktop" type="button" data-install>Pasang aplikasi</button>

            @guest

                <a class="btn btn-soft" href="{{ route('login') }}">Masuk</a>

                <a class="btn btn-primary" href="{{ route('register') }}">Daftar</a>

            @else
                <a class="btn btn-neutral nav-notifications" href="{{ route('notifications') }}"
                    aria-label="Notifikasi" title="Notifikasi" @if(request()->routeIs('notifications')) aria-current="page" @endif>
                    <x-encoer-icon name="bell"/>
                </a>

                @if(auth()->user()->canAccessAdmin() && !auth()->user()->isOwner() && in_array(session('acting_as'), ['admin', 'customer'], true))

                    <a class="btn btn-soft mode-switch" href="{{ route('auth.mode') }}">Mode: {{ auth()->user()->isStaff() ? 'Admin' : 'Customer' }}</a>

                @endif

                <form method="post" action="{{ route('logout') }}" data-confirm="Keluar dari akun? Perubahan pada form yang belum disimpan akan hilang." data-no-dirty-guard>

                    @csrf

                    <button class="btn btn-neutral" type="submit">Keluar</button>

                </form>

            @endguest

        </div>



        <button class="mobile-toggle" type="button" data-nav-toggle aria-controls="main-navigation" aria-label="Menu utama" aria-expanded="false"><x-encoer-icon name="menu" /></button>

    </div>

</header>



<div class="toast-stack" aria-live="polite" aria-atomic="true">

    <div class="toast toast-processing" data-processing-toast hidden aria-hidden="true">

        <span class="loading-spinner" aria-hidden="true"></span>

        <div><strong data-processing-title>Memproses…</strong><div class="small muted">Jangan kirim form yang sama berulang kali.</div></div>

    </div>

    <div class="toast toast-info unsaved-toast" data-unsaved-toast hidden aria-hidden="true">

        <div><strong>Perubahan belum disimpan</strong><div class="small">Simpan form atau batalkan perubahan sebelum berpindah halaman.</div></div>

    </div>

    @if(session('success'))

        <div class="toast toast-success" data-toast data-timeout="4500">

            <div>{{ session('success') }} @if(session('cart_added')) <a class="toast-action" href="{{ route('cart.index') }}">Lihat Keranjang</a> @endif</div>

            <button type="button" class="toast-close" data-toast-close aria-label="Tutup notifikasi">×</button>

        </div>

    @endif



    @if(session('info'))

        <div class="toast toast-info" data-toast data-timeout="4500">

            <div>{{ session('info') }}</div>

            <button type="button" class="toast-close" data-toast-close aria-label="Tutup notifikasi">×</button>

        </div>

    @endif



    @if($errors->any())

        <div class="toast toast-error" data-toast data-timeout="7500">

            <div>

                <strong>Ada yang perlu diperiksa.</strong>

                <div class="small">

                    @foreach($errors->all() as $message)

                        <div>{{ $message }}</div>

                    @endforeach

                </div>

            </div>

            <button type="button" class="toast-close" data-toast-close aria-label="Tutup notifikasi">×</button>

        </div>

    @endif

</div>



<main class="site-main">

    @yield('content')

</main>



@if(!View::hasSection('hide_footer'))

<footer class="footer">

    <div class="container footer-inner">

        <div class="brand footer-brand">

            <img class="brand-logo" src="{{ asset('images/encoer-logo.png') }}" alt="ENCOER.ID"><div class="brand-copy">

                <span class="brand-short">ENCOER.ID</span>

                <span class="brand-sub">a little closer to your wishlist</span>

            </div>

        </div>

        <nav class="footer-links" aria-label="Navigasi footer">

            <a href="{{ route('home') }}">Home</a>

            <a href="{{ route('catalog.index') }}">Shop</a>

            <a href="{{ route('calculator') }}">Kalkulator</a>

            <a href="{{ route('tracking') }}">Tracking</a>

        </nav>

    </div>

</footer>

@endif



<dialog id="confirm-dialog" class="dialog">

    <div class="dialog-body">

        <h3 id="confirm-title">Konfirmasi</h3>

        <p id="confirm-message" class="muted">Lanjutkan tindakan ini?</p>

        <div class="dialog-actions">

            <button id="confirm-no" class="btn btn-neutral" type="button">Batal</button>

            <button id="confirm-yes" class="btn btn-primary" type="button">Lanjutkan</button>

        </div>

    </div>

</dialog>



<script src="{{ asset('js/app.js') }}?v={{ $jsVersion }}" defer></script>

@stack('scripts')

<nav class="mobile-dock" aria-label="Navigasi utama"><a href="/"><x-encoer-icon name="home"/>Beranda</a><a href="/shop"><x-encoer-icon name="bag"/>Katalog</a><a href="/tracking"><x-encoer-icon name="parcel"/>Lacak</a><a href="/notifications"><x-encoer-icon name="bell"/>Notifikasi</a><a href="/dashboard"><x-encoer-icon name="user"/>Akun</a></nav>

@include('partials.pwa-install')
<script src="{{ asset('js/pwa.js') }}?v={{ filemtime(public_path('js/pwa.js')) }}" defer></script></body>

</html>

