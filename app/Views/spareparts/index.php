<?php
use App\Core\Auth;
use App\Core\Csrf;
use App\Core\View;

$role    = Auth::role();
$canEdit = in_array($role, ['admin', 'laboran'], true);
?>

<div class="page-header d-flex align-items-center justify-content-between">
  <h1><i class="bi bi-box-seam me-2"></i>Stok Sparepart</h1>
  <?php if ($canEdit): ?>
    <a href="<?= APP_URL ?>/sparepart/tambah" class="btn btn-primary btn-sm">
      <i class="bi bi-plus-lg me-1"></i>Tambah Sparepart
    </a>
  <?php endif; ?>
</div>

<?php if ($lowCount > 0): ?>
  <div class="alert alert-warning d-flex align-items-center justify-content-between py-2">
    <div>
      <i class="bi bi-exclamation-triangle-fill me-2"></i>
      Terdapat <strong><?= $lowCount ?></strong> sparepart dengan stok di bawah/sama dengan batas minimum.
    </div>
    <a href="<?= APP_URL ?>/sparepart?low=1" class="btn btn-sm btn-warning">Lihat Stok Menipis</a>
  </div>
<?php endif; ?>

<form method="GET" class="card mb-3">
  <div class="card-body d-flex gap-2 flex-wrap align-items-center">
    <input type="text" name="q" class="form-control form-control-sm" style="max-width:260px"
           placeholder="Cari kode / nama / kategori…" value="<?= View::e($search) ?>">
    <div class="form-check ms-2">
      <input class="form-check-input" type="checkbox" name="low" value="1" id="lowOnly" <?= $lowOnly ? 'checked' : '' ?>>
      <label class="form-check-label small" for="lowOnly">Hanya stok menipis</label>
    </div>
    <button class="btn btn-sm btn-primary"><i class="bi bi-search"></i> Filter</button>
    <a href="<?= APP_URL ?>/sparepart" class="btn btn-sm btn-outline-secondary">Reset</a>
    <span class="ms-auto text-muted small"><?= number_format($total) ?> item</span>
  </div>
</form>

<div class="card">
  <div class="table-responsive">
    <table class="table table-hover align-middle mb-0">
      <thead class="table-light">
        <tr>
          <th>Kode</th>
          <th>Nama Komponen</th>
          <th>Kategori</th>
          <th class="text-end">Stok</th>
          <th class="text-end">Min.</th>
          <th class="text-end">Harga Satuan</th>
          <th class="text-end">Aksi</th>
        </tr>
      </thead>
      <tbody>
        <?php if (empty($spareparts)): ?>
          <tr><td colspan="7" class="text-center text-muted py-5">Tidak ada data sparepart.</td></tr>
        <?php else: ?>
          <?php foreach ($spareparts as $sp): ?>
            <?php $isLow = (int)$sp['stock'] <= (int)$sp['min_stock']; ?>
            <tr class="<?= $isLow ? 'table-warning' : '' ?>">
              <td>
                <a href="<?= APP_URL ?>/sparepart/detail?id=<?= $sp['id'] ?>" class="fw-semibold font-monospace text-decoration-none">
                  <?= View::e($sp['code']) ?>
                </a>
              </td>
              <td>
                <?= View::e($sp['name']) ?>
                <?php if ($isLow): ?>
                  <span class="badge bg-danger ms-1">Stok Menipis</span>
                <?php endif; ?>
              </td>
              <td class="small text-muted"><?= View::e($sp['category'] ?? '—') ?></td>
              <td class="text-end fw-bold"><?= (int)$sp['stock'] ?> <?= View::e($sp['unit']) ?></td>
              <td class="text-end text-muted small"><?= (int)$sp['min_stock'] ?></td>
              <td class="text-end small">Rp <?= number_format((float)$sp['unit_price'], 0, ',', '.') ?></td>
              <td class="text-end">
                <a href="<?= APP_URL ?>/sparepart/detail?id=<?= $sp['id'] ?>" class="btn btn-sm btn-outline-secondary" title="Riwayat & Transaksi">
                  <i class="bi bi-clock-history"></i>
                </a>
                <?php if ($canEdit): ?>
                  <a href="<?= APP_URL ?>/sparepart/edit?id=<?= $sp['id'] ?>" class="btn btn-sm btn-outline-primary" title="Edit">
                    <i class="bi bi-pencil"></i>
                  </a>
                <?php endif; ?>
                <?php if ($role === 'admin'): ?>
                  <form method="POST" action="<?= APP_URL ?>/sparepart/hapus" class="d-inline"
                        onsubmit="return confirm('Hapus sparepart <?= View::e($sp['code']) ?>?')">
                    <?= Csrf::field() ?>
                    <input type="hidden" name="id" value="<?= $sp['id'] ?>">
                    <button class="btn btn-sm btn-outline-danger" title="Hapus"><i class="bi bi-trash"></i></button>
                  </form>
                <?php endif; ?>
              </td>
            </tr>
          <?php endforeach; ?>
        <?php endif; ?>
      </tbody>
    </table>
  </div>
</div>

<?php if ($pages > 1): ?>
  <nav class="mt-3">
    <ul class="pagination pagination-sm">
      <?php
        $q = array_filter(['q' => $search, 'low' => $lowOnly ? '1' : '']);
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
