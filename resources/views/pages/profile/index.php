<?php
/**
 * User Profile & Account Settings Page Template (DaisyUI 5 + Lucide Icons)
 *
 * @var \Core\View\ViewEngine $this
 * @var array<string, mixed> $profile
 * @var int $totalOrders
 * @var int $paidOrders
 */

$this->layout('layouts/main');
$this->block('title', 'Profil & Pengaturan Akun');

$name = (string) ($profile['name'] ?? 'Pengguna');
$email = (string) ($profile['email'] ?? '');
$phone = (string) ($profile['phone'] ?? '');
$role = (string) ($profile['role'] ?? 'customer');
$avatarUrl = (string) ($profile['avatar_url'] ?? '');
$isVerified = !empty($profile['is_verified']);
$initial = strtoupper(mb_substr($name !== '' ? $name : 'U', 0, 1));
?>

<div class="space-y-4">
    <div class="breadcrumbs text-xs text-base-content/60 py-0">
        <ul>
            <li><a href="<?= route('home') ?>"><i data-lucide="home" class="w-3.5 h-3.5 mr-1"></i> Beranda</a></li>
            <li>Profil &amp; Pengaturan Akun</li>
        </ul>
    </div>

    <!-- Header Profile Card -->
    <div class="card bg-base-200/70 border border-base-content/10 shadow-xl">
        <div class="card-body p-4 sm:p-5 flex flex-col sm:flex-row items-start sm:items-center justify-between gap-4">
            <div class="flex items-center gap-4">
                <?php if ($avatarUrl !== ''): ?>
                    <div class="avatar">
                        <div class="w-16 rounded-2xl ring ring-primary/50 ring-offset-base-100 ring-offset-2">
                            <img src="<?= htmlspecialchars($avatarUrl) ?>" alt="<?= htmlspecialchars($name) ?>" />
                        </div>
                    </div>
                <?php else: ?>
                    <div class="avatar avatar-placeholder">
                        <div class="bg-primary text-primary-content w-16 rounded-2xl text-2xl font-extrabold shadow-lg shadow-primary/25">
                            <span><?= htmlspecialchars($initial) ?></span>
                        </div>
                    </div>
                <?php endif; ?>

                <div class="space-y-1">
                    <div class="flex flex-wrap items-center gap-2">
                        <h1 class="text-xl sm:text-2xl font-extrabold"><?= htmlspecialchars($name) ?></h1>
                        <span class="badge <?= strtolower($role) === 'admin' ? 'badge-warning' : 'badge-primary' ?> badge-sm font-mono uppercase">
                            <?= htmlspecialchars($role) ?>
                        </span>
                        <?php if ($isVerified): ?>
                            <span class="badge badge-success badge-soft badge-sm gap-1">
                                <i data-lucide="badge-check" class="w-3.5 h-3.5"></i> Email Terverifikasi
                            </span>
                        <?php else: ?>
                            <span class="badge badge-warning badge-soft badge-sm gap-1">
                                <i data-lucide="alert-circle" class="w-3.5 h-3.5"></i> Belum Verifikasi
                            </span>
                        <?php endif; ?>
                    </div>
                    <p class="text-xs sm:text-sm text-base-content/70 font-mono"><?= htmlspecialchars($email) ?></p>
                </div>
            </div>

            <div class="stats stats-horizontal bg-base-300/70 border border-base-content/10 shadow w-full sm:w-auto">
                <div class="stat py-3 px-4">
                    <div class="stat-title text-[11px]">Total Transaksi</div>
                    <div class="stat-value text-xl font-mono text-primary"><?= (int) $totalOrders ?></div>
                </div>
                <div class="stat py-3 px-4">
                    <div class="stat-title text-[11px]">Tiket Aktif</div>
                    <div class="stat-value text-xl font-mono text-success"><?= (int) $paidOrders ?></div>
                </div>
            </div>
        </div>
    </div>

    <div id="auth-feedback" class="hidden" role="alert"></div>

    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6">
        <!-- Edit Profil & Upload Avatar -->
        <div class="lg:col-span-7">
            <div class="card bg-base-200/70 border border-base-content/10 shadow-xl h-full">
                <div class="card-body p-6 space-y-4">
                    <div class="flex items-center gap-2">
                        <i data-lucide="user-cog" class="w-5 h-5 text-primary"></i>
                        <h2 class="card-title text-lg">Informasi Profil</h2>
                    </div>

                    <form
                        action="<?= route('api.user.profile.update') ?>"
                        method="POST"
                        enctype="multipart/form-data"
                        data-turbo="false"
                        data-auth-form="profile-update"
                        class="space-y-4"
                    >
                        <?= csrf_field() ?>

                        <fieldset class="fieldset">
                            <legend class="fieldset-legend text-xs font-semibold uppercase text-base-content/70">Nama Lengkap</legend>
                            <input type="text" name="name" value="<?= htmlspecialchars($name) ?>" required class="input w-full bg-base-300/80" />
                        </fieldset>

                        <fieldset class="fieldset">
                            <legend class="fieldset-legend text-xs font-semibold uppercase text-base-content/70">Nomor WhatsApp / HP</legend>
                            <input type="tel" name="phone" value="<?= htmlspecialchars($phone) ?>" placeholder="081234567890" class="input w-full bg-base-300/80" />
                        </fieldset>

                        <fieldset class="fieldset">
                            <legend class="fieldset-legend text-xs font-semibold uppercase text-base-content/70">Foto Profil (Avatar)</legend>
                            <input type="file" name="avatar" accept="image/png,image/jpeg,image/webp" class="file-input w-full bg-base-300/80" />
                            <p class="label text-[11px] text-base-content/50">Disimpan melalui Storage::disk('public') ke storage/app/public/avatars.</p>
                        </fieldset>

                        <div class="card-actions justify-end pt-2">
                            <button type="submit" class="btn btn-primary gap-2">
                                <i data-lucide="save" class="w-4 h-4"></i>
                                <span>Simpan Perubahan</span>
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>

        <!-- Keamanan & Verifikasi -->
        <div class="lg:col-span-5 space-y-6">
            <div class="card bg-base-200/70 border border-base-content/10 shadow-xl">
                <div class="card-body p-6 space-y-4">
                    <div class="flex items-center gap-2">
                        <i data-lucide="key-round" class="w-5 h-5 text-secondary"></i>
                        <h2 class="card-title text-lg">Ubah Kata Sandi</h2>
                    </div>

                    <form
                        action="<?= route('api.user.password.change') ?>"
                        method="POST"
                        data-turbo="false"
                        data-auth-form="change-password"
                        class="space-y-3"
                    >
                        <?= csrf_field() ?>

                        <fieldset class="fieldset">
                            <legend class="fieldset-legend text-xs font-semibold uppercase text-base-content/70">Password Saat Ini</legend>
                            <label class="input w-full bg-base-300/80 flex items-center gap-2">
                                <i data-lucide="lock" class="w-4 h-4 opacity-50 shrink-0"></i>
                                <input type="password" name="current_password" required class="grow" />
                                <button type="button" data-password-toggle class="opacity-50 hover:opacity-100 transition-opacity">
                                    <i data-lucide="eye" class="w-4 h-4"></i>
                                </button>
                            </label>
                        </fieldset>

                        <fieldset class="fieldset">
                            <legend class="fieldset-legend text-xs font-semibold uppercase text-base-content/70">Password Baru</legend>
                            <label class="input w-full bg-base-300/80 flex items-center gap-2">
                                <i data-lucide="lock" class="w-4 h-4 opacity-50 shrink-0"></i>
                                <input type="password" name="new_password" minlength="8" required class="grow" />
                                <button type="button" data-password-toggle class="opacity-50 hover:opacity-100 transition-opacity">
                                    <i data-lucide="eye" class="w-4 h-4"></i>
                                </button>
                            </label>
                        </fieldset>

                        <button type="submit" class="btn btn-secondary w-full gap-2 mt-2">
                            <i data-lucide="shield-check" class="w-4 h-4"></i>
                            <span>Perbarui Password</span>
                        </button>
                    </form>
                </div>
            </div>

            <?php if (!$isVerified): ?>
                <div class="card bg-base-200/70 border border-warning/30 shadow-xl">
                    <div class="card-body p-6 space-y-3">
                        <div class="flex items-center gap-2 text-warning">
                            <i data-lucide="mail-check" class="w-5 h-5"></i>
                            <h2 class="card-title text-base">Verifikasi Email</h2>
                        </div>
                        <form
                            action="<?= route('api.auth.verify-email') ?>"
                            method="POST"
                            data-turbo="false"
                            data-auth-form="verify-email"
                            class="space-y-3"
                        >
                            <?= csrf_field() ?>
                            <input type="hidden" name="email" value="<?= htmlspecialchars($email) ?>" />
                            <fieldset class="fieldset">
                                <legend class="fieldset-legend text-xs">Kode Verifikasi 6 Digit</legend>
                                <input type="text" name="token" placeholder="Masukkan 6 digit kode" required class="input w-full bg-base-300/80 font-mono" />
                            </fieldset>
                            <div class="flex flex-wrap gap-2">
                                <button type="submit" class="btn btn-warning btn-sm flex-1 gap-1.5">
                                    <i data-lucide="check" class="w-4 h-4"></i> Verifikasi
                                </button>
                                <button
                                    type="button"
                                    id="btn-resend-verification"
                                    data-resend-url="<?= route('api.auth.resend-verification') ?>"
                                    data-email="<?= htmlspecialchars($email) ?>"
                                    class="btn btn-ghost btn-sm"
                                >
                                    Kirim Ulang
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>
