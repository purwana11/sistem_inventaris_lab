<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= \App\Core\View::e($title ?? 'SIMLAB') ?></title>
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css">
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
  <style>
    body {
      background: linear-gradient(135deg, #1e3a5f 0%, #2d5086 50%, #1e3a5f 100%);
      min-height: 100vh;
      display: flex;
      align-items: center;
      justify-content: center;
    }
    .login-card {
      width: 100%;
      max-width: 420px;
      border: none;
      box-shadow: 0 20px 60px rgba(0,0,0,.3);
    }
    .login-header {
      background: linear-gradient(135deg, #1e3a5f, #2d5086);
      color: #fff;
      padding: 2rem;
      text-align: center;
      border-radius: .5rem .5rem 0 0;
    }
    .login-header .logo-icon { font-size: 3rem; }
    .login-header h1 { font-size: 1.6rem; font-weight: 700; margin: .5rem 0 .25rem; }
    .login-header p  { opacity: .8; font-size: .875rem; margin: 0; }
  </style>
</head>
<body>
  <div class="card login-card">
    <div class="login-header">
      <div class="logo-icon"><i class="bi bi-pc-display"></i></div>
      <h1><?= APP_NAME ?></h1>
      <p>Sistem Informasi Manajemen Laboratorium Komputer</p>
    </div>
    <div class="card-body p-4">

      <?= $content ?>

    </div>
    <div class="card-footer text-center text-muted small py-2">
      &copy; <?= date('Y') ?> <?= APP_NAME ?>. Semua hak dilindungi.
    </div>
  </div>
  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
