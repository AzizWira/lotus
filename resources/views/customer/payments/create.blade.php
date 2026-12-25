@extends('layouts.dashboard')
@section('title','Kirim Pembayaran')
@section('dashboard')
<div class="page-head"><div><div class="eyebrow">PEMBAYARAN</div><h1>Transfer & kirim bukti</h1><p class="muted">Pilih rekening yang benar-benar kamu gunakan saat transfer. Pembayaran valid setelah Owner mencocokkannya dengan mutasi.</p></div></div>
<div class="split">
<div class="card"><h3>Tagihan yang dibayar</h3>@foreach($invoices as $invoice)<div class="summary-row"><div><strong>{{ $invoice->invoice_number }}</strong><div class="small muted">{{ strtoupper($invoice->type) }}</div></div><div class="money">Rp{{ number_format($invoice->outstanding(),0,',','.') }}</div></div>@endforeach<div class="summary-row" style="font-size:1.1rem"><strong>Total transfer</strong><strong>Rp{{ number_format($total,0,',','.') }}</strong></div></div>
<div>
<form class="card" method="post" action="{{ route('customer.payments.store') }}" enctype="multipart/form-data">@csrf
@foreach($invoices as $invoice)<input type="hidden" name="invoice_ids[]" value="{{ $invoice->id }}">@endforeach
<h3>Pilih metode pembayaran</h3>
@if($qris)
<div class="field"><label>Metode</label><select class="select" name="method" id="lotus-method"><option value="bank">Transfer bank</option><option value="qris" @selected(old('method')==='qris')>QRIS</option></select></div>
<details class="card" id="lotus-qr" @if(old('method')==='qris') open @endif>
    <summary>Pindai QRIS</summary>
    <img class="lotus-payment-qr" src="{{ asset('storage/'.$qris) }}" alt="QRIS Jajanan Lotus">
    <p>Biaya admin 0,3% atas seluruh nominal transaksi di atas Rp500.000.</p>
    <label class="invoice-check"><input id="lotus-split" type="checkbox" name="qris_split" value="1" @checked(old('qris_split'))> Saya pecah pembayaran menjadi transaksi masing-masing maksimal Rp500.000</label>
    <p><strong id="lotus-qris-total">Total QRIS: Rp{{ number_format($total + \App\Support\Lotus::qrisFee($total),0,',','.') }}</strong></p>
</details>
@endif
@if($paymentTwo)
    <div class="field"><label>Setelah pembayaran disetujui</label><select class="select" name="fulfillment_choice" required><option value="">Pilih</option><option value="ship" @selected(old('fulfillment_choice')==='ship')>Langsung checkout Shopee</option><option value="hold" @selected(old('fulfillment_choice')==='hold')>Timbun dulu</option></select><small>Pilihan berlaku untuk semua barang dalam tagihan payment 2 terpilih.</small></div>
@endif
<div class="field"><label>Rekening tujuan</label><div class="bank-choice-list" id="lotus-bank-list">@forelse($banks as $bank)<label class="bank-choice"><input type="radio" name="bank_account_id" value="{{ $bank->id }}" @required(!$qris)><span class="bank-choice-body"><strong>{{ $bank->bank_name }}</strong><span class="money">{{ $bank->account_number }}</span><span>{{ $bank->account_name }}</span>@if($bank->instructions)<span class="small muted">{{ $bank->instructions }}</span>@endif</span></label>@empty<div class="alert error">Rekening pembayaran belum tersedia. Hubungi Owner sebelum transfer.</div>@endforelse</div></div>
<div class="field" style="margin-top:18px"><label>Bukti transfer</label><input class="input" type="file" name="proof" accept="{{ $imageOnly ? 'image/jpeg,image/png,image/webp' : 'image/jpeg,image/png,image/webp,application/pdf' }}" required data-proof-input><div class="help">Satu foto JPG, PNG, atau WEBP maksimal 5 MB. Gabungkan beberapa bukti menjadi satu gambar. @unless($imageOnly) PDF juga diterima untuk transfer tagihan lama. @endunless</div></div><div class="proof-upload-preview" data-proof-preview hidden></div><button class="btn btn-primary" style="width:100%;margin-top:16px" @disabled($banks->isEmpty() && !$qris)>Kirim untuk verifikasi</button>
</form></div></div>
@if($qris)
<script>
(() => {
    const method = document.getElementById('lotus-method');
    const split = document.getElementById('lotus-split');
    const list = document.getElementById('lotus-bank-list');
    const qr = document.getElementById('lotus-qr');
    const full = {{ (int) $total }};
    function refresh() {
        const isQris = method.value === 'qris';
        list.hidden = isQris;
        list.querySelectorAll('input').forEach(input => { input.disabled = isQris; input.required = !isQris; });
        qr.hidden = !isQris;
        qr.open = isQris;
        split.disabled = !isQris;
        const fee = full > 500000 && !split.checked ? Math.round(full * .003) : 0;
        document.getElementById('lotus-qris-total').textContent = 'Total QRIS: Rp'+(full+fee).toLocaleString('id-ID')+' (admin Rp'+fee.toLocaleString('id-ID')+')';
    }
    method.addEventListener('change', refresh);
    split.addEventListener('change', refresh);
    refresh();
})();
</script>
@endif
@endsection
