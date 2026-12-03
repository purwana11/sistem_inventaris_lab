<?php
use App\Core\Csrf;
use App\Core\View;
use App\Models\DamageReportModel;

$old    = $old ?? [];
$errors = $errors ?? [];
?>

<div class="card">
  <div class="card-header fw-bold">
    <i class="bi bi-exclamation-triangle text-danger me-2"></i>Form Pelaporan Kerusakan Perangkat (QR Publik)
  </div>
  <div class="card-body">

    <?php if (!empty($errors['rate'])): ?>
      <div class="alert alert-danger"><?= View::e($errors['rate'][0]) ?></div>
    <?php endif; ?>

    <form method="POST" action="<?= APP_URL ?>/lapor" enctype="multipart/form-data" novalidate>
      <?= Csrf::field() ?>

      <!-- Honeypot anti-bot (tersembunyi untuk pengguna normal) -->
      <div style="position:absolute;left:-9999px;" aria-hidden="true">
        <label>Jangan isi kolom ini</label>
        <input type="text" name="website" tabindex="-1" autocomplete="off">
      </div>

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
          <label class="form-label fw-semibold">Nama Pelapor <span class="text-danger">*</span></label>
          <input type="text" name="reporter_name" class="form-control <?= !empty($errors['reporter_name']) ? 'is-invalid' : '' ?>"
                 value="<?= View::e($old['reporter_name'] ?? '') ?>" maxlength="100" required>
          <?php if (!empty($errors['reporter_name'])): ?>
            <div class="invalid-feedback"><?= View::e($errors['reporter_name'][0]) ?></div>
          <?php endif; ?>
        </div>
        <div class="col-sm-6">
          <label class="form-label fw-semibold">Email (opsional)</label>
          <input type="email" name="reporter_email" class="form-control <?= !empty($errors['reporter_email']) ? 'is-invalid' : '' ?>"
                 value="<?= View::e($old['reporter_email'] ?? '') ?>" maxlength="100">
          <?php if (!empty($errors['reporter_email'])): ?>
            <div class="invalid-feedback"><?= View::e($errors['reporter_email'][0]) ?></div>
          <?php endif; ?>
        </div>
      </div>

      <div class="row g-3 mb-3">
        <div class="col-sm-6">
          <label class="form-label fw-semibold">Kategori <span class="text-danger">*</span></label>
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
                  placeholder="Jelaskan kerusakan yang ditemukan…" required><?= View::e($old['description'] ?? '') ?></textarea>
        <?php if (!empty($errors['description'])): ?>
          <div class="invalid-feedback"><?= View::e($errors['description'][0]) ?></div>
        <?php endif; ?>
      </div>

      <div class="mb-3">
        <label class="form-label fw-semibold">Foto (opsional, maks. 2 MB)</label>
        <input type="file" name="photo" accept="image/jpeg,image/png,image/webp,image/gif"
               class="form-control <?= !empty($errors['photo']) ? 'is-invalid' : '' ?>">
        <?php if (!empty($errors['photo'])): ?>
          <div class="invalid-feedback"><?= View::e($errors['photo'][0]) ?></div>
        <?php endif; ?>
      </div>

      <div class="mb-4" style="max-width: 260px;">
        <label class="form-label fw-semibold">
          Verifikasi: <span class="badge bg-secondary"><?= View::e($captchaLabel) ?></span> <span class="text-danger">*</span>
        </label>
        <input type="number" name="captcha" class="form-control <?= !empty($errors['captcha']) ? 'is-invalid' : '' ?>"
               placeholder="Masukkan hasil hitungan" required>
        <?php if (!empty($errors['captcha'])): ?>
          <div class="invalid-feedback"><?= View::e($errors['captcha'][0]) ?></div>
        <?php endif; ?>
      </div>

      <button type="submit" class="btn btn-danger">
        <i class="bi bi-send me-1"></i>Kirim Laporan Kerusakan
      </button>
    </form>
  </div>
</div>
