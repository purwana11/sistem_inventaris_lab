<?php
use App\Core\Auth;
use App\Core\Csrf;
use App\Core\View;
use App\Models\SoftwareModel;

$canEdit = in_array(Auth::role(), ['admin', 'laboran'], true);
?>

<div class="page-header d-flex align-items-center justify-content-between">
  <h1><i class="bi bi-check2-square me-2"></i>Checklist Software Per Komputer</h1>
  <a href="<?= APP_URL ?>/software" class="btn btn-sm btn-outline-secondary">← Kembali</a>
</div>

<!-- Filter Ruangan & Komputer -->
<form method="GET" class="card mb-3">
  <div class="card-body row g-2 align-items-end">
    <div class="col-sm-4">
      <label class="form-label small mb-1">Ruangan</label>
      <select name="room_id" class="form-select form-select-sm" onchange="this.form.submit()">
        <option value="">— Semua Ruangan —</option>
        <?php foreach ($rooms as $r): ?>
          <option value="<?= $r['id'] ?>" <?= (int)$roomId === (int)$r['id'] ? 'selected' : '' ?>>
            <?= View::e($r['code'] . ' — ' . $r['name']) ?>
          </option>
        <?php endforeach; ?>
      </select>
    </div>
    <div class="col-sm-5">
      <label class="form-label small mb-1">Komputer (PC / Laptop)</label>
      <select name="asset_id" class="form-select form-select-sm" onchange="this.form.submit()">
        <?php if (empty($computers)): ?>
          <option value="">— Tidak ada PC/Laptop —</option>
        <?php else: ?>
          <?php foreach ($computers as $c): ?>
            <option value="<?= $c['id'] ?>" <?= ($selectedAsset && (int)$selectedAsset['id'] === (int)$c['id']) ? 'selected' : '' ?>>
              <?= View::e($c['code'] . ' — ' . $c['name'] . ($c['room_code'] ? ' (' . $c['room_code'] . ')' : '')) ?>
            </option>
          <?php endforeach; ?>
        <?php endif; ?>
      </select>
    </div>
    <div class="col-auto">
      <button class="btn btn-sm btn-primary">Tampilkan</button>
    </div>
  </div>
</form>

<!-- Aksi Massal Per Ruangan -->
<?php if ($canEdit && !empty($roomId)): ?>
<div class="card mb-3 border-success">
  <div class="card-header bg-success-subtle fw-semibold text-success-emphasis">
    <i class="bi bi-lightning-charge me-1"></i>Aksi Massal: Tandai Software Terpasang untuk Semua PC di Ruangan Ini
  </div>
  <div class="card-body">
    <form method="POST" action="<?= APP_URL ?>/software/checklist/massal" class="row g-2 align-items-end">
      <?= Csrf::field() ?>
      <input type="hidden" name="room_id" value="<?= (int)$roomId ?>">
      <div class="col-sm-5">
        <label class="form-label small mb-1">Pilih Software</label>
        <select name="software_id" class="form-select form-select-sm" required>
          <option value="">— Pilih Software —</option>
          <?php foreach ($softwares as $sw): ?>
            <option value="<?= $sw['id'] ?>"><?= View::e($sw['name'] . ($sw['version'] ? ' v' . $sw['version'] : '')) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="col-sm-4">
        <label class="form-label small mb-1">Versi Terpasang (opsional)</label>
        <input type="text" name="installed_version" class="form-control form-control-sm" placeholder="cth. 3.12">
      </div>
      <div class="col-sm-3">
        <button type="submit" class="btn btn-success btn-sm w-100">
          <i class="bi bi-check-all me-1"></i>Terapkan ke Ruangan
        </button>
      </div>
    </form>
  </div>
</div>
<?php endif; ?>

<?php if (!$selectedAsset): ?>
  <div class="alert alert-info">Pilih ruangan atau komputer untuk melihat checklist software.</div>
<?php else: ?>
  <form method="POST" action="<?= APP_URL ?>/software/checklist/simpan" class="card">
    <?= Csrf::field() ?>
    <input type="hidden" name="asset_id" value="<?= $selectedAsset['id'] ?>">
    <input type="hidden" name="room_id" value="<?= (int)$roomId ?>">

    <div class="card-header fw-semibold d-flex justify-content-between align-items-center">
      <span>Checklist untuk: <code><?= View::e($selectedAsset['code']) ?></code> — <?= View::e($selectedAsset['name']) ?></span>
      <?php if ($canEdit): ?>
        <button type="submit" class="btn btn-sm btn-primary"><i class="bi bi-save me-1"></i>Simpan Checklist</button>
      <?php endif; ?>
    </div>
    <div class="table-responsive">
      <table class="table table-sm align-middle mb-0">
        <thead class="table-light">
          <tr>
            <th>Software</th>
            <th style="width:170px">Status</th>
            <th style="width:130px">Versi Terpasang</th>
            <th style="width:140px">Tgl Instalasi</th>
            <th>Catatan</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($checklist as $row): ?>
            <?php
              $swId   = $row['software_id'];
              $status = $row['install_status'] ?? 'belum_terpasang';
            ?>
            <tr>
              <td>
                <strong><?= View::e($row['software_name']) ?></strong>
                <?= $row['latest_version'] ? '<small class="text-muted">(v' . View::e($row['latest_version']) . ')</small>' : '' ?>
              </td>
              <td>
                <select name="install_status[<?= $swId ?>]" class="form-select form-select-sm" <?= !$canEdit ? 'disabled' : '' ?>>
                  <?php foreach (SoftwareModel::INSTALL_STATUSES as $st): ?>
                    <option value="<?= $st ?>" <?= $status === $st ? 'selected' : '' ?>>
                      <?= str_replace('_', ' ', ucfirst($st)) ?>
                    </option>
                  <?php endforeach; ?>
                </select>
              </td>
              <td>
                <input type="text" name="installed_version[<?= $swId ?>]" class="form-control form-control-sm"
                       value="<?= View::e($row['installed_version'] ?? '') ?>" <?= !$canEdit ? 'disabled' : '' ?>>
              </td>
              <td>
                <input type="date" name="install_date[<?= $swId ?>]" class="form-control form-control-sm"
                       value="<?= View::e($row['install_date'] ?? '') ?>" <?= !$canEdit ? 'disabled' : '' ?>>
              </td>
              <td>
                <input type="text" name="notes[<?= $swId ?>]" class="form-control form-control-sm"
                       value="<?= View::e($row['notes'] ?? '') ?>" <?= !$canEdit ? 'disabled' : '' ?>>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
    <?php if ($canEdit): ?>
      <div class="card-footer text-end">
        <button type="submit" class="btn btn-sm btn-primary"><i class="bi bi-save me-1"></i>Simpan Checklist</button>
      </div>
    <?php endif; ?>
  </form>
<?php endif; ?>
