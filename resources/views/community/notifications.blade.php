@extends('layouts.app')
@section('title','Notifikasi - Jajanan Lotus')

@section('content')
<section class="container notification-page">
    <div class="notification-header">
        <div>
            <h1>Notifikasi</h1>
            <p>Update pesanan, tagihan, dan pembayaran.</p>
        </div>
        <button class="btn btn-neutral notification-help" type="button" data-open-push-help aria-haspopup="dialog" aria-controls="push-help" aria-label="Panduan notifikasi" title="Panduan notifikasi">
            <x-encoer-icon name="help"/>
        </button>
    </div>

    <section class="notification-device" aria-labelledby="device-title" data-push-settings data-key="{{ $pushKey }}" data-status-url="{{ route('push.status') }}">
        <x-encoer-icon name="bell"/>
        <div class="notification-device-copy">
            <h2 id="device-title">Notifikasi perangkat</h2>
            <span class="push-state" data-push-state aria-live="polite">Memeriksa</span>
            <p class="small" data-push-status role="status">Memeriksa perangkat ini.</p>
        </div>
        <button type="button" class="btn btn-primary" data-toggle-push disabled>Memeriksa…</button>
    </section>

    <section class="notification-inbox" aria-labelledby="inbox-title">
        <div class="notification-inbox-header">
            <h2 id="inbox-title">Kotak masuk</h2>
            <form method="post" action="{{ route('notifications.read') }}">
                @csrf
                <button class="btn btn-soft">Tandai semua dibaca</button>
            </form>
        </div>
        @forelse($notifications as $notification)
            <article class="notification-item {{ $notification->read_at ? '' : 'unread' }}">
                <div class="notification-item-heading">
                    <strong>{{ $notification->data['title'] ?? 'Pembaruan Jajanan Lotus' }}</strong>
                    <time datetime="{{ $notification->created_at->toIso8601String() }}">{{ $notification->created_at->diffForHumans() }}</time>
                </div>
                <p>{{ $notification->data['message'] ?? $notification->data['label'] ?? 'Ada pembaruan untuk akunmu.' }}</p>
                @if(isset($notification->data['invoice_id']))
                    <a class="text-link" href="{{ route('customer.invoices.show', $notification->data['invoice_id']) }}">Lihat tagihan</a>
                @elseif(isset($notification->data['order_id']))
                    <a class="text-link" href="{{ route('customer.orders.show', $notification->data['order_id']) }}">Lihat pesanan</a>
                @endif
            </article>
        @empty
            <div class="notification-empty"><x-encoer-icon name="bell"/><p>Belum ada notifikasi.</p></div>
        @endforelse
    </section>
    {{ $notifications->links() }}
</section>

<dialog class="dialog install-dialog push-help-dialog" id="push-help" aria-labelledby="push-help-title">
    <div class="dialog-body">
        <h2 id="push-help-title">Panduan notifikasi</h2>
        <p>Kotak masuk web menyimpan notifikasi akun. Aktifkan notifikasi perangkat agar browser juga bisa menampilkan pemberitahuan.</p>
        <ul class="install-steps">
            <li><strong>Chrome atau Edge.</strong> Klik Aktifkan, lalu pilih Izinkan saat diminta browser.</li>
            <li><strong>iPhone atau iPad (iOS/iPadOS 16.4+).</strong> Di Safari, pilih Bagikan lalu Tambahkan ke Layar Utama. Buka dari ikon aplikasi, lalu aktifkan notifikasi.</li>
            <li><strong>Izin diblokir.</strong> Ubah izin Notifikasi di pengaturan situs browser, lalu kembali ke halaman ini.</li>
            <li><strong>Chrome Android gagal mendaftarkan perangkat.</strong> Buka situs di tab Chrome biasa. Cek izin notifikasi Chrome di pengaturan Android, lalu coba aktifkan lagi lewat Wi-Fi atau data seluler.</li>
        </ul>
        <p class="small muted" data-push-test-result aria-live="polite"></p>
        <div class="dialog-actions">
            <button type="button" class="btn btn-soft" data-test-push hidden>Kirim notifikasi percobaan</button>
            <form method="dialog"><button class="btn btn-primary">Tutup</button></form>
        </div>
    </div>
</dialog>
@endsection
