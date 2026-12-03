<?php
use App\Core\Csrf;
use App\Core\View;

$old    = $old ?? [];
$errors = $errors ?? [];
?>

<div class="page-header d-flex align-items-center justify-content-between">
  <h1><i class="bi bi-arrow-left-right me-2"></i>Ajukan Mutasi Aset</h1>
  <a href="<?= APP_URL ?>/mutasi" class="btn btn-sm btn-outline-secondary">← Kembali</a>
</div>

<div class="card" style="max-width: 640px;">
  <div class="card-body">
    <form method="POST" action="<?= APP_URL ?>/mutasi/tambah" novalidate>
      <?= Csrf::field() ?>

      <div class="mb-3">
        <label class="form-label fw-semibold">Perangkat yang Dipindahkan <span class="text-danger">*</span></label>
        <select name="asset_id" class="form-select <?= !empty($errors['asset_id']) ? 'is-invalid' : '' ?>" required>
          <option value="">— Pilih Perangkat —</option>
          <?php foreach ($assets as $a): ?>
            <option value="<?= $a['id'] ?>" <?= (int)($old['asset_id'] ?? 0) === (int)$a['id'] ? 'selected' : '' ?>>
              <?= View::e($a['code'] . ' — ' . $a['name'] . ' (Saat ini: ' . ($a['room_code'] ?? 'Tanpa Ruangan') . ($a['desk_number'] ? ' Meja ' . $a['desk_number'] : '') . ')') ?>
            </option>
          <?php endforeach; ?>
        </select>
        <?php if (!empty($errors['asset_id'])): ?>
          <div class="invalid-feedback"><?= View::e($errors['asset_id'][0]) ?></div>
        <?php endif; ?>
      </div>

      <div class="row g-3 mb-3">
        <div class="col-sm-7">
          <label class="form-label fw-semibold">Ruangan Tujuan <span class="text-danger">*</span></label>
          <select name="to_room_id" class="form-select <?= !empty($errors['to_room_id']) ? 'is-invalid' : '' ?>" required>
            <option value="">— Pilih Ruangan Tujuan —</option>
            <?php foreach ($rooms as $r): ?>
              <option value="<?= $r['id'] ?>" <?= (int)($old['to_room_id'] ?? 0) === (int)$r['id'] ? 'selected' : '' ?>>
                <?= View::e($r['code'] . ' — ' . $r['name']) ?>
              </option>
            <?php endforeach; ?>
          </select>
          <?php if (!empty($errors['to_room_id'])): ?>
            <div class="invalid-feedback"><?= View::e($errors['to_room_id'][0]) ?></div>
          <?php endif; ?>
        </div>

        <div class="col-sm-5">
          <label class="form-label fw-semibold">No. Meja Tujuan (opsional)</label>
          <input type="text" name="to_desk" class="form-control" value="<?= View::e($old['to_desk'] ?? '') ?>" maxlength="20" placeholder="cth. K05">
        </div>
      </div>

      <div class="mb-3" style="max-width: 240px;">
        <label class="form-label fw-semibold">Tanggal Mutasi <span class="text-danger">*</span></label>
        <input type="date" name="mutation_date" class="form-control <?= !empty($errors['mutation_date']) ? 'is-invalid' : '' ?>"
               value="<?= View::e($old['mutation_date'] ?? date('Y-m-d')) ?>" required>
      </div>

      <div class="mb-4">
        <label class="form-label fw-semibold">Alasan Perpindahan <span class="text-danger">*</span></label>
        <textarea name="reason" rows="3" class="form-control <?= !empty($errors['reason']) ? 'is-invalid' : '' ?>" required><?= View::e($old['reason'] ?? '') ?></textarea>
        <?php if (!empty($errors['reason'])): ?>
          <div class="invalid-feedback"><?= View::e($errors['reason'][0]) ?></div>
        <?php endif; ?>
      </div>

      <div class="d-flex gap-2">
        <button type="submit" class="btn btn-primary"><i class="bi bi-send me-1"></i>Ajukan Mutasi</button>
        <a href="<?= APP_URL ?>/mutasi" class="btn btn-outline-secondary">Batal</a>
      </div>
    </form>
  </div>
</div>
