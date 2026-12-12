<aside class="install-invite" data-install-banner data-install-auto="{{ request()->routeIs('home','catalog.*') ? '1' : '0' }}" hidden aria-labelledby="install-invite-title">
    <img src="{{ asset('images/encoer-logo.png') }}" width="70" height="70" alt="">
    <div class="install-invite-copy">
        <strong id="install-invite-title">Wishlist-mu, satu ketukan saja.</strong>
        <p>Pasang ENCOER.ID di layar utama untuk akses pesanan dan kabar paket lebih cepat.</p>
        <div class="actions">
            <button type="button" class="btn btn-primary btn-sm install-icon-button" data-install aria-label="Pasang aplikasi" title="Pasang aplikasi"><x-encoer-icon name="install"/></button>
            <button type="button" class="install-later" data-dismiss-install>Nanti saja</button>
        </div>
    </div>
</aside>
<dialog class="dialog install-dialog" id="install-dialog" aria-labelledby="install-dialog-title">
    <div class="dialog-body">
        <img class="install-dialog-logo" src="{{ asset('images/encoer-logo.png') }}" width="90" height="90" alt="ENCOER.ID">
        <div class="overline">YOUR WISHLIST, A LITTLE CLOSER</div>
        <h2 id="install-dialog-title">Pasang di layar utamamu.</h2>
        <p class="muted" data-install-help></p>
        <ol class="install-steps" data-install-steps></ol>
        <p class="small muted">Setelah terpasang, masuk ke akun lalu buka <a href="{{ route('notifications') }}">Notifikasi & aplikasi</a> untuk mengaktifkan kabar pesanan di HP.</p>
        <div class="dialog-actions"><button type="button" class="btn btn-primary" data-close-install>Mengerti</button></div>
    </div>
</dialog>
