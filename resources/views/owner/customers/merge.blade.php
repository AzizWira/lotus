@extends('layouts.dashboard')
@section('title', 'Penggabungan data customer')
@section('dashboard')
<div class="page-head">
    <div><div class="eyebrow">CUSTOMER</div><h1>Penggabungan data customer</h1></div>
</div>
<div class="card">
    <div class="summary-row"><span>Email tujuan</span><strong>{{ $merge->target_email }}</strong></div>
    @if($merge->status === 'pending')
        <p data-merge-countdown="{{ $remainingMilliseconds }}" class="muted">Data akan digabung setelah waktu untuk mengurungkan berakhir.</p>
        <div class="actions" style="margin-top:14px">
            @if($remainingMilliseconds > 0)
                <form method="post" action="{{ route('owner.customer-merges.cancel', $merge) }}" data-merge-cancel>
                    @csrf
                    <button type="submit" class="btn btn-danger">Urungkan</button>
                </form>
            @endif
            <form method="post" action="{{ route('owner.customer-merges.complete', $merge) }}" data-merge-complete>
                @csrf
                <button type="submit" class="btn btn-soft" @disabled($remainingMilliseconds > 0)>Periksa hasil</button>
            </form>
        </div>
    @elseif($merge->status === 'completed')
        <p class="muted">Data telah digabungkan.</p>
        <a class="btn btn-primary" href="{{ route('owner.customers.show', $merge->target_id) }}">Buka customer tujuan</a>
    @elseif($merge->status === 'cancelled')
        <p class="muted">Penggabungan diurungkan. Data tidak dipindahkan.</p>
        <a class="btn btn-neutral" href="{{ route('owner.customers.index') }}">Kembali ke Customer</a>
    @else
        <p class="muted">Penggabungan gagal karena akun asal atau tujuan berubah. Data tidak dipindahkan.</p>
        <a class="btn btn-neutral" href="{{ route('owner.customers.index') }}">Kembali ke Customer</a>
    @endif
</div>
@endsection
