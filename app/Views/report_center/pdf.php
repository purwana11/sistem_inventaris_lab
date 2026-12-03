<?php use App\Core\View; ?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <style>
    body { font-family: "DejaVu Sans", sans-serif; font-size: 9.5pt; color: #1e293b; }
    .header { border-bottom: 2px solid #1e3a5f; padding-bottom: 8px; margin-bottom: 14px; }
    .header h2 { margin: 0; font-size: 13pt; color: #1e3a5f; }
    .header p { margin: 3px 0 0; font-size: 8.5pt; color: #64748b; }
    table { width: 100%; border-collapse: collapse; }
    th, td { border: 1px solid #cbd5e1; padding: 5px 6px; text-align: left; }
    th { background: #1e3a5f; color: #fff; font-size: 8.5pt; }
    tr:nth-child(even) td { background: #f8fafc; }
  </style>
</head>
<body>
  <div class="header">
    <h2><?= View::e($report['title']) ?></h2>
    <p><?= View::e(APP_NAME) ?> — Dicetak pada <?= date('d/m/Y H:i') ?></p>
  </div>

  <table>
    <thead>
      <tr>
        <th style="width:28px">#</th>
        <?php foreach ($report['columns'] as $col): ?>
          <th><?= View::e($col) ?></th>
        <?php endforeach; ?>
      </tr>
    </thead>
    <tbody>
      <?php if (empty($report['rows'])): ?>
        <tr><td colspan="<?= count($report['columns']) + 1 ?>" style="text-align:center;">Tidak ada data.</td></tr>
      <?php else: ?>
        <?php foreach ($report['rows'] as $i => $row): ?>
          <tr>
            <td><?= $i + 1 ?></td>
            <?php foreach ($row as $cell): ?>
              <td><?= View::e($cell) ?></td>
            <?php endforeach; ?>
          </tr>
        <?php endforeach; ?>
      <?php endif; ?>
    </tbody>
  </table>
</body>
</html>
