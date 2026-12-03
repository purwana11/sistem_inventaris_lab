<?php
use App\Core\Csrf;
use App\Core\View;

$old    = $old ?? [];
$errors = $errors ?? [];
?>

<div class="page-header d-flex align-items-center justify-content-between">
  <h1><i class="bi bi-trash me-2"></i>Ajukan Penghapusan Aset</h1>
  <a href="<?= APP_URL ?>/mutasi" class="btn btn-sm btn-outline-secondary">← Kembali</a>
</div>

<div class="card" style="max-width: 640px;">
  <div class="card-body">
    <form method="POST" action="<?= APP_URL ?>/mutasi/penghapusan/tambah" novalidate>
      <?= Csrf::field() ?>

      <div class="mb-3">
        <label class="form-label fw-semibold">Perangkat yang Diajukan Dihapus <span class="text-danger">*</span></label>
        <select name="asset_id" class="form-select <?= !empty($errors['asset_id']) ? 'is-invalid' : '' ?>" required>
          <option value="">— Pilih Perangkat —</option>
          <?php foreach ($assets as $a): ?>
            <option value="<?= $a['id'] ?>" <?= (int)($old['asset_id'] ?? 0) === (int)$a['id'] ? 'selected' : '' ?>>
              <?= View::e($a['code'] . ' — ' . $a['name'] . ' (Kondisi: ' . $a['condition'] . ')') ?>
            </option>
          <?php endforeach; ?>
        </select>
        <?php if (!empty($errors['asset_id'])): ?>
          <div class="invalid-feedback"><?= View::e($errors['asset_id'][0]) ?></div>
        <?php endif; ?>
      </div>

      <div class="mb-3">
        <label class="form-label fw-semibold">Alasan Penghapusan <span class="text-danger">*</span></label>
        <textarea name="reason" rows="3" class="form-control <?= !empty($errors['reason']) ? 'is-invalid' : '' ?>"
                  placeholder="cth. Rusak permanen / biaya perbaikan melebihi nilai perangkat…" required><?= View::e($old['reason'] ?? '') ?></textarea>
        <?php if (!empty($errors['reason'])): ?>
          <div class="invalid-feedback"><?= View::e($errors['reason'][0]) ?></div>
        <?php endif; ?>
      </div>

      <div class="mb-4">
        <label class="form-label fw-semibold">Deskripsi Kondisi Terakhir (opsional)</label>
        <textarea name="condition_desc" rows="2" class="form-control"><?= View::e($old['condition_desc'] ?? '') ?></textarea>
      </div>

      <div class="d-flex gap-2">
        <button type="submit" class="btn btn-danger"><i class="bi bi-send me-1"></i>Ajukan Penghapusan</button>
        <a href="<?= APP_URL ?>/mutasi" class="btn btn-outline-secondary">Batal</a>
      </div>
    </form>
  </div>
</div>
