@extends('layouts.app')
@section('title', 'Jajanan Lotus | Group Order & Jastip Merchandise')
@section('description', 'Group order dan jastip album, photocard, dan merchandise fandom. Temukan barang pre-order atau ready stock, cek estimasi harga, dan lacak paketmu.')
@section('content')
<section class="encoer-hero container"><div class="hero-editorial"><div class="overline"><span class="tiny-flower"></span> YOUR FANDOM FINDS A HOME</div><h1>Jauh di sana.<br><em>Dekat di hati.</em></h1><p>Ikut group order atau titip beli album, photocard, dan merchandise fandom. Pilih barang pre-order atau ready stock, cek estimasi harga, lalu pantau perjalanan paketmu.</p><div class="actions"><a class="btn btn-primary" href="/shop">Temukan wishlist-mu <x-encoer-icon name="arrow"/></a><a class="text-link" href="/calculator">Hitung estimasi dulu</a></div><div class="hero-note"><span class="dot"></span> Pre-order & ready stock <span>·</span> Update setiap perjalanan</div></div><div class="hero-art"><div class="orbit orbit-one"></div><div class="orbit orbit-two"></div><div class="floating-note note-top">packed with a little love</div><img src="/images/jajanan-lotus-logo.png" alt="Logo Jajanan Lotus" fetchpriority="high"></div></section>
<section class="country-ribbon"><span>YOUR NEXT HAPPY MAIL</span><span>Korea Selatan</span><i></i><span>Jepang</span><i></i><span>China</span><i></i><span>Thailand</span><i></i><span>Amerika Serikat</span></section>
<section class="container encoer-section"><div class="section-head"><div><div class="overline">THE LITTLE WISHLIST CLUB</div><h2>Mau titip apa hari ini?</h2><p>Semua yang kamu butuhkan, dalam satu rumah.</p></div><span class="hand-note">made for your collecting era</span></div><div class="service-grid">@foreach([['bag','/shop','01','Cari favoritmu','PO baru dan ready stock pilihan.'],['calc','/calculator','02','Hitung dulu, tenang kemudian','Estimasi harga dari berbagai negara.'],['parcel','/tracking','03','Ikuti perjalanan paket','Cek kabar batch dan status barang.'],['chat','/team','04','Cerita ke admin','Bingung mulai dari mana? Kami bantu.']] as [$icon,$url,$n,$title,$desc])<a class="service-card" href="{{ $url }}"><span class="service-top"><x-encoer-icon :name="$icon"/><small>{{ $n }}</small></span><h3>{{ $title }}</h3><p>{{ $desc }}</p><span class="service-link">Yuk, lihat <x-encoer-icon name="arrow"/></span></a>@endforeach</div></section>
<section class="container encoer-section">
  <div class="section-head"><div><div class="overline">KOLEKSI EVENT</div><h2>Event yang sedang dibuka</h2><p>Buka event untuk melihat barang ready stock dan pre-order yang tersedia.</p></div></div>
  <div class="lotus-events">
    @forelse($events as $event)
      <a class="lotus-event card" href="{{ route('lotus.event', $event) }}">
        <x-lotus-artwork :path="$event->image_path === \App\Support\LotusArtwork::LEGACY_EVENT ? null : $event->image_path" :fallback="\App\Support\LotusArtwork::EVENT" loading="lazy" decoding="async"/>
        <div><h3>{{ $event->name }}</h3><span>Lihat koleksi</span></div>
      </a>
    @empty
      <div class="card empty">Belum ada event yang dibuka.</div>
    @endforelse
  </div>
  <div class="section-head"><div><h2>Jelajahi katalog</h2><p>Pilih fandom, pre-order, atau lokasi stok untuk menemukan barang incaranmu.</p></div></div>
  <div class="actions">
    @foreach(\App\Support\Lotus::FANDOMS as $fandom)
      <a class="btn btn-soft" href="{{ route('catalog.index', ['fandom' => $fandom]) }}">{{ $fandom }}</a>
    @endforeach
  </div>
  <div class="actions lotus-location-links">
    @foreach(\App\Support\Lotus::CATALOG_LOCATIONS as $location => $label)
      <a class="btn btn-neutral" href="{{ route('catalog.index', ['ready_location' => $location]) }}">{{ $label }}</a>
    @endforeach
  </div>
</section>
<section class="container encoer-section"><div class="love-banner"><div><div class="overline">A LITTLE NOTE FROM US</div><h2>Menunggu jadi lebih menyenangkan.</h2><p>Pesanan, tagihan, dan perjalanan barangmu tersimpan rapi.<br>Jadi kamu bisa fokus menantikan paket kesayangan.</p>@auth
@if(auth()->user()->isCustomerMode())
<a class="btn btn-primary" href="{{ route('customer.orders.index') }}">Lihat pesanan saya</a>
@elseif(auth()->user()->isStaff())
<a class="btn btn-primary" href="{{ route('owner.dashboard') }}">Buka dashboard</a>
@else
<a class="btn btn-primary" href="{{ route('auth.mode') }}">Pilih mode akun</a>
@endif
@else
<a class="btn btn-primary" href="{{ route('register') }}">Gabung rumah wishlist</a>
@endauth</div><div class="love-stamp"><x-encoer-icon name="heart"/><span>care in<br>every parcel</span></div></div></section>
<section class="container encoer-section bottom-section"><div class="section-head"><div><div class="overline">HAPPY MAIL, HAPPY HEARTS</div><h2>Cerita setelah paket tiba.</h2><p>Foto dan cerita dari pembeli yang sudah menerima barang.</p></div><a class="text-link" href="/testimonials">Lihat testimoni <x-encoer-icon name="arrow"/></a></div><div class="testimonial-invite"><x-encoer-icon name="heart"/><div><h3>Setiap wishlist punya cerita.</h3><p>Punya happy mail dari kami? Bagikan lewat halaman testimoni setelah pesananmu selesai.</p></div><a class="btn btn-soft" href="/testimonials">Buka cerita mereka</a></div></section>
@endsection
