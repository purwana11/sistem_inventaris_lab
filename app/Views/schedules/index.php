<?php
use App\Core\Auth;
use App\Core\Csrf;
use App\Core\View;

$role      = Auth::role();
$isManager = in_array($role, ['admin', 'laboran'], true);
$canBook   = in_array($role, ['admin', 'laboran', 'dosen'], true);

$statusBadge = [
    'menunggu'  => 'warning',
    'disetujui' => 'success',
    'ditolak'   => 'danger',
    'selesai'   => 'secondary',
];

$firstDayTs  = strtotime($yearMonth . '-01');
$daysInMonth = (int)date('t', $firstDayTs);
$startDow    = (int)date('N', $firstDayTs); // 1 (Senin) .. 7 (Minggu)
$prevMonth   = date('Y-m', strtotime('-1 month', $firstDayTs));
$nextMonth   = date('Y-m', strtotime('+1 month', $firstDayTs));
?>

<div class="page-header d-flex align-items-center justify-content-between flex-wrap gap-2">
  <h1><i class="bi bi-calendar3 me-2"></i>Booking Lab & Jadwal Praktikum</h1>
  <?php if ($canBook): ?>
    <a href="<?= APP_URL ?>/jadwal/tambah?room_id=<?= (int)$roomId ?>" class="btn btn-primary btn-sm">
      <i class="bi bi-plus-lg me-1"></i><?= $isManager ? 'Tambah Jadwal / Booking' : 'Ajukan Booking Lab' ?>
    </a>
  <?php endif; ?>
</div>

<!-- Antrean Persetujuan Booking (Admin / Laboran) -->
<?php if ($isManager && !empty($pending)): ?>
<div class="card mb-3 border-warning">
  <div class="card-header bg-warning-subtle fw-semibold text-warning-emphasis">
    <i class="bi bi-hourglass-split me-1"></i>Pengajuan Booking Menunggu Persetujuan (<?= count($pending) ?>)
  </div>
  <div class="table-responsive">
    <table class="table table-sm align-middle mb-0">
      <thead class="table-light">
        <tr>
          <th>Tanggal & Jam</th>
          <th>Ruangan</th>
          <th>Kegiatan / Pemohon</th>
          <th class="text-end">Tindakan</th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($pending as $p): ?>
          <tr>
            <td class="text-nowrap small">
              <strong><?= date('d/m/Y', strtotime($p['schedule_date'])) ?></strong><br>
              <?= substr($p['start_time'], 0, 5) ?>–<?= substr($p['end_time'], 0, 5) ?>
            </td>
            <td class="small"><span class="badge bg-secondary"><?= View::e($p['room_code']) ?></span></td>
            <td class="small">
              <strong><?= View::e($p['title']) ?></strong>
              <div class="text-muted">Pemohon: <?= View::e($p['requester_name'] ?? '-') ?></div>
            </td>
            <td class="text-end">
              <form method="POST" action="<?= APP_URL ?>/jadwal/setujui" class="d-inline">
                <?= Csrf::field() ?>
                <input type="hidden" name="id" value="<?= $p['id'] ?>">
                <button class="btn btn-sm btn-success"><i class="bi bi-check-lg"></i> Setujui</button>
              </form>
              <form method="POST" action="<?= APP_URL ?>/jadwal/tolak" class="d-inline-flex gap-1 ms-1">
                <?= Csrf::field() ?>
                <input type="hidden" name="id" value="<?= $p['id'] ?>">
                <input type="text" name="rejection_reason" class="form-control form-control-sm" style="width:160px"
                       placeholder="Alasan tolak…" required>
                <button class="btn btn-sm btn-outline-danger">Tolak</button>
              </form>
            </td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>
<?php endif; ?>

<!-- Filter Ruangan & Bulan -->
<form method="GET" class="card mb-3">
  <div class="card-body d-flex gap-2 flex-wrap align-items-end">
    <div>
      <label class="form-label small mb-1">Ruangan</label>
      <select name="room_id" class="form-select form-select-sm" onchange="this.form.submit()">
        <?php foreach ($rooms as $r): ?>
          <option value="<?= $r['id'] ?>" <?= (int)$roomId === (int)$r['id'] ? 'selected' : '' ?>>
            <?= View::e($r['code'] . ' — ' . $r['name']) ?>
          </option>
        <?php endforeach; ?>
      </select>
    </div>
    <div>
      <label class="form-label small mb-1">Bulan</label>
      <input type="month" name="bulan" class="form-control form-control-sm" value="<?= View::e($yearMonth) ?>" onchange="this.form.submit()">
    </div>
    <div class="d-flex gap-1 ms-auto">
      <a href="?room_id=<?= (int)$roomId ?>&bulan=<?= $prevMonth ?>" class="btn btn-sm btn-outline-secondary">‹ Bulan Sebelumnya</a>
      <a href="?room_id=<?= (int)$roomId ?>&bulan=<?= date('Y-m') ?>" class="btn btn-sm btn-outline-primary">Bulan Ini</a>
      <a href="?room_id=<?= (int)$roomId ?>&bulan=<?= $nextMonth ?>" class="btn btn-sm btn-outline-secondary">Bulan Berikutnya ›</a>
    </div>
  </div>
</form>

<!-- Kalender Jadwal Bulanan -->
<div class="card mb-4">
  <div class="card-header fw-semibold">
    <i class="bi bi-calendar-month me-1"></i>Kalender Jadwal — <?= date('F Y', $firstDayTs) ?>
  </div>
  <div class="table-responsive">
    <table class="table table-bordered mb-0" style="table-layout: fixed; min-width: 720px;">
      <thead class="table-light text-center small">
        <tr>
          <th>Sen</th><th>Sel</th><th>Rab</th><th>Kam</th><th>Jum</th><th>Sab</th><th>Min</th>
        </tr>
      </thead>
      <tbody>
        <?php
          $cell = 1;
          $day  = 1;
          while ($day <= $daysInMonth):
            echo '<tr>';
            for ($col = 1; $col <= 7; $col++):
              if ($cell < $startDow || $day > $daysInMonth):
                echo '<td class="bg-light" style="height:105px;"></td>';
              else:
                $dateStr = sprintf('%s-%02d', $yearMonth, $day);
                $isToday = ($dateStr === date('Y-m-d'));
                $events  = $byDate[$dateStr] ?? [];
                echo '<td class="align-top p-1 ' . ($isToday ? 'bg-primary-subtle' : '') . '" style="height:105px;">';
                echo '<div class="d-flex justify-content-between align-items-center mb-1">';
                echo '<span class="small fw-bold">' . $day . '</span>';
                if ($canBook) {
                  echo '<a href="' . APP_URL . '/jadwal/tambah?room_id=' . (int)$roomId . '&tanggal=' . $dateStr . '" class="text-decoration-none small text-muted" title="Tambah">+</a>';
                }
                echo '</div>';
                foreach ($events as $ev) {
                  $bg = $statusBadge[$ev['status']] ?? 'secondary';
                  echo '<div class="badge bg-' . $bg . ' text-wrap text-start d-block mb-1" style="font-size:.68rem;font-weight:500;">';
                  echo substr($ev['start_time'], 0, 5) . ' ' . View::e(mb_strimwidth($ev['title'], 0, 22, '…'));
                  echo '</div>';
                }
                echo '</td>';
                $day++;
              endif;
              $cell++;
            endfor;
            echo '</tr>';
          endwhile;
        ?>
      </tbody>
    </table>
  </div>
</div>

<!-- Daftar Detail Jadwal Bulan Ini -->
<div class="card">
  <div class="card-header fw-semibold">Daftar Jadwal & Booking Bulan Ini</div>
  <div class="table-responsive">
    <table class="table table-sm table-hover align-middle mb-0">
      <thead class="table-light">
        <tr>
          <th>Tanggal</th>
          <th>Waktu</th>
          <th>Kegiatan / Mata Kuliah</th>
          <th>Dosen / Pemohon</th>
          <th>Jenis</th>
          <th>Status</th>
          <?php if ($isManager): ?><th class="text-end">Aksi</th><?php endif; ?>
        </tr>
      </thead>
      <tbody>
        <?php if (empty($schedules)): ?>
          <tr><td colspan="7" class="text-center text-muted py-4">Tidak ada jadwal pada ruangan & bulan ini.</td></tr>
        <?php else: ?>
          <?php foreach ($schedules as $s): ?>
            <tr>
              <td class="text-nowrap small"><?= date('d/m/Y', strtotime($s['schedule_date'])) ?></td>
              <td class="text-nowrap small font-monospace"><?= substr($s['start_time'], 0, 5) ?>–<?= substr($s['end_time'], 0, 5) ?></td>
              <td>
                <strong><?= View::e($s['title']) ?></strong>
                <?= $s['course_name'] ? '<small class="text-muted d-block">' . View::e($s['course_code'] . ' — ' . $s['course_name']) . '</small>' : '' ?>
                <?php if ($s['status'] === 'ditolak' && $s['rejection_reason']): ?>
                  <small class="text-danger d-block">Alasan: <?= View::e($s['rejection_reason']) ?></small>
                <?php endif; ?>
              </td>
              <td class="small text-muted"><?= View::e($s['lecturer'] ?: ($s['requester_name'] ?? '—')) ?></td>
              <td><span class="badge bg-light text-dark border"><?= View::e(ucfirst($s['type'])) ?></span></td>
              <td><span class="badge bg-<?= $statusBadge[$s['status']] ?? 'secondary' ?>"><?= View::e(ucfirst($s['status'])) ?></span></td>
              <?php if ($isManager): ?>
                <td class="text-end">
                  <form method="POST" action="<?= APP_URL ?>/jadwal/hapus" class="d-inline"
                        onsubmit="return confirm('Hapus jadwal ini?')">
                    <?= Csrf::field() ?>
                    <input type="hidden" name="id" value="<?= $s['id'] ?>">
                    <button class="btn btn-sm btn-outline-danger"><i class="bi bi-trash"></i></button>
                  </form>
                </td>
              <?php endif; ?>
            </tr>
          <?php endforeach; ?>
        <?php endif; ?>
      </tbody>
    </table>
  </div>
</div>
