<?php
use App\Core\Auth;
use App\Core\View;
use App\Models\DamageReportModel;

$role = Auth::role();
$canCreate = in_array($role, ['admin', 'laboran', 'dosen', 'pelapor'], true);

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

<div class="page-header d-flex align-items-center justify-content-between">
  <h1><i class="bi bi-exclamation-triangle me-2"></i>Laporan Kerusakan</h1>
  <?php if ($canCreate): ?>
    <a href="<?= APP_URL ?>/laporan-kerusakan/tambah" class="btn btn-primary btn-sm">
      <i class="bi bi-plus-lg me-1"></i>Buat Laporan
    </a>
  <?php endif; ?>
</div>

<!-- Filter -->
<form method="GET" class="card mb-3">
  <div class="card-body">
    <div class="row g-2 align-items-end">
      <div class="col-sm-6 col-md-3">
        <label class="form-label small mb-1">Kata Kunci</label>
        <input type="text" name="q" class="form-control form-control-sm"
               placeholder="Tiket / kode aset / deskripsi…" value="<?= View::e($filters['q']) ?>">
      </div>
      <div class="col-sm-6 col-md-2">
        <label class="form-label small mb-1">Status</label>
        <select name="status" class="form-select form-select-sm">
          <option value="">— Semua —</option>
          <?php foreach (DamageReportModel::STATUSES as $s): ?>
            <option value="<?= $s ?>" <?= $filters['status'] === $s ? 'selected' : '' ?>><?= ucfirst($s) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="col-sm-6 col-md-2">
        <label class="form-label small mb-1">Prioritas</label>
        <select name="priority" class="form-select form-select-sm">
          <option value="">— Semua —</option>
          <?php foreach (DamageReportModel::PRIORITIES as $p): ?>
            <option value="<?= $p ?>" <?= $filters['priority'] === $p ? 'selected' : '' ?>><?= ucfirst($p) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="col-sm-6 col-md-2">
        <label class="form-label small mb-1">Kategori</label>
        <select name="category" class="form-select form-select-sm">
          <option value="">— Semua —</option>
          <?php foreach (DamageReportModel::CATEGORIES as $c): ?>
            <option value="<?= $c ?>" <?= $filters['category'] === $c ? 'selected' : '' ?>><?= ucfirst($c) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="col-auto d-flex gap-1">
        <button class="btn btn-primary btn-sm"><i class="bi bi-search"></i> Filter</button>
        <a href="<?= APP_URL ?>/laporan-kerusakan" class="btn btn-outline-secondary btn-sm">Reset</a>
      </div>
      <div class="col-auto ms-auto text-muted small"><?= number_format($total) ?> laporan</div>
    </div>
  </div>
</form>

<div class="card">
  <div class="table-responsive">
    <table class="table table-hover align-middle mb-0">
      <thead class="table-light">
        <tr>
          <th>Kode Tiket</th>
          <th>Perangkat</th>
          <th>Kategori</th>
          <th>Prioritas</th>
          <th>Sumber</th>
          <th>Status</th>
          <th>Tanggal</th>
          <th class="text-end">Aksi</th>
        </tr>
      </thead>
      <tbody>
        <?php if (empty($reports)): ?>
          <tr><td colspan="8" class="text-center text-muted py-5">Belum ada laporan kerusakan.</td></tr>
        <?php else: ?>
          <?php foreach ($reports as $r): ?>
            <tr>
              <td>
                <a href="<?= APP_URL ?>/laporan-kerusakan/detail?id=<?= $r['id'] ?>" class="fw-bold font-monospace text-decoration-none">
                  <?= View::e($r['ticket_code']) ?>
                </a>
              </td>
              <td>
                <span class="fw-semibold"><?= View::e($r['asset_code']) ?></span>
                <small class="text-muted d-block"><?= View::e($r['asset_name']) ?> <?= $r['room_code'] ? '(' . View::e($r['room_code']) . ')' : '' ?></small>
              </td>
              <td><span class="badge bg-light text-dark border"><?= View::e(ucfirst($r['category'])) ?></span></td>
              <td><span class="badge bg-<?= $priorityBadge[$r['priority']] ?? 'secondary' ?>"><?= View::e(ucfirst($r['priority'])) ?></span></td>
              <td class="small text-muted"><?= $r['source'] === 'qr_scan' ? '<i class="bi bi-qr-code"></i> QR' : 'Manual' ?></td>
              <td><span class="badge bg-<?= $statusBadge[$r['status']] ?? 'secondary' ?>"><?= View::e(ucfirst($r['status'])) ?></span></td>
              <td class="small text-muted text-nowrap"><?= date('d/m/Y H:i', strtotime($r['created_at'])) ?></td>
              <td class="text-end">
                <a href="<?= APP_URL ?>/laporan-kerusakan/detail?id=<?= $r['id'] ?>" class="btn btn-sm btn-outline-primary">
                  <i class="bi bi-eye"></i> Detail
                </a>
              </td>
            </tr>
          <?php endforeach; ?>
        <?php endif; ?>
      </tbody>
    </table>
  </div>
</div>

<?php if ($pages > 1): ?>
  <nav class="mt-3">
    <ul class="pagination pagination-sm flex-wrap">
      <?php
        $q = array_filter($filters);
        for ($p = 1; $p <= $pages; $p++):
          $q['hal'] = $p;
      ?>
        <li class="page-item <?= $p === $page ? 'active' : '' ?>">
          <a class="page-link" href="?<?= http_build_query($q) ?>"><?= $p ?></a>
        </li>
      <?php endfor; ?>
    </ul>
  </nav>
<?php endif; ?>
