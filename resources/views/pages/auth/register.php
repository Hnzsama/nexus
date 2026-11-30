<?php
/**
 * Register Page Template (DaisyUI 5 + Lucide Icons)
 *
 * @var \Core\View\ViewEngine $this
 * @var string $redirect
 */

$this->layout('layouts/main');
$this->block('title', 'Daftar Akun Baru');
?>

<div class="min-h-[60vh] flex items-center justify-center py-3">
    <div class="w-full max-w-md space-y-4">
        <div class="text-center space-y-2">
            <span class="badge badge-secondary badge-soft font-mono text-xs gap-1.5 py-3 px-3">
                <i data-lucide="sparkles" class="w-3.5 h-3.5"></i>
                <span>Registrasi Customer</span>
            </span>
            <h1 class="text-2xl sm:text-3xl font-extrabold tracking-tight">Buat Akun Baru</h1>
            <p class="text-xs sm:text-sm text-base-content/70">
                Daftar gratis untuk menikmati pemesanan kursi real-time dan e-tiket digital.
            </p>
        </div>

        <div id="auth-feedback" class="hidden" role="alert"></div>

        <div class="card bg-base-200/70 backdrop-blur-xl border border-base-content/10 shadow-2xl">
            <div class="card-body p-5 sm:p-6 space-y-3">
                <form
                    action="<?= route('api.auth.register') ?>"
                    method="POST"
                    data-turbo="false"
                    data-auth-form="register"
                    data-redirect="<?= htmlspecialchars((string) ($redirect ?: '/')) ?>"
                    class="space-y-3"
                >
                    <?= csrf_field() ?>

                    <fieldset class="fieldset">
                        <legend class="fieldset-legend text-xs font-semibold uppercase tracking-wider text-base-content/70">
                            Nama Lengkap <span class="text-error">*</span>
                        </legend>
                        <label class="input w-full bg-base-300/80 flex items-center gap-2">
                            <i data-lucide="user" class="w-4 h-4 opacity-50"></i>
                            <input type="text" name="name" placeholder="Contoh: Ahmad Fauzi" required class="grow" />
                        </label>
                    </fieldset>

                    <fieldset class="fieldset">
                        <legend class="fieldset-legend text-xs font-semibold uppercase tracking-wider text-base-content/70">
                            Alamat Email <span class="text-error">*</span>
                        </legend>
                        <label class="input w-full bg-base-300/80 flex items-center gap-2">
                            <i data-lucide="mail" class="w-4 h-4 opacity-50"></i>
                            <input type="email" name="email" placeholder="nama@email.com" required class="grow" />
                        </label>
                    </fieldset>

                    <fieldset class="fieldset">
                        <legend class="fieldset-legend text-xs font-semibold uppercase tracking-wider text-base-content/70">
                            Nomor WhatsApp / HP
                        </legend>
                        <label class="input w-full bg-base-300/80 flex items-center gap-2">
                            <i data-lucide="phone" class="w-4 h-4 opacity-50"></i>
                            <input type="tel" name="phone" placeholder="081234567890" class="grow" />
                        </label>
                    </fieldset>

                    <fieldset class="fieldset">
                        <legend class="fieldset-legend text-xs font-semibold uppercase tracking-wider text-base-content/70">
                            Kata Sandi <span class="text-error">*</span>
                        </legend>
                        <label class="input w-full bg-base-300/80 flex items-center gap-2">
                            <i data-lucide="lock" class="w-4 h-4 opacity-50"></i>
                            <input type="password" name="password" placeholder="Minimal 8 karakter" minlength="8" required class="grow" />
                            <button type="button" data-password-toggle class="btn btn-ghost btn-xs btn-circle opacity-60 hover:opacity-100" aria-label="Lihat kata sandi" title="Lihat / sembunyikan kata sandi">
                                <i data-lucide="eye" class="w-4 h-4"></i>
                            </button>
                        </label>
                        <p class="label text-[11px] text-base-content/50">Gunakan minimal 8 karakter kombinasi huruf dan angka.</p>
                    </fieldset>

                    <button type="submit" class="btn btn-primary w-full gap-2 shadow-lg shadow-primary/25 mt-2">
                        <i data-lucide="user-plus" class="w-4 h-4"></i>
                        <span>Daftar Akun</span>
                    </button>
                </form>

                <div class="divider text-xs text-base-content/40 my-1">SUDAH TERDAFTAR?</div>

                <div class="text-center text-xs sm:text-sm text-base-content/70">
                    Sudah memiliki akun?
                    <a href="<?= route('auth.login.form') ?>" class="link link-primary font-semibold ml-1">
                        Masuk di sini
                    </a>
                </div>
            </div>
        </div>
    </div>
</div>
