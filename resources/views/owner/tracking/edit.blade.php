@extends('layouts.dashboard')
@section('title', 'Atur tracking')
@section('dashboard')
<div class="page-head">
    <div><div class="eyebrow">TRACKING</div><h1>Atur tracking</h1><p class="muted">{{ $shipment->reference }}</p></div>
    <a class="btn btn-neutral" href="{{ route('owner.tracking.index') }}">Kembali ke Tracking</a>
</div>
<form method="post" action="{{ route('owner.tracking.update', $shipment) }}" class="card">
    @csrf @method('patch')
    <div class="form-grid">
        <div class="field"><label for="tracking-ref">Referensi</label><input id="tracking-ref" class="input" name="reference" value="{{ old('reference', $shipment->reference) }}" maxlength="100" required></div>
        <div class="field"><label for="tracking-item">Barang</label><input id="tracking-item" class="input" name="item_details" value="{{ old('item_details', $shipment->item_details) }}" maxlength="180" required></div>
        <div class="field"><label for="tracking-description">Keterangan</label><input id="tracking-description" class="input" name="description_type" value="{{ old('description_type', $shipment->description_type) }}" maxlength="100" required></div>
        <div class="field"><label for="tracking-info">Info</label><input id="tracking-info" class="input" name="info" value="{{ old('info', $shipment->info) }}" maxlength="1000"></div>
        <div class="field"><label for="tracking-country">Negara</label><select id="tracking-country" class="select" name="country_id" required>
            @foreach($countries as $country)<option value="{{ $country->id }}" @selected(old('country_id', $shipment->country_id) == $country->id)>{{ $country->name }}</option>@endforeach
        </select></div>
        <div class="field"><label for="tracking-number">Tracking Number</label><input id="tracking-number" class="input" name="tracking_number" value="{{ old('tracking_number', $shipment->tracking_number) }}" maxlength="180"></div>
        <div class="field"><label for="tracking-status">Status</label><select id="tracking-status" class="select" name="status" required>
            @foreach(\App\Services\OrderStatusService::statuses() as $status)<option value="{{ $status }}" @selected(old('status', $shipment->status) === $status)>{{ \App\Services\OrderStatusService::label($status) }}</option>@endforeach
        </select><div class="help">Perubahan status dicatat pada timeline.</div></div>
        <div class="field full"><input type="hidden" name="visible_publicly" value="0"><label><input type="checkbox" name="visible_publicly" value="1" @checked(old('visible_publicly', $shipment->visible_publicly))> Tampilkan publik</label></div>
    </div>
    <div class="actions" style="margin-top:14px"><button class="btn btn-primary">Simpan</button></div>
</form>
<section class="card" style="margin-top:18px">
    @include('partials.tracking-timeline')
    <form method="post" action="{{ route('owner.tracking.destroy', $shipment) }}" data-confirm-title="Hapus tracking?" data-confirm="Hapus tracking manual dan timeline-nya secara permanen?" style="margin-top:18px">
        @csrf @method('delete')
        <button class="btn btn-danger">Hapus tracking</button>
    </form>
</section>
@endsection
