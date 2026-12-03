<?php use App\Core\View; ?>
<div class="page-header d-flex align-items-center justify-content-between">
  <h1><i class="bi bi-building me-2"></i>Ruangan Laboratorium</h1>
  <a href="<?= APP_URL ?>/ruangan/tambah" class="btn btn-primary btn-sm">
    <i class="bi bi-plus-lg me-1"></i>Tambah Ruangan
  </a>
</div>

<form method="GET" class="card mb-3">
  <div class="card-body d-flex gap-2 flex-wrap">
    <input type="text" name="q" class="form-control form-control-sm" style="max-width:280px"
           placeholder="Cari kode / nama ruangan…" value="<?= View::e($search) ?>">
    <button class="btn btn-sm btn-primary"><i class="bi bi-search"></i> Cari</button>
    <?php if ($search): ?>
      <a href="<?= APP_URL ?>/ruangan" class="btn btn-sm btn-outline-secondary">Reset</a>
    <?php endif; ?>
    <span class="ms-auto text-muted align-self-center small"><?= $total ?> ruangan</span>
  </div>
</form>

<div class="card">
  <div class="table-responsive">
    <table class="table table-hover align-middle mb-0">
      <thead class="table-light">
        <tr>
          <th>Kode</th>
          <th>Nama Ruangan</th>
          <th>Kapasitas</th>
          <th>Lokasi</th>
          <th>Status</th>
          <th class="text-end">Aksi</th>
        </tr>
      </thead>
      <tbody>
        <?php if (empty($rooms)): ?>
          <tr><td colspan="6" class="text-center text-muted py-4">Belum ada ruangan.</td></tr>
        <?php else: ?>
          <?php foreach ($rooms as $r): ?>
            <tr>
              <td><span class="badge bg-secondary"><?= View::e($r['code']) ?></span></td>
              <td><?= View::e($r['name']) ?></td>
              <td><?= $r['capacity'] ?> kursi</td>
              <td class="text-muted small"><?= View::e($r['location'] ?? '—') ?></td>
              <td>
                <?php if ($r['is_active']): ?>
                  <span class="badge bg-success">Aktif</span>
                <?php else: ?>
                  <span class="badge bg-secondary">Nonaktif</span>
                <?php endif; ?>
              </td>
              <td class="text-end">
                <a href="<?= APP_URL ?>/ruangan/edit?id=<?= $r['id'] ?>" class="btn btn-sm btn-outline-primary">
                  <i class="bi bi-pencil"></i>
                </a>
                <form method="POST" action="<?= APP_URL ?>/ruangan/hapus" class="d-inline"
                      onsubmit="return confirm('Hapus ruangan <?= View::e($r['name']) ?>?')">
                  <?= \App\Core\Csrf::field() ?>
                  <input type="hidden" name="id" value="<?= $r['id'] ?>">
                  <button class="btn btn-sm btn-outline-danger"><i class="bi bi-trash"></i></button>
                </form>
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
      <?php for ($p = 1; $p <= $pages; $p++): ?>
        <li class="page-item <?= $p === $page ? 'active' : '' ?>">
          <a class="page-link" href="?hal=<?= $p ?><?= $search ? '&q=' . urlencode($search) : '' ?>"><?= $p ?></a>
        </li>
      <?php endfor; ?>
    </ul>
  </nav>
<?php endif; ?>
