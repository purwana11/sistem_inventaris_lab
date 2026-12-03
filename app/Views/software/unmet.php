<?php use App\Core\View; ?>

<div class="page-header d-flex align-items-center justify-content-between">
  <h1><i class="bi bi-exclamation-circle me-2"></i>PC Belum Memenuhi Kebutuhan Praktikum</h1>
  <a href="<?= APP_URL ?>/software" class="btn btn-sm btn-outline-secondary">← Kembali</a>
</div>

<form method="GET" class="card mb-3">
  <div class="card-body row g-2 align-items-end">
    <div class="col-sm-5">
      <label class="form-label small mb-1">Mata Kuliah</label>
      <select name="course_id" class="form-select form-select-sm" required>
        <?php foreach ($courses as $c): ?>
          <option value="<?= $c['id'] ?>" <?= (int)$courseId === (int)$c['id'] ? 'selected' : '' ?>>
            <?= View::e($c['code'] . ' — ' . $c['name']) ?>
          </option>
        <?php endforeach; ?>
      </select>
    </div>
    <div class="col-sm-4">
      <label class="form-label small mb-1">Ruangan (opsional)</label>
      <select name="room_id" class="form-select form-select-sm">
        <option value="">— Semua Ruangan —</option>
        <?php foreach ($rooms as $r): ?>
          <option value="<?= $r['id'] ?>" <?= (int)$roomId === (int)$r['id'] ? 'selected' : '' ?>>
            <?= View::e($r['code'] . ' — ' . $r['name']) ?>
          </option>
        <?php endforeach; ?>
      </select>
    </div>
    <div class="col-auto">
      <button class="btn btn-primary btn-sm"><i class="bi bi-search me-1"></i>Periksa</button>
    </div>
  </div>
</form>

<div class="card">
  <div class="table-responsive">
    <table class="table table-hover table-sm align-middle mb-0">
      <thead class="table-light">
        <tr>
          <th>Kode PC</th>
          <th>Nama Perangkat</th>
          <th>Ruangan / Meja</th>
          <th>Software Wajib</th>
          <th>Status Saat Ini</th>
          <th class="text-end">Aksi</th>
        </tr>
      </thead>
      <tbody>
        <?php if (empty($unmet)): ?>
          <tr>
            <td colspan="6" class="text-center text-success py-4">
              <i class="bi bi-check-circle-fill me-1"></i>
              Semua PC pada filter ini telah memenuhi kebutuhan software mata kuliah yang dipilih.
            </td>
          </tr>
        <?php else: ?>
          <?php foreach ($unmet as $row): ?>
            <tr>
              <td><code><?= View::e($row['asset_code']) ?></code></td>
              <td><?= View::e($row['asset_name']) ?></td>
              <td class="small"><?= View::e(($row['room_code'] ?? '-') . ($row['desk_number'] ? ' · Meja ' . $row['desk_number'] : '')) ?></td>
              <td>
                <strong><?= View::e($row['software_name']) ?></strong>
                <?= $row['required_version'] ? '<small class="text-muted">v' . View::e($row['required_version']) . '</small>' : '' ?>
              </td>
              <td>
                <span class="badge bg-<?= $row['current_status'] === 'perlu_update' ? 'warning' : 'danger' ?>">
                  <?= View::e(str_replace('_', ' ', ucfirst($row['current_status']))) ?>
                </span>
              </td>
              <td class="text-end">
                <a href="<?= APP_URL ?>/software/checklist?asset_id=<?= $row['asset_id'] ?>" class="btn btn-sm btn-outline-primary">
                  Perbarui Checklist
                </a>
              </td>
            </tr>
          <?php endforeach; ?>
        <?php endif; ?>
      </tbody>
    </table>
  </div>
</div>
