<?php
use App\Core\Auth;
use App\Core\View;

$conditionBadge = [
    'baik'       => 'success',
    'rusak'      => 'danger',
    'diperbaiki' => 'warning',
    'dihapus'    => 'secondary',
];
$statusBadge = [
    'aktif'       => 'primary',
    'dipindahkan' => 'info',
    'dihapus'     => 'secondary',
];
?>

<div class="page-header d-flex align-items-center justify-content-between">
  <h1>
    <i class="bi bi-pc-display me-2"></i>
    <?= View::e($asset['code']) ?> — <?= View::e($asset['name']) ?>
  </h1>
  <div class="d-flex gap-2">
    <a href="<?= APP_URL ?>/aset/detail?kode=<?= urlencode($asset['code']) ?>" target="_blank" class="btn btn-sm btn-outline-info">
      <i class="bi bi-qr-code me-1"></i>Halaman QR Publik
    </a>
    <?php if (in_array(Auth::role(), ['admin', 'laboran'], true)): ?>
      <a href="<?= APP_URL ?>/qr/cetak?id=<?= $asset['id'] ?>" target="_blank" class="btn btn-sm btn-outline-dark">
        <i class="bi bi-printer me-1"></i>Cetak QR
      </a>
      <a href="<?= APP_URL ?>/inventaris/edit?id=<?= $asset['id'] ?>" class="btn btn-sm btn-primary">
        <i class="bi bi-pencil me-1"></i>Edit
      </a>
    <?php endif; ?>
    <a href="<?= APP_URL ?>/inventaris" class="btn btn-sm btn-outline-secondary">← Kembali</a>
  </div>
</div>

<div class="row g-3">
  <!-- Info Utama -->
  <div class="col-lg-6">
    <div class="card h-100">
      <div class="card-header fw-semibold"><i class="bi bi-info-circle me-1"></i>Informasi Utama</div>
      <div class="card-body">
        <table class="table table-sm table-borderless mb-0">
          <tr><th class="w-40 text-muted">Kode Inventaris</th><td><code><?= View::e($asset['code']) ?></code></td></tr>
          <tr><th class="text-muted">Nama</th><td><?= View::e($asset['name']) ?></td></tr>
          <tr><th class="text-muted">Kategori</th><td><span class="badge bg-secondary"><?= View::e($asset['category']) ?></span></td></tr>
          <tr><th class="text-muted">Merek</th><td><?= View::e($asset['brand'] ?? '—') ?></td></tr>
          <tr><th class="text-muted">Model</th><td><?= View::e($asset['model'] ?? '—') ?></td></tr>
          <tr><th class="text-muted">Nomor Seri</th><td><code><?= View::e($asset['serial_number'] ?? '—') ?></code></td></tr>
          <tr><th class="text-muted">Kondisi</th>
            <td><span class="badge bg-<?= $conditionBadge[$asset['condition']] ?? 'secondary' ?>">
              <?= View::e($asset['condition']) ?></span></td></tr>
          <tr><th class="text-muted">Status</th>
            <td><span class="badge bg-<?= $statusBadge[$asset['status']] ?? 'secondary' ?>">
              <?= View::e($asset['status']) ?></span></td></tr>
        </table>
      </div>
    </div>
  </div>

  <!-- Spesifikasi -->
  <div class="col-lg-6">
    <div class="card h-100">
      <div class="card-header fw-semibold"><i class="bi bi-cpu me-1"></i>Spesifikasi</div>
      <div class="card-body">
        <table class="table table-sm table-borderless mb-0">
          <tr><th class="w-40 text-muted">Prosesor</th><td><?= View::e($asset['processor'] ?? '—') ?></td></tr>
          <tr><th class="text-muted">RAM</th><td><?= View::e($asset['ram'] ?? '—') ?></td></tr>
          <tr><th class="text-muted">Penyimpanan</th><td><?= View::e($asset['storage'] ?? '—') ?></td></tr>
          <tr><th class="text-muted">Sistem Operasi</th><td><?= View::e($asset['os'] ?? '—') ?></td></tr>
        </table>
      </div>
    </div>
  </div>

  <!-- Lokasi & Garansi -->
  <div class="col-lg-6">
    <div class="card">
      <div class="card-header fw-semibold"><i class="bi bi-geo-alt me-1"></i>Lokasi & Garansi</div>
      <div class="card-body">
        <table class="table table-sm table-borderless mb-0">
          <tr><th class="w-40 text-muted">Ruangan</th><td><?= View::e($asset['room_name'] ?? '—') ?></td></tr>
          <tr><th class="text-muted">No. Meja/PC</th><td><?= View::e($asset['desk_number'] ?? '—') ?></td></tr>
          <tr><th class="text-muted">Tanggal Beli</th>
            <td><?= $asset['purchase_date'] ? date('d/m/Y', strtotime($asset['purchase_date'])) : '—' ?></td></tr>
          <tr><th class="text-muted">Akhir Garansi</th>
            <td>
              <?php if ($asset['warranty_end']): ?>
                <?php $expired = $asset['warranty_end'] < date('Y-m-d'); ?>
                <span class="<?= $expired ? 'text-danger fw-semibold' : '' ?>">
                  <?= date('d/m/Y', strtotime($asset['warranty_end'])) ?>
                  <?= $expired ? ' <span class="badge bg-danger">Habis</span>' : '' ?>
                </span>
              <?php else: ?>—<?php endif; ?>
            </td></tr>
        </table>
      </div>
    </div>
  </div>

  <!-- Keterangan -->
  <?php if ($asset['notes']): ?>
  <div class="col-lg-6">
    <div class="card">
      <div class="card-header fw-semibold"><i class="bi bi-sticky me-1"></i>Keterangan</div>
      <div class="card-body">
        <p class="mb-0"><?= nl2br(View::e($asset['notes'])) ?></p>
      </div>
    </div>
  </div>
  <?php endif; ?>

  <!-- Riwayat Pemeliharaan & Perbaikan -->
  <div class="col-12">
    <div class="card">
      <div class="card-header fw-semibold d-flex justify-content-between align-items-center">
        <span>
          <i class="bi bi-tools me-1"></i>Riwayat Pemeliharaan & Perbaikan
          <?php if (($repairs6m ?? 0) >= 3): ?>
            <span class="badge bg-danger ms-2">Sering Rusak (<?= (int)$repairs6m ?>x dalam 6 bulan terakhir)</span>
          <?php endif; ?>
        </span>
        <?php if (in_array(Auth::role(), ['admin', 'laboran'], true)): ?>
          <a href="<?= APP_URL ?>/pemeliharaan/catatan/tambah?asset_id=<?= $asset['id'] ?>" class="btn btn-sm btn-outline-primary">
            <i class="bi bi-plus-lg me-1"></i>Catat Tindakan
          </a>
        <?php endif; ?>
      </div>
      <div class="table-responsive">
        <table class="table table-sm align-middle mb-0">
          <thead class="table-light">
            <tr>
              <th>Tanggal</th>
              <th>Tipe</th>
              <th>Tindakan</th>
              <th>Teknisi</th>
              <th>Biaya</th>
              <th>Hasil</th>
              <th class="text-end">Detail</th>
            </tr>
          </thead>
          <tbody>
            <?php if (empty($maintenanceHistory)): ?>
              <tr><td colspan="7" class="text-center text-muted py-3">Belum ada riwayat pemeliharaan/perbaikan.</td></tr>
            <?php else: ?>
              <?php foreach ($maintenanceHistory as $mh): ?>
                <tr>
                  <td class="text-nowrap small"><?= date('d/m/Y', strtotime($mh['maintenance_date'])) ?></td>
                  <td class="small"><?= View::e(str_replace('_', ' ', ucfirst($mh['type']))) ?></td>
                  <td class="small"><?= View::e(mb_strimwidth($mh['description'], 0, 70, '…')) ?></td>
                  <td class="small text-muted"><?= View::e($mh['technician_name'] ?? '—') ?></td>
                  <td class="small text-nowrap">Rp <?= number_format((float)$mh['cost'], 0, ',', '.') ?></td>
                  <td class="small"><?= View::e(str_replace('_', ' ', ucfirst($mh['result']))) ?></td>
                  <td class="text-end">
                    <a href="<?= APP_URL ?>/pemeliharaan/catatan/detail?id=<?= $mh['id'] ?>" class="btn btn-sm btn-outline-secondary">
                      <i class="bi bi-eye"></i>
                    </a>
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
