<!-- Section Export Data -->
<div class="d-flex justify-content-between align-items-center mb-4">
    <h2 class="section-title">
        <i class="fas fa-file-export me-2"></i>
        Export Data Personel
    </h2>
    <div class="btn-group">
        <a href="export_form.php" class="btn btn-success">
            <i class="fas fa-cog me-2"></i>
            Pengaturan Export Lanjutan
        </a>
        <button type="button" class="btn btn-success dropdown-toggle dropdown-toggle-split" data-bs-toggle="dropdown" aria-expanded="false">
            <span class="visually-hidden">Toggle Dropdown</span>
        </button>
        <ul class="dropdown-menu dropdown-menu-end">
            <li>
                <form action="export_personel.php" method="POST" class="px-3 py-2">
                    <input type="hidden" name="matra[]" value="all">
                    <button type="submit" class="btn btn-link text-success w-100 text-start">
                        <i class="fas fa-file-excel me-2"></i>
                        Export Semua Data
                    </button>
                </form>
            </li>
            <li><hr class="dropdown-divider"></li>
            <li>
                <form action="export_personel.php" method="POST" class="px-3 py-2">
                    <input type="hidden" name="matra[]" value="tni_ad">
                    <button type="submit" class="btn btn-link text-success w-100 text-start">
                        <i class="fas fa-file-excel me-2"></i>
                        Export Data TNI AD
                    </button>
                </form>
            </li>
            <li>
                <form action="export_personel.php" method="POST" class="px-3 py-2">
                    <input type="hidden" name="matra[]" value="tni_au">
                    <button type="submit" class="btn btn-link text-success w-100 text-start">
                        <i class="fas fa-file-excel me-2"></i>
                        Export Data TNI AU
                    </button>
                </form>
            </li>
            <li>
                <form action="export_personel.php" method="POST" class="px-3 py-2">
                    <input type="hidden" name="matra[]" value="tni_al">
                    <button type="submit" class="btn btn-link text-success w-100 text-start">
                        <i class="fas fa-file-excel me-2"></i>
                        Export Data TNI AL
                    </button>
                </form>
            </li>
            <li>
                <form action="export_personel.php" method="POST" class="px-3 py-2">
                    <input type="hidden" name="matra[]" value="polri">
                    <button type="submit" class="btn btn-link text-success w-100 text-start">
                        <i class="fas fa-file-excel me-2"></i>
                        Export Data POLRI
                    </button>
                </form>
            </li>
        </ul>
    </div>
</div>

<!-- Quick Export Cards -->
<div class="row g-4 mb-4">
    <!-- Export Semua Data -->
    <div class="col-md-6">
        <div class="card h-100">
            <div class="card-body">
                <h5 class="card-title">
                    <i class="fas fa-users me-2"></i>
                    Semua Personel
                </h5>
                <p class="card-text text-muted mb-3">
                    Export data seluruh personel TNI-POLRI dalam format Excel
                </p>
                <form action="export_personel.php" method="POST">
                    <input type="hidden" name="matra[]" value="all">
                    <button type="submit" class="btn btn-success w-100">
                        <i class="fas fa-file-excel me-2"></i>
                        Export Semua Data
                    </button>
                </form>
            </div>
        </div>
    </div>

    <!-- Export Per Matra -->
    <div class="col-md-6">
        <div class="card h-100">
            <div class="card-body">
                <h5 class="card-title">
                    <i class="fas fa-shield-alt me-2"></i>
                    Export Per Matra
                </h5>
                <p class="card-text text-muted mb-3">
                    Pilih matra spesifik dan kustomisasi data yang akan di-export
                </p>
                <a href="export_form.php" class="btn btn-primary w-100">
                    <i class="fas fa-cog me-2"></i>
                    Pengaturan Export Lanjutan
                </a>
            </div>
        </div>
    </div>
</div>

<!-- Card Statistik Distribusi -->
<div class="row mb-4">
    <!-- TNI AD Card -->
    <div class="col-md-6 mb-3">
        <div class="card bg-white shadow-sm h-100">
            <div class="card-body d-flex align-items-center">
                <div class="rounded-circle bg-warning p-3 me-3">
                    <i class="fas fa-shield-alt text-white"></i>
                </div>
                <div>
                    <h3 class="mb-0"><?php echo isset($tni_ad_count) ? number_format($tni_ad_count) : '0'; ?></h3>
                    <div class="text-muted">TNI AD</div>
                </div>
                <form action="export_personel.php" method="POST" class="ms-auto">
                    <input type="hidden" name="matra[]" value="tni_ad">
                    <button type="submit" class="btn btn-outline-success btn-sm">
                        <i class="fas fa-file-export"></i>
                    </button>
                </form>
            </div>
        </div>
    </div>

    <!-- POLRI Card -->
    <div class="col-md-6 mb-3">
        <div class="card bg-white shadow-sm h-100">
            <div class="card-body d-flex align-items-center">
                <div class="rounded-circle bg-primary p-3 me-3">
                    <i class="fas fa-shield-alt text-white"></i>
                </div>
                <div>
                    <h3 class="mb-0"><?php echo isset($polri_count) ? number_format($polri_count) : '0'; ?></h3>
                    <div class="text-muted">POLRI</div>
                </div>
                <form action="export_personel.php" method="POST" class="ms-auto">
                    <input type="hidden" name="matra[]" value="polri">
                    <button type="submit" class="btn btn-outline-success btn-sm">
                        <i class="fas fa-file-export"></i>
                    </button>
                </form>
            </div>
        </div>
    </div>
</div>

<!-- Tambahkan CSS ini ke head -->
<style>
.dropdown-menu form {
    min-width: 200px;
}
.btn-link {
    text-decoration: none;
}
.btn-link:hover {
    background-color: #f8f9fa;
}
</style>