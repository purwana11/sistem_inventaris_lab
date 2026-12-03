<div class="page-header d-flex align-items-center justify-content-between">
  <h1><i class="bi bi-camera me-2"></i>Scanner QR Perangkat</h1>
  <a href="<?= APP_URL ?>/qr" class="btn btn-sm btn-outline-secondary">← Kembali ke Daftar QR</a>
</div>

<div class="card mx-auto" style="max-width: 540px;">
  <div class="card-body text-center">
    <p class="text-muted small mb-3">
      Arahkan kamera ke label QR Code perangkat untuk membuka halaman detail atau melaporkan kerusakan.
    </p>
    <div id="qr-reader" style="width:100%;"></div>
    <div id="qr-status" class="mt-3 small text-muted">Menunggu akses kamera…</div>
  </div>
</div>

<script src="https://unpkg.com/html5-qrcode@2.3.8/html5-qrcode.min.js"></script>
<script>
(function () {
  const statusEl = document.getElementById('qr-status');
  const appBase = <?= json_encode(APP_URL) ?>;

  function handleScan(decodedText) {
    try {
      const url = new URL(decodedText, window.location.origin);
      const kode = url.searchParams.get('kode');
      if (kode) {
        statusEl.innerHTML = '<span class="text-success fw-semibold">QR terbaca: ' + kode + '. Mengalihkan…</span>';
        window.location.href = appBase + '/aset/detail?kode=' + encodeURIComponent(kode);
        return;
      }
    } catch (e) {
      // Jika QR hanya berisi kode mentah (fallback)
      if (/^[A-Za-z0-9\-_]+$/.test(decodedText.trim())) {
        window.location.href = appBase + '/aset/detail?kode=' + encodeURIComponent(decodedText.trim());
        return;
      }
    }
    statusEl.innerHTML = '<span class="text-danger">QR tidak dikenali sebagai aset SIMLAB.</span>';
  }

  const scanner = new Html5QrcodeScanner('qr-reader', {
    fps: 10,
    qrbox: { width: 250, height: 250 }
  }, false);

  scanner.render(
    (decodedText) => {
      scanner.clear().catch(() => {});
      handleScan(decodedText);
    },
    () => {}
  );
  statusEl.textContent = 'Kamera aktif. Silakan pindai QR Code.';
})();
</script>
