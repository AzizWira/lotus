@extends('layouts.dashboard')
@section('title','Buat Payment 2')
@section('dashboard')
<div class="page-head"><div><div class="eyebrow">TAGIHAN LOTUS</div><h1>Buat Payment 2</h1><p>Pilih barang dengan pembayaran awal lunas dari satu customer. Satu tagihan menggunakan satu link Shopee.</p></div></div>
<form method="post" class="card" action="{{ route('owner.lotus.issue') }}">
    @csrf
    <div class="form-grid">
        <div class="field"><label>Nominal gabungan (Rp)</label><input type="number" class="input" name="amount" min="1" required value="{{ old('amount') }}"></div>
        <div class="field"><label>Deadline (WIB)</label><input type="datetime-local" class="input" name="deadline_at" required value="{{ old('deadline_at') }}"></div>
        <div class="field"><label>Ukuran paket</label><select class="select" name="package_size" required>@foreach(\App\Support\Lotus::SIZES as $size)<option @selected(old('package_size')===$size)>{{ $size }}</option>@endforeach</select></div>
        <div class="field"><label>Link Shopee (opsional)</label><input class="input" name="shopee_url" type="url" value="{{ old('shopee_url') }}"><small>Kosongkan untuk memakai link yang sudah dipasang di pengaturan.</small></div>
        <div class="field"><label>Rincian tax, ongkir internasional dan biaya terkait</label><textarea class="input" name="notes" maxlength="2000" required>{{ old('notes') }}</textarea></div>
    </div>
    @forelse($orders as $order)
        <label class="summary-row"><span><strong>{{ $order->customer->name }}</strong> | {{ $order->order_number }}<br>{{ $order->items->pluck('item_name')->join(', ') }}</span><input type="checkbox" name="orders[]" value="{{ $order->id }}" @checked(in_array($order->id, old('orders', [])))></label>
    @empty <p>Belum ada pesanan yang siap ditagih.</p> @endforelse
    <button class="btn btn-primary" @disabled($orders->isEmpty())>Terbitkan Payment 2</button>
</form>
{{ $orders->withQueryString()->links() }}
@endsection
