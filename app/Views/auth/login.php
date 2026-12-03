<?php
use App\Core\Csrf;
use App\Core\View;

$old = $old ?? [];
?>

<?php if (!empty($error)): ?>
  <div class="alert alert-danger d-flex align-items-center" role="alert">
    <i class="bi bi-exclamation-circle-fill me-2"></i>
    <?= View::e($error) ?>
  </div>
<?php endif; ?>

<?php $successMsg = View::flash('success'); ?>
<?php if ($successMsg): ?>
  <div class="alert alert-success" role="alert">
    <?= View::e($successMsg) ?>
  </div>
<?php endif; ?>

<form method="POST" action="<?= APP_URL ?>/login" novalidate>
  <?= Csrf::field() ?>

  <div class="mb-3">
    <label for="username" class="form-label fw-semibold">Username</label>
    <div class="input-group">
      <span class="input-group-text"><i class="bi bi-person"></i></span>
      <input
        type="text"
        class="form-control <?= !empty($errors['username']) ? 'is-invalid' : '' ?>"
        id="username"
        name="username"
        value="<?= View::e($old['username'] ?? '') ?>"
        autocomplete="username"
        autofocus
        required
      >
      <?php if (!empty($errors['username'])): ?>
        <div class="invalid-feedback"><?= View::e($errors['username'][0]) ?></div>
      <?php endif; ?>
    </div>
  </div>

  <div class="mb-4">
    <label for="password" class="form-label fw-semibold">Password</label>
    <div class="input-group">
      <span class="input-group-text"><i class="bi bi-lock"></i></span>
      <input
        type="password"
        class="form-control <?= !empty($errors['password']) ? 'is-invalid' : '' ?>"
        id="password"
        name="password"
        autocomplete="current-password"
        required
      >
      <button class="btn btn-outline-secondary" type="button" id="togglePwd" title="Tampilkan password">
        <i class="bi bi-eye" id="eyeIcon"></i>
      </button>
      <?php if (!empty($errors['password'])): ?>
        <div class="invalid-feedback"><?= View::e($errors['password'][0]) ?></div>
      <?php endif; ?>
    </div>
  </div>

  <button type="submit" class="btn btn-primary w-100 py-2 fw-semibold">
    <i class="bi bi-box-arrow-in-right me-1"></i> Masuk
  </button>
</form>

<script>
document.getElementById('togglePwd').addEventListener('click', function () {
  const pwd  = document.getElementById('password');
  const icon = document.getElementById('eyeIcon');
  if (pwd.type === 'password') {
    pwd.type  = 'text';
    icon.className = 'bi bi-eye-slash';
  } else {
    pwd.type  = 'password';
    icon.className = 'bi bi-eye';
  }
});
</script>
