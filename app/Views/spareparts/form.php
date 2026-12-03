<?php
use App\Core\Csrf;
use App\Core\View;

$isEdit       = ($action === 'edit');
$sparepartRow = $sparepartRow ?? [];
$old          = $old ?? [];
$errors       = $errors ?? [];
$formUrl      = APP_URL . '/sparepart/' . ($isEdit ? 'edit' : 'tambah');
?>

<div class="page-header d-flex align-items-center justify-content-between">
  <h1>
    <i class="bi bi-box-seam me-2"></i>
    <?= $isEdit ? 'Edit Sparepart: ' . View::e($sparepartRow['code'] ?? '') : 'Tambah Sparepart' ?>
  </h1>
  <a href="<?= APP_URL ?>/sparepart" class="btn btn-sm btn-outline-secondary">← Kembali</a>
</div>

<div class="card" style="max-width: 640px;">
  <div class="card-body">
    <form method="POST" action="<?= $formUrl ?>" novalidate>
      <?= Csrf::field() ?>
      <?php if ($isEdit): ?>
        <input type="hidden" name="id" value="<?= $sparepartRow['id'] ?? '' ?>">
      <?php endif; ?>

      <div class="row g-3">
        <div class="col-sm-4">
          <label class="form-label fw-semibold">Kode <span class="text-danger">*</span></label>
          <input type="text" name="code" class="form-control text-uppercase <?= !empty($errors['code']) ? 'is-invalid' : '' ?>"
                 value="<?= View::e($old['code'] ?? '') ?>" maxlength="50" required>
          <?php if (!empty($errors['code'])): ?>
            <div class="invalid-feedback"><?= View::e($errors['code'][0]) ?></div>
          <?php endif; ?>
        </div>

        <div class="col-sm-8">
          <label class="form-label fw-semibold">Nama Komponen <span class="text-danger">*</span></label>
          <input type="text" name="name" class="form-control <?= !empty($errors['name']) ? 'is-invalid' : '' ?>"
                 value="<?= View::e($old['name'] ?? '') ?>" maxlength="150" required>
          <?php if (!empty($errors['name'])): ?>
            <div class="invalid-feedback"><?= View::e($errors['name'][0]) ?></div>
          <?php endif; ?>
        </div>

        <div class="col-sm-6">
          <label class="form-label fw-semibold">Kategori</label>
          <input type="text" name="category" class="form-control"
                 value="<?= View::e($old['category'] ?? '') ?>" placeholder="cth. memori, kabel, periferal">
        </div>

        <div class="col-sm-6">
          <label class="form-label fw-semibold">Satuan <span class="text-danger">*</span></label>
          <input type="text" name="unit" class="form-control <?= !empty($errors['unit']) ? 'is-invalid' : '' ?>"
                 value="<?= View::e($old['unit'] ?? 'pcs') ?>" maxlength="30" required>
          <?php if (!empty($errors['unit'])): ?>
            <div class="invalid-feedback"><?= View::e($errors['unit'][0]) ?></div>
          <?php endif; ?>
        </div>

        <?php if (!$isEdit): ?>
        <div class="col-sm-4">
          <label class="form-label fw-semibold">Stok Awal</label>
          <input type="number" name="stock" class="form-control <?= !empty($errors['stock']) ? 'is-invalid' : '' ?>"
                 value="<?= View::e($old['stock'] ?? 0) ?>" min="0">
          <?php if (!empty($errors['stock'])): ?>
            <div class="invalid-feedback"><?= View::e($errors['stock'][0]) ?></div>
          <?php endif; ?>
        </div>
        <?php endif; ?>

        <div class="col-sm-4">
          <label class="form-label fw-semibold">Batas Minimum</label>
          <input type="number" name="min_stock" class="form-control <?= !empty($errors['min_stock']) ? 'is-invalid' : '' ?>"
                 value="<?= View::e($old['min_stock'] ?? 1) ?>" min="0">
          <?php if (!empty($errors['min_stock'])): ?>
            <div class="invalid-feedback"><?= View::e($errors['min_stock'][0]) ?></div>
          <?php endif; ?>
        </div>

        <div class="col-sm-4">
          <label class="form-label fw-semibold">Harga Satuan (Rp)</label>
          <input type="number" name="unit_price" step="0.01" class="form-control <?= !empty($errors['unit_price']) ? 'is-invalid' : '' ?>"
                 value="<?= View::e($old['unit_price'] ?? 0) ?>" min="0">
          <?php if (!empty($errors['unit_price'])): ?>
            <div class="invalid-feedback"><?= View::e($errors['unit_price'][0]) ?></div>
          <?php endif; ?>
        </div>

        <div class="col-12">
          <label class="form-label fw-semibold">Keterangan</label>
          <textarea name="notes" rows="2" class="form-control"><?= View::e($old['notes'] ?? '') ?></textarea>
        </div>

        <div class="col-12 d-flex gap-2">
          <button type="submit" class="btn btn-primary">
            <i class="bi bi-check-lg me-1"></i><?= $isEdit ? 'Simpan Perubahan' : 'Tambah Sparepart' ?>
          </button>
          <a href="<?= APP_URL ?>/sparepart" class="btn btn-outline-secondary">Batal</a>
        </div>
      </div>
    </form>
  </div>
</div>
