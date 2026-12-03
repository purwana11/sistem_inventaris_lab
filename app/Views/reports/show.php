<?php
use App\Core\Auth;
use App\Core\Csrf;
use App\Core\View;
use App\Models\DamageReportModel;

$canHandle = in_array(Auth::role(), ['admin', 'laboran'], true);
$statusBadge = [
    'menunggu' => 'secondary',
    'diproses' => 'warning',
    'selesai'  => 'success',
    'ditolak'  => 'danger',
];
$priorityBadge = [
    'rendah' => 'info',
    'sedang' => 'primary',
    'tinggi' => 'warning',
    'kritis' => 'danger',
];
?>

<div class="page-header d-flex align-items-center justify-content-between flex-wrap gap-2">
  <h1>
    <i class="bi bi-ticket-detailed me-2"></i>
    Tiket <code><?= View::e($report['ticket_code']) ?></code>
  </h1>
  <div class="d-flex gap-2">
    <a href="<?= APP_URL ?>/lacak?kode=<?= urlencode($report['ticket_code']) ?>" target="_blank" class="btn btn-sm btn-outline-info">
      <i class="bi bi-box-arrow-up-right me-1"></i>Tautan Lacak Publik
    </a>
    <a href="<?= APP_URL ?>/laporan-kerusakan" class="btn btn-sm btn-outline-secondary">← Kembali</a>
  </div>
</div>

<div class="row g-3">
  <div class="col-lg-7">
    <div class="card">
      <div class="card-header fw-semibold">Informasi Laporan</div>
      <div class="card-body">
        <table class="table table-sm table-borderless mb-3">
          <tr><th class="text-muted" style="width:35%">Kode Tiket</th><td><code class="fs-6"><?= View::e($report['ticket_code']) ?></code></td></tr>
          <tr><th class="text-muted">Perangkat</th>
            <td>
              <a href="<?= APP_URL ?>/inventaris/detail?id=<?= $report['asset_id'] ?>" class="fw-semibold text-decoration-none">
                <?= View::e($report['asset_code'] . ' — ' . $report['asset_name']) ?>
              </a>
              <?= $report['room_name'] ? '<small class="text-muted">(' . View::e($report['room_name']) . ')</small>' : '' ?>
            </td>
          </tr>
          <tr><th class="text-muted">Pelapor</th><td><?= View::e($report['reporter_user_name'] ?? $report['reporter_name'] ?? 'Anonim') ?></td></tr>
          <tr><th class="text-muted">Sumber</th><td><?= $report['source'] === 'qr_scan' ? 'QR Scan Publik' : 'Input Manual' ?></td></tr>
          <tr><th class="text-muted">Kategori</th><td><?= View::e(ucfirst($report['category'])) ?></td></tr>
          <tr><th class="text-muted">Prioritas</th>
            <td><span class="badge bg-<?= $priorityBadge[$report['priority']] ?? 'secondary' ?>"><?= View::e(ucfirst($report['priority'])) ?></span></td>
          </tr>
          <tr><th class="text-muted">Status</th>
            <td><span class="badge bg-<?= $statusBadge[$report['status']] ?? 'secondary' ?>"><?= View::e(ucfirst($report['status'])) ?></span></td>
          </tr>
          <tr><th class="text-muted">Dilaporkan</th><td><?= date('d/m/Y H:i', strtotime($report['created_at'])) ?></td></tr>
          <?php if ($report['resolved_at']): ?>
            <tr><th class="text-muted">Diselesaikan</th><td><?= date('d/m/Y H:i', strtotime($report['resolved_at'])) ?></td></tr>
          <?php endif; ?>
        </table>

        <h6 class="fw-semibold">Deskripsi Kerusakan</h6>
        <div class="p-3 bg-light rounded border mb-3"><?= nl2br(View::e($report['description'])) ?></div>

        <?php if ($report['photo_path']): ?>
          <h6 class="fw-semibold">Foto Lampiran</h6>
          <a href="<?= APP_URL ?>/uploads/<?= View::e($report['photo_path']) ?>" target="_blank">
            <img src="<?= APP_URL ?>/uploads/<?= View::e($report['photo_path']) ?>" alt="Foto Kerusakan" class="img-fluid rounded border" style="max-height:320px;">
          </a>
        <?php endif; ?>
      </div>
    </div>
  </div>

  <div class="col-lg-5">
    <div class="card">
      <div class="card-header fw-semibold"><i class="bi bi-wrench-adjustable me-1"></i>Tindak Lanjut Teknisi</div>
      <div class="card-body">
        <?php if ($report['handler_name']): ?>
          <div class="small text-muted mb-2">Ditangani oleh: <strong><?= View::e($report['handler_name']) ?></strong></div>
        <?php endif; ?>

        <?php if ($canHandle): ?>
          <form method="POST" action="<?= APP_URL ?>/laporan-kerusakan/tangani">
            <?= Csrf::field() ?>
            <input type="hidden" name="id" value="<?= $report['id'] ?>">

            <div class="mb-3">
              <label class="form-label fw-semibold">Status Penanganan</label>
              <select name="status" class="form-select">
                <?php foreach (DamageReportModel::STATUSES as $s): ?>
                  <option value="<?= $s ?>" <?= $report['status'] === $s ? 'selected' : '' ?>><?= ucfirst($s) ?></option>
                <?php endforeach; ?>
              </select>
            </div>

            <div class="mb-3">
              <label class="form-label fw-semibold">Catatan Tindak Lanjut / Pemeriksaan</label>
              <textarea name="handler_notes" rows="4" class="form-control"
                        placeholder="Tuliskan hasil pemeriksaan atau tindak lanjut…"><?= View::e($report['handler_notes'] ?? '') ?></textarea>
            </div>

            <div class="d-grid gap-2">
              <button type="submit" class="btn btn-primary">
                <i class="bi bi-check-lg me-1"></i>Simpan Status & Catatan
              </button>
              <a href="<?= APP_URL ?>/pemeliharaan/catatan/tambah?damage_report_id=<?= $report['id'] ?>&asset_id=<?= $report['asset_id'] ?>"
                 class="btn btn-outline-success btn-sm">
                <i class="bi bi-tools me-1"></i>Buat Catatan Perbaikan dari Tiket Ini
              </a>
            </div>
          </form>
        <?php else: ?>
          <p class="mb-0 text-muted">
            <?= $report['handler_notes'] ? nl2br(View::e($report['handler_notes'])) : 'Belum ada catatan tindak lanjut dari teknisi.' ?>
          </p>
        <?php endif; ?>
      </div>
    </div>
  </div>
</div>
