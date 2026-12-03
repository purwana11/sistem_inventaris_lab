<?php
use App\Core\Csrf;
use App\Core\View;
use App\Models\MaintenanceModel;

$isEdit  = ($action === 'edit');
$logRow  = $logRow ?? [];
$old     = $old ?? [];
$errors  = $errors ?? [];
$formUrl = APP_URL . '/pemeliharaan/catatan/' . ($isEdit ? 'edit' : 'tambah');

$typeLabels = [
    'pemeriksaan_berkala'  => 'Pemeriksaan Berkala',
    'perbaikan'            => 'Perbaikan',
    'instalasi_ulang'      => 'Instalasi Ulang',
    'penggantian_komponen' => 'Penggantian Komponen',
];
?>

<div class="page-header d-flex align-items-center justify-content-between">
  <h1><i class="bi bi-wrench me-2"></i><?= $isEdit ? 'Edit Catatan Pemeliharaan' : 'Catat Pemeliharaan / Perbaikan' ?></h1>
  <a href="<?= APP_URL ?>/pemeliharaan" class="btn btn-sm btn-outline-secondary">← Kembali</a>
</div>

<?php if (!empty($errors['stock'])): ?>
  <div class="alert alert-danger"><?= View::e($errors['stock'][0]) ?></div>
<?php endif; ?>

<div class="card">
  <div class="card-body">
    <form method="POST" action="<?= $formUrl ?>" novalidate>
      <?= Csrf::field() ?>
      <?php if ($isEdit): ?>
        <input type="hidden" name="id" value="<?= $logRow['id'] ?? '' ?>">
      <?php endif; ?>

      <div class="row g-3">
        <div class="col-md-6">
          <label class="form-label fw-semibold">Perangkat <span class="text-danger">*</span></label>
          <select name="asset_id" class="form-select <?= !empty($errors['asset_id']) ? 'is-invalid' : '' ?>" required>
            <option value="">— Pilih Perangkat —</option>
            <?php foreach ($assets as $a): ?>
              <option value="<?= $a['id'] ?>" <?= (int)($old['asset_id'] ?? 0) === (int)$a['id'] ? 'selected' : '' ?>>
                <?= View::e($a['code'] . ' — ' . $a['name'] . ($a['room_code'] ? ' (' . $a['room_code'] . ')' : '')) ?>
              </option>
            <?php endforeach; ?>
          </select>
          <?php if (!empty($errors['asset_id'])): ?>
            <div class="invalid-feedback"><?= View::e($errors['asset_id'][0]) ?></div>
          <?php endif; ?>
        </div>

        <div class="col-md-3">
          <label class="form-label fw-semibold">Jenis Tindakan <span class="text-danger">*</span></label>
          <select name="type" class="form-select <?= !empty($errors['type']) ? 'is-invalid' : '' ?>" required>
            <?php foreach ($typeLabels as $k => $lbl): ?>
              <option value="<?= $k ?>" <?= ($old['type'] ?? '') === $k ? 'selected' : '' ?>><?= $lbl ?></option>
            <?php endforeach; ?>
          </select>
        </div>

        <div class="col-md-3">
          <label class="form-label fw-semibold">Tanggal <span class="text-danger">*</span></label>
          <input type="date" name="maintenance_date"
                 class="form-control <?= !empty($errors['maintenance_date']) ? 'is-invalid' : '' ?>"
                 value="<?= View::e($old['maintenance_date'] ?? date('Y-m-d')) ?>" required>
        </div>

        <div class="col-md-4">
          <label class="form-label fw-semibold">Jadwal Terkait (opsional)</label>
          <select name="schedule_id" class="form-select">
            <option value="">— Tidak ada —</option>
            <?php foreach ($schedules as $s): ?>
              <option value="<?= $s['id'] ?>" <?= (int)($old['schedule_id'] ?? 0) === (int)$s['id'] ? 'selected' : '' ?>>
                <?= View::e(date('d/m/Y', strtotime($s['scheduled_at'])) . ' — ' . $s['title']) ?>
              </option>
            <?php endforeach; ?>
          </select>
        </div>

        <div class="col-md-4">
          <label class="form-label fw-semibold">Tiket Kerusakan Terkait (opsional)</label>
          <select name="damage_report_id" class="form-select">
            <option value="">— Tidak ada —</option>
            <?php foreach ($openReports as $rep): ?>
              <option value="<?= $rep['id'] ?>" <?= (int)($old['damage_report_id'] ?? 0) === (int)$rep['id'] ? 'selected' : '' ?>>
                <?= View::e($rep['ticket_code'] . ' (' . $rep['asset_code'] . ')') ?>
              </option>
            <?php endforeach; ?>
          </select>
        </div>

        <div class="col-md-4">
          <label class="form-label fw-semibold">Teknisi</label>
          <select name="technician_id" class="form-select">
            <?php foreach ($technicians as $t): ?>
              <option value="<?= $t['id'] ?>" <?= (int)($old['technician_id'] ?? 0) === (int)$t['id'] ? 'selected' : '' ?>>
                <?= View::e($t['name']) ?>
              </option>
            <?php endforeach; ?>
          </select>
        </div>

        <div class="col-12">
          <label class="form-label fw-semibold">Tindakan yang Dilakukan <span class="text-danger">*</span></label>
          <textarea name="description" rows="3"
                    class="form-control <?= !empty($errors['description']) ? 'is-invalid' : '' ?>"
                    required><?= View::e($old['description'] ?? '') ?></textarea>
          <?php if (!empty($errors['description'])): ?>
            <div class="invalid-feedback"><?= View::e($errors['description'][0]) ?></div>
          <?php endif; ?>
        </div>

        <div class="col-md-4">
          <label class="form-label fw-semibold">Hasil <span class="text-danger">*</span></label>
          <select name="result" class="form-select">
            <?php foreach (MaintenanceModel::LOG_RESULTS as $res): ?>
              <option value="<?= $res ?>" <?= ($old['result'] ?? 'berhasil') === $res ? 'selected' : '' ?>>
                <?= str_replace('_', ' ', ucfirst($res)) ?>
              </option>
            <?php endforeach; ?>
          </select>
        </div>

        <div class="col-md-4">
          <label class="form-label fw-semibold">Biaya Jasa / Lainnya (Rp)</label>
          <input type="number" name="cost" step="0.01" min="0"
                 class="form-control <?= !empty($errors['cost']) ? 'is-invalid' : '' ?>"
                 value="<?= View::e($old['cost'] ?? 0) ?>">
        </div>

        <div class="col-md-4 d-flex flex-column justify-content-end">
          <div class="form-check">
            <input class="form-check-input" type="checkbox" name="resolve_ticket" value="1" id="resolveTicket" checked>
            <label class="form-check-label small" for="resolveTicket">
              Tandai tiket kerusakan terkait sebagai <strong>selesai</strong>
            </label>
          </div>
          <div class="form-check">
            <input class="form-check-input" type="checkbox" name="set_asset_good" value="1" id="setAssetGood" checked>
            <label class="form-check-label small" for="setAssetGood">
              Ubah kondisi perangkat ke <strong>baik</strong> (jika berhasil)
            </label>
          </div>
        </div>

        <!-- Pemakaian Sparepart -->
        <div class="col-12 mt-3">
          <div class="d-flex justify-content-between align-items-center border-bottom pb-2 mb-2">
            <h6 class="mb-0 text-primary">Sparepart yang Dipakai (otomatis kurangi stok)</h6>
            <button type="button" class="btn btn-sm btn-outline-primary" id="addPartBtn">
              <i class="bi bi-plus-lg me-1"></i>Tambah Komponen
            </button>
          </div>
          <div id="partsContainer" class="d-flex flex-column gap-2">
            <?php foreach ($selectedParts as $spRow): ?>
              <div class="row g-2 align-items-center part-row">
                <div class="col-sm-7">
                  <select name="sparepart_id[]" class="form-select form-select-sm">
                    <option value="">— Pilih Sparepart —</option>
                    <?php foreach ($spareparts as $sp): ?>
                      <option value="<?= $sp['id'] ?>" <?= (int)$spRow['sparepart_id'] === (int)$sp['id'] ? 'selected' : '' ?>>
                        <?= View::e($sp['code'] . ' — ' . $sp['name'] . ' (Stok: ' . $sp['stock'] . ' ' . $sp['unit'] . ')') ?>
                      </option>
                    <?php endforeach; ?>
                  </select>
                </div>
                <div class="col-sm-3">
                  <input type="number" name="qty[]" class="form-control form-control-sm" min="1" value="<?= (int)$spRow['quantity'] ?>" placeholder="Jumlah">
                </div>
                <div class="col-sm-2">
                  <button type="button" class="btn btn-sm btn-outline-danger remove-part"><i class="bi bi-x-lg"></i></button>
                </div>
              </div>
            <?php endforeach; ?>
          </div>
        </div>

        <div class="col-12">
          <label class="form-label fw-semibold">Catatan Tambahan</label>
          <textarea name="notes" rows="2" class="form-control"><?= View::e($old['notes'] ?? '') ?></textarea>
        </div>

        <div class="col-12 d-flex gap-2">
          <button type="submit" class="btn btn-primary">
            <i class="bi bi-check-lg me-1"></i><?= $isEdit ? 'Simpan Perubahan' : 'Simpan Catatan' ?>
          </button>
          <a href="<?= APP_URL ?>/pemeliharaan" class="btn btn-outline-secondary">Batal</a>
        </div>
      </div>
    </form>
  </div>
</div>

<template id="partRowTpl">
  <div class="row g-2 align-items-center part-row">
    <div class="col-sm-7">
      <select name="sparepart_id[]" class="form-select form-select-sm">
        <option value="">— Pilih Sparepart —</option>
        <?php foreach ($spareparts as $sp): ?>
          <option value="<?= $sp['id'] ?>">
            <?= View::e($sp['code'] . ' — ' . $sp['name'] . ' (Stok: ' . $sp['stock'] . ' ' . $sp['unit'] . ')') ?>
          </option>
        <?php endforeach; ?>
      </select>
    </div>
    <div class="col-sm-3">
      <input type="number" name="qty[]" class="form-control form-control-sm" min="1" value="1" placeholder="Jumlah">
    </div>
    <div class="col-sm-2">
      <button type="button" class="btn btn-sm btn-outline-danger remove-part"><i class="bi bi-x-lg"></i></button>
    </div>
  </div>
</template>

<script>
(function () {
  const container = document.getElementById('partsContainer');
  const tpl = document.getElementById('partRowTpl');
  document.getElementById('addPartBtn').addEventListener('click', () => {
    container.appendChild(tpl.content.cloneNode(true));
  });
  container.addEventListener('click', (e) => {
    if (e.target.closest('.remove-part')) {
      e.target.closest('.part-row').remove();
    }
  });
})();
</script>
