<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= \App\Core\View::e($title ?? 'SIMLAB') ?> — <?= APP_NAME ?></title>

  <!-- Bootstrap 5 -->
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css">
  <!-- Bootstrap Icons -->
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">

  <style>
    body { font-size: 0.925rem; }

    /* Sidebar */
    #sidebar {
      min-height: 100vh;
      width: 260px;
      background: #1e3a5f;
      color: #cbd5e1;
      transition: width 0.25s;
      flex-shrink: 0;
    }
    #sidebar .brand {
      background: #12274a;
      padding: 1rem 1.25rem;
      font-weight: 700;
      font-size: 1.1rem;
      color: #fff;
      letter-spacing: 0.5px;
    }
    #sidebar .nav-link {
      color: #94a3b8;
      padding: 0.55rem 1.25rem;
      border-radius: 0;
      display: flex;
      align-items: center;
      gap: 0.6rem;
      transition: background 0.15s, color 0.15s;
    }
    #sidebar .nav-link:hover,
    #sidebar .nav-link.active {
      background: #2d5086;
      color: #fff;
    }
    #sidebar .nav-heading {
      font-size: 0.7rem;
      text-transform: uppercase;
      letter-spacing: 1px;
      color: #64748b;
      padding: 1rem 1.25rem 0.3rem;
    }
    #sidebar .nav-link .bi { font-size: 1rem; }

    /* Main content */
    #main-content {
      flex: 1;
      min-width: 0;
      background: #f1f5f9;
      min-height: 100vh;
    }

    /* Topbar */
    #topbar {
      background: #fff;
      border-bottom: 1px solid #e2e8f0;
      padding: 0.6rem 1.5rem;
      position: sticky;
      top: 0;
      z-index: 100;
    }

    /* Page header */
    .page-header {
      background: #fff;
      border-bottom: 1px solid #e2e8f0;
      padding: 1rem 1.5rem;
      margin-bottom: 1.5rem;
    }
    .page-header h1 { font-size: 1.3rem; font-weight: 600; margin: 0; }

    /* Card tweaks */
    .card { border: 1px solid #e2e8f0; box-shadow: 0 1px 3px rgba(0,0,0,.06); }
    .table { font-size: 0.875rem; }
    .badge-condition-baik       { background: #22c55e; }
    .badge-condition-rusak      { background: #ef4444; }
    .badge-condition-diperbaiki { background: #f59e0b; }
    .badge-condition-dihapus    { background: #94a3b8; }

    @media (max-width: 768px) {
      #sidebar { display: none; }
      #sidebar.show { display: flex !important; flex-direction: column; position: fixed; z-index: 999; }
    }
  </style>
</head>
<body>
<div class="d-flex">

  <!-- Sidebar -->
  <nav id="sidebar" class="d-flex flex-column">
    <div class="brand">
      <i class="bi bi-pc-display me-2"></i><?= APP_NAME ?>
    </div>
    <?php require APP_PATH . '/Views/layout/sidebar.php'; ?>
  </nav>

  <!-- Konten Utama -->
  <div id="main-content">

    <!-- Topbar -->
    <div id="topbar" class="d-flex align-items-center justify-content-between">
      <button class="btn btn-sm btn-outline-secondary d-md-none" id="sidebarToggle">
        <i class="bi bi-list"></i>
      </button>
      <div class="d-flex align-items-center gap-3 ms-auto">
        <?php if ($user = \App\Core\Auth::user()): ?>
          <span class="text-muted small">
            <i class="bi bi-person-circle me-1"></i>
            <?= \App\Core\View::e($user['name']) ?>
            <span class="badge bg-secondary ms-1"><?= \App\Core\View::e($user['role']) ?></span>
          </span>
          <a href="<?= APP_URL ?>/pengguna/profil" class="btn btn-sm btn-outline-primary">
            <i class="bi bi-gear"></i> Profil
          </a>
          <a href="<?= APP_URL ?>/logout" class="btn btn-sm btn-outline-danger">
            <i class="bi bi-box-arrow-right"></i> Keluar
          </a>
        <?php endif; ?>
      </div>
    </div>

    <!-- Flash Messages -->
    <div class="px-4 pt-3">
      <?php foreach (['success' => 'success', 'error' => 'danger', 'warning' => 'warning', 'info' => 'info'] as $type => $bsClass): ?>
        <?php $msg = \App\Core\View::flash($type); ?>
        <?php if ($msg): ?>
          <div class="alert alert-<?= $bsClass ?> alert-dismissible fade show" role="alert">
            <?= \App\Core\View::e($msg) ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
          </div>
        <?php endif; ?>
      <?php endforeach; ?>
    </div>

    <!-- Konten View -->
    <div class="px-4 pb-4">
      <?= $content ?>
    </div>

  </div><!-- /#main-content -->
</div><!-- /.d-flex -->

<!-- Bootstrap JS -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
<!-- Chart.js (tersedia global untuk semua view) -->
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js"></script>
<script>
  // Toggle sidebar di mobile
  document.getElementById('sidebarToggle')?.addEventListener('click', () => {
    document.getElementById('sidebar').classList.toggle('show');
  });
</script>
</body>
</html>
