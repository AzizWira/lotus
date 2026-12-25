@extends('layouts.dashboard')
@section('title','Konten Lotus')
@section('dashboard')
<div class="page-head"><div><div class="eyebrow">Jajanan Lotus</div><h1>Konten dan metode pembayaran</h1></div></div>
<form class="card" method="post" action="{{ route('owner.lotus.settings') }}" enctype="multipart/form-data">
    @csrf
    <h3>QRIS, tautan Shopee, dan kebijakan</h3>
    <div class="form-grid">
        <div class="field"><label>Gambar QRIS</label><input class="input" type="file" name="qris" accept="image/png,image/jpeg,image/webp">
          @if(!empty($settings['qris_image']))
            <img class="lotus-payment-qr" src="{{ asset('storage/'.$settings['qris_image']) }}" alt="QRIS saat ini">
            <label><input type="checkbox" name="remove_qris" value="1"> Nonaktifkan QRIS</label>
          @endif
        </div>
        @foreach(\App\Support\Lotus::SIZES as $size)
            <div class="field"><label>Shopee {{ strtoupper($size) }}</label><input class="input" type="url" name="shopee_{{ $size }}" value="{{ old('shopee_'.$size,$settings['shopee_'.$size]??'') }}"></div>
        @endforeach
    </div>
    @foreach(['terms'=>'Syarat dan Ketentuan (termasuk pengiriman)','refund'=>'Kebijakan Refund','faq'=>'FAQ'] as $key=>$label)
        <div class="field"><label>{{ $label }}</label><textarea class="input" name="{{ $key }}" rows="6" required>{{ old($key,$settings[$key]??config('lotus.policies.'.$key)) }}</textarea></div>
    @endforeach
    <button class="btn btn-primary">Simpan pengaturan</button>
</form>
<h2>Event dan banner PO</h2>
@foreach(collect([null])->concat($events->items()) as $event)
    <section class="card">
        <form method="post" action="{{ route('owner.lotus.event',$event?->id ? ['event'=>$event->id] : []) }}" enctype="multipart/form-data">
            @csrf
            <h3>{{ $event?->name ?? 'Tambah event' }}</h3>
            <div class="form-grid">
                <div class="field"><label>Nama event</label><input class="input" name="name" value="{{ $event?->name }}" required maxlength="160"></div>
                <div class="field"><label>Banner</label><input class="input" type="file" name="image" accept="image/*"></div>
                <div class="field"><label>Deskripsi</label><textarea class="input" name="description">{{ $event?->description }}</textarea></div>
                <label class="invoice-check"><input type="checkbox" name="active" value="1" @checked($event?->active ?? true)> Aktif</label>
            </div>
            <button class="btn btn-primary">Simpan event</button>
        </form>
        @if($event)<form method="post" action="{{ route('owner.lotus.event.destroy',$event) }}" data-confirm="Hapus event ini? Produk tetap tersimpan.">@csrf @method('delete')<button class="btn btn-danger btn-sm">Hapus event</button></form>@endif
    </section>
@endforeach
{{ $events->withQueryString()->links() }}
<h2>Galeri proof publik</h2>
@foreach(collect([null])->concat($proofs->items()) as $proof)
    <section class="card">
        <form method="post" action="{{ route('owner.lotus.proof',$proof?->id ? ['proof'=>$proof->id] : []) }}" enctype="multipart/form-data">
            @csrf
            <h3>{{ $proof?->caption ?? 'Tambah foto' }}</h3>
            <div class="form-grid">
                <div class="field"><label>Album</label><select class="select" name="stage">@foreach(\App\Support\Lotus::PROOF_STAGES as $key=>$label)<option value="{{ $key }}" @selected($proof?->stage===$key)>{{ $label }}</option>@endforeach</select></div>
                <div class="field"><label>Foto</label><input class="input" type="file" name="image" accept="image/*" @required(!$proof)></div>
                <div class="field"><label>Keterangan</label><input class="input" name="caption" value="{{ $proof?->caption }}" required maxlength="500"></div>
                <label class="invoice-check"><input type="checkbox" name="published" value="1" @checked($proof?->published ?? true)> Tampilkan publik</label>
            </div>
            <button class="btn btn-primary">Simpan foto</button>
        </form>
        @if($proof)<form method="post" action="{{ route('owner.lotus.proof.destroy',$proof->id) }}" data-confirm="Hapus foto galeri ini?">@csrf @method('delete')<button class="btn btn-danger btn-sm">Hapus foto</button></form>@endif
    </section>
@endforeach
{{ $proofs->withQueryString()->links() }}
@endsection
