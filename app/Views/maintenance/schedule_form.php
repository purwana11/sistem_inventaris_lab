<?php
use App\Core\Csrf;
use App\Core\View;
use App\Models\MaintenanceModel;

$isEdit      = ($action === 'edit');
$scheduleRow = $scheduleRow ?? [];
$old         = $old ?? [];
$errors      = $errors ?? [];
$formUrl     = APP_URL . '/pemeliharaan/jadwal/' . ($isEdit ? 'edit' : 'tambah');
?>

<div class="page-header d-flex align-items-center justify-content-between">
  <h1><i class="bi bi-calendar-check me-2"></i><?= $isEdit ? 'Edit Jadwal Pemeliharaan' : 'Tambah Jadwal Pemeliharaan' ?></h1>
  <a href="<?= APP_URL ?>/pemeliharaan" class="btn btn-sm btn-outline-secondary">← Kembali</a>
</div>

<div class="card" style="max-width: 620px;">
  <div class="card-body">
    <form method="POST" action="<?= $formUrl ?>" novalidate>
      <?= Csrf::field() ?>
      <?php if ($isEdit): ?>
        <input type="hidden" name="id" value="<?= $scheduleRow['id'] ?? '' ?>">
      <?php endif; ?>

      <div class="mb-3">
        <label class="form-label fw-semibold">Judul Jadwal <span class="text-danger">*</span></label>
        <input type="text" name="title" class="form-control <?= !empty($errors['title']) ? 'is-invalid' : '' ?>"
               value="<?= View::e($old['title'] ?? '') ?>" maxlength="200" required>
        <?php if (!empty($errors['title'])): ?>
          <div class="invalid-feedback"><?= View::e($errors['title'][0]) ?></div>
        <?php endif; ?>
      </div>

      <div class="row g-3 mb-3">
        <div class="col-sm-6">
          <label class="form-label fw-semibold">Ruangan</label>
          <select name="room_id" class="form-select">
            <option value="">— Semua Ruangan —</option>
            <?php foreach ($rooms as $r): ?>
              <option value="<?= $r['id'] ?>" <?= (int)($old['room_id'] ?? 0) === (int)$r['id'] ? 'selected' : '' ?>>
                <?= View::e($r['code'] . ' — ' . $r['name']) ?>
              </option>
            <?php endforeach; ?>
          </select>
        </div>

        <div class="col-sm-6">
          <label class="form-label fw-semibold">Tanggal <span class="text-danger">*</span></label>
          <input type="date" name="scheduled_at" class="form-control <?= !empty($errors['scheduled_at']) ? 'is-invalid' : '' ?>"
                 value="<?= View::e($old['scheduled_at'] ?? '') ?>" required>
          <?php if (!empty($errors['scheduled_at'])): ?>
            <div class="invalid-feedback"><?= View::e($errors['scheduled_at'][0]) ?></div>
          <?php endif; ?>
        </div>
      </div>

      <div class="row g-3 mb-3">
        <div class="col-sm-6">
          <label class="form-label fw-semibold">Petugas</label>
          <select name="officer_id" class="form-select">
            <option value="">— Pilih Petugas —</option>
            <?php foreach ($officers as $o): ?>
              <option value="<?= $o['id'] ?>" <?= (int)($old['officer_id'] ?? 0) === (int)$o['id'] ? 'selected' : '' ?>>
                <?= View::e($o['name']) ?>
              </option>
            <?php endforeach; ?>
          </select>
        </div>

        <div class="col-sm-6">
          <label class="form-label fw-semibold">Status</label>
          <select name="status" class="form-select">
            <?php foreach (MaintenanceModel::SCHEDULE_STATUSES as $st): ?>
              <option value="<?= $st ?>" <?= ($old['status'] ?? 'terjadwal') === $st ? 'selected' : '' ?>><?= ucfirst($st) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
      </div>

      <div class="mb-4">
        <label class="form-label fw-semibold">Catatan</label>
        <textarea name="notes" rows="3" class="form-control"><?= View::e($old['notes'] ?? '') ?></textarea>
      </div>

      <div class="d-flex gap-2">
        <button type="submit" class="btn btn-primary">
          <i class="bi bi-check-lg me-1"></i><?= $isEdit ? 'Simpan Perubahan' : 'Tambah Jadwal' ?>
        </button>
        <a href="<?= APP_URL ?>/pemeliharaan" class="btn btn-outline-secondary">Batal</a>
      </div>
    </form>
  </div>
</div>
