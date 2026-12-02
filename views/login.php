<?php
declare(strict_types=1);
/** @var array $authStatus */
?>
<div class="flex min-h-screen items-center justify-center bg-[#dce5e2] px-4 py-10">
  <div class="w-full max-w-md overflow-hidden rounded-xl border border-slate-300/90 bg-[#f3f6f5] shadow-sm">
    <div class="flex items-center gap-3 bg-[#11221e] px-6 py-5 text-white sm:px-7">
      <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-lg bg-emerald-500 text-sm font-bold text-slate-950">
        KI
      </div>
      <div>
        <h1 class="text-lg font-bold tracking-tight text-white">Kasir Ilham</h1>
        <p class="text-xs text-slate-300">
          <?= !empty($authStatus['needsSetup'])
              ? 'Aktivasi akun Admin sebelum mulai berjualan'
              : 'Masuk sebagai Admin untuk mengakses sistem kasir' ?>
        </p>
      </div>
    </div>

    <div class="p-6 sm:p-7">
      <?php if (!empty($authStatus['needsSetup'])): ?>
        <form id="setup-form" class="space-y-4">
          <div class="rounded-lg border border-slate-300/80 bg-[#e6eeec] p-3 text-xs leading-relaxed text-slate-700">
            Belum ada akun terdaftar. Buat akun <span class="font-semibold text-slate-900">Admin</span> untuk
            mengelola kasir, inventaris barang, laporan harian, dan log aktivitas toko.
          </div>

          <div class="space-y-3">
            <div>
              <label for="setup-admin-name" class="mb-1 block text-xs font-medium text-slate-700">Nama Lengkap Admin</label>
              <input id="setup-admin-name" type="text" required placeholder="Contoh: Ibu Sari" class="w-full rounded-lg border border-slate-300 bg-[#fafcfc] px-3 py-2 text-sm text-slate-900 focus:border-emerald-600 focus:outline-none" />
            </div>
            <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
              <div>
                <label for="setup-admin-user" class="mb-1 block text-xs font-medium text-slate-700">Username Admin</label>
                <input id="setup-admin-user" type="text" required placeholder="Contoh: admin" class="w-full rounded-lg border border-slate-300 bg-[#fafcfc] px-3 py-2 text-sm text-slate-900 focus:border-emerald-600 focus:outline-none" />
              </div>
              <div>
                <label for="setup-admin-pass" class="mb-1 block text-xs font-medium text-slate-700">Password Admin</label>
                <input id="setup-admin-pass" type="password" required minlength="6" placeholder="Min. 6 karakter" class="w-full rounded-lg border border-slate-300 bg-[#fafcfc] px-3 py-2 text-sm text-slate-900 focus:border-emerald-600 focus:outline-none" />
              </div>
            </div>
          </div>

          <div id="auth-error" class="hidden rounded-lg border border-red-200 bg-red-50 px-3 py-2 text-xs font-medium text-red-700"></div>

          <button id="auth-submit-btn" type="submit" class="w-full rounded-lg bg-emerald-600 px-4 py-2.5 text-sm font-semibold text-white transition-colors hover:bg-emerald-700 disabled:opacity-50">
            Buat Akun Admin &amp; Masuk
          </button>
        </form>
      <?php else: ?>
        <form id="login-form" class="space-y-4">
          <div class="rounded-lg border border-emerald-300/70 bg-emerald-100/60 px-3 py-2 text-xs font-medium text-emerald-950">
            Login Admin Pengelola Toko
          </div>

          <div>
            <label for="login-username" class="mb-1 block text-xs font-medium text-slate-700">Username</label>
            <input id="login-username" type="text" required autocomplete="username" placeholder="Username admin" class="w-full rounded-lg border border-slate-300 bg-[#fafcfc] px-3 py-2.5 text-sm text-slate-900 focus:border-emerald-600 focus:outline-none" />
          </div>

          <div>
            <label for="login-password" class="mb-1 block text-xs font-medium text-slate-700">Password</label>
            <input id="login-password" type="password" required autocomplete="current-password" placeholder="Masukkan password" class="w-full rounded-lg border border-slate-300 bg-[#fafcfc] px-3 py-2.5 text-sm text-slate-900 focus:border-emerald-600 focus:outline-none" />
          </div>

          <div id="auth-error" class="hidden rounded-lg border border-red-200 bg-red-50 px-3 py-2 text-xs font-medium text-red-700"></div>

          <button id="auth-submit-btn" type="submit" class="w-full rounded-lg bg-emerald-600 px-4 py-2.5 text-sm font-semibold text-white transition-colors hover:bg-emerald-700 disabled:opacity-50">
            Masuk
          </button>
        </form>
      <?php endif; ?>
    </div>
  </div>
</div>

<script>
  (function () {
    const setupForm = document.getElementById('setup-form');
    const loginForm = document.getElementById('login-form');
    const errorBox = document.getElementById('auth-error');
    const submitBtn = document.getElementById('auth-submit-btn');

    function showError(msg) {
      errorBox.textContent = msg;
      errorBox.classList.remove('hidden');
    }

    if (setupForm) {
      setupForm.addEventListener('submit', async (e) => {
        e.preventDefault();
        errorBox.classList.add('hidden');
        submitBtn.disabled = true;
        try {
          await apiRequest('auth/setup', {
            method: 'POST',
            ignoreUnauthorized: true,
            body: JSON.stringify({
              fullName: document.getElementById('setup-admin-name').value.trim(),
              username: document.getElementById('setup-admin-user').value.trim(),
              password: document.getElementById('setup-admin-pass').value,
            }),
          });
          window.location.href = 'index.php';
        } catch (err) {
          showError(err.message);
        } finally {
          submitBtn.disabled = false;
        }
      });
    }

    if (loginForm) {
      loginForm.addEventListener('submit', async (e) => {
        e.preventDefault();
        errorBox.classList.add('hidden');
        submitBtn.disabled = true;
        try {
          await apiRequest('auth/login', {
            method: 'POST',
            ignoreUnauthorized: true,
            body: JSON.stringify({
              username: document.getElementById('login-username').value.trim(),
              password: document.getElementById('login-password').value,
            }),
          });
          window.location.href = 'index.php';
        } catch (err) {
          showError(err.message);
        } finally {
          submitBtn.disabled = false;
        }
      });
    }
  })();
</script>
