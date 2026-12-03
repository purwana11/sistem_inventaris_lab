<?php
use App\Core\Auth;
use App\Core\Csrf;
use App\Core\View;
use App\Models\AssetModel;

$role = Auth::role();
$canEdit = in_array($role, ['admin', 'laboran'], true);

$conditionBadge = [
    'baik'       => 'success',
    'rusak'      => 'danger',
    'diperbaiki' => 'warning',
    'dihapus'    => 'secondary',
];
?>

<div class="page-header d-flex align-items-center justify-content-between">
  <h1><i class="bi bi-pc-display-horizontal me-2"></i>Inventaris Perangkat</h1>
  <div class="d-flex gap-2">
    <a href="<?= APP_URL ?>/inventaris/denah" class="btn btn-sm btn-outline-primary">
      <i class="bi bi-grid-3x3-gap me-1"></i>Denah Lab
    </a>
    <a href="<?= APP_URL ?>/inventaris/ekspor-excel?<?= http_build_query(array_filter($filters)) ?>"
       class="btn btn-sm btn-success">
      <i class="bi bi-file-earmark-excel me-1"></i>Ekspor Excel
    </a>
    <?php if ($canEdit): ?>
      <a href="<?= APP_URL ?>/inventaris/tambah" class="btn btn-sm btn-primary">
        <i class="bi bi-plus-lg me-1"></i>Tambah Aset
      </a>
    <?php endif; ?>
  </div>
</div>

<!-- Filter -->
<form method="GET" class="card mb-3">
  <div class="card-body">
    <div class="row g-2 align-items-end">
      <div class="col-sm-6 col-md-3">
        <label class="form-label small mb-1">Kata Kunci</label>
        <input type="text" name="q" class="form-control form-control-sm"
               placeholder="Kode / nama / merek / seri…" value="<?= View::e($filters['q']) ?>">
      </div>
      <div class="col-sm-6 col-md-3">
        <label class="form-label small mb-1">Ruangan</label>
        <select name="room_id" class="form-select form-select-sm">
          <option value="">— Semua Ruangan —</option>
          <?php foreach ($rooms as $r): ?>
            <option value="<?= $r['id'] ?>" <?= (int)$filters['room_id'] === (int)$r['id'] ? 'selected' : '' ?>>
              <?= View::e($r['code'] . ' — ' . $r['name']) ?>
            </option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="col-sm-6 col-md-2">
        <label class="form-label small mb-1">Kategori</label>
        <select name="category" class="form-select form-select-sm">
          <option value="">— Semua —</option>
          <?php foreach (AssetModel::CATEGORIES as $cat): ?>
            <option value="<?= $cat ?>" <?= $filters['category'] === $cat ? 'selected' : '' ?>><?= $cat ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="col-sm-6 col-md-2">
        <label class="form-label small mb-1">Kondisi</label>
        <select name="condition" class="form-select form-select-sm">
          <option value="">— Semua —</option>
          <?php foreach (AssetModel::CONDITIONS as $c): ?>
            <option value="<?= $c ?>" <?= $filters['condition'] === $c ? 'selected' : '' ?>><?= $c ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="col-auto d-flex gap-1">
        <button class="btn btn-primary btn-sm"><i class="bi bi-search"></i> Cari</button>
        <a href="<?= APP_URL ?>/inventaris" class="btn btn-outline-secondary btn-sm">Reset</a>
      </div>
      <div class="col-auto ms-auto text-muted small align-self-end">
        <?= number_format($total) ?> aset
      </div>
    </div>
  </div>
</form>

<!-- Tabel -->
<div class="card">
  <div class="table-responsive">
    <table class="table table-hover align-middle mb-0">
      <thead class="table-light">
        <tr>
          <th style="width:120px">Kode</th>
          <th>Nama Perangkat</th>
          <th>Kategori</th>
          <th>Ruangan</th>
          <th>Meja</th>
          <th>Kondisi</th>
          <th>Garansi</th>
          <th class="text-end">Aksi</th>
        </tr>
      </thead>
      <tbody>
        <?php if (empty($assets)): ?>
          <tr><td colspan="8" class="text-center text-muted py-5">Tidak ada aset ditemukan.</td></tr>
        <?php else: ?>
          <?php foreach ($assets as $a): ?>
            <?php
              $isExpired = $a['warranty_end'] && $a['warranty_end'] < date('Y-m-d');
              $isExpiring = !$isExpired && $a['warranty_end']
                && $a['warranty_end'] <= date('Y-m-d', strtotime('+30 days'));
            ?>
            <tr>
              <td>
                <a href="<?= APP_URL ?>/inventaris/detail?id=<?= $a['id'] ?>"
                   class="fw-semibold text-decoration-none font-monospace">
                  <?= View::e($a['code']) ?>
                </a>
              </td>
              <td>
                <?= View::e($a['name']) ?>
                <?php if ($a['brand']): ?>
                  <small class="text-muted d-block"><?= View::e($a['brand']) ?><?= $a['model'] ? ' · ' . View::e($a['model']) : '' ?></small>
                <?php endif; ?>
              </td>
              <td><span class="badge bg-secondary"><?= View::e($a['category']) ?></span></td>
              <td class="small"><?= View::e($a['room_code'] ?? '—') ?></td>
              <td class="small text-muted"><?= View::e($a['desk_number'] ?? '—') ?></td>
              <td>
                <span class="badge bg-<?= $conditionBadge[$a['condition']] ?? 'secondary' ?>">
                  <?= View::e($a['condition']) ?>
                </span>
              </td>
              <td class="small">
                <?php if (!$a['warranty_end']): ?>
                  <span class="text-muted">—</span>
                <?php elseif ($isExpired): ?>
                  <span class="text-danger" title="Garansi sudah habis">
                    <i class="bi bi-exclamation-triangle-fill"></i>
                    <?= date('d/m/Y', strtotime($a['warranty_end'])) ?>
                  </span>
                <?php elseif ($isExpiring): ?>
                  <span class="text-warning fw-semibold" title="Garansi segera habis">
                    <?= date('d/m/Y', strtotime($a['warranty_end'])) ?>
                  </span>
                <?php else: ?>
                  <?= date('d/m/Y', strtotime($a['warranty_end'])) ?>
                <?php endif; ?>
              </td>
              <td class="text-end">
                <a href="<?= APP_URL ?>/inventaris/detail?id=<?= $a['id'] ?>"
                   class="btn btn-sm btn-outline-secondary" title="Detail">
                  <i class="bi bi-eye"></i>
                </a>
                <?php if ($canEdit): ?>
                  <a href="<?= APP_URL ?>/inventaris/edit?id=<?= $a['id'] ?>"
                     class="btn btn-sm btn-outline-primary" title="Edit">
                    <i class="bi bi-pencil"></i>
                  </a>
                <?php endif; ?>
                <?php if ($role === 'admin' && $a['status'] !== 'dihapus'): ?>
                  <form method="POST" action="<?= APP_URL ?>/inventaris/hapus" class="d-inline"
                        onsubmit="return confirm('Hapus (nonaktifkan) aset <?= View::e($a['code']) ?>?')">
                    <?= Csrf::field() ?>
                    <input type="hidden" name="id" value="<?= $a['id'] ?>">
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

<!-- Pagination -->
<?php if ($pages > 1): ?>
  <nav class="mt-3">
    <ul class="pagination pagination-sm flex-wrap">
      <?php
        $q = array_filter($filters);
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
