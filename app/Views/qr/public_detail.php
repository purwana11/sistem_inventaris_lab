<?php
use App\Core\View;

$conditionBadge = [
    'baik'       => 'success',
    'rusak'      => 'danger',
    'diperbaiki' => 'warning',
    'dihapus'    => 'secondary',
];
$typeLabels = [
    'pemeriksaan_berkala'  => 'Pemeriksaan Berkala',
    'perbaikan'            => 'Perbaikan',
    'instalasi_ulang'      => 'Instalasi Ulang',
    'penggantian_komponen' => 'Penggantian Komponen',
];
$resultBadge = [
    'berhasil'            => 'success',
    'perlu_tindak_lanjut' => 'warning',
    'rusak_permanen'      => 'danger',
];
?>

<div class="card mb-3">
  <div class="card-body d-flex flex-wrap align-items-center justify-content-between gap-3">
    <div>
      <div class="text-muted small font-monospace"><?= View::e($asset['code']) ?></div>
      <h1 class="h4 fw-bold mb-1"><?= View::e($asset['name']) ?></h1>
      <div class="d-flex flex-wrap gap-2">
        <span class="badge bg-secondary"><?= View::e(ucfirst($asset['category'])) ?></span>
        <span class="badge bg-<?= $conditionBadge[$asset['condition']] ?? 'secondary' ?>">
          Kondisi: <?= View::e(ucfirst($asset['condition'])) ?>
        </span>
        <span class="badge bg-primary">
          Status: <?= View::e(ucfirst($asset['status'])) ?>
        </span>
      </div>
    </div>
    <div>
      <a href="<?= APP_URL ?>/lapor?kode=<?= urlencode($asset['code']) ?>" class="btn btn-danger">
        <i class="bi bi-exclamation-triangle me-1"></i>Laporkan Kerusakan
      </a>
    </div>
  </div>
</div>

<div class="row g-3">
  <div class="col-md-6">
    <div class="card h-100">
      <div class="card-header fw-semibold"><i class="bi bi-geo-alt me-1"></i>Lokasi & Perangkat</div>
      <div class="card-body">
        <table class="table table-sm table-borderless mb-0">
          <tr><th class="text-muted" style="width:40%">Ruangan</th><td><?= View::e($asset['room_name'] ?? '—') ?></td></tr>
          <tr><th class="text-muted">No. Meja / PC</th><td><?= View::e($asset['desk_number'] ?? '—') ?></td></tr>
          <tr><th class="text-muted">Merek</th><td><?= View::e($asset['brand'] ?? '—') ?></td></tr>
          <tr><th class="text-muted">Model</th><td><?= View::e($asset['model'] ?? '—') ?></td></tr>
        </table>
      </div>
    </div>
  </div>

  <div class="col-md-6">
    <div class="card h-100">
      <div class="card-header fw-semibold"><i class="bi bi-cpu me-1"></i>Spesifikasi</div>
      <div class="card-body">
        <table class="table table-sm table-borderless mb-0">
          <tr><th class="text-muted" style="width:40%">Prosesor</th><td><?= View::e($asset['processor'] ?? '—') ?></td></tr>
          <tr><th class="text-muted">RAM</th><td><?= View::e($asset['ram'] ?? '—') ?></td></tr>
          <tr><th class="text-muted">Penyimpanan</th><td><?= View::e($asset['storage'] ?? '—') ?></td></tr>
          <tr><th class="text-muted">Sistem Operasi</th><td><?= View::e($asset['os'] ?? '—') ?></td></tr>
        </table>
      </div>
    </div>
  </div>

  <div class="col-12">
    <div class="card">
      <div class="card-header fw-semibold"><i class="bi bi-clock-history me-1"></i>Riwayat Pemeliharaan & Perbaikan</div>
      <div class="table-responsive">
        <table class="table table-sm align-middle mb-0">
          <thead class="table-light">
            <tr>
              <th>Tanggal</th>
              <th>Jenis Tindakan</th>
              <th>Hasil</th>
            </tr>
          </thead>
          <tbody>
            <?php if (empty($history)): ?>
              <tr><td colspan="3" class="text-center text-muted py-3">Belum ada riwayat perbaikan tercatat.</td></tr>
            <?php else: ?>
              <?php foreach ($history as $h): ?>
                <tr>
                  <td><?= date('d/m/Y', strtotime($h['maintenance_date'])) ?></td>
                  <td><?= View::e($typeLabels[$h['type']] ?? $h['type']) ?></td>
                  <td>
                    <span class="badge bg-<?= $resultBadge[$h['result']] ?? 'secondary' ?>">
                      <?= View::e(str_replace('_', ' ', ucfirst($h['result']))) ?>
                    </span>
                  </td>
                </tr>
              <?php endforeach; ?>
            <?php endif; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>
</div>
