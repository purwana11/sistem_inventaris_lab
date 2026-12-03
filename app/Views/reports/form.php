<?php
use App\Core\Csrf;
use App\Core\View;
use App\Models\DamageReportModel;

$old    = $old ?? [];
$errors = $errors ?? [];
?>

<div class="page-header d-flex align-items-center justify-content-between">
  <h1><i class="bi bi-plus-circle me-2"></i>Buat Laporan Kerusakan</h1>
  <a href="<?= APP_URL ?>/laporan-kerusakan" class="btn btn-sm btn-outline-secondary">← Kembali</a>
</div>

<div class="card" style="max-width: 680px;">
  <div class="card-body">
    <form method="POST" action="<?= APP_URL ?>/laporan-kerusakan/tambah" enctype="multipart/form-data" novalidate>
      <?= Csrf::field() ?>

      <div class="mb-3">
        <label class="form-label fw-semibold">Perangkat <span class="text-danger">*</span></label>
        <select name="asset_id" class="form-select <?= !empty($errors['asset_id']) ? 'is-invalid' : '' ?>" required>
          <option value="">— Pilih Perangkat —</option>
          <?php foreach ($assets as $a): ?>
            <option value="<?= $a['id'] ?>" <?= (int)($old['asset_id'] ?? 0) === (int)$a['id'] ? 'selected' : '' ?>>
              <?= View::e($a['code'] . ' — ' . $a['name'] . ($a['room_code'] ? ' (' . $a['room_code'] . ')' : '')) ?>
            </option>
          <?php endforeach; ?>
        </select>
        <?php if (!empty($errors['asset_id'])): ?>
          <div class="invalid-feedback"><?= View::e($errors['asset_id'][0]) ?></div>
        <?php endif; ?>
      </div>

      <div class="row g-3 mb-3">
        <div class="col-sm-6">
          <label class="form-label fw-semibold">Kategori Kerusakan <span class="text-danger">*</span></label>
          <select name="category" class="form-select <?= !empty($errors['category']) ? 'is-invalid' : '' ?>" required>
            <option value="">— Pilih —</option>
            <?php foreach (DamageReportModel::CATEGORIES as $c): ?>
              <option value="<?= $c ?>" <?= ($old['category'] ?? '') === $c ? 'selected' : '' ?>><?= ucfirst($c) ?></option>
            <?php endforeach; ?>
          </select>
          <?php if (!empty($errors['category'])): ?>
            <div class="invalid-feedback"><?= View::e($errors['category'][0]) ?></div>
          <?php endif; ?>
        </div>

        <div class="col-sm-6">
          <label class="form-label fw-semibold">Prioritas <span class="text-danger">*</span></label>
          <select name="priority" class="form-select <?= !empty($errors['priority']) ? 'is-invalid' : '' ?>" required>
            <?php foreach (DamageReportModel::PRIORITIES as $p): ?>
              <option value="<?= $p ?>" <?= ($old['priority'] ?? 'sedang') === $p ? 'selected' : '' ?>><?= ucfirst($p) ?></option>
            <?php endforeach; ?>
          </select>
          <?php if (!empty($errors['priority'])): ?>
            <div class="invalid-feedback"><?= View::e($errors['priority'][0]) ?></div>
          <?php endif; ?>
        </div>
      </div>

      <div class="mb-3">
        <label class="form-label fw-semibold">Deskripsi Kerusakan <span class="text-danger">*</span></label>
        <textarea name="description" rows="4"
                  class="form-control <?= !empty($errors['description']) ? 'is-invalid' : '' ?>"
                  placeholder="Jelaskan gejala atau kerusakan yang dialami perangkat…" required><?= View::e($old['description'] ?? '') ?></textarea>
        <?php if (!empty($errors['description'])): ?>
          <div class="invalid-feedback"><?= View::e($errors['description'][0]) ?></div>
        <?php endif; ?>
      </div>

      <div class="mb-4">
        <label class="form-label fw-semibold">Foto (opsional, maks. 2 MB)</label>
        <input type="file" name="photo" accept="image/jpeg,image/png,image/webp,image/gif"
               class="form-control <?= !empty($errors['photo']) ? 'is-invalid' : '' ?>">
        <?php if (!empty($errors['photo'])): ?>
          <div class="invalid-feedback"><?= View::e($errors['photo'][0]) ?></div>
        <?php endif; ?>
      </div>

      <div class="d-flex gap-2">
        <button type="submit" class="btn btn-primary">
          <i class="bi bi-send me-1"></i>Kirim Laporan
        </button>
        <a href="<?= APP_URL ?>/laporan-kerusakan" class="btn btn-outline-secondary">Batal</a>
      </div>
    </form>
  </div>
</div>
