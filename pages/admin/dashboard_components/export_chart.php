<!-- Tombol Export -->
<div class="mb-4">
  <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#exportModal">
    <i class="fas fa-file-export me-2"></i>Export Data Personel
  </button>
</div>

<!-- Modal Export -->
<div class="modal fade" id="exportModal" tabindex="-1" aria-labelledby="exportModalLabel" aria-hidden="true">
  <div class="modal-dialog">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title" id="exportModalLabel">Export Data Personel</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
      </div>
      <form action="export_handler.php" method="POST">
        <div class="modal-body">
          <div class="mb-3">
            <label class="form-label">Pilih Jenis Export</label>
            <div class="form-check mb-2">
              <input class="form-check-input" type="radio" name="export_type" id="exportFull" value="full" checked>
              <label class="form-check-label" for="exportFull">
                Export Data Personel Lengkap
              </label>
            </div>
            <div class="form-check">
              <input class="form-check-input" type="radio" name="export_type" id="exportSummary" value="summary">
              <label class="form-check-label" for="exportSummary">
                Export Ringkasan Jumlah Personel per Pangkat
              </label>
            </div>
          </div>
          
          <div id="matraFilter" class="mb-3">
            <label class="form-label">Pilih Jenis Personel untuk Ekspor</label>
            
            <!-- Pilihan TNI Semua -->
            <div class="form-check">
              <input class="form-check-input" type="radio" name="personnel_type" value="tni" id="exportTNI">
              <label class="form-check-label" for="exportTNI">Export TNI (Semua)</label>
            </div>
            
            <!-- Pilihan TNI per Matra -->
            <div class="form-check">
              <input class="form-check-input" type="radio" name="personnel_type" value="tni_ad" id="exportTNIAD">
              <label class="form-check-label" for="exportTNIAD">Export TNI AD</label>
            </div>
            <div class="form-check">
              <input class="form-check-input" type="radio" name="personnel_type" value="tni_au" id="exportTNIAU">
              <label class="form-check-label" for="exportTNIAU">Export TNI AU</label>
            </div>
            <div class="form-check">
              <input class="form-check-input" type="radio" name="personnel_type" value="tni_al" id="exportTNIAL">
              <label class="form-check-label" for="exportTNIAL">Export TNI AL</label>
            </div>
            
            <!-- Pilihan POLRI -->
            <div class="form-check">
              <input class="form-check-input" type="radio" name="personnel_type" value="polri" id="exportPOLRI">
              <label class="form-check-label" for="exportPOLRI">Export POLRI</label>
            </div>
            
            <!-- Pilihan Semua -->
            <div class="form-check">
              <input class="form-check-input" type="radio" name="personnel_type" value="all" id="exportAll" checked>
              <label class="form-check-label" for="exportAll">Export TNI & POLRI</label>
            </div>
          </div>
        </div>
        <div class="modal-footer">
          <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
          <button type="submit" class="btn btn-primary">Export</button>
        </div>
      </form>
    </div>
  </div>
</div>

<!-- Grafik Distribusi -->
<div class="card mb-4">
  <div class="card-header">
    <h6 class="m-0 font-weight-bold text-primary">Distribusi Personel per Matra</h6>
  </div>
  <div class="card-body">
    <canvas id="matraChart"></canvas>
  </div>
</div>