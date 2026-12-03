<?php use App\Core\View; ?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <style>
    body { font-family: "DejaVu Sans", sans-serif; font-size: 11pt; color: #1e293b; }
    .header { text-align: center; border-bottom: 2px solid #0f172a; padding-bottom: 10px; margin-bottom: 18px; }
    .header h2 { margin: 0; font-size: 14pt; }
    .header p { margin: 4px 0 0; font-size: 10pt; color: #475569; }
    table.info { width: 100%; border-collapse: collapse; margin: 14px 0; }
    table.info td, table.info th { border: 1px solid #cbd5e1; padding: 6px 8px; text-align: left; }
    table.info th { width: 32%; background: #f8fafc; }
    .sign-table { width: 100%; margin-top: 40px; text-align: center; }
    .sign-table td { width: 50%; vertical-align: top; }
    .sign-space { height: 64px; }
  </style>
</head>
<body>
  <div class="header">
    <h2>BERITA ACARA PENGHAPUSAN ASET</h2>
    <p>Nomor: <strong><?= View::e($disp['ba_number'] ?: 'DRAFT / BELUM DISETUJUI') ?></strong></p>
  </div>

  <p>Berdasarkan hasil pemeriksaan perangkat laboratorium komputer <?= View::e(APP_NAME) ?>, bersama ini diajukan/ditetapkan penghapusan aset inventaris dengan rincian berikut:</p>

  <table class="info">
    <tr><th>Kode Inventaris</th><td><?= View::e($disp['asset_code']) ?></td></tr>
    <tr><th>Nama Perangkat</th><td><?= View::e($disp['asset_name']) ?></td></tr>
    <tr><th>Merek / Model</th><td><?= View::e(($disp['brand'] ?? '-') . ' / ' . ($disp['model'] ?? '-')) ?></td></tr>
    <tr><th>Nomor Seri</th><td><?= View::e($disp['serial_number'] ?? '-') ?></td></tr>
    <tr><th>Lokasi Terakhir</th><td><?= View::e(($disp['room_code'] ?? '-') . ' — ' . ($disp['room_name'] ?? '-')) ?></td></tr>
    <tr><th>Tanggal Pengajuan</th><td><?= date('d/m/Y H:i', strtotime($disp['requested_at'])) ?></td></tr>
    <tr><th>Alasan Penghapusan</th><td><?= nl2br(View::e($disp['reason'])) ?></td></tr>
    <tr><th>Kondisi Terakhir</th><td><?= nl2br(View::e($disp['condition_desc'] ?: '-')) ?></td></tr>
    <tr><th>Status</th><td><?= View::e(strtoupper($disp['status'])) ?></td></tr>
  </table>

  <table class="sign-table">
    <tr>
      <td>
        Pemohon,<br>
        <div class="sign-space"></div>
        <strong><?= View::e($disp['requester_name'] ?? '________________') ?></strong>
      </td>
      <td>
        Menyetujui,<br>
        <div class="sign-space"></div>
        <strong><?= View::e($disp['approver_name'] ?? '________________') ?></strong>
      </td>
    </tr>
  </table>
</body>
</html>
