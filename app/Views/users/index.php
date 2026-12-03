<?php use App\Core\View; ?>
<div class="page-header d-flex align-items-center justify-content-between">
  <h1><i class="bi bi-people me-2"></i>Manajemen Pengguna</h1>
  <a href="<?= APP_URL ?>/pengguna/tambah" class="btn btn-primary btn-sm">
    <i class="bi bi-plus-lg me-1"></i>Tambah Pengguna
  </a>
</div>

<!-- Filter/Cari -->
<form method="GET" class="card mb-3">
  <div class="card-body d-flex gap-2 flex-wrap">
    <input type="text" name="q" class="form-control form-control-sm" style="max-width:280px"
           placeholder="Cari nama / username / email…" value="<?= View::e($search) ?>">
    <button class="btn btn-sm btn-primary"><i class="bi bi-search"></i> Cari</button>
    <?php if ($search): ?>
      <a href="<?= APP_URL ?>/pengguna" class="btn btn-sm btn-outline-secondary">Reset</a>
    <?php endif; ?>
    <span class="ms-auto text-muted align-self-center small"><?= $total ?> pengguna ditemukan</span>
  </div>
</form>

<div class="card">
  <div class="table-responsive">
    <table class="table table-hover align-middle mb-0">
      <thead class="table-light">
        <tr>
          <th>#</th>
          <th>Username</th>
          <th>Nama Lengkap</th>
          <th>Email</th>
          <th>Peran</th>
          <th>Status</th>
          <th>Dibuat</th>
          <th class="text-end">Aksi</th>
        </tr>
      </thead>
      <tbody>
        <?php if (empty($users)): ?>
          <tr><td colspan="8" class="text-center text-muted py-4">Tidak ada pengguna ditemukan.</td></tr>
        <?php else: ?>
          <?php foreach ($users as $i => $u): ?>
            <tr>
              <td class="text-muted"><?= (($page - 1) * 20) + $i + 1 ?></td>
              <td><code><?= View::e($u['username']) ?></code></td>
              <td><?= View::e($u['name']) ?></td>
              <td><?= View::e($u['email']) ?></td>
              <td>
                <?php $roleColors = ['admin'=>'danger','laboran'=>'primary','dosen'=>'success','kepala_lab'=>'warning','pelapor'=>'secondary']; ?>
                <span class="badge bg-<?= $roleColors[$u['role']] ?? 'secondary' ?>">
                  <?= View::e($u['role']) ?>
                </span>
              </td>
              <td>
                <?php if ($u['is_active']): ?>
                  <span class="badge bg-success">Aktif</span>
                <?php else: ?>
                  <span class="badge bg-secondary">Nonaktif</span>
                <?php endif; ?>
              </td>
              <td class="text-muted small"><?= date('d/m/Y', strtotime($u['created_at'])) ?></td>
              <td class="text-end">
                <a href="<?= APP_URL ?>/pengguna/edit?id=<?= $u['id'] ?>" class="btn btn-sm btn-outline-primary">
                  <i class="bi bi-pencil"></i>
                </a>
                <?php if ($u['id'] !== \App\Core\Auth::id()): ?>
                  <form method="POST" action="<?= APP_URL ?>/pengguna/hapus" class="d-inline"
                        onsubmit="return confirm('Nonaktifkan pengguna <?= View::e($u['username']) ?>?')">
                    <?= \App\Core\Csrf::field() ?>
                    <input type="hidden" name="id" value="<?= $u['id'] ?>">
                    <button class="btn btn-sm btn-outline-danger" title="Nonaktifkan">
                      <i class="bi bi-person-x"></i>
                    </button>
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
    <ul class="pagination pagination-sm">
      <?php for ($p = 1; $p <= $pages; $p++): ?>
        <li class="page-item <?= $p === $page ? 'active' : '' ?>">
          <a class="page-link" href="?hal=<?= $p ?><?= $search ? '&q=' . urlencode($search) : '' ?>"><?= $p ?></a>
        </li>
      <?php endfor; ?>
    </ul>
  </nav>
<?php endif; ?>
