<?php
declare(strict_types=1);

use App\Core\Auth;
use App\Core\View;

$role    = Auth::role();
$curPath = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);

/**
 * Cek apakah link aktif berdasarkan prefix path.
 */
function navActive(string $prefix, string $curPath): string
{
    $scriptDir = rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'])), '/');
    $relative  = str_starts_with($curPath, $scriptDir)
        ? substr($curPath, strlen($scriptDir))
        : $curPath;
    return str_starts_with($relative, $prefix) ? 'active' : '';
}
?>

<div class="overflow-auto flex-grow-1 py-2">
  <ul class="nav flex-column gap-0">

    <?php if ($role !== 'pelapor'): ?>
    <!-- Dashboard -->
    <li class="nav-item">
      <a href="<?= APP_URL ?>/dashboard" class="nav-link <?= navActive('/dashboard', $curPath) ?>">
        <i class="bi bi-speedometer2"></i> Dashboard
      </a>
    </li>
    <?php endif; ?>

    <?php if (in_array($role, ['admin', 'laboran', 'dosen', 'kepala_lab'], true)): ?>
    <!-- Inventaris -->
    <li><span class="nav-heading">Perangkat</span></li>
    <li class="nav-item">
      <a href="<?= APP_URL ?>/inventaris" class="nav-link <?= navActive('/inventaris', $curPath) ?>">
        <i class="bi bi-pc-display-horizontal"></i> Inventaris
      </a>
    </li>
    <li class="nav-item">
      <a href="<?= APP_URL ?>/inventaris/denah" class="nav-link <?= navActive('/inventaris/denah', $curPath) ?>">
        <i class="bi bi-grid-3x3-gap"></i> Denah Lab
      </a>
    </li>
    <?php endif; ?>

    <?php if (in_array($role, ['admin', 'laboran'], true)): ?>
    <li class="nav-item">
      <a href="<?= APP_URL ?>/ruangan" class="nav-link <?= navActive('/ruangan', $curPath) ?>">
        <i class="bi bi-building"></i> Ruangan
      </a>
    </li>
    <?php endif; ?>

    <?php if (in_array($role, ['admin', 'laboran', 'dosen', 'kepala_lab'], true)): ?>
    <li class="nav-item">
      <a href="<?= APP_URL ?>/qr" class="nav-link <?= navActive('/qr', $curPath) ?>">
        <i class="bi bi-qr-code"></i> QR Code
      </a>
    </li>
    <?php endif; ?>

    <!-- Operasional -->
    <li><span class="nav-heading">Operasional</span></li>
    <?php if (in_array($role, ['admin', 'laboran', 'dosen', 'kepala_lab', 'pelapor'], true)): ?>
    <li class="nav-item">
      <a href="<?= APP_URL ?>/laporan-kerusakan" class="nav-link <?= navActive('/laporan-kerusakan', $curPath) ?>">
        <i class="bi bi-exclamation-triangle"></i> Laporan Kerusakan
      </a>
    </li>
    <?php endif; ?>

    <?php if (in_array($role, ['admin', 'laboran', 'kepala_lab'], true)): ?>
    <li class="nav-item">
      <a href="<?= APP_URL ?>/pemeliharaan" class="nav-link <?= navActive('/pemeliharaan', $curPath) ?>">
        <i class="bi bi-tools"></i> Pemeliharaan
      </a>
    </li>
    <li class="nav-item">
      <a href="<?= APP_URL ?>/sparepart" class="nav-link <?= navActive('/sparepart', $curPath) ?>">
        <i class="bi bi-box-seam"></i> Sparepart
      </a>
    </li>
    <?php endif; ?>

    <!-- Software & Jadwal -->
    <?php if (in_array($role, ['admin', 'laboran', 'dosen', 'kepala_lab'], true)): ?>
    <li><span class="nav-heading">Software & Jadwal</span></li>
    <li class="nav-item">
      <a href="<?= APP_URL ?>/software" class="nav-link <?= navActive('/software', $curPath) ?>">
        <i class="bi bi-floppy2"></i> Software
      </a>
    </li>
    <li class="nav-item">
      <a href="<?= APP_URL ?>/jadwal" class="nav-link <?= navActive('/jadwal', $curPath) ?>">
        <i class="bi bi-calendar3"></i> Booking Lab
      </a>
    </li>
    <?php endif; ?>
    <?php if (in_array($role, ['admin', 'laboran', 'kepala_lab'], true)): ?>
    <li class="nav-item">
      <a href="<?= APP_URL ?>/mutasi" class="nav-link <?= navActive('/mutasi', $curPath) ?>">
        <i class="bi bi-arrow-left-right"></i> Mutasi & Penghapusan
      </a>
    </li>
    <?php endif; ?>

    <!-- Laporan -->
    <?php if (in_array($role, ['admin', 'laboran', 'kepala_lab', 'dosen'], true)): ?>
    <li><span class="nav-heading">Laporan</span></li>
    <li class="nav-item">
      <a href="<?= APP_URL ?>/laporan" class="nav-link <?= navActive('/laporan', $curPath) ?>">
        <i class="bi bi-bar-chart-line"></i> Laporan PDF/Excel
      </a>
    </li>
    <?php endif; ?>

    <!-- Admin -->
    <?php if (in_array($role, ['admin', 'kepala_lab'], true)): ?>
    <li><span class="nav-heading">Administrasi</span></li>
    <?php endif; ?>

    <?php if ($role === 'admin'): ?>
    <li class="nav-item">
      <a href="<?= APP_URL ?>/pengguna" class="nav-link <?= navActive('/pengguna', $curPath) ?>">
        <i class="bi bi-people"></i> Pengguna
      </a>
    </li>
    <li class="nav-item">
      <a href="<?= APP_URL ?>/log-aktivitas" class="nav-link <?= navActive('/log-aktivitas', $curPath) ?>">
        <i class="bi bi-journal-text"></i> Log Aktivitas
      </a>
    </li>
    <?php endif; ?>

    <?php if ($role === 'kepala_lab'): ?>
    <li class="nav-item">
      <a href="<?= APP_URL ?>/log-aktivitas" class="nav-link <?= navActive('/log-aktivitas', $curPath) ?>">
        <i class="bi bi-journal-text"></i> Log Aktivitas
      </a>
    </li>
    <?php endif; ?>

  </ul>
</div>

<!-- Footer sidebar -->
<div class="px-3 py-2 border-top border-secondary" style="font-size:.75rem; color:#64748b;">
  <?= APP_NAME ?> &copy; <?= date('Y') ?>
</div>
