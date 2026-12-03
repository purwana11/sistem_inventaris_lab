<?php
use App\Core\Csrf;
use App\Core\View;

$isEdit  = ($action === 'edit');
$userRow = $userRow ?? [];
$old     = $old ?? [];
$errors  = $errors ?? [];
$formUrl = APP_URL . '/pengguna/' . ($isEdit ? 'edit' : 'tambah');
?>

<div class="page-header">
  <h1>
    <i class="bi bi-person-<?= $isEdit ? 'gear' : 'plus' ?> me-2"></i>
    <?= $isEdit ? 'Edit Pengguna' : 'Tambah Pengguna' ?>
  </h1>
</div>

<div class="card" style="max-width:640px">
  <div class="card-body">
    <form method="POST" action="<?= $formUrl ?>" novalidate>
      <?= Csrf::field() ?>
      <?php if ($isEdit): ?>
        <input type="hidden" name="id" value="<?= $userRow['id'] ?? '' ?>">
      <?php endif; ?>

      <!-- Username (hanya saat tambah) -->
      <?php if (!$isEdit): ?>
      <div class="mb-3">
        <label class="form-label fw-semibold">Username <span class="text-danger">*</span></label>
        <input type="text" name="username" class="form-control <?= $errors['username'] ?? '' ? 'is-invalid' : '' ?>"
               value="<?= View::e($old['username'] ?? '') ?>" maxlength="50" required>
        <?php if (!empty($errors['username'])): ?>
          <div class="invalid-feedback"><?= View::e($errors['username'][0]) ?></div>
        <?php endif; ?>
      </div>
      <?php else: ?>
        <div class="mb-3">
          <label class="form-label fw-semibold text-muted">Username</label>
          <input type="text" class="form-control" value="<?= View::e($userRow['username'] ?? '') ?>" disabled>
        </div>
      <?php endif; ?>

      <!-- Nama Lengkap -->
      <div class="mb-3">
        <label class="form-label fw-semibold">Nama Lengkap <span class="text-danger">*</span></label>
        <input type="text" name="name" class="form-control <?= !empty($errors['name']) ? 'is-invalid' : '' ?>"
               value="<?= View::e($old['name'] ?? '') ?>" maxlength="100" required>
        <?php if (!empty($errors['name'])): ?>
          <div class="invalid-feedback"><?= View::e($errors['name'][0]) ?></div>
        <?php endif; ?>
      </div>

      <!-- Email -->
      <div class="mb-3">
        <label class="form-label fw-semibold">Email <span class="text-danger">*</span></label>
        <input type="email" name="email" class="form-control <?= !empty($errors['email']) ? 'is-invalid' : '' ?>"
               value="<?= View::e($old['email'] ?? '') ?>" maxlength="100" required>
        <?php if (!empty($errors['email'])): ?>
          <div class="invalid-feedback"><?= View::e($errors['email'][0]) ?></div>
        <?php endif; ?>
      </div>

      <!-- Password -->
      <div class="mb-3">
        <label class="form-label fw-semibold">
          Password <?= !$isEdit ? '<span class="text-danger">*</span>' : '<span class="text-muted small">(kosongkan jika tidak diganti)</span>' ?>
        </label>
        <input type="password" name="password"
               class="form-control <?= !empty($errors['password']) ? 'is-invalid' : '' ?>"
               minlength="8" <?= !$isEdit ? 'required' : '' ?>
               autocomplete="new-password">
        <?php if (!empty($errors['password'])): ?>
          <div class="invalid-feedback"><?= View::e($errors['password'][0]) ?></div>
        <?php endif; ?>
        <div class="form-text">Minimal 8 karakter.</div>
      </div>

      <!-- Peran -->
      <div class="mb-3">
        <label class="form-label fw-semibold">Peran <span class="text-danger">*</span></label>
        <select name="role" class="form-select <?= !empty($errors['role']) ? 'is-invalid' : '' ?>" required>
          <option value="">— Pilih Peran —</option>
          <?php foreach (['admin','laboran','dosen','kepala_lab','pelapor'] as $r): ?>
            <option value="<?= $r ?>" <?= ($old['role'] ?? '') === $r ? 'selected' : '' ?>><?= $r ?></option>
          <?php endforeach; ?>
        </select>
        <?php if (!empty($errors['role'])): ?>
          <div class="invalid-feedback"><?= View::e($errors['role'][0]) ?></div>
        <?php endif; ?>
      </div>

      <!-- Status -->
      <div class="mb-4">
        <div class="form-check form-switch">
          <input class="form-check-input" type="checkbox" name="is_active" value="1" id="isActive"
                 <?= ($old['is_active'] ?? 1) ? 'checked' : '' ?>>
          <label class="form-check-label" for="isActive">Akun Aktif</label>
        </div>
      </div>

      <div class="d-flex gap-2">
        <button type="submit" class="btn btn-primary">
          <i class="bi bi-check-lg me-1"></i><?= $isEdit ? 'Simpan Perubahan' : 'Tambah Pengguna' ?>
        </button>
        <a href="<?= APP_URL ?>/pengguna" class="btn btn-outline-secondary">Batal</a>
      </div>
    </form>
  </div>
</div>
