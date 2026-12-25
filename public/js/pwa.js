(() => {
  const all = selector => [...document.querySelectorAll(selector)];
  const banner = document.querySelector('[data-install-banner]');
  const dialog = document.querySelector('#install-dialog');
  const media = window.matchMedia('(display-mode: standalone)');
  const isIOS = /iPad|iPhone|iPod/.test(navigator.userAgent) || (navigator.platform === 'MacIntel' && navigator.maxTouchPoints > 1);
  const isMobile = isIOS || /Android/.test(navigator.userAgent);
  const isAndroidChrome = /Android/.test(navigator.userAgent) && /Chrome\//.test(navigator.userAgent);
  const isEmbedded = /FBAN|FBAV|Instagram|Line\/|MicroMessenger/.test(navigator.userAgent);
  const installed = () => media.matches || navigator.standalone === true;
  const secure = window.isSecureContext;
  let nativePrompt = null;
  let bannerTimer;
  let dismissed = false;
  let registrationError;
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
      message = 'Instalasi dan notifikasi membutuhkan koneksi aman. Buka alamat HTTPS resmi Jajanan Lotus.';
      steps = ['Gunakan alamat situs yang diawali https://.', 'Buka kembali menu Pasang aplikasi setelah halaman terhubung dengan aman.'];
    } else if (isEmbedded) {
      message = 'Browser di dalam aplikasi ini belum menawarkan instalasi.';
      steps = ['Buka menu aplikasi lalu pilih Buka di browser.', 'Gunakan Safari di iPhone atau Chrome di Android.', 'Pilih Pasang aplikasi lagi dari halaman Jajanan Lotus.'];
    } else if (isIOS) {
      message = 'Di iPhone dan iPad, pemasangan dilakukan melalui menu Safari.';
      steps = ['Buka situs ini di Safari.', 'Pilih Bagikan, lalu Tambahkan ke Layar Utama.', 'Pilih Tambah, kemudian buka Jajanan Lotus dari ikon di layar utama.'];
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
    const controller = new AbortController();
    const timer = setTimeout(() => controller.abort(), 12000);
    try {
      const response = await fetch(url, {
        method,
        headers: {'Content-Type': 'application/json', Accept: 'application/json', 'X-CSRF-TOKEN': csrf()},
        body: JSON.stringify(data),
        signal: controller.signal,
      });
      const result = await response.json().catch(() => ({}));
      if (controller.signal.aborted) throw controller.signal.reason;
      if (!response.ok) throw new Error(Object.values(result.errors || {}).flat()[0] || result.message || 'Permintaan belum berhasil. Pastikan kamu sudah login lalu coba kembali.');
      return result;
    } catch (error) {
      if (controller.signal.aborted) throw new Error('Belum ada respons dari website. Periksa koneksi dan cek kembali status notifikasi sebelum mencoba lagi.');
      throw error;
    } finally {
      clearTimeout(timer);
    }
  };
  const toKey = value => {
    const normalized = value.replace(/-/g, '+').replace(/_/g, '/');
    const padded = normalized + '='.repeat((4 - normalized.length % 4) % 4);
    return Uint8Array.from(atob(padded), char => char.charCodeAt(0));
  };
  const subscribeDevice = async (pushManager, key) => {
    const options = {userVisibleOnly: true, applicationServerKey: toKey(key)};
    const isServiceFailure = error => /registration failed\s*-\s*(push service|network) error/i.test(error.message);
    try {
      return await pushManager.subscribe(options);
    } catch (error) {
      if (!isServiceFailure(error)) throw error;
      if (isAndroidChrome) {
        await new Promise(resolve => setTimeout(resolve, 750));
        try {
          return await pushManager.subscribe(options);
        } catch (retryError) {
          if (!isServiceFailure(retryError)) throw retryError;
        }
      }
      throw new Error('Browser belum berhasil mendaftarkan perangkat ke layanan push. Coba koneksi lain lalu ketuk Aktifkan lagi. Lihat panduan lewat ikon bantuan.');
    }
  };
  const settings = document.querySelector('[data-push-settings]');
  if (!settings) return;

  const status = settings.querySelector('[data-push-status]');
  const label = settings.querySelector('[data-push-state]');
  const toggle = settings.querySelector('[data-toggle-push]');
  const help = document.querySelector('#push-help');
  const test = help.querySelector('[data-test-push]');
  const testResult = help.querySelector('[data-push-test-result]');
  const states = {
    loading: ['Memeriksa', 'Memeriksa…', 'Memeriksa perangkat ini.'],
    active: ['Aktif', 'Nonaktifkan', 'Browser ini menerima push untuk akunmu.'],
    inactive: ['Nonaktif', 'Aktifkan', 'Aktifkan push agar update muncul di perangkat ini.'],
    blocked: ['Diblokir', null, 'Ubah izin notifikasi di pengaturan browser.'],
    install: ['Perlu dipasang', null, 'Buka aplikasi dari Layar Utama untuk mengaktifkan push di iPhone atau iPad.'],
    unavailable: ['Tidak tersedia', null, 'Push belum tersedia di browser ini.'],
    error: ['Belum terverifikasi', 'Cek ulang', 'Status perangkat belum bisa diperiksa.'],
  };
  let state;
  let busy = false;

  const renderState = (next, message) => {
    state = next;
    const [title, action, hint] = states[next];
    label.textContent = title;
    label.dataset.state = next;
    status.textContent = message ?? hint;
    toggle.hidden = !action;
    toggle.disabled = busy || next === 'loading';
    toggle.textContent = action ?? '';
    toggle.classList.toggle('btn-neutral', next === 'active');
    toggle.classList.toggle('btn-primary', next !== 'active');
    test.hidden = next !== 'active';
  };

  const checkStatus = async () => {
    if (!secure) return ['unavailable', 'Buka situs melalui HTTPS untuk memakai push.'];
    if (!settings.dataset.key) return ['unavailable', 'Push belum dikonfigurasi oleh pengelola.'];
    if (isIOS && !installed()) return ['install'];
    if (!('Notification' in window) || !('PushManager' in window)) return ['unavailable'];
    if (Notification.permission === 'denied') return ['blocked'];
    if (Notification.permission !== 'granted') return ['inactive'];
    const reg = await readyRegistration();
    const subscription = await reg.pushManager.getSubscription();
    if (!subscription) return ['inactive'];
    const result = await request(settings.dataset.statusUrl, 'POST', {endpoint: subscription.endpoint});
    return [result.active ? 'active' : 'inactive'];
  };

  const refreshStatus = async () => {
    if (busy) return;
    busy = true;
    try {
      const result = await checkStatus();
      busy = false;
      renderState(...result);
    } catch (error) {
      busy = false;
      renderState('error', error.message);
    }
  };

  document.querySelector('[data-open-push-help]').addEventListener('click', () => {
    if (!help.open) help.showModal();
  });

  toggle.addEventListener('click', async () => {
    if (busy) return;
    if (state === 'error') return refreshStatus();
    busy = true;
    toggle.disabled = true;
    test.disabled = true;
    const previous = state;
    let message;
    try {
      if (previous === 'active') {
        const reg = await readyRegistration();
        const subscription = await reg.pushManager.getSubscription();
        if (subscription) {
          await request('/push-subscriptions', 'DELETE', {endpoint: subscription.endpoint});
          await subscription.unsubscribe();
        }
        testResult.textContent = '';
      } else {
        // Permission is requested directly from this button's click.
        const permission = Notification.permission === 'granted' ? 'granted' : await Notification.requestPermission();
        if (permission === 'granted') {
          const reg = await readyRegistration();
          const subscription = await reg.pushManager.getSubscription() || await subscribeDevice(reg.pushManager, settings.dataset.key);
          await request('/push-subscriptions', 'POST', subscription.toJSON());
        }
      }
    } catch (error) { message = error.message; }

    try {
      const [next, hint] = await checkStatus();
      busy = false;
      renderState(next, message ?? hint);
    } catch (error) {
      busy = false;
      renderState('error', message ?? error.message);
    } finally { test.disabled = false; }
  });

  test.addEventListener('click', async () => {
    test.disabled = true;
    testResult.textContent = 'Mengirim permintaan tes…';
    try {
      const result = await request('/push-test', 'POST', {});
      testResult.textContent = result.message;
    } catch (error) { testResult.textContent = error.message; }
    finally { test.disabled = false; }
  });

  document.addEventListener('visibilitychange', () => { if (!document.hidden) void refreshStatus(); });
  renderState('loading');
  void refreshStatus();
})();
