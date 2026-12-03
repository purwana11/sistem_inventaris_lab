<?php
use App\Core\Auth;
use App\Core\Csrf;
use App\Core\View;

$role       = Auth::role();
$canRequest = in_array($role, ['admin', 'laboran'], true);
$canApprove = in_array($role, ['admin', 'kepala_lab'], true);

$statusBadge = [
    'diajukan'  => 'warning',
    'disetujui' => 'success',
    'ditolak'   => 'danger',
];
?>

<div class="page-header d-flex align-items-center justify-content-between flex-wrap gap-2">
  <h1><i class="bi bi-arrow-left-right me-2"></i>Mutasi & Penghapusan Aset</h1>
  <?php if ($canRequest): ?>
    <div class="d-flex gap-2">
      <a href="<?= APP_URL ?>/mutasi/tambah" class="btn btn-sm btn-primary">
        <i class="bi bi-arrow-left-right me-1"></i>Ajukan Mutasi
      </a>
      <a href="<?= APP_URL ?>/mutasi/penghapusan/tambah" class="btn btn-sm btn-outline-danger">
        <i class="bi bi-trash me-1"></i>Ajukan Penghapusan
      </a>
    </div>
  <?php endif; ?>
</div>

<!-- Tabel Mutasi Aset -->
<div class="card mb-4">
  <div class="card-header fw-semibold"><i class="bi bi-arrow-left-right me-1"></i>Riwayat & Pengajuan Mutasi Aset</div>
  <div class="table-responsive">
    <table class="table table-hover table-sm align-middle mb-0">
      <thead class="table-light">
        <tr>
          <th>Tanggal</th>
          <th>Perangkat</th>
          <th>Asal → Tujuan</th>
          <th>Alasan</th>
          <th>Status</th>
          <th class="text-end">Aksi</th>
        </tr>
      </thead>
      <tbody>
        <?php if (empty($mutations)): ?>
          <tr><td colspan="6" class="text-center text-muted py-4">Belum ada data mutasi aset.</td></tr>
        <?php else: ?>
          <?php foreach ($mutations as $m): ?>
            <tr>
              <td class="text-nowrap small"><?= date('d/m/Y', strtotime($m['mutation_date'])) ?></td>
              <td>
                <code class="fw-semibold"><?= View::e($m['asset_code']) ?></code>
                <small class="text-muted d-block"><?= View::e($m['asset_name']) ?></small>
              </td>
              <td class="small">
                <?= View::e(($m['from_room_code'] ?? '-') . ($m['from_desk'] ? ' (' . $m['from_desk'] . ')' : '')) ?>
                <i class="bi bi-arrow-right mx-1"></i>
                <strong><?= View::e(($m['to_room_code'] ?? '-') . ($m['to_desk'] ? ' (' . $m['to_desk'] . ')' : '')) ?></strong>
              </td>
              <td class="small"><?= View::e(mb_strimwidth($m['reason'], 0, 60, '…')) ?></td>
              <td>
                <span class="badge bg-<?= $statusBadge[$m['status']] ?? 'secondary' ?>">
                  <?= View::e(ucfirst($m['status'])) ?>
                </span>
              </td>
              <td class="text-end text-nowrap">
                <a href="<?= APP_URL ?>/mutasi/pdf?id=<?= $m['id'] ?>" target="_blank"
                   class="btn btn-sm btn-outline-secondary" title="Berita Acara PDF">
                  <i class="bi bi-file-earmark-pdf"></i> PDF
                </a>
                <?php if ($canApprove && $m['status'] === 'diajukan'): ?>
                  <form method="POST" action="<?= APP_URL ?>/mutasi/setujui" class="d-inline"
                        onsubmit="return confirm('Setujui mutasi aset ini? Lokasi aset akan diperbarui.')">
                    <?= Csrf::field() ?>
                    <input type="hidden" name="id" value="<?= $m['id'] ?>">
                    <button class="btn btn-sm btn-success"><i class="bi bi-check-lg"></i></button>
                  </form>
                  <form method="POST" action="<?= APP_URL ?>/mutasi/tolak" class="d-inline"
                        onsubmit="return confirm('Tolak mutasi aset ini?')">
                    <?= Csrf::field() ?>
                    <input type="hidden" name="id" value="<?= $m['id'] ?>">
                    <button class="btn btn-sm btn-outline-danger"><i class="bi bi-x-lg"></i></button>
                  </form>
                <?php endif; ?>
              </td>
            </tr>
          <?php endforeach; ?>
        <?php endif; ?>
      </tbody>
    </table>
  </div>
</div>

<!-- Tabel Penghapusan Aset -->
<div class="card">
  <div class="card-header fw-semibold"><i class="bi bi-trash me-1"></i>Pengajuan Penghapusan Aset</div>
  <div class="table-responsive">
    <table class="table table-hover table-sm align-middle mb-0">
      <thead class="table-light">
        <tr>
          <th>No. Berita Acara</th>
          <th>Perangkat</th>
          <th>Alasan Penghapusan</th>
          <th>Pemohon</th>
          <th>Status</th>
          <th class="text-end">Aksi</th>
        </tr>
      </thead>
      <tbody>
        <?php if (empty($disposals)): ?>
          <tr><td colspan="6" class="text-center text-muted py-4">Belum ada pengajuan penghapusan aset.</td></tr>
        <?php else: ?>
          <?php foreach ($disposals as $d): ?>
            <tr>
              <td class="small font-monospace"><?= $d['ba_number'] ? View::e($d['ba_number']) : '<span class="text-muted">Belum terbit</span>' ?></td>
              <td>
                <code class="fw-semibold"><?= View::e($d['asset_code']) ?></code>
                <small class="text-muted d-block"><?= View::e($d['asset_name']) ?></small>
              </td>
              <td class="small">
                <?= View::e(mb_strimwidth($d['reason'], 0, 65, '…')) ?>
                <?php if ($d['status'] === 'ditolak' && $d['rejection_reason']): ?>
                  <small class="text-danger d-block">Ditolak: <?= View::e($d['rejection_reason']) ?></small>
                <?php endif; ?>
              </td>
              <td class="small text-muted"><?= View::e($d['requester_name'] ?? '—') ?></td>
              <td>
                <span class="badge bg-<?= $statusBadge[$d['status']] ?? 'secondary' ?>">
                  <?= View::e(ucfirst($d['status'])) ?>
                </span>
              </td>
              <td class="text-end text-nowrap">
                <a href="<?= APP_URL ?>/mutasi/penghapusan/pdf?id=<?= $d['id'] ?>" target="_blank"
                   class="btn btn-sm btn-outline-secondary" title="Berita Acara PDF">
                  <i class="bi bi-file-earmark-pdf"></i> PDF
                </a>
                <?php if ($canApprove && $d['status'] === 'diajukan'): ?>
                  <form method="POST" action="<?= APP_URL ?>/mutasi/penghapusan/setujui" class="d-inline"
                        onsubmit="return confirm('Setujui penghapusan? Status aset akan menjadi DIHAPUS.')">
                    <?= Csrf::field() ?>
                    <input type="hidden" name="id" value="<?= $d['id'] ?>">
                    <button class="btn btn-sm btn-success"><i class="bi bi-check-lg"></i> Setujui</button>
                  </form>
                  <form method="POST" action="<?= APP_URL ?>/mutasi/penghapusan/tolak" class="d-inline-flex gap-1 ms-1">
                    <?= Csrf::field() ?>
                    <input type="hidden" name="id" value="<?= $d['id'] ?>">
                    <input type="text" name="rejection_reason" class="form-control form-control-sm" style="width:140px"
                           placeholder="Alasan tolak…" required>
                    <button class="btn btn-sm btn-outline-danger">Tolak</button>
                  </form>
                <?php endif; ?>
              </td>
            </tr>
          <?php endforeach; ?>
        <?php endif; ?>
      </tbody>
    </table>
  </div>
</div>
