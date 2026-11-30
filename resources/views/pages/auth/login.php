<?php
/**
 * Login Page Template (DaisyUI 5 + Lucide Icons)
 *
 * @var \Core\View\ViewEngine $this
 * @var string $redirect
 * @var string|null $success
 * @var string|null $error
 */

$this->layout('layouts/main');
$this->block('title', 'Masuk Akun');
?>

<div class="min-h-[60vh] flex items-center justify-center py-3">
    <div class="w-full max-w-md space-y-4">
        <div class="text-center space-y-2">
            <span class="badge badge-primary badge-soft font-mono text-xs gap-1.5 py-3 px-3">
                <i data-lucide="shield-check" class="w-3.5 h-3.5"></i>
                <span>Nexus Cinema Auth</span>
            </span>
            <h1 class="text-2xl sm:text-3xl font-extrabold tracking-tight">Selamat Datang Kembali</h1>
            <p class="text-xs sm:text-sm text-base-content/70">
                Masuk untuk memesan kursi bioskop, mengelola profil, dan mengakses e-tiket Anda.
            </p>
        </div>

        <?php if (!empty($success)): ?>
            <div role="alert" class="alert alert-success alert-soft">
                <i data-lucide="check-circle-2" class="w-5 h-5 shrink-0"></i>
                <span class="text-xs sm:text-sm"><?= htmlspecialchars((string) $success) ?></span>
            </div>
        <?php endif; ?>

        <?php if (!empty($error)): ?>
            <div role="alert" class="alert alert-error alert-soft">
                <i data-lucide="alert-circle" class="w-5 h-5 shrink-0"></i>
                <span class="text-xs sm:text-sm"><?= htmlspecialchars((string) $error) ?></span>
            </div>
        <?php endif; ?>

        <div id="auth-feedback" class="hidden" role="alert"></div>

        <div class="card bg-base-200/70 backdrop-blur-xl border border-base-content/10 shadow-2xl">
            <div class="card-body p-5 sm:p-6 space-y-3">
                <form
                    action="<?= route('api.auth.login') ?>"
                    method="POST"
                    data-turbo="false"
                    data-auth-form="login"
                    data-redirect="<?= htmlspecialchars((string) ($redirect ?: '/')) ?>"
                    class="space-y-4"
                >
                    <?= csrf_field() ?>

                    <fieldset class="fieldset">
                        <legend class="fieldset-legend text-xs font-semibold uppercase tracking-wider text-base-content/70">
                            Alamat Email <span class="text-error">*</span>
                        </legend>
                        <label class="input w-full bg-base-300/80 flex items-center gap-2">
                            <i data-lucide="mail" class="w-4 h-4 opacity-50"></i>
                            <input
                                type="email"
                                name="email"
                                placeholder="nama@email.com"
                                autocomplete="email"
                                required
                                class="grow"
                            />
                        </label>
                    </fieldset>

                    <fieldset class="fieldset">
                        <div class="flex items-center justify-between">
                            <legend class="fieldset-legend text-xs font-semibold uppercase tracking-wider text-base-content/70">
                                Kata Sandi <span class="text-error">*</span>
                            </legend>
                            <a href="<?= route('auth.forgot-password.form') ?>" class="link link-primary text-xs font-medium">
                                Lupa password?
                            </a>
                        </div>
                        <label class="input w-full bg-base-300/80 flex items-center gap-2">
                            <i data-lucide="lock" class="w-4 h-4 opacity-50"></i>
                            <input
                                type="password"
                                name="password"
                                placeholder="Masukkan kata sandi"
                                autocomplete="current-password"
                                required
                                class="grow"
                            />
                            <button type="button" data-password-toggle class="btn btn-ghost btn-xs btn-circle opacity-60 hover:opacity-100" aria-label="Lihat kata sandi" title="Lihat / sembunyikan kata sandi">
                                <i data-lucide="eye" class="w-4 h-4"></i>
                            </button>
                        </label>
                    </fieldset>

                    <button type="submit" class="btn btn-primary w-full gap-2 shadow-lg shadow-primary/25 mt-2">
                        <i data-lucide="log-in" class="w-4 h-4"></i>
                        <span>Masuk ke Akun</span>
                    </button>
                </form>

                <div class="divider text-xs text-base-content/40 my-1">ATAU</div>

                <div class="text-center text-xs sm:text-sm text-base-content/70">
                    Belum punya akun Nexus Cinema?
                    <a href="<?= route('auth.register.form') ?>" class="link link-primary font-semibold ml-1">
                        Daftar Sekarang
                    </a>
                </div>
            </div>
        </div>
    </div>
</div>
