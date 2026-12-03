<?php
use App\Core\Auth;
use App\Core\View;

$canPrint = in_array(Auth::role(), ['admin', 'laboran'], true);
?>

<div class="page-header d-flex align-items-center justify-content-between flex-wrap gap-2">
  <h1><i class="bi bi-qr-code me-2"></i>QR Code Perangkat</h1>
  <div class="d-flex gap-2">
    <a href="<?= APP_URL ?>/qr/scan" class="btn btn-sm btn-outline-primary">
      <i class="bi bi-camera me-1"></i>Scanner Kamera
    </a>
    <?php if ($canPrint && !empty($roomId)): ?>
      <a href="<?= APP_URL ?>/qr/cetak-ruang?room_id=<?= (int)$roomId ?>" target="_blank" class="btn btn-sm btn-success">
        <i class="bi bi-printer me-1"></i>Cetak QR Satu Ruangan
      </a>
    <?php endif; ?>
  </div>
</div>

<!-- Filter & Cetak Massal -->
<form method="GET" class="card mb-3">
  <div class="card-body">
    <div class="row g-2 align-items-end">
      <div class="col-sm-5 col-md-4">
        <label class="form-label small mb-1">Kata Kunci</label>
        <input type="text" name="q" class="form-control form-control-sm"
               placeholder="Kode / nama aset…" value="<?= View::e($search) ?>">
      </div>
      <div class="col-sm-5 col-md-4">
        <label class="form-label small mb-1">Ruangan</label>
        <select name="room_id" class="form-select form-select-sm">
          <option value="">— Semua Ruangan —</option>
          <?php foreach ($rooms as $r): ?>
            <option value="<?= $r['id'] ?>" <?= (int)$roomId === (int)$r['id'] ? 'selected' : '' ?>>
              <?= View::e($r['code'] . ' — ' . $r['name']) ?>
            </option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="col-auto d-flex gap-1">
        <button class="btn btn-primary btn-sm"><i class="bi bi-search"></i> Filter</button>
        <a href="<?= APP_URL ?>/qr" class="btn btn-outline-secondary btn-sm">Reset</a>
      </div>
      <div class="col-auto ms-auto text-muted small"><?= number_format($total) ?> aset aktif</div>
    </div>
  </div>
</form>

<?php if ($canPrint && empty($roomId)): ?>
  <div class="alert alert-info small py-2">
    <i class="bi bi-info-circle me-1"></i>
    Pilih <strong>Ruangan</strong> pada filter di atas untuk memunculkan tombol <strong>Cetak QR Satu Ruangan</strong>.
  </div>
<?php endif; ?>

<div class="row g-3">
  <?php if (empty($assets)): ?>
    <div class="col-12">
      <div class="card"><div class="card-body text-center text-muted py-5">Tidak ada aset aktif ditemukan.</div></div>
    </div>
  <?php else: ?>
    <?php foreach ($assets as $a): ?>
      <div class="col-sm-6 col-md-4 col-lg-3">
        <div class="card h-100 text-center">
          <div class="card-body d-flex flex-column align-items-center">
            <img src="<?= APP_URL ?>/qr/gambar?kode=<?= urlencode($a['code']) ?>"
                 alt="QR <?= View::e($a['code']) ?>"
                 class="img-fluid mb-2" style="width:140px;height:140px;">
            <div class="fw-bold font-monospace"><?= View::e($a['code']) ?></div>
            <div class="small text-truncate w-100" title="<?= View::e($a['name']) ?>"><?= View::e($a['name']) ?></div>
            <div class="text-muted small mb-2">
              <?= View::e($a['room_code'] ?? 'Tanpa Ruangan') ?>
              <?= $a['desk_number'] ? ' · Meja ' . View::e($a['desk_number']) : '' ?>
            </div>
            <div class="mt-auto d-flex gap-1 justify-content-center w-100">
              <a href="<?= APP_URL ?>/aset/detail?kode=<?= urlencode($a['code']) ?>" target="_blank"
                 class="btn btn-sm btn-outline-secondary" title="Lihat halaman publik">
                <i class="bi bi-box-arrow-up-right"></i>
              </a>
              <?php if ($canPrint): ?>
                <a href="<?= APP_URL ?>/qr/cetak?id=<?= $a['id'] ?>" target="_blank"
                   class="btn btn-sm btn-outline-primary">
                  <i class="bi bi-printer me-1"></i>Cetak
                </a>
              <?php endif; ?>
            </div>
          </div>
        </div>
      </div>
    <?php endforeach; ?>
  <?php endif; ?>
</div>

<?php if ($pages > 1): ?>
  <nav class="mt-3">
    <ul class="pagination pagination-sm flex-wrap">
      <?php
        $q = array_filter(['q' => $search, 'room_id' => $roomId]);
        for ($p = 1; $p <= $pages; $p++):
          $q['hal'] = $p;
      ?>
        <li class="page-item <?= $p === $page ? 'active' : '' ?>">
          <a class="page-link" href="?<?= http_build_query($q) ?>"><?= $p ?></a>
        </li>
      <?php endfor; ?>
    </ul>
  </nav>
<?php endif; ?>
