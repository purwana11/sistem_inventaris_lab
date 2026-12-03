<?php
use App\Core\Csrf;
use App\Core\View;

$old    = $old ?? [];
$errors = $errors ?? [];
?>

<div class="page-header d-flex align-items-center justify-content-between">
  <h1><i class="bi bi-calendar-plus me-2"></i><?= $isManager ? 'Tambah Jadwal / Booking Lab' : 'Ajukan Booking Lab' ?></h1>
  <a href="<?= APP_URL ?>/jadwal" class="btn btn-sm btn-outline-secondary">← Kembali</a>
</div>

<?php if (!empty($errors['conflict'])): ?>
  <div class="alert alert-danger">
    <i class="bi bi-exclamation-triangle-fill me-2"></i><?= View::e($errors['conflict'][0]) ?>
  </div>
<?php endif; ?>

<div class="card" style="max-width: 680px;">
  <div class="card-body">
    <form method="POST" action="<?= APP_URL ?>/jadwal/tambah" novalidate>
      <?= Csrf::field() ?>

      <div class="row g-3 mb-3">
        <div class="col-sm-6">
          <label class="form-label fw-semibold">Ruangan <span class="text-danger">*</span></label>
          <select name="room_id" class="form-select <?= !empty($errors['room_id']) ? 'is-invalid' : '' ?>" required>
            <option value="">— Pilih Ruangan —</option>
            <?php foreach ($rooms as $r): ?>
              <option value="<?= $r['id'] ?>" <?= (int)($old['room_id'] ?? 0) === (int)$r['id'] ? 'selected' : '' ?>>
                <?= View::e($r['code'] . ' — ' . $r['name']) ?>
              </option>
            <?php endforeach; ?>
          </select>
          <?php if (!empty($errors['room_id'])): ?>
            <div class="invalid-feedback"><?= View::e($errors['room_id'][0]) ?></div>
          <?php endif; ?>
        </div>

        <div class="col-sm-6">
          <label class="form-label fw-semibold">Mata Kuliah (opsional)</label>
          <select name="course_id" class="form-select">
            <option value="">— Di luar Mata Kuliah —</option>
            <?php foreach ($courses as $c): ?>
              <option value="<?= $c['id'] ?>" <?= (int)($old['course_id'] ?? 0) === (int)$c['id'] ? 'selected' : '' ?>>
                <?= View::e($c['code'] . ' — ' . $c['name']) ?>
              </option>
            <?php endforeach; ?>
          </select>
        </div>
      </div>

      <div class="mb-3">
        <label class="form-label fw-semibold">Judul Kegiatan / Praktikum <span class="text-danger">*</span></label>
        <input type="text" name="title" class="form-control <?= !empty($errors['title']) ? 'is-invalid' : '' ?>"
               value="<?= View::e($old['title'] ?? '') ?>" maxlength="200" required>
        <?php if (!empty($errors['title'])): ?>
          <div class="invalid-feedback"><?= View::e($errors['title'][0]) ?></div>
        <?php endif; ?>
      </div>

      <div class="row g-3 mb-3">
        <div class="col-sm-6">
          <label class="form-label fw-semibold">Dosen / Penanggung Jawab</label>
          <input type="text" name="lecturer" class="form-control" value="<?= View::e($old['lecturer'] ?? '') ?>" maxlength="100">
        </div>
        <?php if ($isManager): ?>
        <div class="col-sm-6">
          <label class="form-label fw-semibold">Jenis Jadwal</label>
          <select name="type" class="form-select">
            <option value="praktikum" <?= ($old['type'] ?? 'praktikum') === 'praktikum' ? 'selected' : '' ?>>Jadwal Praktikum</option>
            <option value="booking" <?= ($old['type'] ?? '') === 'booking' ? 'selected' : '' ?>>Booking Tambahan</option>
          </select>
        </div>
        <?php endif; ?>
      </div>

      <div class="row g-3 mb-3">
        <div class="col-sm-4">
          <label class="form-label fw-semibold">Tanggal <span class="text-danger">*</span></label>
          <input type="date" name="schedule_date" class="form-control <?= !empty($errors['schedule_date']) ? 'is-invalid' : '' ?>"
                 value="<?= View::e($old['schedule_date'] ?? date('Y-m-d')) ?>" required>
          <?php if (!empty($errors['schedule_date'])): ?>
            <div class="invalid-feedback"><?= View::e($errors['schedule_date'][0]) ?></div>
          <?php endif; ?>
        </div>
        <div class="col-sm-4">
          <label class="form-label fw-semibold">Jam Mulai <span class="text-danger">*</span></label>
          <input type="time" name="start_time" class="form-control <?= !empty($errors['start_time']) ? 'is-invalid' : '' ?>"
                 value="<?= View::e($old['start_time'] ?? '08:00') ?>" required>
        </div>
        <div class="col-sm-4">
          <label class="form-label fw-semibold">Jam Selesai <span class="text-danger">*</span></label>
          <input type="time" name="end_time" class="form-control <?= !empty($errors['end_time']) ? 'is-invalid' : '' ?>"
                 value="<?= View::e($old['end_time'] ?? '10:00') ?>" required>
          <?php if (!empty($errors['end_time'])): ?>
            <div class="invalid-feedback"><?= View::e($errors['end_time'][0]) ?></div>
          <?php endif; ?>
        </div>
      </div>

      <?php if ($isManager): ?>
      <div class="card bg-light mb-3">
        <div class="card-body py-2">
          <div class="form-check">
            <input class="form-check-input" type="checkbox" name="repeat_weekly" value="1" id="repeatWeekly"
                   <?= !empty($old['repeat_weekly']) ? 'checked' : '' ?>>
            <label class="form-check-label fw-semibold small" for="repeatWeekly">
              Ulangi setiap minggu (jadwal praktikum satu semester)
            </label>
          </div>
          <div class="mt-2" id="repeatUntilWrap">
            <label class="form-label small mb-1">Sampai Tanggal Akhir Semester</label>
            <input type="date" name="repeat_until" class="form-control form-control-sm <?= !empty($errors['repeat_until']) ? 'is-invalid' : '' ?>"
                   value="<?= View::e($old['repeat_until'] ?? '') ?>" style="max-width:220px">
            <?php if (!empty($errors['repeat_until'])): ?>
              <div class="invalid-feedback"><?= View::e($errors['repeat_until'][0]) ?></div>
            <?php endif; ?>
          </div>
        </div>
      </div>
      <?php endif; ?>

      <div class="mb-4">
        <label class="form-label fw-semibold">Catatan</label>
        <textarea name="notes" rows="2" class="form-control"><?= View::e($old['notes'] ?? '') ?></textarea>
      </div>

      <div class="d-flex gap-2">
        <button type="submit" class="btn btn-primary">
          <i class="bi bi-check-lg me-1"></i><?= $isManager ? 'Simpan Jadwal' : 'Ajukan Booking' ?>
        </button>
        <a href="<?= APP_URL ?>/jadwal" class="btn btn-outline-secondary">Batal</a>
      </div>
    </form>
  </div>
</div>
