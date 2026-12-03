<?php
use App\Core\Auth;
use App\Core\Csrf;
use App\Core\View;

$role    = Auth::role();
$canEdit = in_array($role, ['admin', 'laboran'], true);
?>

<div class="page-header d-flex align-items-center justify-content-between flex-wrap gap-2">
  <h1><i class="bi bi-floppy2 me-2"></i>Manajemen Perangkat Lunak</h1>
  <div class="d-flex gap-2 flex-wrap">
    <a href="<?= APP_URL ?>/software/mata-kuliah" class="btn btn-sm btn-outline-primary">
      <i class="bi bi-book me-1"></i>Kebutuhan Mata Kuliah
    </a>
    <a href="<?= APP_URL ?>/software/checklist" class="btn btn-sm btn-outline-success">
      <i class="bi bi-check2-square me-1"></i>Checklist Komputer
    </a>
    <a href="<?= APP_URL ?>/software/belum-memenuhi" class="btn btn-sm btn-outline-warning">
      <i class="bi bi-exclamation-circle me-1"></i>PC Belum Memenuhi
    </a>
    <?php if ($canEdit): ?>
      <a href="<?= APP_URL ?>/software/tambah" class="btn btn-sm btn-primary">
        <i class="bi bi-plus-lg me-1"></i>Tambah Software
      </a>
    <?php endif; ?>
  </div>
</div>

<form method="GET" class="card mb-3">
  <div class="card-body d-flex gap-2 flex-wrap">
    <input type="text" name="q" class="form-control form-control-sm" style="max-width:280px"
           placeholder="Cari nama software / vendor…" value="<?= View::e($search) ?>">
    <button class="btn btn-sm btn-primary"><i class="bi bi-search"></i> Cari</button>
    <?php if ($search): ?>
      <a href="<?= APP_URL ?>/software" class="btn btn-sm btn-outline-secondary">Reset</a>
    <?php endif; ?>
    <span class="ms-auto text-muted small align-self-center"><?= count($softwares) ?> software</span>
  </div>
</form>

<div class="card">
  <div class="table-responsive">
    <table class="table table-hover align-middle mb-0">
      <thead class="table-light">
        <tr>
          <th>Nama Software</th>
          <th>Versi</th>
          <th>Jenis Lisensi</th>
          <th>Kedaluwarsa Lisensi</th>
          <th>Vendor</th>
          <?php if ($canEdit): ?><th class="text-end">Aksi</th><?php endif; ?>
        </tr>
      </thead>
      <tbody>
        <?php if (empty($softwares)): ?>
          <tr><td colspan="6" class="text-center text-muted py-4">Belum ada data software.</td></tr>
        <?php else: ?>
          <?php foreach ($softwares as $sw): ?>
            <?php
              $exp = $sw['license_expiry'];
              $isExpired  = $exp && $exp < date('Y-m-d');
              $isExpiring = !$isExpired && $exp && $exp <= date('Y-m-d', strtotime('+30 days'));
            ?>
            <tr>
              <td class="fw-semibold"><?= View::e($sw['name']) ?></td>
              <td><code><?= View::e($sw['version'] ?? '—') ?></code></td>
              <td><span class="badge bg-secondary"><?= View::e(str_replace('_', ' ', $sw['license_type'])) ?></span></td>
              <td class="small">
                <?php if (!$exp): ?>
                  <span class="text-muted">Tidak ada</span>
                <?php elseif ($isExpired): ?>
                  <span class="text-danger fw-semibold"><?= date('d/m/Y', strtotime($exp)) ?> (Habis)</span>
                <?php elseif ($isExpiring): ?>
                  <span class="text-warning fw-semibold"><?= date('d/m/Y', strtotime($exp)) ?> (Segera Habis)</span>
                <?php else: ?>
                  <?= date('d/m/Y', strtotime($exp)) ?>
                <?php endif; ?>
              </td>
              <td class="small text-muted"><?= View::e($sw['vendor'] ?? '—') ?></td>
              <?php if ($canEdit): ?>
                <td class="text-end">
                  <a href="<?= APP_URL ?>/software/edit?id=<?= $sw['id'] ?>" class="btn btn-sm btn-outline-primary">
                    <i class="bi bi-pencil"></i>
                  </a>
                  <?php if ($role === 'admin'): ?>
                    <form method="POST" action="<?= APP_URL ?>/software/hapus" class="d-inline"
                          onsubmit="return confirm('Hapus software <?= View::e($sw['name']) ?>?')">
                      <?= Csrf::field() ?>
                      <input type="hidden" name="id" value="<?= $sw['id'] ?>">
                      <button class="btn btn-sm btn-outline-danger"><i class="bi bi-trash"></i></button>
                    </form>
                  <?php endif; ?>
                </td>
              <?php endif; ?>
            </tr>
          <?php endforeach; ?>
        <?php endif; ?>
      </tbody>
    </table>
  </div>
</div>
