@extends('layouts.admin')

@section('content')
<div class="container-fluid px-4">
    <h1 class="mt-4">Export Data Jumlah Personel</h1>
    <ol class="breadcrumb mb-4">
        <li class="breadcrumb-item"><a href="{{ route('admin.dashboard') }}">Dashboard</a></li>
        <li class="breadcrumb-item active">Export Data Jumlah Personel</li>
    </ol>

    <!-- Card Export -->
    <div class="card mb-4">
        <div class="card-header">
            <i class="fas fa-file-export me-1"></i>
            Export Data Jumlah Personel Per Pangkat
        </div>
        <div class="card-body">
            <div class="alert alert-info">
                <i class="fas fa-info-circle me-2"></i>
                Pilih matra personel yang ingin Anda export datanya. Data akan mencakup pangkat dan jumlah personel untuk setiap kategori yang dipilih.
            </div>

            <form id="exportForm" method="POST" action="{{ route('admin.export.personel-count') }}" class="mt-4">
                @csrf
                <div class="row mb-4">
                    <div class="col-md-6">
                        <div class="card">
                            <div class="card-header bg-primary text-white">
                                <i class="fas fa-check-square me-1"></i> Pilih Matra
                            </div>
                            <div class="card-body">
                                <!-- Checkbox untuk seluruh personel -->
                                <div class="form-check mb-3">
                                    <input class="form-check-input" type="checkbox" id="all_personnel" name="matra[]" value="all">
                                    <label class="form-check-label fw-bold" for="all_personnel">
                                        Personel TNI-POLRI (Seluruh)
                                    </label>
                                </div>

                                <!-- Checkbox untuk TNI (seluruh) -->
                                <div class="form-check mb-3">
                                    <input class="form-check-input" type="checkbox" id="all_tni" name="matra[]" value="tni">
                                    <label class="form-check-label fw-bold" for="all_tni">
                                        Personel TNI (Seluruh)
                                    </label>
                                </div>

                                <!-- Divider -->
                                <hr class="my-3">

                                <!-- Checkbox untuk masing-masing matra -->
                                <div class="ms-4">
                                    <div class="form-check mb-2">
                                        <input class="form-check-input matra-checkbox" type="checkbox" id="tni_ad" name="matra[]" value="tni_ad">
                                        <label class="form-check-label" for="tni_ad">
                                            Personel TNI AD
                                        </label>
                                    </div>
                                    <div class="form-check mb-2">
                                        <input class="form-check-input matra-checkbox" type="checkbox" id="tni_au" name="matra[]" value="tni_au">
                                        <label class="form-check-label" for="tni_au">
                                            Personel TNI AU
                                        </label>
                                    </div>
                                    <div class="form-check mb-2">
                                        <input class="form-check-input matra-checkbox" type="checkbox" id="tni_al" name="matra[]" value="tni_al">
                                        <label class="form-check-label" for="tni_al">
                                            Personel TNI AL
                                        </label>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="d-flex align-items-center">
                    <button type="submit" class="btn btn-success me-2" id="exportButton">
                        <i class="fas fa-file-excel me-2"></i>
                        Export ke Excel
                    </button>
                    <div class="spinner-border text-success d-none" id="exportSpinner" role="status">
                        <span class="visually-hidden">Loading...</span>
                    </div>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection

@section('scripts')
<script>
document.addEventListener('DOMContentLoaded', function() {
    const allPersonnelCheckbox = document.getElementById('all_personnel');
    const allTniCheckbox = document.getElementById('all_tni');
    const matraCheckboxes = document.querySelectorAll('.matra-checkbox');
    const exportForm = document.getElementById('exportForm');
    const exportButton = document.getElementById('exportButton');
    const exportSpinner = document.getElementById('exportSpinner');

    // Handler untuk checkbox "Seluruh TNI-POLRI"
    allPersonnelCheckbox.addEventListener('change', function() {
        if (this.checked) {
            // Nonaktifkan semua checkbox lain
            allTniCheckbox.checked = false;
            allTniCheckbox.disabled = true;
            matraCheckboxes.forEach(checkbox => {
                checkbox.checked = false;
                checkbox.disabled = true;
            });
        } else {
            // Aktifkan kembali semua checkbox
            allTniCheckbox.disabled = false;
            matraCheckboxes.forEach(checkbox => {
                checkbox.disabled = false;
            });
        }
    });

    // Handler untuk checkbox "Seluruh TNI"
    allTniCheckbox.addEventListener('change', function() {
        if (this.checked) {
            // Nonaktifkan checkbox matra individual
            matraCheckboxes.forEach(checkbox => {
                checkbox.checked = false;
                checkbox.disabled = true;
            });
        } else {
            // Aktifkan kembali checkbox matra
            matraCheckboxes.forEach(checkbox => {
                checkbox.disabled = false;
            });
        }
    });

    // Validasi form sebelum submit
    exportForm.addEventListener('submit', function(e) {
        const checkedBoxes = document.querySelectorAll('input[name="matra[]"]:checked');
        
        if (checkedBoxes.length === 0) {
            e.preventDefault();
            alert('Silakan pilih minimal satu matra untuk di-export');
            return false;
        }

        // Tampilkan spinner saat proses export
        exportButton.disabled = true;
        exportSpinner.classList.remove('d-none');
    });
});
</script>
@endsection