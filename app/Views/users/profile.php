<?php
use App\Core\Csrf;
use App\Core\View;

$userRow = $userRow ?? [];
$old     = $old     ?? [];
$errors  = $errors  ?? [];
?>
<div class="page-header">
  <h1><i class="bi bi-person-circle me-2"></i>Profil Saya</h1>
</div>

<div class="card" style="max-width:580px">
  <div class="card-body">
    <form method="POST" action="<?= APP_URL ?>/pengguna/profil" novalidate>
      <?= Csrf::field() ?>

      <div class="mb-3">
        <label class="form-label fw-semibold text-muted">Username</label>
        <input type="text" class="form-control" value="<?= View::e($userRow['username'] ?? '') ?>" disabled>
      </div>

      <div class="mb-3">
        <label class="form-label fw-semibold">Nama Lengkap <span class="text-danger">*</span></label>
        <input type="text" name="name" class="form-control <?= !empty($errors['name']) ? 'is-invalid' : '' ?>"
               value="<?= View::e($old['name'] ?? '') ?>" required>
        <?php if (!empty($errors['name'])): ?>
          <div class="invalid-feedback"><?= View::e($errors['name'][0]) ?></div>
        <?php endif; ?>
      </div>

      <div class="mb-3">
        <label class="form-label fw-semibold">Email <span class="text-danger">*</span></label>
        <input type="email" name="email" class="form-control <?= !empty($errors['email']) ? 'is-invalid' : '' ?>"
               value="<?= View::e($old['email'] ?? '') ?>" required>
        <?php if (!empty($errors['email'])): ?>
          <div class="invalid-feedback"><?= View::e($errors['email'][0]) ?></div>
        <?php endif; ?>
      </div>

      <div class="mb-4">
        <label class="form-label fw-semibold">
          Password Baru <span class="text-muted small">(kosongkan jika tidak ingin mengubah)</span>
        </label>
        <input type="password" name="password"
               class="form-control <?= !empty($errors['password']) ? 'is-invalid' : '' ?>"
               autocomplete="new-password" minlength="8">
        <?php if (!empty($errors['password'])): ?>
          <div class="invalid-feedback"><?= View::e($errors['password'][0]) ?></div>
        <?php endif; ?>
      </div>

      <button type="submit" class="btn btn-primary">
        <i class="bi bi-check-lg me-1"></i>Simpan Perubahan
      </button>
    </form>
  </div>
</div>
