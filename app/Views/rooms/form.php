<?php
use App\Core\Csrf;
use App\Core\View;

$isEdit  = ($action === 'edit');
$roomRow = $roomRow ?? [];
$old     = $old     ?? [];
$errors  = $errors  ?? [];
$formUrl = APP_URL . '/ruangan/' . ($isEdit ? 'edit' : 'tambah');
?>

<div class="page-header">
  <h1><i class="bi bi-building<?= $isEdit ? '-gear' : '-add' ?> me-2"></i>
    <?= $isEdit ? 'Edit Ruangan' : 'Tambah Ruangan' ?>
  </h1>
</div>

<div class="card" style="max-width:580px">
  <div class="card-body">
    <form method="POST" action="<?= $formUrl ?>" novalidate>
      <?= Csrf::field() ?>
      <?php if ($isEdit): ?>
        <input type="hidden" name="id" value="<?= $roomRow['id'] ?? '' ?>">
      <?php endif; ?>

      <div class="mb-3">
        <label class="form-label fw-semibold">Kode Ruangan <span class="text-danger">*</span></label>
        <input type="text" name="code" class="form-control text-uppercase <?= !empty($errors['code']) ? 'is-invalid' : '' ?>"
               value="<?= View::e($old['code'] ?? '') ?>" maxlength="20"
               placeholder="cth. LAB-01" required>
        <?php if (!empty($errors['code'])): ?>
          <div class="invalid-feedback"><?= View::e($errors['code'][0]) ?></div>
        <?php endif; ?>
      </div>

      <div class="mb-3">
        <label class="form-label fw-semibold">Nama Ruangan <span class="text-danger">*</span></label>
        <input type="text" name="name" class="form-control <?= !empty($errors['name']) ? 'is-invalid' : '' ?>"
               value="<?= View::e($old['name'] ?? '') ?>" maxlength="100" required>
        <?php if (!empty($errors['name'])): ?>
          <div class="invalid-feedback"><?= View::e($errors['name'][0]) ?></div>
        <?php endif; ?>
      </div>

      <div class="mb-3">
        <label class="form-label fw-semibold">Kapasitas (kursi/komputer)</label>
        <input type="number" name="capacity" class="form-control <?= !empty($errors['capacity']) ? 'is-invalid' : '' ?>"
               value="<?= View::e($old['capacity'] ?? 0) ?>" min="0" max="999">
        <?php if (!empty($errors['capacity'])): ?>
          <div class="invalid-feedback"><?= View::e($errors['capacity'][0]) ?></div>
        <?php endif; ?>
      </div>

      <div class="mb-3">
        <label class="form-label fw-semibold">Lokasi</label>
        <input type="text" name="location" class="form-control"
               value="<?= View::e($old['location'] ?? '') ?>" maxlength="200"
               placeholder="cth. Gedung A Lantai 2">
      </div>

      <div class="mb-3">
        <label class="form-label fw-semibold">Keterangan</label>
        <textarea name="description" class="form-control" rows="3"><?= View::e($old['description'] ?? '') ?></textarea>
      </div>

      <div class="mb-4">
        <div class="form-check form-switch">
          <input class="form-check-input" type="checkbox" name="is_active" value="1" id="isActive"
                 <?= ($old['is_active'] ?? 1) ? 'checked' : '' ?>>
          <label class="form-check-label" for="isActive">Ruangan Aktif</label>
        </div>
      </div>

      <div class="d-flex gap-2">
        <button type="submit" class="btn btn-primary">
          <i class="bi bi-check-lg me-1"></i><?= $isEdit ? 'Simpan Perubahan' : 'Tambah Ruangan' ?>
        </button>
        <a href="<?= APP_URL ?>/ruangan" class="btn btn-outline-secondary">Batal</a>
      </div>
    </form>
  </div>
</div>
