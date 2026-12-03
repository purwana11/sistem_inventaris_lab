<?php
use App\Core\Auth;
use App\Core\Csrf;
use App\Core\View;
use App\Models\MaintenanceModel;

$role    = Auth::role();
$canEdit = in_array($role, ['admin', 'laboran'], true);

$schedBadge = [
    'terjadwal'  => 'primary',
    'selesai'    => 'success',
    'terlewat'   => 'danger',
    'dibatalkan' => 'secondary',
];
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

<div class="page-header d-flex align-items-center justify-content-between flex-wrap gap-2">
  <h1><i class="bi bi-tools me-2"></i>Pemeliharaan & Perbaikan</h1>
  <?php if ($canEdit): ?>
    <div class="d-flex gap-2">
      <a href="<?= APP_URL ?>/pemeliharaan/jadwal/tambah" class="btn btn-sm btn-outline-primary">
        <i class="bi bi-calendar-plus me-1"></i>Tambah Jadwal
      </a>
      <a href="<?= APP_URL ?>/pemeliharaan/catatan/tambah" class="btn btn-sm btn-primary">
        <i class="bi bi-plus-lg me-1"></i>Catat Tindakan
      </a>
    </div>
  <?php endif; ?>
</div>

<!-- Jadwal Pemeriksaan Berkala -->
<div class="card mb-4">
  <div class="card-header fw-semibold d-flex justify-content-between align-items-center">
    <span><i class="bi bi-calendar-check me-1"></i>Jadwal Pemeriksaan Berkala</span>
    <span class="badge bg-secondary"><?= count($schedules) ?> jadwal</span>
  </div>
  <div class="table-responsive">
    <table class="table table-sm table-hover align-middle mb-0">
      <thead class="table-light">
        <tr>
          <th>Tanggal</th>
          <th>Judul</th>
          <th>Ruangan</th>
          <th>Petugas</th>
          <th>Status</th>
          <?php if ($canEdit): ?><th class="text-end">Aksi</th><?php endif; ?>
        </tr>
      </thead>
      <tbody>
        <?php if (empty($schedules)): ?>
          <tr><td colspan="6" class="text-center text-muted py-3">Belum ada jadwal pemeliharaan.</td></tr>
        <?php else: ?>
          <?php foreach ($schedules as $s): ?>
            <tr>
              <td class="text-nowrap"><?= date('d/m/Y', strtotime($s['scheduled_at'])) ?></td>
              <td class="fw-semibold"><?= View::e($s['title']) ?></td>
              <td class="small"><?= View::e($s['room_code'] ? $s['room_code'] . ' — ' . $s['room_name'] : 'Semua Ruangan') ?></td>
              <td class="small text-muted"><?= View::e($s['officer_name'] ?? '—') ?></td>
              <td><span class="badge bg-<?= $schedBadge[$s['status']] ?? 'secondary' ?>"><?= View::e(ucfirst($s['status'])) ?></span></td>
              <?php if ($canEdit): ?>
                <td class="text-end">
                  <a href="<?= APP_URL ?>/pemeliharaan/catatan/tambah?schedule_id=<?= $s['id'] ?>"
                     class="btn btn-sm btn-outline-success" title="Catat Tindakan">
                    <i class="bi bi-wrench"></i>
                  </a>
                  <a href="<?= APP_URL ?>/pemeliharaan/jadwal/edit?id=<?= $s['id'] ?>"
                     class="btn btn-sm btn-outline-primary" title="Edit">
                    <i class="bi bi-pencil"></i>
                  </a>
                  <form method="POST" action="<?= APP_URL ?>/pemeliharaan/jadwal/hapus" class="d-inline"
                        onsubmit="return confirm('Hapus jadwal ini?')">
                    <?= Csrf::field() ?>
                    <input type="hidden" name="id" value="<?= $s['id'] ?>">
                    <button class="btn btn-sm btn-outline-danger" title="Hapus"><i class="bi bi-trash"></i></button>
                  </form>
                </td>
              <?php endif; ?>
            </tr>
          <?php endforeach; ?>
        <?php endif; ?>
      </tbody>
    </table>
  </div>
</div>

<!-- Filter Catatan Tindakan -->
<form method="GET" class="card mb-3">
  <div class="card-body">
    <div class="row g-2 align-items-end">
      <div class="col-sm-6 col-md-4">
        <label class="form-label small mb-1">Perangkat</label>
        <select name="asset_id" class="form-select form-select-sm">
          <option value="">— Semua Perangkat —</option>
          <?php foreach ($assetList as $a): ?>
            <option value="<?= $a['id'] ?>" <?= (int)$filters['asset_id'] === (int)$a['id'] ? 'selected' : '' ?>>
              <?= View::e($a['code'] . ' — ' . $a['name']) ?>
            </option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="col-sm-6 col-md-3">
        <label class="form-label small mb-1">Jenis Tindakan</label>
        <select name="type" class="form-select form-select-sm">
          <option value="">— Semua —</option>
          <?php foreach ($typeLabels as $k => $lbl): ?>
            <option value="<?= $k ?>" <?= $filters['type'] === $k ? 'selected' : '' ?>><?= $lbl ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="col-sm-6 col-md-2">
        <label class="form-label small mb-1">Hasil</label>
        <select name="result" class="form-select form-select-sm">
          <option value="">— Semua —</option>
          <?php foreach (MaintenanceModel::LOG_RESULTS as $res): ?>
            <option value="<?= $res ?>" <?= $filters['result'] === $res ? 'selected' : '' ?>><?= str_replace('_', ' ', ucfirst($res)) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="col-auto d-flex gap-1">
        <button class="btn btn-primary btn-sm"><i class="bi bi-search"></i> Filter</button>
        <a href="<?= APP_URL ?>/pemeliharaan" class="btn btn-outline-secondary btn-sm">Reset</a>
      </div>
      <div class="col-auto ms-auto text-muted small"><?= number_format($totalLogs) ?> catatan</div>
    </div>
  </div>
</form>

<!-- Catatan Tindakan -->
<div class="card">
  <div class="card-header fw-semibold"><i class="bi bi-journal-check me-1"></i>Catatan Tindakan Pemeliharaan & Perbaikan</div>
  <div class="table-responsive">
    <table class="table table-hover align-middle mb-0">
      <thead class="table-light">
        <tr>
          <th>Tanggal</th>
          <th>Perangkat</th>
          <th>Tipe</th>
          <th>Tindakan</th>
          <th>Teknisi</th>
          <th>Biaya</th>
          <th>Hasil</th>
          <th class="text-end">Aksi</th>
        </tr>
      </thead>
      <tbody>
        <?php if (empty($logs)): ?>
          <tr><td colspan="8" class="text-center text-muted py-4">Belum ada catatan tindakan.</td></tr>
        <?php else: ?>
          <?php foreach ($logs as $l): ?>
            <tr>
              <td class="text-nowrap small"><?= date('d/m/Y', strtotime($l['maintenance_date'])) ?></td>
              <td>
                <a href="<?= APP_URL ?>/inventaris/detail?id=<?= $l['asset_id'] ?>" class="fw-semibold text-decoration-none">
                  <?= View::e($l['asset_code']) ?>
                </a>
                <?php if ((int)$l['repairs_6m'] >= 3): ?>
                  <span class="badge bg-danger ms-1" title="<?= (int)$l['repairs_6m'] ?>x perbaikan dalam 6 bulan terakhir">
                    Sering Rusak (<?= (int)$l['repairs_6m'] ?>x)
                  </span>
                <?php endif; ?>
                <small class="text-muted d-block"><?= View::e($l['asset_name']) ?></small>
              </td>
              <td class="small"><?= View::e($typeLabels[$l['type']] ?? $l['type']) ?></td>
              <td class="small">
                <?= View::e(mb_strimwidth($l['description'], 0, 70, '…')) ?>
                <?php if ($l['ticket_code']): ?>
                  <span class="badge bg-light text-dark border">Tiket <?= View::e($l['ticket_code']) ?></span>
                <?php endif; ?>
              </td>
              <td class="small text-muted"><?= View::e($l['technician_name'] ?? '—') ?></td>
              <td class="small text-nowrap">Rp <?= number_format((float)$l['cost'], 0, ',', '.') ?></td>
              <td>
                <span class="badge bg-<?= $resultBadge[$l['result']] ?? 'secondary' ?>">
                  <?= View::e(str_replace('_', ' ', ucfirst($l['result']))) ?>
                </span>
              </td>
              <td class="text-end text-nowrap">
                <a href="<?= APP_URL ?>/pemeliharaan/catatan/detail?id=<?= $l['id'] ?>" class="btn btn-sm btn-outline-secondary">
                  <i class="bi bi-eye"></i>
                </a>
                <?php if ($canEdit): ?>
                  <a href="<?= APP_URL ?>/pemeliharaan/catatan/edit?id=<?= $l['id'] ?>" class="btn btn-sm btn-outline-primary">
                    <i class="bi bi-pencil"></i>
                  </a>
                <?php endif; ?>
                <?php if ($role === 'admin'): ?>
                  <form method="POST" action="<?= APP_URL ?>/pemeliharaan/catatan/hapus" class="d-inline"
                        onsubmit="return confirm('Hapus catatan ini dan kembalikan stok sparepart?')">
                    <?= Csrf::field() ?>
                    <input type="hidden" name="id" value="<?= $l['id'] ?>">
                    <button class="btn btn-sm btn-outline-danger"><i class="bi bi-trash"></i></button>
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

<?php if ($pages > 1): ?>
  <nav class="mt-3">
    <ul class="pagination pagination-sm">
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
