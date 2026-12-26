@php
    $usage = $analysis['storage'];
    $quota = \App\Services\LotusStorage::CAPACITY;
    $low = $usage['remaining'] < \App\Services\LotusStorage::LOW_SPACE;
    $largestCategory = max(1, max($usage['categories']));
    $dailyMax = max(1, $analysis['days']->max('users'), $analysis['days']->max('orders'));
    $size = \App\Services\LotusStorage::format(...);
@endphp

<section class="owner-analysis" aria-labelledby="analysis-title">
    <h2 id="analysis-title">Analisis</h2>
    @if($low)
        <p class="alert error" role="status">Ruang penyimpanan hampir habis. Sisa {{ $size($usage['remaining']) }} dari 1 GB.</p>
        <dialog class="dialog" data-storage-warning aria-labelledby="storage-warning-title">
            <div class="dialog-body">
                <h2 id="storage-warning-title">Ruang penyimpanan hampir habis</h2>
                <p>Sisa {{ $size($usage['remaining']) }} dari 1 GB. Unggahan yang melebihi sisa ruang akan ditolak.</p>
                <form method="dialog"><button class="btn btn-primary">Tutup</button></form>
            </div>
        </dialog>
    @endif
    <div class="grid grid-2">
        <article class="card">
            <h3>Penyimpanan file website</h3>
            <div class="summary-row"><span>Terpakai</span><strong>{{ $size($usage['used']) }}</strong></div>
            <div class="summary-row"><span>Tersisa dari 1 GB</span><strong>{{ $size($usage['remaining']) }}</strong></div>
            <progress max="{{ $quota }}" value="{{ min($quota, $usage['used']) }}" aria-label="Pemakaian batas 1 GB"></progress>
            <div class="analysis-storage-categories">
                @foreach($usage['categories'] as $category => $bytes)
                    <div class="analysis-bar-row">
                        <span>{{ $category }}</span>
                        <progress max="{{ $largestCategory }}" value="{{ $bytes }}" aria-label="{{ $category }}"></progress>
                        <strong>{{ $size($bytes) }}</strong>
                    </div>
                @endforeach
            </div>
        </article>
        <article class="card">
            <h3>Pengguna dan order</h3>
            <div class="summary-row"><span>Akun terdaftar</span><strong>{{ number_format($analysis['users'], 0, ',', '.') }}</strong></div>
            <div class="summary-row"><span>Akun aktif</span><strong>{{ number_format($analysis['active_users'], 0, ',', '.') }}</strong></div>
            <h4>7 hari terakhir</h4>
            <div class="analysis-chart-key"><span>Akun baru</span><span>Order baru</span></div>
            @foreach($analysis['days'] as $day)
                <div class="analysis-day">
                    <span>{{ $day['label'] }}</span>
                    <div class="analysis-bar-row"><progress max="{{ $dailyMax }}" value="{{ $day['users'] }}" aria-label="Akun baru {{ $day['label'] }}"></progress><strong>{{ $day['users'] }}</strong></div>
                    <div class="analysis-bar-row"><progress class="analysis-orders" max="{{ $dailyMax }}" value="{{ $day['orders'] }}" aria-label="Order baru {{ $day['label'] }}"></progress><strong>{{ $day['orders'] }}</strong></div>
                </div>
            @endforeach
        </article>
    </div>
</section>
