<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once '../../includes/auth.php';

// Cek jika user sudah login dan adalah admin
if (!isLoggedIn() || !isAdmin()) {
    header('Location: ../../auth/login.php');
    exit();
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Export Data Personel - Sistem Personel TNI-POLRI</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
</head>
<body>
    <?php include '../../templates/admin-header.php'; ?>

    <div class="container mt-4">
        <div class="row">
            <div class="col-12">
                <div class="card">
                    <div class="card-header">
                        <h5 class="card-title mb-0">
                            <i class="fas fa-file-export me-2"></i>
                            Export Data Jumlah Personel
                        </h5>
                    </div>
                    <div class="card-body">
                        <?php if (isset($_SESSION['error'])): ?>
                            <div class="alert alert-danger">
                                <?php 
                                echo $_SESSION['error'];
                                unset($_SESSION['error']);
                                ?>
                            </div>
                        <?php endif; ?>

                        <div class="alert alert-info">
                            <i class="fas fa-info-circle me-2"></i>
                            Pilih matra personel yang ingin Anda export datanya. Data akan mencakup pangkat dan jumlah personel untuk setiap kategori yang dipilih.
                        </div>

                        <form id="exportForm" method="POST" action="export_handler.php">
                            <div class="card mb-3">
                                <div class="card-header bg-primary text-white">
                                    <i class="fas fa-check-square me-1"></i> Pilih Matra
                                </div>
                                <div class="card-body">
                                    <!-- Filter Matra Section -->
                                    <div class="form-check mb-3">
                                        <input class="form-check-input" type="checkbox" id="tni_all" name="matra[]" value="tni_all">
                                        <label class="form-check-label fw-bold" for="tni_all">
                                            TNI (Semua)
                                        </label>
                                    </div>

                                    <!-- Individual Matra Options -->
                                    <div class="ms-4">
                                        <div class="form-check mb-2">
                                            <input class="form-check-input matra-checkbox" type="checkbox" id="tni_ad" name="matra[]" value="AD">
                                            <label class="form-check-label" for="tni_ad">
                                                TNI AD
                                            </label>
                                        </div>
                                        <div class="form-check mb-2">
                                            <input class="form-check-input matra-checkbox" type="checkbox" id="tni_au" name="matra[]" value="AU">
                                            <label class="form-check-label" for="tni_au">
                                                TNI AU
                                            </label>
                                        </div>
                                        <div class="form-check mb-2">
                                            <input class="form-check-input matra-checkbox" type="checkbox" id="tni_al" name="matra[]" value="AL">
                                            <label class="form-check-label" for="tni_al">
                                                TNI AL
                                            </label>
                                        </div>
                                        <div class="form-check mb-2">
                                            <input class="form-check-input" type="checkbox" id="polri" name="matra[]" value="POLRI">
                                            <label class="form-check-label" for="polri">
                                                POLRI
                                            </label>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <div class="d-flex align-items-center">
                                <button type="submit" class="btn btn-success" id="exportButton">
                                    <i class="fas fa-file-excel me-2"></i>
                                    Export ke Excel
                                </button>
                                <div class="spinner-border text-success ms-2 d-none" id="exportSpinner" role="status">
                                    <span class="visually-hidden">Loading...</span>
                                </div>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const tniAllCheckbox = document.getElementById('tni_all');
            const tniCheckboxes = document.querySelectorAll('.matra-checkbox');
            const polriCheckbox = document.getElementById('polri');
            const exportForm = document.getElementById('exportForm');
            const exportButton = document.getElementById('exportButton');
            const exportSpinner = document.getElementById('exportSpinner');

            // Handler untuk checkbox "TNI (Semua)"
            tniAllCheckbox.addEventListener('change', function() {
                if (this.checked) {
                    // Nonaktifkan dan uncheck checkbox TNI individual
                    tniCheckboxes.forEach(checkbox => {
                        checkbox.checked = false;
                        checkbox.disabled = true;
                    });
                    // Nonaktifkan dan uncheck POLRI
                    polriCheckbox.checked = false;
                    polriCheckbox.disabled = true;
                } else {
                    // Aktifkan kembali semua checkbox
                    tniCheckboxes.forEach(checkbox => {
                        checkbox.disabled = false;
                    });
                    polriCheckbox.disabled = false;
                }
            });

            // Handler untuk POLRI checkbox
            polriCheckbox.addEventListener('change', function() {
                if (this.checked) {
                    // Nonaktifkan dan uncheck TNI (Semua)
                    tniAllCheckbox.checked = false;
                    tniAllCheckbox.disabled = true;
                    // Nonaktifkan dan uncheck checkbox TNI individual
                    tniCheckboxes.forEach(checkbox => {
                        checkbox.checked = false;
                        checkbox.disabled = true;
                    });
                } else {
                    // Aktifkan kembali semua checkbox
                    tniAllCheckbox.disabled = false;
                    tniCheckboxes.forEach(checkbox => {
                        checkbox.disabled = false;
                    });
                }
            });

            // Handler untuk checkbox TNI individual
            tniCheckboxes.forEach(checkbox => {
                checkbox.addEventListener('change', function() {
                    if (this.checked) {
                        // Jika ada TNI individual yang dicentang
                        tniAllCheckbox.checked = false;
                        tniAllCheckbox.disabled = true;
                        polriCheckbox.checked = false;
                        polriCheckbox.disabled = true;
                    } else {
                        // Jika tidak ada TNI individual yang dicentang
                        const anyTniChecked = Array.from(tniCheckboxes).some(cb => cb.checked);
                        if (!anyTniChecked) {
                            tniAllCheckbox.disabled = false;
                            polriCheckbox.disabled = false;
                        }
                    }
                });
            });

            // Validasi form sebelum submit
            exportForm.addEventListener('submit', function(e) {
                const checkedBoxes = document.querySelectorAll('input[name="matra[]"]:checked');
                
                if (checkedBoxes.length === 0) {
                    e.preventDefault();
                    alert('Silakan pilih minimal satu matra untuk di-export');
                    return;
                }

                exportButton.disabled = true;
                exportSpinner.classList.remove('d-none');
            });
        });
    </script>
</body>
</html>