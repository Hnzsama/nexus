<?php
/**
 * Forgot Password Page Template (DaisyUI 5 + Lucide Icons)
 *
 * @var \Core\View\ViewEngine $this
 */

$this->layout('layouts/main');
$this->block('title', 'Lupa Password');
?>

<div class="min-h-[58vh] flex items-center justify-center py-3">
    <div class="w-full max-w-md space-y-4">
        <div class="text-center space-y-2">
            <span class="badge badge-warning badge-soft font-mono text-xs gap-1.5 py-3 px-3">
                <i data-lucide="key-round" class="w-3.5 h-3.5"></i>
                <span>Pemulihan Akun</span>
            </span>
            <h1 class="text-2xl sm:text-3xl font-extrabold tracking-tight">Lupa Kata Sandi?</h1>
            <p class="text-xs sm:text-sm text-base-content/70">
                Masukkan email terdaftar Anda untuk mendapatkan kode token reset 6 digit (berlaku 15 menit).
            </p>
        </div>

        <div id="auth-feedback" class="hidden" role="alert"></div>

        <div class="card bg-base-200/70 backdrop-blur-xl border border-base-content/10 shadow-2xl">
            <div class="card-body p-5 sm:p-6 space-y-3">
                <form
                    action="<?= route('api.auth.forgot-password') ?>"
                    method="POST"
                    data-turbo="false"
                    data-auth-form="forgot-password"
                    data-reset-url="<?= route('auth.reset-password.form') ?>"
                    class="space-y-4"
                >
                    <?= csrf_field() ?>

                    <fieldset class="fieldset">
                        <legend class="fieldset-legend text-xs font-semibold uppercase tracking-wider text-base-content/70">
                            Alamat Email Terdaftar <span class="text-error">*</span>
                        </legend>
                        <label class="input w-full bg-base-300/80 flex items-center gap-2">
                            <i data-lucide="mail" class="w-4 h-4 opacity-50"></i>
                            <input type="email" name="email" placeholder="nama@email.com" required class="grow" />
                        </label>
                    </fieldset>

                    <button type="submit" class="btn btn-warning w-full gap-2 font-semibold">
                        <i data-lucide="send" class="w-4 h-4"></i>
                        <span>Kirim Kode Reset Password</span>
                    </button>
                </form>

                <div class="text-center pt-2">
                    <a href="<?= route('auth.login.form') ?>" class="link link-hover text-xs text-base-content/70 inline-flex items-center gap-1.5">
                        <i data-lucide="arrow-left" class="w-3.5 h-3.5"></i>
                        <span>Kembali ke Halaman Login</span>
                    </a>
                </div>
            </div>
        </div>
    </div>
</div>
