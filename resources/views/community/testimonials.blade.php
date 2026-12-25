@extends('layouts.app')
@section('title','Happy mail stories — Jajanan Lotus')
@section('description', 'Baca cerita dan lihat foto paket dari pembeli yang sudah menerima pesanan mereka di Jajanan Lotus.')
@section('content')
<section class="container encoer-section bottom-section"><div class="section-head"><div><div class="overline">HAPPY MAIL STORIES</div><h1>Kata mereka yang sudah titip.</h1><p>Cerita dari pembeli dengan pesanan selesai. Ditampilkan setelah persetujuan Owner.</p></div><x-encoer-icon name="heart"/></div><div class="grid grid-3 testimonial-grid">@forelse($testimonials as $review)<article class="card">@if($review->photo_path)<img class="testimony-photo" src="{{ asset('storage/'.$review->photo_path) }}" alt="Happy mail dari {{ $review->user->name }}" loading="lazy">@endif<p>{{ $review->body }}</p><strong>{{ $review->user->name }}</strong><div class="small muted">Pesanan selesai · {{ $review->created_at->translatedFormat('d M Y') }}</div></article>@empty<div class="card empty">Belum ada cerita yang dipublikasikan. Happy mail pertama segera menyusul.</div>@endforelse</div>{{ $testimonials->links() }}
@auth @if($completed->count())<form class="card form-stack" style="max-width:650px;margin-top:35px" method="post" action="{{ route('testimonials.submit') }}" enctype="multipart/form-data">@csrf<h2>Bagikan cerita happy mail-mu.</h2><label>Pesanan selesai<select class="select" name="order_id" required>@foreach($completed as $o)<option value="{{ $o->id }}">{{ $o->order_number }}</option>@endforeach</select></label><label>Ceritamu<textarea class="input" name="body" minlength="15" maxlength="1500" rows="4" required>{{ old('body') }}</textarea></label><label>Foto paket (opsional, JPG/PNG/WebP, maks. 4 MB)<input class="input" type="file" name="photo" accept="image/jpeg,image/png,image/webp"></label><p class="small muted">Pastikan foto tidak menampilkan alamat, nomor telepon, atau data pribadi. Cerita dan foto akan terlihat publik setelah disetujui.</p><button class="btn btn-primary">Kirim cerita</button></form>@else<div class="pwa-box">Kamu bisa menulis testimoni setelah pesanan selesai. <a href="/dashboard/orders">Lihat pesananku</a></div>@endif @else<div class="pwa-box"><a href="/login">Masuk</a> untuk membagikan cerita dari pesananmu.</div>@endauth
@auth
<h2 style="margin-top:35px">Testimoni saya</h2>
<p class="small muted">Perubahan cerita atau foto akan diperiksa ulang oleh Owner sebelum dipublikasikan.</p>
<div class="grid grid-2">
@forelse($myReviews as $review)
<article class="card form-stack">
    <strong>{{ $review->order?->order_number ?? 'Pesanan selesai' }}</strong>
    <span class="badge">{{ $review->approved ? 'Terpublikasi' : 'Menunggu review' }}</span>
    @if($review->photo_path)<img class="testimony-photo" src="{{ asset('storage/'.$review->photo_path) }}" alt="Foto testimoni saya">@endif
    <form class="form-stack" method="post" action="{{ route('testimonials.update',$review) }}" enctype="multipart/form-data">
        @csrf @method('put')
        <label>Ceritamu<textarea class="input" name="body" minlength="15" maxlength="1500" rows="4" required>{{ $review->body }}</textarea></label>
        <label>Ganti foto (opsional, maks. 4 MB)<input class="input" type="file" name="photo" accept="image/jpeg,image/png,image/webp"></label>
        @if($review->photo_path)<label><input type="checkbox" name="remove_photo" value="1"> Hapus foto saat ini</label>@endif
        <button type="submit" class="btn btn-soft">Simpan perubahan testimoni</button>
    </form>
    <form method="post" action="{{ route('testimonials.destroy',$review) }}" data-confirm-title="Hapus testimoni" data-confirm="Hapus testimonimu dari halaman publik? Kamu dapat mengirim cerita baru untuk pesanan ini setelah dihapus.">
        @csrf @method('delete')<button type="submit" class="btn btn-danger">Hapus testimoni saya</button>
    </form>
</article>
@empty<div class="card empty">Kamu belum mengirim testimoni.</div>@endforelse
</div>
@endauth
</section>@endsection
