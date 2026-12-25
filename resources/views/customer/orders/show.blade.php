@extends('layouts.dashboard')
@section('title','Detail Order')
@section('dashboard')<div class="page-head"><div><div class="eyebrow">{{ strtoupper($order->source_type) }}</div><h1>{{ $order->order_number }}</h1><p class="muted">Dibuat {{ $order->created_at->translatedFormat('d F Y, H.i') }}</p></div><span class="badge status-colored" style="--status-color:{{ \App\Services\OrderStatusService::color($order->status) }}">{{ \App\Services\OrderStatusService::customerLabel($order, $order->status) }}</span></div><div class="grid grid-2"><div class="card"><h3>Barang</h3>@foreach($order->items as $item)<div class="summary-row"><div><strong>{{ $item->item_name }}</strong><div class="small muted">{{ $item->details ?: $item->description_type ?: '-' }}</div></div><span>{{ $item->qty }} pcs</span></div>
@if($item->benefit)<p class="small lotus-policy">Benefit + Batch: {{ $item->benefit }}</p>@endif
@if($item->cancelled_qty || $item->refunded_qty)<p class="small">Batal: {{ $item->cancelled_qty }} pcs | Refund: {{ $item->refunded_qty }} pcs</p>@endif
@if($item->refund_note)<p class="small lotus-policy">{{ $item->refund_note }}</p>@endif
@endforeach</div>
<div class="card"><h3>Perjalanan barang</h3>
@if($order->fulfillment_choice==='hold' && !$order->shopee_checked_out_at && !in_array($order->status,['refund','cancelled'],true))<span class="badge">Timbun</span>@endif
<ol class="lotus-timeline">
@forelse($order->statusHistories as $entry)
<li><strong>{{ \App\Services\OrderStatusService::customerLabel($order, $entry->to_status) }}</strong><br><small>{{ $entry->changed_at?->format('d/m/Y H:i') }} WIB</small></li>
@empty
<li><strong>{{ \App\Services\OrderStatusService::customerLabel($order, $order->status) }}</strong></li>
@endforelse
</ol></div><div class="card"><h3>Informasi order</h3><div class="summary-row"><span>GO</span><strong>{{ $order->goGroup?->name ?: '-' }}</strong></div><div class="summary-row"><span>Batch</span><strong>{{ $order->batch?->code ?: '-' }}</strong></div><div class="summary-row"><span>Rate saat checkout</span><strong>{{ $order->rate_snapshot ? number_format($order->rate_snapshot,2,',','.').' '.$order->currency_code : '-' }}</strong></div><div class="summary-row"><span>Tiba di warehouse Jajanan Lotus</span><strong>{{ $order->arrived_gbu_at?->translatedFormat('d F Y') ?: '-' }}</strong></div></div><div class="card" style="grid-column:1/-1"><h3>Tagihan terkait</h3>@forelse($order->invoices->merge($order->groupedInvoices)->where('status','!=','cancelled') as $i)<div class="summary-row"><div><strong>{{ $i->invoice_number }}</strong><div class="small muted">{{ strtoupper($i->type) }}</div></div><a class="btn btn-soft btn-sm" href="{{ route('customer.invoices.show',$i) }}">Rp{{ number_format($i->outstanding(),0,',','.') }}</a></div>@empty<div class="empty">Belum ada tagihan.</div>@endforelse</div></div>@endsection
