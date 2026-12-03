<?php use App\Core\View; ?>
<div class="page-header d-flex align-items-center justify-content-between">
  <h1><i class="bi bi-journal-text me-2"></i>Log Aktivitas</h1>
</div>

<!-- Filter -->
<form method="GET" class="card mb-3">
  <div class="card-body d-flex gap-2 flex-wrap align-items-end">
    <div>
      <label class="form-label small mb-1">Kata Kunci</label>
      <input type="text" name="q" class="form-control form-control-sm" style="width:220px"
             placeholder="Nama / deskripsi…" value="<?= View::e($search) ?>">
    </div>
    <div>
      <label class="form-label small mb-1">Aksi</label>
      <select name="action" class="form-select form-select-sm" style="width:200px">
        <option value="">— Semua —</option>
        <?php foreach ($actions as $a): ?>
          <option value="<?= View::e($a) ?>" <?= $action === $a ? 'selected' : '' ?>><?= View::e($a) ?></option>
        <?php endforeach; ?>
      </select>
    </div>
    <div>
      <button class="btn btn-sm btn-primary"><i class="bi bi-search"></i> Filter</button>
      <a href="<?= APP_URL ?>/log-aktivitas" class="btn btn-sm btn-outline-secondary ms-1">Reset</a>
    </div>
    <span class="ms-auto text-muted align-self-center small"><?= $total ?> entri</span>
  </div>
</form>

<div class="card">
  <div class="table-responsive">
    <table class="table table-hover align-middle mb-0 table-sm">
      <thead class="table-light">
        <tr>
          <th>Waktu</th>
          <th>Pengguna</th>
          <th>Aksi</th>
          <th>Deskripsi</th>
          <th>IP</th>
        </tr>
      </thead>
      <tbody>
        <?php if (empty($logs)): ?>
          <tr><td colspan="5" class="text-center text-muted py-4">Tidak ada log ditemukan.</td></tr>
        <?php else: ?>
          <?php foreach ($logs as $l): ?>
            <tr>
              <td class="text-muted small text-nowrap">
                <?= date('d/m/Y H:i', strtotime($l['created_at'])) ?>
              </td>
              <td>
                <?php if ($l['user_name']): ?>
                  <span class="fw-semibold"><?= View::e($l['user_name']) ?></span>
                  <small class="text-muted"><?= View::e($l['username'] ?? '') ?></small>
                <?php else: ?>
                  <span class="text-muted">—</span>
                <?php endif; ?>
              </td>
              <td><code class="small"><?= View::e($l['action']) ?></code></td>
              <td class="small"><?= View::e($l['description'] ?? '') ?></td>
              <td class="text-muted small font-monospace"><?= View::e($l['ip_address'] ?? '') ?></td>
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
          <a class="page-link"
             href="?hal=<?= $p ?><?= $search ? '&q=' . urlencode($search) : '' ?><?= $action ? '&action=' . urlencode($action) : '' ?>">
            <?= $p ?>
          </a>
        </li>
      <?php endfor; ?>
    </ul>
  </nav>
<?php endif; ?>
