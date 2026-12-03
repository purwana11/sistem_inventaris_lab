<?php
use App\Core\View;

$colorMap = [
    'baik'       => 'border-success bg-success-subtle text-success-emphasis',
    'rusak'      => 'border-danger bg-danger-subtle text-danger-emphasis',
    'diperbaiki' => 'border-warning bg-warning-subtle text-warning-emphasis',
    'dihapus'    => 'border-secondary bg-light text-muted',
];
?>

<div class="page-header d-flex align-items-center justify-content-between flex-wrap gap-2">
  <h1><i class="bi bi-grid-3x3-gap me-2"></i>Denah Laboratorium</h1>
  <a href="<?= APP_URL ?>/inventaris" class="btn btn-sm btn-outline-secondary">← Daftar Inventaris</a>
</div>

<form method="GET" class="card mb-3">
  <div class="card-body d-flex flex-wrap gap-3 align-items-center">
    <div class="d-flex align-items-center gap-2">
      <label class="form-label mb-0 fw-semibold small">Pilih Ruangan:</label>
      <select name="room_id" class="form-select form-select-sm" style="width:260px" onchange="this.form.submit()">
        <?php foreach ($rooms as $r): ?>
          <option value="<?= $r['id'] ?>" <?= (int)$roomId === (int)$r['id'] ? 'selected' : '' ?>>
            <?= View::e($r['code'] . ' — ' . $r['name']) ?>
          </option>
        <?php endforeach; ?>
      </select>
    </div>

    <div class="ms-auto d-flex flex-wrap gap-2 small">
      <span class="badge bg-success">Baik</span>
      <span class="badge bg-warning text-dark">Diperbaiki</span>
      <span class="badge bg-danger">Rusak</span>
      <span class="badge bg-secondary">Dihapus</span>
    </div>
  </div>
</form>

<div class="card mb-4">
  <div class="card-header fw-semibold">
    <?= $selectedRoom ? View::e($selectedRoom['code'] . ' — ' . $selectedRoom['name']) : 'Denah' ?>
    <small class="text-muted ms-2">(Klik kotak perangkat untuk membuka detail)</small>
  </div>
  <div class="card-body">
    <?php if (empty($gridAssets) && empty($unplaced)): ?>
      <p class="text-center text-muted py-4 mb-0">Belum ada perangkat aktif di ruangan ini.</p>
    <?php else: ?>
      <div class="table-responsive">
        <div class="d-inline-grid gap-2" style="display:grid; grid-template-columns: repeat(<?= (int)$maxX ?>, minmax(130px, 1fr));">
          <?php for ($y = 1; $y <= $maxY; $y++): ?>
            <?php for ($x = 1; $x <= $maxX; $x++): ?>
              <div class="border rounded p-2 text-center" style="min-height:86px; background:#f8fafc;">
                <div class="text-muted" style="font-size:.65rem;">(<?= $x ?>,<?= $y ?>)</div>
                <?php if (!empty($gridAssets[$y][$x])): ?>
                  <?php foreach ($gridAssets[$y][$x] as $a): ?>
                    <a href="<?= APP_URL ?>/inventaris/detail?id=<?= $a['id'] ?>"
                       class="d-block text-decoration-none border rounded p-1 mt-1 <?= $colorMap[$a['condition']] ?? 'border-secondary' ?>">
                      <div class="fw-bold font-monospace small"><?= View::e($a['code']) ?></div>
                      <div style="font-size:.72rem;" class="text-truncate"><?= View::e($a['desk_number'] ?: $a['name']) ?></div>
                    </a>
                  <?php endforeach; ?>
                <?php endif; ?>
              </div>
            <?php endfor; ?>
          <?php endfor; ?>
        </div>
      </div>
    <?php endif; ?>
  </div>
</div>

<?php if (!empty($unplaced)): ?>
<div class="card">
  <div class="card-header fw-semibold">Perangkat di Ruangan Ini Tanpa Koordinat Denah (layout_x / layout_y)</div>
  <div class="card-body d-flex flex-wrap gap-2">
    <?php foreach ($unplaced as $a): ?>
      <a href="<?= APP_URL ?>/inventaris/detail?id=<?= $a['id'] ?>"
         class="btn btn-sm border <?= $colorMap[$a['condition']] ?? '' ?>">
        <code><?= View::e($a['code']) ?></code> — <?= View::e($a['name']) ?>
      </a>
    <?php endforeach; ?>
  </div>
</div>
<?php endif; ?>
