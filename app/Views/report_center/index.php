<?php
use App\Core\View;

$exportQuery = http_build_query([
    'jenis'      => $type,
    'room_id'    => $filters['room_id'],
    'start_date' => $filters['start_date'],
    'end_date'   => $filters['end_date'],
]);
?>

<div class="page-header d-flex align-items-center justify-content-between flex-wrap gap-2">
  <h1><i class="bi bi-bar-chart-line me-2"></i>Laporan</h1>
  <div class="d-flex gap-2">
    <a href="<?= APP_URL ?>/laporan/pdf?<?= $exportQuery ?>" target="_blank" class="btn btn-sm btn-danger">
      <i class="bi bi-file-earmark-pdf me-1"></i>Cetak PDF
    </a>
    <a href="<?= APP_URL ?>/laporan/excel?<?= $exportQuery ?>" class="btn btn-sm btn-success">
      <i class="bi bi-file-earmark-excel me-1"></i>Ekspor Excel
    </a>
  </div>
</div>

<!-- Filter Laporan -->
<form method="GET" class="card mb-3">
  <div class="card-body">
    <div class="row g-2 align-items-end">
      <div class="col-md-4">
        <label class="form-label small mb-1">Jenis Laporan</label>
        <select name="jenis" class="form-select form-select-sm" onchange="this.form.submit()">
          <?php foreach ($allowedTypes as $key => $label): ?>
            <option value="<?= $key ?>" <?= $type === $key ? 'selected' : '' ?>><?= View::e($label) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="col-md-3">
        <label class="form-label small mb-1">Ruangan</label>
        <select name="room_id" class="form-select form-select-sm">
          <option value="">— Semua Ruangan —</option>
          <?php foreach ($rooms as $r): ?>
            <option value="<?= $r['id'] ?>" <?= (int)$filters['room_id'] === (int)$r['id'] ? 'selected' : '' ?>>
              <?= View::e($r['code'] . ' — ' . $r['name']) ?>
            </option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="col-sm-6 col-md-2">
        <label class="form-label small mb-1">Dari Tanggal</label>
        <input type="date" name="start_date" class="form-control form-control-sm" value="<?= View::e($filters['start_date']) ?>">
      </div>
      <div class="col-sm-6 col-md-2">
        <label class="form-label small mb-1">Sampai Tanggal</label>
        <input type="date" name="end_date" class="form-control form-control-sm" value="<?= View::e($filters['end_date']) ?>">
      </div>
      <div class="col-auto">
        <button class="btn btn-primary btn-sm"><i class="bi bi-search me-1"></i>Tampilkan</button>
      </div>
    </div>
  </div>
</form>

<!-- Pratinjau Data -->
<div class="card">
  <div class="card-header fw-semibold d-flex justify-content-between align-items-center">
    <span><?= View::e($report['title']) ?></span>
    <span class="badge bg-secondary"><?= count($report['rows']) ?> baris</span>
  </div>
  <div class="table-responsive">
    <table class="table table-hover table-sm align-middle mb-0">
      <thead class="table-light">
        <tr>
          <th style="width:45px">#</th>
          <?php foreach ($report['columns'] as $col): ?>
            <th><?= View::e($col) ?></th>
          <?php endforeach; ?>
        </tr>
      </thead>
      <tbody>
        <?php if (empty($report['rows'])): ?>
          <tr><td colspan="<?= count($report['columns']) + 1 ?>" class="text-center text-muted py-4">Tidak ada data untuk filter ini.</td></tr>
        <?php else: ?>
          <?php foreach ($report['rows'] as $i => $row): ?>
            <tr>
              <td class="text-muted small"><?= $i + 1 ?></td>
              <?php foreach ($row as $cell): ?>
                <td class="small"><?= View::e($cell) ?></td>
              <?php endforeach; ?>
            </tr>
          <?php endforeach; ?>
        <?php endif; ?>
      </tbody>
    </table>
  </div>
</div>
