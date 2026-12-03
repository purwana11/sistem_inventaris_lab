<?php
use App\Core\Csrf;
use App\Core\View;
use App\Models\AssetModel;

$isEdit   = ($action === 'edit');
$assetRow = $assetRow ?? [];
$old      = $old      ?? [];
$errors   = $errors   ?? [];
$rooms    = $rooms    ?? [];
$formUrl  = APP_URL . '/inventaris/' . ($isEdit ? 'edit' : 'tambah');
?>

<div class="page-header">
  <h1>
    <i class="bi bi-<?= $isEdit ? 'pencil-square' : 'plus-circle' ?> me-2"></i>
    <?= $isEdit ? 'Edit Aset: ' . View::e($assetRow['code'] ?? '') : 'Tambah Aset Baru' ?>
  </h1>
</div>

<div class="card">
  <div class="card-body">
    <form method="POST" action="<?= $formUrl ?>" novalidate>
      <?= Csrf::field() ?>
      <?php if ($isEdit): ?>
        <input type="hidden" name="id" value="<?= $assetRow['id'] ?? '' ?>">
      <?php endif; ?>

      <div class="row g-3">

        <!-- ── Informasi Utama ── -->
        <div class="col-12"><h6 class="border-bottom pb-2 text-primary">Informasi Utama</h6></div>

        <div class="col-sm-6 col-md-4">
          <label class="form-label fw-semibold">Kode Inventaris <span class="text-danger">*</span></label>
          <input type="text" name="code"
                 class="form-control text-uppercase <?= !empty($errors['code']) ? 'is-invalid' : '' ?>"
                 value="<?= View::e($old['code'] ?? '') ?>" maxlength="50"
                 placeholder="cth. INV-001" required>
          <?php if (!empty($errors['code'])): ?>
            <div class="invalid-feedback"><?= View::e($errors['code'][0]) ?></div>
          <?php endif; ?>
        </div>

        <div class="col-sm-6 col-md-8">
          <label class="form-label fw-semibold">Nama Perangkat <span class="text-danger">*</span></label>
          <input type="text" name="name"
                 class="form-control <?= !empty($errors['name']) ? 'is-invalid' : '' ?>"
                 value="<?= View::e($old['name'] ?? '') ?>" maxlength="150" required>
          <?php if (!empty($errors['name'])): ?>
            <div class="invalid-feedback"><?= View::e($errors['name'][0]) ?></div>
          <?php endif; ?>
        </div>

        <div class="col-sm-6 col-md-4">
          <label class="form-label fw-semibold">Kategori <span class="text-danger">*</span></label>
          <select name="category" class="form-select <?= !empty($errors['category']) ? 'is-invalid' : '' ?>" required>
            <option value="">— Pilih —</option>
            <?php foreach (AssetModel::CATEGORIES as $cat): ?>
              <option value="<?= $cat ?>" <?= ($old['category'] ?? '') === $cat ? 'selected' : '' ?>><?= ucfirst($cat) ?></option>
            <?php endforeach; ?>
          </select>
          <?php if (!empty($errors['category'])): ?>
            <div class="invalid-feedback"><?= View::e($errors['category'][0]) ?></div>
          <?php endif; ?>
        </div>

        <div class="col-sm-6 col-md-4">
          <label class="form-label fw-semibold">Merek</label>
          <input type="text" name="brand" class="form-control"
                 value="<?= View::e($old['brand'] ?? '') ?>" maxlength="100">
        </div>

        <div class="col-sm-6 col-md-4">
          <label class="form-label fw-semibold">Model</label>
          <input type="text" name="model" class="form-control"
                 value="<?= View::e($old['model'] ?? '') ?>" maxlength="100">
        </div>

        <div class="col-sm-6 col-md-4">
          <label class="form-label fw-semibold">Nomor Seri</label>
          <input type="text" name="serial_number" class="form-control"
                 value="<?= View::e($old['serial_number'] ?? '') ?>" maxlength="100">
        </div>

        <!-- ── Spesifikasi ── -->
        <div class="col-12 mt-2"><h6 class="border-bottom pb-2 text-primary">Spesifikasi (opsional)</h6></div>

        <div class="col-sm-6 col-md-4">
          <label class="form-label fw-semibold">Prosesor</label>
          <input type="text" name="processor" class="form-control"
                 value="<?= View::e($old['processor'] ?? '') ?>" maxlength="150"
                 placeholder="cth. Intel Core i5-9400">
        </div>

        <div class="col-sm-6 col-md-4">
          <label class="form-label fw-semibold">RAM</label>
          <input type="text" name="ram" class="form-control"
                 value="<?= View::e($old['ram'] ?? '') ?>" maxlength="50"
                 placeholder="cth. 8 GB DDR4">
        </div>

        <div class="col-sm-6 col-md-4">
          <label class="form-label fw-semibold">Penyimpanan</label>
          <input type="text" name="storage" class="form-control"
                 value="<?= View::e($old['storage'] ?? '') ?>" maxlength="100"
                 placeholder="cth. SSD 256 GB">
        </div>

        <div class="col-sm-6 col-md-4">
          <label class="form-label fw-semibold">Sistem Operasi</label>
          <input type="text" name="os" class="form-control"
                 value="<?= View::e($old['os'] ?? '') ?>" maxlength="100"
                 placeholder="cth. Windows 11 Pro">
        </div>

        <!-- ── Lokasi ── -->
        <div class="col-12 mt-2"><h6 class="border-bottom pb-2 text-primary">Lokasi</h6></div>

        <div class="col-sm-6 col-md-4">
          <label class="form-label fw-semibold">Ruangan</label>
          <select name="room_id" class="form-select">
            <option value="">— Tidak ada —</option>
            <?php foreach ($rooms as $r): ?>
              <option value="<?= $r['id'] ?>" <?= (int)($old['room_id'] ?? 0) === (int)$r['id'] ? 'selected' : '' ?>>
                <?= View::e($r['code'] . ' — ' . $r['name']) ?>
              </option>
            <?php endforeach; ?>
          </select>
        </div>

        <div class="col-sm-6 col-md-4">
          <label class="form-label fw-semibold">Nomor Meja/PC</label>
          <input type="text" name="desk_number" class="form-control"
                 value="<?= View::e($old['desk_number'] ?? '') ?>" maxlength="20"
                 placeholder="cth. K01">
        </div>

        <div class="col-sm-6 col-md-2">
          <label class="form-label fw-semibold">Posisi X (denah)</label>
          <input type="number" name="layout_x" class="form-control"
                 value="<?= View::e($old['layout_x'] ?? '') ?>" min="0" max="99">
        </div>

        <div class="col-sm-6 col-md-2">
          <label class="form-label fw-semibold">Posisi Y (denah)</label>
          <input type="number" name="layout_y" class="form-control"
                 value="<?= View::e($old['layout_y'] ?? '') ?>" min="0" max="99">
        </div>

        <!-- ── Pembelian & Garansi ── -->
        <div class="col-12 mt-2"><h6 class="border-bottom pb-2 text-primary">Pembelian & Garansi</h6></div>

        <div class="col-sm-6 col-md-4">
          <label class="form-label fw-semibold">Tanggal Pembelian</label>
          <input type="date" name="purchase_date"
                 class="form-control <?= !empty($errors['purchase_date']) ? 'is-invalid' : '' ?>"
                 value="<?= View::e($old['purchase_date'] ?? '') ?>">
          <?php if (!empty($errors['purchase_date'])): ?>
            <div class="invalid-feedback"><?= View::e($errors['purchase_date'][0]) ?></div>
          <?php endif; ?>
        </div>

        <div class="col-sm-6 col-md-4">
          <label class="form-label fw-semibold">Akhir Garansi</label>
          <input type="date" name="warranty_end"
                 class="form-control <?= !empty($errors['warranty_end']) ? 'is-invalid' : '' ?>"
                 value="<?= View::e($old['warranty_end'] ?? '') ?>">
          <?php if (!empty($errors['warranty_end'])): ?>
            <div class="invalid-feedback"><?= View::e($errors['warranty_end'][0]) ?></div>
          <?php endif; ?>
        </div>

        <!-- ── Status ── -->
        <div class="col-12 mt-2"><h6 class="border-bottom pb-2 text-primary">Status & Kondisi</h6></div>

        <div class="col-sm-6 col-md-4">
          <label class="form-label fw-semibold">Kondisi <span class="text-danger">*</span></label>
          <select name="condition" class="form-select <?= !empty($errors['condition']) ? 'is-invalid' : '' ?>" required>
            <?php foreach (AssetModel::CONDITIONS as $c): ?>
              <option value="<?= $c ?>" <?= ($old['condition'] ?? 'baik') === $c ? 'selected' : '' ?>><?= ucfirst($c) ?></option>
            <?php endforeach; ?>
          </select>
          <?php if (!empty($errors['condition'])): ?>
            <div class="invalid-feedback"><?= View::e($errors['condition'][0]) ?></div>
          <?php endif; ?>
        </div>

        <div class="col-sm-6 col-md-4">
          <label class="form-label fw-semibold">Status</label>
          <select name="status" class="form-select">
            <?php foreach (AssetModel::STATUSES as $s): ?>
              <option value="<?= $s ?>" <?= ($old['status'] ?? 'aktif') === $s ? 'selected' : '' ?>><?= ucfirst($s) ?></option>
            <?php endforeach; ?>
          </select>
        </div>

        <!-- Keterangan -->
        <div class="col-12">
          <label class="form-label fw-semibold">Keterangan Tambahan</label>
          <textarea name="notes" class="form-control" rows="3"><?= View::e($old['notes'] ?? '') ?></textarea>
        </div>

        <!-- Tombol -->
        <div class="col-12 d-flex gap-2 mt-2">
          <button type="submit" class="btn btn-primary">
            <i class="bi bi-check-lg me-1"></i><?= $isEdit ? 'Simpan Perubahan' : 'Tambah Aset' ?>
          </button>
          <a href="<?= APP_URL ?>/inventaris" class="btn btn-outline-secondary">Batal</a>
        </div>

      </div><!-- /.row -->
    </form>
  </div>
</div>
