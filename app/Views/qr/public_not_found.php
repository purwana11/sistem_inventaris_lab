<?php use App\Core\View; ?>
<div class="card text-center py-5">
  <div class="card-body">
    <div class="display-4 text-muted mb-2"><i class="bi bi-qr-code-scan"></i></div>
    <h1 class="h4 fw-bold">Perangkat Tidak Ditemukan</h1>
    <p class="text-muted">
      Kode inventaris <code><?= View::e($code ?: '-') ?></code> tidak terdaftar atau sudah tidak aktif.
    </p>
    <a href="<?= APP_URL ?>/lacak" class="btn btn-outline-primary btn-sm">Lacak Tiket Kerusakan</a>
  </div>
</div>
