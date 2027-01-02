<h2>Timeline tracking</h2>
@if($shipment->statusHistories->isEmpty())
    <p class="muted">Belum ada riwayat perubahan. Status saat ini: {{ \App\Services\OrderStatusService::label($shipment->status) }}.</p>
@else
    <ol class="lotus-timeline">
        @foreach($shipment->statusHistories as $entry)
            <li>
                <strong>{{ \App\Services\OrderStatusService::label($entry->to_status) }}</strong><br>
                <time datetime="{{ $entry->changed_at->toIso8601String() }}" class="small muted">{{ $entry->changed_at->format('d/m/Y H:i') }} WIB</time>
            </li>
        @endforeach
    </ol>
@endif
