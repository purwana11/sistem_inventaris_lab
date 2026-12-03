<?php
use App\Core\Auth;
use App\Core\View;

$canEdit = in_array(Auth::role(), ['admin', 'laboran'], true);
$resultBadge = [
    'berhasil'            => 'success',
    'perlu_tindak_lanjut' => 'warning',
    'rusak_permanen'      => 'danger',
];
$typeLabels = [
    'pemeriksaan_berkala'  => 'Pemeriksaan Berkala',
    'perbaikan'            => 'Perbaikan',
    'instalasi_ulang'      => 'Instalasi Ulang',
    'penggantian_komponen' => 'Penggantian Komponen',
];
?>

<div class="page-header d-flex align-items-center justify-content-between">
  <h1><i class="bi bi-tools me-2"></i>Detail Pemeliharaan #<?= $log['id'] ?></h1>
  <div class="d-flex gap-2">
    <?php if ($canEdit): ?>
      <a href="<?= APP_URL ?>/pemeliharaan/catatan/edit?id=<?= $log['id'] ?>" class="btn btn-sm btn-primary">
        <i class="bi bi-pencil me-1"></i>Edit
      </a>
    <?php endif; ?>
    <a href="<?= APP_URL ?>/pemeliharaan" class="btn btn-sm btn-outline-secondary">← Kembali</a>
  </div>
</div>

<?php if ($repairs6m >= 3): ?>
  <div class="alert alert-danger">
    <i class="bi bi-exclamation-octagon-fill me-2"></i>
    <strong>Perhatian:</strong> Perangkat <code><?= View::e($log['asset_code']) ?></code> telah mengalami
    <strong><?= $repairs6m ?>x perbaikan/penggantian komponen</strong> dalam 6 bulan terakhir.
  </div>
<?php endif; ?>

<div class="row g-3">
  <div class="col-lg-6">
    <div class="card h-100">
      <div class="card-header fw-semibold">Informasi Tindakan</div>
      <div class="card-body">
        <table class="table table-sm table-borderless mb-3">
          <tr><th class="text-muted" style="width:40%">Perangkat</th>
            <td>
              <a href="<?= APP_URL ?>/inventaris/detail?id=<?= $log['asset_id'] ?>" class="fw-semibold text-decoration-none">
                <?= View::e($log['asset_code'] . ' — ' . $log['asset_name']) ?>
              </a>
            </td>
          </tr>
          <tr><th class="text-muted">Tanggal</th><td><?= date('d/m/Y', strtotime($log['maintenance_date'])) ?></td></tr>
          <tr><th class="text-muted">Jenis Tindakan</th><td><?= View::e($typeLabels[$log['type']] ?? $log['type']) ?></td></tr>
          <tr><th class="text-muted">Teknisi</th><td><?= View::e($log['technician_name'] ?? '—') ?></td></tr>
          <tr><th class="text-muted">Jadwal Terkait</th><td><?= View::e($log['schedule_title'] ?? '—') ?></td></tr>
          <tr><th class="text-muted">Tiket Kerusakan</th><td><?= $log['ticket_code'] ? '<code>' . View::e($log['ticket_code']) . '</code>' : '—' ?></td></tr>
          <tr><th class="text-muted">Biaya</th><td>Rp <?= number_format((float)$log['cost'], 0, ',', '.') ?></td></tr>
          <tr><th class="text-muted">Hasil</th>
            <td>
              <span class="badge bg-<?= $resultBadge[$log['result']] ?? 'secondary' ?>">
                <?= View::e(str_replace('_', ' ', ucfirst($log['result']))) ?>
              </span>
            </td>
          </tr>
        </table>

        <h6 class="fw-semibold">Deskripsi Tindakan</h6>
        <div class="p-3 bg-light rounded border"><?= nl2br(View::e($log['description'])) ?></div>
      </div>
    </div>
  </div>

  <div class="col-lg-6">
    <div class="card h-100">
      <div class="card-header fw-semibold"><i class="bi bi-box-seam me-1"></i>Sparepart yang Digunakan</div>
      <div class="table-responsive">
        <table class="table table-sm align-middle mb-0">
          <thead class="table-light">
            <tr>
              <th>Kode</th>
              <th>Nama Komponen</th>
              <th class="text-end">Jumlah</th>
              <th class="text-end">Harga Satuan</th>
            </tr>
          </thead>
          <tbody>
            <?php if (empty($usedParts)): ?>
              <tr><td colspan="4" class="text-center text-muted py-4">Tidak ada sparepart yang digunakan.</td></tr>
            <?php else: ?>
              <?php foreach ($usedParts as $p): ?>
                <tr>
                  <td><code><?= View::e($p['sparepart_code']) ?></code></td>
                  <td><?= View::e($p['sparepart_name']) ?></td>
                  <td class="text-end"><?= (int)$p['quantity'] ?> <?= View::e($p['unit']) ?></td>
                  <td class="text-end">Rp <?= number_format((float)$p['unit_price'], 0, ',', '.') ?></td>
                </tr>
              <?php endforeach; ?>
            <?php endif; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>
</div>
