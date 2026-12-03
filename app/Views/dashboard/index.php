<?php
use App\Core\View;

/** @var int $totalAssets */
/** @var array<string, int> $counts */
/** @var int $openReportsCount */
/** @var array<int, array<string, mixed>> $upcomingSchedules */
/** @var array<string, array{baik: int, rusak: int, diperbaiki: int}> $chartRooms */
/** @var array<int, array<string, mixed>> $expiringWarranties */
/** @var array<int, array<string, mixed>> $lowSpareparts */
/** @var array<int, array<string, mixed>> $overdueSchedules */
/** @var array<int, array<string, mixed>> $criticalReports */

$roomLabels  = array_keys($chartRooms);
$baikData    = array_map(fn($r) => $r['baik'], array_values($chartRooms));
$rusakData   = array_map(fn($r) => $r['rusak'], array_values($chartRooms));
$perbaikiData = array_map(fn($r) => $r['diperbaiki'], array_values($chartRooms));

$totalAlerts = count($expiringWarranties) + count($lowSpareparts) + count($overdueSchedules) + count($criticalReports);
?>

<div class="page-header d-flex align-items-center justify-content-between">
  <h1><i class="bi bi-speedometer2 me-2"></i>Dashboard</h1>
  <span class="text-muted small"><?= date('d F Y') ?></span>
</div>

<!-- Kartu Ringkasan -->
<div class="row g-3 mb-4">
  <div class="col-6 col-lg-3 col-xl">
    <div class="card text-bg-primary h-100">
      <div class="card-body d-flex align-items-center gap-3">
        <i class="bi bi-pc-display fs-2"></i>
        <div>
          <div class="fs-4 fw-bold"><?= number_format($totalAssets) ?></div>
          <div class="small">Seluruh Perangkat</div>
        </div>
      </div>
    </div>
  </div>
  <div class="col-6 col-lg-3 col-xl">
    <div class="card text-bg-success h-100">
      <div class="card-body d-flex align-items-center gap-3">
        <i class="bi bi-check-circle fs-2"></i>
        <div>
          <div class="fs-4 fw-bold"><?= number_format($counts['baik']) ?></div>
          <div class="small">Kondisi Baik</div>
        </div>
      </div>
    </div>
  </div>
  <div class="col-6 col-lg-3 col-xl">
    <div class="card text-bg-danger h-100">
      <div class="card-body d-flex align-items-center gap-3">
        <i class="bi bi-exclamation-triangle fs-2"></i>
        <div>
          <div class="fs-4 fw-bold"><?= number_format($counts['rusak']) ?></div>
          <div class="small">Rusak</div>
        </div>
      </div>
    </div>
  </div>
  <div class="col-6 col-lg-3 col-xl">
    <div class="card text-bg-warning h-100">
      <div class="card-body d-flex align-items-center gap-3">
        <i class="bi bi-wrench fs-2"></i>
        <div>
          <div class="fs-4 fw-bold"><?= number_format($counts['diperbaiki']) ?></div>
          <div class="small">Diperbaiki</div>
        </div>
      </div>
    </div>
  </div>
  <div class="col-12 col-lg-12 col-xl">
    <div class="card bg-dark text-white h-100">
      <div class="card-body d-flex align-items-center gap-3">
        <i class="bi bi-ticket-detailed fs-2 text-info"></i>
        <div>
          <div class="fs-4 fw-bold"><?= number_format($openReportsCount) ?></div>
          <div class="small">Laporan Belum Selesai</div>
        </div>
      </div>
    </div>
  </div>
</div>

<!-- Grafik & Jadwal Terdekat -->
<div class="row g-3 mb-4">
  <div class="col-lg-7">
    <div class="card h-100">
      <div class="card-header fw-semibold"><i class="bi bi-bar-chart me-1"></i>Kondisi Perangkat per Ruangan</div>
      <div class="card-body">
        <?php if (empty($roomLabels)): ?>
          <p class="text-muted text-center my-5">Belum ada data perangkat aktif di ruangan.</p>
        <?php else: ?>
          <canvas id="roomConditionChart" style="max-height: 290px;"></canvas>
        <?php endif; ?>
      </div>
    </div>
  </div>

  <div class="col-lg-5">
    <div class="card h-100">
      <div class="card-header fw-semibold d-flex justify-content-between align-items-center">
        <span><i class="bi bi-calendar-event me-1"></i>Jadwal Pemeliharaan Terdekat</span>
        <a href="<?= APP_URL ?>/pemeliharaan" class="btn btn-sm btn-outline-primary">Semua</a>
      </div>
      <div class="list-group list-group-flush">
        <?php if (empty($upcomingSchedules)): ?>
          <div class="list-group-item text-muted text-center py-4">Tidak ada jadwal pemeliharaan mendatang.</div>
        <?php else: ?>
          <?php foreach ($upcomingSchedules as $s): ?>
            <div class="list-group-item">
              <div class="d-flex justify-content-between">
                <strong class="small"><?= View::e($s['title']) ?></strong>
                <span class="badge bg-primary"><?= date('d/m/Y', strtotime($s['scheduled_at'])) ?></span>
              </div>
              <div class="text-muted small">
                <?= View::e($s['room_code'] ? $s['room_code'] . ' — ' . $s['room_name'] : 'Semua Ruangan') ?>
                <?= $s['officer_name'] ? ' · Petugas: ' . View::e($s['officer_name']) : '' ?>
              </div>
            </div>
          <?php endforeach; ?>
        <?php endif; ?>
      </div>
    </div>
  </div>
</div>

<!-- Daftar Peringatan Aktif -->
<div class="card">
  <div class="card-header fw-semibold d-flex justify-content-between align-items-center">
    <span><i class="bi bi-bell-fill text-danger me-1"></i>Peringatan Aktif</span>
    <span class="badge bg-<?= $totalAlerts > 0 ? 'danger' : 'success' ?>"><?= $totalAlerts ?> peringatan</span>
  </div>
  <div class="card-body">
    <?php if ($totalAlerts === 0): ?>
      <div class="text-success text-center py-3">
        <i class="bi bi-check-circle-fill me-1"></i>Tidak ada peringatan aktif saat ini.
      </div>
    <?php else: ?>
      <div class="row g-3">
        <!-- 1. Laporan Prioritas Tinggi/Kritis -->
        <div class="col-md-6">
          <h6 class="fw-semibold text-danger"><i class="bi bi-exclamation-octagon me-1"></i>Laporan Tinggi/Kritis Belum Ditangani (<?= count($criticalReports) ?>)</h6>
          <?php if (empty($criticalReports)): ?>
            <p class="small text-muted">Tidak ada.</p>
          <?php else: ?>
            <ul class="list-group list-group-flush small">
              <?php foreach ($criticalReports as $cr): ?>
                <li class="list-group-item px-0 d-flex justify-content-between align-items-center">
                  <a href="<?= APP_URL ?>/laporan-kerusakan/detail?id=<?= $cr['id'] ?>" class="text-decoration-none">
                    <code><?= View::e($cr['ticket_code']) ?></code> — <?= View::e($cr['asset_code']) ?>
                  </a>
                  <span class="badge bg-danger"><?= View::e(ucfirst($cr['priority'])) ?></span>
                </li>
              <?php endforeach; ?>
            </ul>
          <?php endif; ?>
        </div>

        <!-- 2. Jadwal Pemeliharaan Lewat Tanggal -->
        <div class="col-md-6">
          <h6 class="fw-semibold text-warning-emphasis"><i class="bi bi-calendar-x me-1"></i>Jadwal Pemeliharaan Lewat Tanggal (<?= count($overdueSchedules) ?>)</h6>
          <?php if (empty($overdueSchedules)): ?>
            <p class="small text-muted">Tidak ada.</p>
          <?php else: ?>
            <ul class="list-group list-group-flush small">
              <?php foreach ($overdueSchedules as $os): ?>
                <li class="list-group-item px-0 d-flex justify-content-between align-items-center">
                  <span><?= View::e($os['title']) ?> (<?= View::e($os['room_code'] ?? 'Umum') ?>)</span>
                  <span class="badge bg-warning text-dark"><?= date('d/m/Y', strtotime($os['scheduled_at'])) ?></span>
                </li>
              <?php endforeach; ?>
            </ul>
          <?php endif; ?>
        </div>

        <!-- 3. Stok Sparepart Menipis -->
        <div class="col-md-6">
          <h6 class="fw-semibold text-warning-emphasis"><i class="bi bi-box-seam me-1"></i>Stok Sparepart di Bawah Minimum (<?= count($lowSpareparts) ?>)</h6>
          <?php if (empty($lowSpareparts)): ?>
            <p class="small text-muted">Semua stok aman.</p>
          <?php else: ?>
            <ul class="list-group list-group-flush small">
              <?php foreach ($lowSpareparts as $sp): ?>
                <li class="list-group-item px-0 d-flex justify-content-between align-items-center">
                  <a href="<?= APP_URL ?>/sparepart/detail?id=<?= $sp['id'] ?>" class="text-decoration-none">
                    <code><?= View::e($sp['code']) ?></code> — <?= View::e($sp['name']) ?>
                  </a>
                  <span class="badge bg-danger">Sisa <?= (int)$sp['stock'] ?> (Min <?= (int)$sp['min_stock'] ?>)</span>
                </li>
              <?php endforeach; ?>
            </ul>
          <?php endif; ?>
        </div>

        <!-- 4. Garansi Habis dalam 30 Hari -->
        <div class="col-md-6">
          <h6 class="fw-semibold text-info-emphasis"><i class="bi bi-shield-exclamation me-1"></i>Garansi Habis ≤ 30 Hari (<?= count($expiringWarranties) ?>)</h6>
          <?php if (empty($expiringWarranties)): ?>
            <p class="small text-muted">Tidak ada.</p>
          <?php else: ?>
            <ul class="list-group list-group-flush small">
              <?php foreach ($expiringWarranties as $ew): ?>
                <li class="list-group-item px-0 d-flex justify-content-between align-items-center">
                  <a href="<?= APP_URL ?>/inventaris/detail?id=<?= $ew['id'] ?>" class="text-decoration-none">
                    <code><?= View::e($ew['code']) ?></code> — <?= View::e($ew['name']) ?>
                  </a>
                  <span class="badge bg-info text-dark"><?= date('d/m/Y', strtotime($ew['warranty_end'])) ?></span>
                </li>
              <?php endforeach; ?>
            </ul>
          <?php endif; ?>
        </div>
      </div>
    <?php endif; ?>
  </div>
</div>

<?php if (!empty($roomLabels)): ?>
<script>
document.addEventListener('DOMContentLoaded', function () {
  const ctx = document.getElementById('roomConditionChart');
  if (!ctx) return;
  new Chart(ctx, {
    type: 'bar',
    data: {
      labels: <?= json_encode($roomLabels) ?>,
      datasets: [
        { label: 'Baik', data: <?= json_encode($baikData) ?>, backgroundColor: '#22c55e' },
        { label: 'Diperbaiki', data: <?= json_encode($perbaikiData) ?>, backgroundColor: '#f59e0b' },
        { label: 'Rusak', data: <?= json_encode($rusakData) ?>, backgroundColor: '#ef4444' }
      ]
    },
    options: {
      responsive: true,
      maintainAspectRatio: false,
      scales: {
        x: { stacked: true },
        y: { stacked: true, beginAtZero: true, ticks: { stepSize: 1 } }
      }
    }
  });
});
</script>
<?php endif; ?>
