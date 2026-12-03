<?php
use App\Core\View;

$statusBadge = [
    'menunggu' => 'secondary',
    'diproses' => 'warning',
    'selesai'  => 'success',
    'ditolak'  => 'danger',
];
?>

<div class="card mb-3">
  <div class="card-header fw-bold"><i class="bi bi-search me-2"></i>Lacak Status Tiket Kerusakan</div>
  <div class="card-body">
    <form method="GET" action="<?= APP_URL ?>/lacak" class="d-flex gap-2">
      <input type="text" name="kode" class="form-control font-monospace text-uppercase"
             placeholder="Masukkan kode tiket (contoh: TKT-A1B2C3D4)"
             value="<?= View::e($code) ?>" required>
      <button type="submit" class="btn btn-primary text-nowrap">
        <i class="bi bi-search me-1"></i>Lacak
      </button>
    </form>
  </div>
</div>

<?php if ($code !== ''): ?>
  <?php if (!$report): ?>
    <div class="alert alert-warning">
      <i class="bi bi-exclamation-circle me-1"></i>
      Tiket dengan kode <code><?= View::e($code) ?></code> tidak ditemukan.
    </div>
  <?php else: ?>
    <div class="card">
      <div class="card-header d-flex justify-content-between align-items-center">
        <span class="fw-bold font-monospace"><?= View::e($report['ticket_code']) ?></span>
        <span class="badge bg-<?= $statusBadge[$report['status']] ?? 'secondary' ?> fs-6">
          <?= View::e(ucfirst($report['status'])) ?>
        </span>
      </div>
      <div class="card-body">
        <table class="table table-sm table-borderless mb-3">
          <tr><th class="text-muted" style="width:35%">Perangkat</th>
            <td><?= View::e($report['asset_code'] . ' — ' . $report['asset_name']) ?>
              <?= $report['room_name'] ? ' (' . View::e($report['room_name']) . ')' : '' ?>
            </td>
          </tr>
          <tr><th class="text-muted">Kategori</th><td><?= View::e(ucfirst($report['category'])) ?></td></tr>
          <tr><th class="text-muted">Prioritas</th><td><?= View::e(ucfirst($report['priority'])) ?></td></tr>
          <tr><th class="text-muted">Waktu Lapor</th><td><?= date('d/m/Y H:i', strtotime($report['created_at'])) ?></td></tr>
          <?php if ($report['resolved_at']): ?>
            <tr><th class="text-muted">Waktu Selesai</th><td><?= date('d/m/Y H:i', strtotime($report['resolved_at'])) ?></td></tr>
          <?php endif; ?>
        </table>

        <h6 class="fw-semibold">Deskripsi</h6>
        <div class="p-3 bg-light rounded border mb-3"><?= nl2br(View::e($report['description'])) ?></div>

        <h6 class="fw-semibold">Catatan Teknisi</h6>
        <div class="p-3 bg-light rounded border">
          <?= $report['handler_notes'] ? nl2br(View::e($report['handler_notes'])) : '<span class="text-muted">Belum ada catatan tindak lanjut.</span>' ?>
        </div>
      </div>
    </div>
  <?php endif; ?>
<?php endif; ?>
