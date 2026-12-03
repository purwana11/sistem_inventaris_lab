<?php
use App\Core\Auth;
use App\Core\Csrf;
use App\Core\View;

$canEdit = in_array(Auth::role(), ['admin', 'laboran'], true);
$isLow   = (int)$sparepart['stock'] <= (int)$sparepart['min_stock'];
$txBadge = ['masuk' => 'success', 'keluar' => 'danger', 'penyesuaian' => 'warning'];
?>

<div class="page-header d-flex align-items-center justify-content-between">
  <h1>
    <i class="bi bi-box-seam me-2"></i>
    <code><?= View::e($sparepart['code']) ?></code> — <?= View::e($sparepart['name']) ?>
  </h1>
  <a href="<?= APP_URL ?>/sparepart" class="btn btn-sm btn-outline-secondary">← Kembali</a>
</div>

<div class="row g-3">
  <div class="col-lg-5">
    <div class="card mb-3">
      <div class="card-header fw-semibold">Informasi Sparepart</div>
      <div class="card-body">
        <table class="table table-sm table-borderless mb-0">
          <tr><th class="text-muted" style="width:42%">Kategori</th><td><?= View::e($sparepart['category'] ?? '—') ?></td></tr>
          <tr><th class="text-muted">Stok Saat Ini</th>
            <td>
              <span class="fs-5 fw-bold <?= $isLow ? 'text-danger' : 'text-success' ?>">
                <?= (int)$sparepart['stock'] ?> <?= View::e($sparepart['unit']) ?>
              </span>
              <?php if ($isLow): ?>
                <span class="badge bg-danger ms-1">Di bawah batas minimum</span>
              <?php endif; ?>
            </td>
          </tr>
          <tr><th class="text-muted">Batas Minimum</th><td><?= (int)$sparepart['min_stock'] ?> <?= View::e($sparepart['unit']) ?></td></tr>
          <tr><th class="text-muted">Harga Satuan</th><td>Rp <?= number_format((float)$sparepart['unit_price'], 0, ',', '.') ?></td></tr>
          <?php if ($sparepart['notes']): ?>
            <tr><th class="text-muted">Keterangan</th><td><?= View::e($sparepart['notes']) ?></td></tr>
          <?php endif; ?>
        </table>
      </div>
    </div>

    <?php if ($canEdit): ?>
    <div class="card">
      <div class="card-header fw-semibold"><i class="bi bi-arrow-left-right me-1"></i>Catat Transaksi Stok</div>
      <div class="card-body">
        <form method="POST" action="<?= APP_URL ?>/sparepart/transaksi">
          <?= Csrf::field() ?>
          <input type="hidden" name="sparepart_id" value="<?= $sparepart['id'] ?>">

          <div class="mb-2">
            <label class="form-label small fw-semibold">Jenis Transaksi</label>
            <select name="type" class="form-select form-select-sm" required>
              <option value="masuk">Barang Masuk (+)</option>
              <option value="keluar">Barang Keluar (-)</option>
              <option value="penyesuaian">Penyesuaian (Set Stok Akhir)</option>
            </select>
          </div>
          <div class="mb-2">
            <label class="form-label small fw-semibold">Jumlah / Stok Akhir</label>
            <input type="number" name="quantity" class="form-control form-control-sm" min="0" required>
          </div>
          <div class="mb-2">
            <label class="form-label small fw-semibold">Referensi (opsional)</label>
            <input type="text" name="reference" class="form-control form-control-sm" placeholder="No. Nota / Dokumen">
          </div>
          <div class="mb-3">
            <label class="form-label small fw-semibold">Catatan</label>
            <input type="text" name="notes" class="form-control form-control-sm" placeholder="Keterangan transaksi">
          </div>
          <button type="submit" class="btn btn-primary btn-sm w-100">Simpan Transaksi</button>
        </form>
      </div>
    </div>
    <?php endif; ?>
  </div>

  <div class="col-lg-7">
    <div class="card">
      <div class="card-header fw-semibold"><i class="bi bi-clock-history me-1"></i>Riwayat Pergerakan Stok</div>
      <div class="table-responsive">
        <table class="table table-sm align-middle mb-0">
          <thead class="table-light">
            <tr>
              <th>Waktu</th>
              <th>Jenis</th>
              <th class="text-end">Qty</th>
              <th class="text-end">Sebelum → Sesudah</th>
              <th>Referensi / Catatan</th>
              <th>Petugas</th>
            </tr>
          </thead>
          <tbody>
            <?php if (empty($transactions)): ?>
              <tr><td colspan="6" class="text-center text-muted py-4">Belum ada riwayat transaksi.</td></tr>
            <?php else: ?>
              <?php foreach ($transactions as $tx): ?>
                <tr>
                  <td class="small text-muted text-nowrap"><?= date('d/m/Y H:i', strtotime($tx['created_at'])) ?></td>
                  <td><span class="badge bg-<?= $txBadge[$tx['type']] ?? 'secondary' ?>"><?= View::e(ucfirst($tx['type'])) ?></span></td>
                  <td class="text-end fw-semibold"><?= (int)$tx['quantity'] ?></td>
                  <td class="text-end small"><?= (int)$tx['stock_before'] ?> → <strong><?= (int)$tx['stock_after'] ?></strong></td>
                  <td class="small">
                    <?= $tx['reference'] ? '<code>' . View::e($tx['reference']) . '</code> ' : '' ?>
                    <?= View::e($tx['notes'] ?? '') ?>
                  </td>
                  <td class="small text-muted"><?= View::e($tx['user_name'] ?? '—') ?></td>
                </tr>
              <?php endforeach; ?>
            <?php endif; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>
</div>
