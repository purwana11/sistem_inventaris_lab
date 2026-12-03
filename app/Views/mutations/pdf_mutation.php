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
    <h2>BERITA ACARA MUTASI / PERPINDAHAN ASET</h2>
    <p>Laboratorium Komputer — <?= View::e(APP_NAME) ?></p>
  </div>

  <p>Pada tanggal <strong><?= date('d/m/Y', strtotime($mut['mutation_date'])) ?></strong>, telah dilakukan mutasi/perpindahan perangkat laboratorium dengan rincian sebagai berikut:</p>

  <table class="info">
    <tr><th>Kode Inventaris</th><td><?= View::e($mut['asset_code']) ?></td></tr>
    <tr><th>Nama Perangkat</th><td><?= View::e($mut['asset_name']) ?></td></tr>
    <tr><th>Merek / Model</th><td><?= View::e(($mut['brand'] ?? '-') . ' / ' . ($mut['model'] ?? '-')) ?></td></tr>
    <tr><th>Nomor Seri</th><td><?= View::e($mut['serial_number'] ?? '-') ?></td></tr>
    <tr><th>Lokasi Asal</th><td><?= View::e(($mut['from_room_code'] ?? '-') . ' — ' . ($mut['from_room_name'] ?? '-') . ($mut['from_desk'] ? ' (Meja ' . $mut['from_desk'] . ')' : '')) ?></td></tr>
    <tr><th>Lokasi Tujuan</th><td><?= View::e(($mut['to_room_code'] ?? '-') . ' — ' . ($mut['to_room_name'] ?? '-') . ($mut['to_desk'] ? ' (Meja ' . $mut['to_desk'] . ')' : '')) ?></td></tr>
    <tr><th>Alasan Mutasi</th><td><?= nl2br(View::e($mut['reason'])) ?></td></tr>
    <tr><th>Status</th><td><?= View::e(strtoupper($mut['status'])) ?></td></tr>
  </table>

  <table class="sign-table">
    <tr>
      <td>
        Diajukan oleh,<br>
        <div class="sign-space"></div>
        <strong><?= View::e($mut['requester_name'] ?? '________________') ?></strong>
      </td>
      <td>
        Disetujui oleh,<br>
        <div class="sign-space"></div>
        <strong><?= View::e($mut['approver_name'] ?? '________________') ?></strong>
      </td>
    </tr>
  </table>
</body>
</html>
