<?php
use App\Core\Auth;
use App\Core\Csrf;
use App\Core\View;

$canEdit = in_array(Auth::role(), ['admin', 'laboran'], true);
?>

<div class="page-header d-flex align-items-center justify-content-between">
  <h1><i class="bi bi-book me-2"></i>Kebutuhan Software per Mata Kuliah</h1>
  <a href="<?= APP_URL ?>/software" class="btn btn-sm btn-outline-secondary">← Kembali ke Daftar Software</a>
</div>

<div class="row g-3">
  <?php if ($canEdit): ?>
  <div class="col-lg-4">
    <div class="card mb-3">
      <div class="card-header fw-semibold">Tambah Mata Kuliah</div>
      <div class="card-body">
        <form method="POST" action="<?= APP_URL ?>/software/mata-kuliah/tambah">
          <?= Csrf::field() ?>
          <div class="mb-2">
            <label class="form-label small fw-semibold">Kode MK <span class="text-danger">*</span></label>
            <input type="text" name="code" class="form-control form-control-sm text-uppercase" placeholder="cth. MK006" required>
          </div>
          <div class="mb-2">
            <label class="form-label small fw-semibold">Nama Mata Kuliah <span class="text-danger">*</span></label>
            <input type="text" name="name" class="form-control form-control-sm" required>
          </div>
          <div class="mb-3">
            <label class="form-label small fw-semibold">Dosen Pengampu</label>
            <input type="text" name="lecturer" class="form-control form-control-sm">
          </div>
          <button type="submit" class="btn btn-sm btn-outline-primary w-100">Tambah Mata Kuliah</button>
        </form>
      </div>
    </div>

    <div class="card">
      <div class="card-header fw-semibold">Tambah Kebutuhan Software</div>
      <div class="card-body">
        <form method="POST" action="<?= APP_URL ?>/software/kebutuhan/simpan">
          <?= Csrf::field() ?>
          <div class="mb-2">
            <label class="form-label small fw-semibold">Mata Kuliah</label>
            <select name="course_id" class="form-select form-select-sm" required>
              <option value="">— Pilih Mata Kuliah —</option>
              <?php foreach ($courses as $c): ?>
                <option value="<?= $c['id'] ?>"><?= View::e($c['code'] . ' — ' . $c['name']) ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="mb-2">
            <label class="form-label small fw-semibold">Software Wajib</label>
            <select name="software_id" class="form-select form-select-sm" required>
              <option value="">— Pilih Software —</option>
              <?php foreach ($softwares as $sw): ?>
                <option value="<?= $sw['id'] ?>"><?= View::e($sw['name'] . ($sw['version'] ? ' v' . $sw['version'] : '')) ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="mb-3">
            <label class="form-label small fw-semibold">Catatan (opsional)</label>
            <input type="text" name="notes" class="form-control form-control-sm" placeholder="cth. Minimal versi 3.10">
          </div>
          <button type="submit" class="btn btn-sm btn-primary w-100">Simpan Kebutuhan</button>
        </form>
      </div>
    </div>
  </div>
  <?php endif; ?>

  <div class="<?= $canEdit ? 'col-lg-8' : 'col-12' ?>">
    <div class="card">
      <div class="card-header fw-semibold d-flex justify-content-between align-items-center">
        <span>Daftar Kebutuhan Software Mata Kuliah</span>
        <a href="<?= APP_URL ?>/software/belum-memenuhi" class="btn btn-sm btn-warning">Cek PC Belum Memenuhi</a>
      </div>
      <div class="table-responsive">
        <table class="table table-hover table-sm align-middle mb-0">
          <thead class="table-light">
            <tr>
              <th>Mata Kuliah</th>
              <th>Software Wajib</th>
              <th>Catatan</th>
              <?php if ($canEdit): ?><th class="text-end">Aksi</th><?php endif; ?>
            </tr>
          </thead>
          <tbody>
            <?php if (empty($requirements)): ?>
              <tr><td colspan="4" class="text-center text-muted py-4">Belum ada kebutuhan software mata kuliah.</td></tr>
            <?php else: ?>
              <?php foreach ($requirements as $req): ?>
                <tr>
                  <td>
                    <span class="badge bg-secondary"><?= View::e($req['course_code']) ?></span>
                    <span class="fw-semibold ms-1"><?= View::e($req['course_name']) ?></span>
                  </td>
                  <td><?= View::e($req['software_name']) ?> <?= $req['software_version'] ? '<small class="text-muted">v' . View::e($req['software_version']) . '</small>' : '' ?></td>
                  <td class="small text-muted"><?= View::e($req['notes'] ?? '—') ?></td>
                  <?php if ($canEdit): ?>
                    <td class="text-end">
                      <form method="POST" action="<?= APP_URL ?>/software/kebutuhan/hapus" class="d-inline"
                            onsubmit="return confirm('Hapus kebutuhan ini?')">
                        <?= Csrf::field() ?>
                        <input type="hidden" name="id" value="<?= $req['id'] ?>">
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
  </div>
</div>
