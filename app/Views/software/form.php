<?php
use App\Core\Csrf;
use App\Core\View;
use App\Models\SoftwareModel;

$isEdit      = ($action === 'edit');
$softwareRow = $softwareRow ?? [];
$old         = $old ?? [];
$errors      = $errors ?? [];
$formUrl     = APP_URL . '/software/' . ($isEdit ? 'edit' : 'tambah');
?>

<div class="page-header d-flex align-items-center justify-content-between">
  <h1><i class="bi bi-floppy2 me-2"></i><?= $isEdit ? 'Edit Software' : 'Tambah Software' ?></h1>
  <a href="<?= APP_URL ?>/software" class="btn btn-sm btn-outline-secondary">← Kembali</a>
</div>

<div class="card" style="max-width: 620px;">
  <div class="card-body">
    <form method="POST" action="<?= $formUrl ?>" novalidate>
      <?= Csrf::field() ?>
      <?php if ($isEdit): ?>
        <input type="hidden" name="id" value="<?= $softwareRow['id'] ?? '' ?>">
      <?php endif; ?>

      <div class="mb-3">
        <label class="form-label fw-semibold">Nama Software <span class="text-danger">*</span></label>
        <input type="text" name="name" class="form-control <?= !empty($errors['name']) ? 'is-invalid' : '' ?>"
               value="<?= View::e($old['name'] ?? '') ?>" maxlength="150" required>
        <?php if (!empty($errors['name'])): ?>
          <div class="invalid-feedback"><?= View::e($errors['name'][0]) ?></div>
        <?php endif; ?>
      </div>

      <div class="row g-3 mb-3">
        <div class="col-sm-6">
          <label class="form-label fw-semibold">Versi</label>
          <input type="text" name="version" class="form-control" value="<?= View::e($old['version'] ?? '') ?>" maxlength="50">
        </div>
        <div class="col-sm-6">
          <label class="form-label fw-semibold">Vendor</label>
          <input type="text" name="vendor" class="form-control" value="<?= View::e($old['vendor'] ?? '') ?>" maxlength="100">
        </div>
      </div>

      <div class="row g-3 mb-3">
        <div class="col-sm-6">
          <label class="form-label fw-semibold">Jenis Lisensi <span class="text-danger">*</span></label>
          <select name="license_type" class="form-select">
            <?php foreach (SoftwareModel::LICENSE_TYPES as $lt): ?>
              <option value="<?= $lt ?>" <?= ($old['license_type'] ?? 'freeware') === $lt ? 'selected' : '' ?>>
                <?= str_replace('_', ' ', ucfirst($lt)) ?>
              </option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="col-sm-6">
          <label class="form-label fw-semibold">Kedaluwarsa Lisensi (opsional)</label>
          <input type="date" name="license_expiry" class="form-control <?= !empty($errors['license_expiry']) ? 'is-invalid' : '' ?>"
                 value="<?= View::e($old['license_expiry'] ?? '') ?>">
          <?php if (!empty($errors['license_expiry'])): ?>
            <div class="invalid-feedback"><?= View::e($errors['license_expiry'][0]) ?></div>
          <?php endif; ?>
        </div>
      </div>

      <div class="mb-4">
        <label class="form-label fw-semibold">Catatan</label>
        <textarea name="notes" rows="2" class="form-control"><?= View::e($old['notes'] ?? '') ?></textarea>
      </div>

      <div class="d-flex gap-2">
        <button type="submit" class="btn btn-primary">
          <i class="bi bi-check-lg me-1"></i><?= $isEdit ? 'Simpan Perubahan' : 'Tambah Software' ?>
        </button>
        <a href="<?= APP_URL ?>/software" class="btn btn-outline-secondary">Batal</a>
      </div>
    </form>
  </div>
</div>
