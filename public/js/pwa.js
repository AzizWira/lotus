(() => {
  const all = selector => [...document.querySelectorAll(selector)];
  const banner = document.querySelector('[data-install-banner]');
  const dialog = document.querySelector('#install-dialog');
  const status = document.querySelector('[data-push-status]');
  const media = window.matchMedia('(display-mode: standalone)');
  const isIOS = /iPad|iPhone|iPod/.test(navigator.userAgent) || (navigator.platform === 'MacIntel' && navigator.maxTouchPoints > 1);
  const isMobile = isIOS || /Android/.test(navigator.userAgent);
  const isEmbedded = /FBAN|FBAV|Instagram|Line\/|MicroMessenger/.test(navigator.userAgent);
  const installed = () => media.matches || navigator.standalone === true;
  const secure = window.isSecureContext;
  let nativePrompt = null;
  let bannerTimer;
  let dismissed = false;
  let registrationError;
  const updateStatus = text => { if (status) status.textContent = text; };
  const csrf = () => document.querySelector('meta[name="csrf-token"]')?.content || '';
  const hideBanner = () => { if (banner) banner.hidden = true; };
  const hideInstalledUI = () => {
    if (!installed()) return;
    hideBanner();
    all('[data-install]').forEach(button => { button.hidden = true; });
    if (dialog?.open) dialog.close();
  };
  const recentlyDismissed = () => {
    if (dismissed) return true;
    try { return Date.now() - Number(localStorage.getItem('encoer-install-dismissed') || 0) < 7 * 86400000; }
    catch (_) { return false; }
  };
  const suggestInstall = () => {
    if (!banner || banner.dataset.installAuto !== '1' || !secure || installed() || recentlyDismissed() || (!nativePrompt && !isMobile)) return;
    clearTimeout(bannerTimer);
    bannerTimer = setTimeout(() => {
      if (!installed() && !recentlyDismissed()) banner.hidden = false;
    }, 1600);
  };
  const dismissInstall = () => {
    dismissed = true;
    hideBanner();
    try { localStorage.setItem('encoer-install-dismissed', String(Date.now())); } catch (_) {}
  };

  const showInstallHelp = () => {
    if (!dialog) return;
    let message;
    let steps;
    if (!secure) {
      message = 'Instalasi dan notifikasi membutuhkan koneksi aman. Buka alamat HTTPS resmi ENCOER.ID.';
      steps = ['Gunakan alamat situs yang diawali https://.', 'Buka kembali menu Pasang aplikasi setelah halaman terhubung dengan aman.'];
    } else if (isEmbedded) {
      message = 'Browser di dalam aplikasi ini belum menawarkan instalasi.';
      steps = ['Buka menu aplikasi lalu pilih Buka di browser.', 'Gunakan Safari di iPhone atau Chrome di Android.', 'Pilih Pasang aplikasi lagi dari halaman ENCOER.ID.'];
    } else if (isIOS) {
      message = 'Di iPhone dan iPad, pemasangan dilakukan melalui menu Safari.';
      steps = ['Buka situs ini di Safari.', 'Pilih Bagikan, lalu Tambahkan ke Layar Utama.', 'Pilih Tambah, kemudian buka ENCOER.ID dari ikon di layar utama.'];
    } else if (/Android/.test(navigator.userAgent)) {
      message = 'Jika popup instal belum ditawarkan, gunakan menu browser.';
      steps = ['Buka situs ini di Chrome.', 'Buka menu browser dan cari Instal aplikasi atau Tambahkan ke layar utama.', 'Ikuti konfirmasi yang ditampilkan browser. Jika pilihan belum ada, coba lagi setelah halaman selesai dimuat.'];
    } else {
      message = 'Pilih instalasi melalui menu browser jika popup belum tersedia.';
      steps = ['Di Chrome atau Edge, cari ikon instalasi di kolom alamat atau menu browser.', 'Di Safari Mac yang mendukungnya, pilih File lalu Add to Dock.', 'Jika browser belum mendukung pemasangan, situs tetap bisa dipakai seperti biasa.'];
    }
    dialog.querySelector('[data-install-help]').textContent = message;
    const list = dialog.querySelector('[data-install-steps]');
    list.replaceChildren();
    steps.forEach(text => { const item = document.createElement('li'); item.textContent = text; list.append(item); });
    if (!dialog.open) dialog.showModal();
  };

  window.addEventListener('beforeinstallprompt', event => {
    event.preventDefault();
    nativePrompt = event;
    suggestInstall();
  });
  window.addEventListener('appinstalled', () => {
    nativePrompt = null;
    hideBanner();
    all('[data-install]').forEach(button => { button.hidden = true; });
    if (dialog?.open) dialog.close();
  });
  media.addEventListener?.('change', hideInstalledUI);
  all('[data-dismiss-install]').forEach(button => button.addEventListener('click', dismissInstall));
  all('[data-close-install]').forEach(button => button.addEventListener('click', () => dialog?.close()));
  all('[data-install]').forEach(button => button.addEventListener('click', async () => {
    if (installed()) return hideInstalledUI();
    if (!secure || !nativePrompt) return showInstallHelp();
    // Browser install events are single-use and must be consumed from this tap.
    const prompt = nativePrompt;
    nativePrompt = null;
    button.disabled = true;
    try {
      await prompt.prompt();
      const choice = await prompt.userChoice;
      if (choice?.outcome === 'accepted') hideBanner();
      else dismissInstall();
    } catch (_) {
      showInstallHelp();
    } finally { button.disabled = false; }
  }));
  hideInstalledUI();
  suggestInstall();

  const registration = secure && 'serviceWorker' in navigator
    ? navigator.serviceWorker.register('/sw.js').catch(error => { registrationError = error; return null; })
    : Promise.resolve(null);
  const timeout = (promise, milliseconds = 12000) => new Promise((resolve, reject) => {
    const timer = setTimeout(() => reject(new Error('Layanan notifikasi belum siap. Muat ulang halaman lalu coba kembali.')), milliseconds);
    promise.then(value => { clearTimeout(timer); resolve(value); }, error => { clearTimeout(timer); reject(error); });
  });
  const readyRegistration = async () => {
    if (!secure) throw new Error('Notifikasi HP membutuhkan alamat HTTPS. Alamat IP dengan HTTP belum mendukungnya.');
    if (!('serviceWorker' in navigator) || !('PushManager' in window)) throw new Error('Browser ini belum mendukung notifikasi HP. Buka melalui browser utama perangkatmu.');
    const registered = await timeout(registration);
    if (!registered || registrationError) throw new Error('Layanan notifikasi gagal dimuat. Muat ulang halaman lalu coba kembali.');
    return timeout(navigator.serviceWorker.ready);
  };
  const request = async (url, method, data) => {
    const response = await fetch(url, {
      method,
      headers: {'Content-Type': 'application/json', Accept: 'application/json', 'X-CSRF-TOKEN': csrf()},
      body: JSON.stringify(data),
    });
    const result = await response.json().catch(() => ({}));
    if (!response.ok) throw new Error(Object.values(result.errors || {}).flat()[0] || result.message || 'Permintaan belum berhasil. Pastikan kamu sudah login lalu coba kembali.');
    return result;
  };
  const toKey = value => {
    const normalized = value.replace(/-/g, '+').replace(/_/g, '/');
    const padded = normalized + '='.repeat((4 - normalized.length % 4) % 4);
    return Uint8Array.from(atob(padded), char => char.charCodeAt(0));
  };
  const enable = document.querySelector('[data-enable-push]');
  enable?.addEventListener('click', async () => {
    enable.disabled = true;
    try {
      if (!secure) throw new Error('Notifikasi HP membutuhkan alamat HTTPS. Gunakan alamat situs yang aman terlebih dahulu.');
      if (isIOS && !installed()) { showInstallHelp(); throw new Error('Di iPhone, pasang ENCOER.ID ke Layar Utama dan buka dari ikonnya terlebih dahulu. Push memerlukan iOS 16.4 atau lebih baru.'); }
      if (!('Notification' in window) || !('PushManager' in window)) throw new Error('Browser ini belum mendukung notifikasi HP.');
      if (!enable.dataset.key) throw new Error('Notifikasi belum dikonfigurasi oleh pengelola.');
      // Permission request remains directly connected to the user's tap.
      const permission = Notification.permission === 'granted' ? 'granted' : await Notification.requestPermission();
      if (permission !== 'granted') throw new Error('Izin notifikasi belum diberikan. Aktifkan izin melalui pengaturan browser lalu coba lagi.');
      updateStatus('Menghubungkan perangkat untuk menerima kabar pesanan…');
      const reg = await readyRegistration();
      const subscription = await reg.pushManager.getSubscription() || await reg.pushManager.subscribe({userVisibleOnly: true, applicationServerKey: toKey(enable.dataset.key)});
      await request('/push-subscriptions', 'POST', subscription.toJSON());
      updateStatus('Perangkat ini terdaftar. Pilih Kirim notifikasi percobaan untuk memeriksa penerimaan di HP.');
    } catch (error) { updateStatus(error.message); }
    finally { enable.disabled = false; }
  });
  document.querySelector('[data-disable-push]')?.addEventListener('click', async function () {
    this.disabled = true;
    try {
      const reg = await readyRegistration();
      const subscription = await reg.pushManager.getSubscription();
      if (subscription) {
        await request('/push-subscriptions', 'DELETE', {endpoint: subscription.endpoint});
        await subscription.unsubscribe();
      }
      updateStatus('Notifikasi perangkat ini dinonaktifkan.');
    } catch (error) { updateStatus(error.message); }
    finally { this.disabled = false; }
  });
  document.querySelector('[data-test-push]')?.addEventListener('click', async function () {
    this.disabled = true;
    try {
      const result = await request('/push-test', 'POST', {});
      updateStatus(result.message);
    } catch (error) { updateStatus(error.message); }
    finally { this.disabled = false; }
  });
  if (status && !secure) updateStatus('Halaman masih memakai HTTP. Buka alamat HTTPS resmi untuk mengaktifkan notifikasi HP.');
  else if (status && 'Notification' in window && Notification.permission === 'denied') updateStatus('Notifikasi diblokir. Ubah izin di pengaturan browser sebelum mengaktifkannya kembali.');
})();
