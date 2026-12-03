<?php use App\Core\View; ?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <title><?= View::e($printTitle ?? 'Cetak QR Code') ?> — <?= APP_NAME ?></title>
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css">
  <style>
    body { background: #fff; font-family: Arial, sans-serif; }
    .qr-grid {
      display: grid;
      grid-template-columns: repeat(auto-fill, minmax(190px, 1fr));
      gap: 12px;
      padding: 16px;
    }
    .qr-card {
      border: 1px dashed #64748b;
      border-radius: 6px;
      padding: 10px;
      text-align: center;
      page-break-inside: avoid;
      break-inside: avoid;
    }
    .qr-card svg { max-width: 140px; height: auto; display: block; margin: 0 auto 6px; }
    .qr-code-text { font-weight: 700; font-family: monospace; font-size: 1rem; }
    .qr-name { font-size: 0.78rem; color: #334155; }
    .qr-room { font-size: 0.72rem; color: #64748b; }
    @media print {
      .no-print { display: none !important; }
      body { margin: 0; }
    }
  </style>
</head>
<body>
  <div class="no-print bg-light border-bottom p-3 d-flex justify-content-between align-items-center">
    <div>
      <strong><?= View::e($printTitle ?? 'Cetak QR Code') ?></strong>
      <span class="text-muted small ms-2">(<?= count($items) ?> label)</span>
    </div>
    <div class="d-flex gap-2">
      <button onclick="window.print()" class="btn btn-primary btn-sm">Cetak / Simpan PDF</button>
      <button onclick="window.close()" class="btn btn-outline-secondary btn-sm">Tutup</button>
    </div>
  </div>

  <?php if (empty($items)): ?>
    <p class="text-center text-muted my-5">Tidak ada perangkat aktif pada ruangan ini.</p>
  <?php else: ?>
    <div class="qr-grid">
      <?php foreach ($items as $item): ?>
        <div class="qr-card">
          <?= $item['svg'] ?>
          <div class="qr-code-text"><?= View::e($item['asset']['code']) ?></div>
          <div class="qr-name"><?= View::e($item['asset']['name']) ?></div>
          <div class="qr-room">
            <?= View::e($item['asset']['room_code'] ?? '-') ?>
            <?= !empty($item['asset']['desk_number']) ? ' · Meja ' . View::e($item['asset']['desk_number']) : '' ?>
          </div>
        </div>
      <?php endforeach; ?>
    </div>
  <?php endif; ?>
</body>
</html>
