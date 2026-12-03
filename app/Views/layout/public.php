<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= \App\Core\View::e($title ?? 'SIMLAB') ?> — <?= APP_NAME ?></title>
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css">
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
  <style>
    body { background: #f1f5f9; min-height: 100vh; display: flex; flex-direction: column; }
    .public-nav { background: #1e3a5f; }
    .card { border: 1px solid #e2e8f0; box-shadow: 0 1px 3px rgba(0,0,0,.06); }
  </style>
</head>
<body>
  <nav class="navbar navbar-dark public-nav py-2 shadow-sm">
    <div class="container">
      <a class="navbar-brand fw-bold" href="<?= APP_URL ?>/login">
        <i class="bi bi-pc-display me-2"></i><?= APP_NAME ?>
      </a>
      <div class="d-flex gap-2">
        <a href="<?= APP_URL ?>/lacak" class="btn btn-sm btn-outline-light">
          <i class="bi bi-search me-1"></i>Lacak Tiket
        </a>
        <?php if (\App\Core\Auth::check()): ?>
          <a href="<?= APP_URL ?>/dashboard" class="btn btn-sm btn-light">Dashboard</a>
        <?php else: ?>
          <a href="<?= APP_URL ?>/login" class="btn btn-sm btn-light">Masuk</a>
        <?php endif; ?>
      </div>
    </div>
  </nav>

  <main class="container my-4 flex-grow-1" style="max-width: 860px;">
    <?php foreach (['success' => 'success', 'error' => 'danger', 'warning' => 'warning', 'info' => 'info'] as $type => $bsClass): ?>
      <?php $msg = \App\Core\View::flash($type); ?>
      <?php if ($msg): ?>
        <div class="alert alert-<?= $bsClass ?> alert-dismissible fade show" role="alert">
          <?= \App\Core\View::e($msg) ?>
          <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
      <?php endif; ?>
    <?php endforeach; ?>

    <?= $content ?>
  </main>

  <footer class="text-center text-muted small py-3 border-top bg-white">
    <?= APP_NAME ?> &copy; <?= date('Y') ?> — Sistem Informasi Manajemen Laboratorium Komputer
  </footer>

  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
