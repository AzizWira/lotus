@extends('layouts.dashboard')
@section('title','Konten Lotus')
@section('dashboard')
<div class="page-head"><div><div class="eyebrow">Jajanan Lotus</div><h1>Konten dan metode pembayaran</h1></div></div>
<form class="card content-editor form-stack" method="post" action="{{ route('owner.lotus.settings') }}" enctype="multipart/form-data">
    @csrf
    <h3>QRIS, tautan Shopee, dan kebijakan</h3>
    <div class="form-grid">
        <div class="form-stack">
            <x-image-upload id="lotus-qris" label="Gambar QRIS" name="qris" :path="$settings['qris_image'] ?? null" help="JPG, PNG, atau WebP. Maksimal 5 MB."/>
            @if(!empty($settings['qris_image']))
                <label class="invoice-check"><input type="checkbox" name="remove_qris" value="1"> Nonaktifkan QRIS</label>
            @endif
        </div>
        <div class="form-stack">
            @foreach(\App\Support\Lotus::SIZES as $size)
                <div class="field"><label for="shopee-{{ $size }}">Shopee {{ strtoupper($size) }}</label><input id="shopee-{{ $size }}" class="input" type="url" name="shopee_{{ $size }}" value="{{ old('shopee_'.$size,$settings['shopee_'.$size]??'') }}"></div>
            @endforeach
        </div>
    </div>
    @foreach(['terms'=>'Syarat dan Ketentuan (termasuk pengiriman)','refund'=>'Kebijakan Refund','faq'=>'FAQ'] as $key=>$label)
        <div class="field"><label>{{ $label }}</label><textarea class="input" name="{{ $key }}" rows="6" required>{{ old($key,$settings[$key]??config('lotus.policies.'.$key)) }}</textarea></div>
    @endforeach
    <div class="actions"><button class="btn btn-primary">Simpan pengaturan</button></div>
</form>
<section class="content-editor-section" aria-labelledby="lotus-events-title">
<h2 id="lotus-events-title">Event dan banner PO</h2>
@foreach(collect([null])->concat($events->items()) as $event)
    <section class="card">
        <form class="content-editor form-stack" method="post" action="{{ route('owner.lotus.event',$event?->id ? ['event'=>$event->id] : []) }}" enctype="multipart/form-data">
            @csrf
            <h3>{{ $event?->name ?? 'Tambah event' }}</h3>
            <div class="form-grid">
                <div class="field"><label>Nama event</label><input class="input" name="name" value="{{ $event?->name }}" required maxlength="160"></div>
                <x-image-upload :id="'event-banner-'.($event?->id ?? 'new')" label="Banner event" :path="$event?->image_path" accept="image/*" help="Maksimal 5 MB."/>
                <div class="field"><label>Deskripsi</label><textarea class="input" name="description">{{ $event?->description }}</textarea></div>
                <label class="invoice-check"><input type="checkbox" name="active" value="1" @checked($event?->active ?? true)> Aktif</label>
            </div>
            <div class="actions"><button class="btn btn-primary">Simpan event</button></div>
        </form>
        @if($event)<form method="post" action="{{ route('owner.lotus.event.destroy',$event) }}" data-confirm="Hapus event ini? Produk tetap tersimpan.">@csrf @method('delete')<button class="btn btn-danger btn-sm">Hapus event</button></form>@endif
    </section>
@endforeach
{{ $events->withQueryString()->links() }}
</section>
<section class="content-editor-section" aria-labelledby="galeri-proof">
<h2 id="galeri-proof">Galeri proof publik</h2>
<form class="card content-editor form-stack" method="post" action="{{ route('owner.lotus.proof.bulk') }}" enctype="multipart/form-data" data-loading-text="Mengunggah foto proof…">
    @csrf
    <h3>Tambah foto proof</h3>
    <div class="proof-upload-fields">
        <div class="field">
            <label for="proof-album">Album</label>
            <select class="select" name="stage" id="proof-album" required>
                @foreach(\App\Support\Lotus::PROOF_STAGES as $key => $label)
                    <option value="{{ $key }}" @selected(old('stage') === $key)>{{ $label }}</option>
                @endforeach
            </select>
        </div>
        <x-image-upload id="proof-gallery-files" label="Foto proof" name="images[]" accept="image/*"
            :help="'Buka pemilih lagi untuk menambah foto. Maksimal '.\App\Support\Lotus::PROOF_UPLOAD_LIMIT.' foto, 5 MB per foto.'"
            :data-proof-gallery-files="\App\Support\Lotus::PROOF_UPLOAD_LIMIT" multiple required/>
    </div>
    <div class="proof-upload-previews" data-proof-gallery-captions data-previous-captions="{{ json_encode(old('captions', [])) }}" hidden></div>
    <input type="hidden" name="published" value="0">
    <div class="proof-upload-actions">
        <label class="invoice-check"><input type="checkbox" name="published" value="1" @checked(old('published', true))> Tampilkan publik</label>
        <button class="btn btn-primary">Simpan foto</button>
    </div>
</form>
@foreach($proofs as $proof)
    <section class="card">
        <form class="content-editor form-stack" method="post" action="{{ route('owner.lotus.proof', ['proof' => $proof->id]) }}" enctype="multipart/form-data">
            @csrf
            <h3>{{ $proof->caption }}</h3>
            <div class="form-grid">
                <div class="field"><label>Album</label><select class="select" name="stage">@foreach(\App\Support\Lotus::PROOF_STAGES as $key=>$label)<option value="{{ $key }}" @selected($proof?->stage===$key)>{{ $label }}</option>@endforeach</select></div>
                <x-image-upload :id="'proof-photo-'.$proof->id" label="Foto proof" :path="$proof->image_path" accept="image/*" help="Maksimal 5 MB."/>
                <div class="field"><label>Keterangan</label><input class="input" name="caption" value="{{ $proof?->caption }}" required maxlength="500"></div>
                <label class="invoice-check"><input type="checkbox" name="published" value="1" @checked($proof?->published ?? true)> Tampilkan publik</label>
            </div>
            <div class="actions"><button class="btn btn-primary">Simpan foto</button></div>
        </form>
        <form method="post" action="{{ route('owner.lotus.proof.destroy',$proof->id) }}" data-confirm="Hapus foto galeri ini?">@csrf @method('delete')<button class="btn btn-danger btn-sm">Hapus foto</button></form>
    </section>
@endforeach
{{ $proofs->withQueryString()->links() }}
</section>
@endsection
