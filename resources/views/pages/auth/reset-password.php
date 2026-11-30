<?php
/**
 * Reset Password Page Template (DaisyUI 5 + Lucide Icons)
 *
 * @var \Core\View\ViewEngine $this
 * @var string $email
 * @var string $token
 */

$this->layout('layouts/main');
$this->block('title', 'Reset Password');
?>

<div class="min-h-[58vh] flex items-center justify-center py-3">
    <div class="w-full max-w-md space-y-4">
        <div class="text-center space-y-2">
            <span class="badge badge-info badge-soft font-mono text-xs gap-1.5 py-3 px-3">
                <i data-lucide="shield-alert" class="w-3.5 h-3.5"></i>
                <span>Atur Ulang Kata Sandi</span>
            </span>
            <h1 class="text-2xl sm:text-3xl font-extrabold tracking-tight">Reset Kata Sandi</h1>
            <p class="text-xs sm:text-sm text-base-content/70">
                Masukkan email, kode token 6 digit, dan kata sandi baru Anda.
            </p>
        </div>

        <div id="auth-feedback" class="hidden" role="alert"></div>

        <div class="card bg-base-200/70 backdrop-blur-xl border border-base-content/10 shadow-2xl">
            <div class="card-body p-5 sm:p-6 space-y-3">
                <form
                    action="<?= route('api.auth.reset-password') ?>"
                    method="POST"
                    data-turbo="false"
                    data-auth-form="reset-password"
                    data-redirect="<?= route('auth.login.form') ?>"
                    class="space-y-4"
                >
                    <?= csrf_field() ?>

                    <fieldset class="fieldset">
                        <legend class="fieldset-legend text-xs font-semibold uppercase tracking-wider text-base-content/70">
                            Alamat Email <span class="text-error">*</span>
                        </legend>
                        <label class="input w-full bg-base-300/80 flex items-center gap-2">
                            <i data-lucide="mail" class="w-4 h-4 opacity-50"></i>
                            <input type="email" name="email" value="<?= htmlspecialchars((string) $email) ?>" placeholder="nama@email.com" required class="grow" />
                        </label>
                    </fieldset>

                    <fieldset class="fieldset">
                        <legend class="fieldset-legend text-xs font-semibold uppercase tracking-wider text-base-content/70">
                            Kode Token 6 Digit <span class="text-error">*</span>
                        </legend>
                        <label class="input w-full bg-base-300/80 flex items-center gap-2">
                            <i data-lucide="hash" class="w-4 h-4 opacity-50"></i>
                            <input type="text" name="token" value="<?= htmlspecialchars((string) $token) ?>" placeholder="Contoh: 718293" required class="grow font-mono" />
                        </label>
                    </fieldset>

                    <fieldset class="fieldset">
                        <legend class="fieldset-legend text-xs font-semibold uppercase tracking-wider text-base-content/70">
                            Kata Sandi Baru <span class="text-error">*</span>
                        </legend>
                        <label class="input w-full bg-base-300/80 flex items-center gap-2">
                            <i data-lucide="lock" class="w-4 h-4 opacity-50"></i>
                            <input type="password" name="password" placeholder="Minimal 8 karakter" minlength="8" required class="grow" />
                            <button type="button" data-password-toggle class="btn btn-ghost btn-xs btn-circle opacity-60 hover:opacity-100" aria-label="Lihat kata sandi" title="Lihat / sembunyikan kata sandi">
                                <i data-lucide="eye" class="w-4 h-4"></i>
                            </button>
                        </label>
                    </fieldset>

                    <button type="submit" class="btn btn-primary w-full gap-2 shadow-lg shadow-primary/25">
                        <i data-lucide="check-circle-2" class="w-4 h-4"></i>
                        <span>Simpan Kata Sandi Baru</span>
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
