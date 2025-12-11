@extends('layouts.admin')

@section('content')
<!-- Judul Halaman -->
<h1 class="mt-4">Distribusi Personel</h1>
<ol class="breadcrumb mb-4">
    <li class="breadcrumb-item"><a href="{{ route('admin.dashboard') }}">Dashboard</a></li>
    <li class="breadcrumb-item active">Distribusi Personel</li>
</ol>

<!-- Konten yang sudah ada -->
<!-- ...existing code... -->

<!-- Card Export Data - Tambahkan ini SEBELUM tag penutup @endsection -->
<div class="card mb-4">
    <div class="card-header d-flex justify-content-between align-items-center">
        <div>
            <i class="fas fa-file-export me-1"></i>
            Export Data Distribusi Personel
        </div>
    </div>
    <div class="card-body">
        <div class="row mb-3">
            <div class="col-12">
                <p class="text-muted">
                    <i class="fas fa-info-circle me-1"></i>
                    Pilih kategori personel yang ingin diexport. Data akan diurutkan berdasarkan pangkat.
                </p>
            </div>
        </div>
        
        <form id="exportForm" method="POST" action="{{ route('admin.exportPersonelExcel') }}" class="bg-light p-4 rounded">
            @csrf
            <div class="row">
                <div class="col-md-4">
                    <div class="form-check mb-3">
                        <input class="form-check-input" type="checkbox" name="jenis[]" value="tni_ad" id="tni_ad">
                        <label class="form-check-label" for="tni_ad">
                            <span class="badge bg-success">TNI AD</span> Personel TNI AD
                        </label>
                    </div>
                    <div class="form-check mb-3">
                        <input class="form-check-input" type="checkbox" name="jenis[]" value="tni_au" id="tni_au">
                        <label class="form-check-label" for="tni_au">
                            <span class="badge bg-primary">TNI AU</span> Personel TNI AU
                        </label>
                    </div>
                    <div class="form-check mb-3">
                        <input class="form-check-input" type="checkbox" name="jenis[]" value="tni_al" id="tni_al">
                        <label class="form-check-label" for="tni_al">
                            <span class="badge bg-info">TNI AL</span> Personel TNI AL
                        </label>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="form-check mb-3">
                        <input class="form-check-input" type="checkbox" name="jenis[]" value="tni" id="tni">
                        <label class="form-check-label" for="tni">
                            <span class="badge bg-warning">Semua</span> Seluruh Personel TNI
                        </label>
                    </div>
                    <div class="form-check mb-3">
                        <input class="form-check-input" type="checkbox" name="jenis[]" value="polri" id="polri">
                        <label class="form-check-label" for="polri">
                            <span class="badge bg-danger">POLRI</span> Personel POLRI
                        </label>
                    </div>
                    <div class="form-check mb-3">
                        <input class="form-check-input" type="checkbox" name="jenis[]" value="seluruh" id="seluruh">
                        <label class="form-check-label" for="seluruh">
                            <span class="badge bg-dark">Semua</span> Seluruh Personel
                        </label>
                    </div>
                </div>
                <div class="col-md-4 d-flex align-items-end">
                    <div>
                        <button type="submit" class="btn btn-success btn-lg">
                            <i class="fas fa-file-excel me-2"></i> Export ke Excel
                        </button>
                        <div class="mt-2 small text-muted">Format: Pangkat dan Jumlah Personil</div>
                    </div>
                </div>
            </div>
        </form>
        
        @if(session('error'))
        <div class="alert alert-danger mt-3">
            <i class="fas fa-exclamation-triangle me-2"></i>{{ session('error') }}
        </div>
        @endif
        
        @if(session('success'))
        <div class="alert alert-success mt-3">
            <i class="fas fa-check-circle me-2"></i>{{ session('success') }}
        </div>
        @endif
    </div>
</div>
@endsection

@section('scripts')
<script>
    // Debug untuk memastikan script dijalankan
    console.log('Script distribusi personel loaded');
    
    // Export form functionality
    document.addEventListener('DOMContentLoaded', function() {
        console.log('DOM loaded, initializing form handlers');
        
        // Handle "Seluruh Personel" checkbox
        const seluruhCheckbox = document.getElementById('seluruh');
        if (seluruhCheckbox) {
            seluruhCheckbox.addEventListener('change', function() {
                const checkboxes = document.querySelectorAll('input[name="jenis[]"]');
                checkboxes.forEach(function(checkbox) {
                    if (checkbox !== seluruhCheckbox) {
                        checkbox.checked = false;
                        checkbox.disabled = seluruhCheckbox.checked;
                    }
                });
            });
        }
        
        // Handle "Seluruh Personel TNI" checkbox
        const tniCheckbox = document.getElementById('tni');
        if (tniCheckbox) {
            tniCheckbox.addEventListener('change', function() {
                const tniSubCheckboxes = [
                    document.getElementById('tni_ad'),
                    document.getElementById('tni_au'),
                    document.getElementById('tni_al')
                ];
                
                tniSubCheckboxes.forEach(function(checkbox) {
                    if (checkbox) {
                        checkbox.checked = false;
                        checkbox.disabled = tniCheckbox.checked;
                        
                        // Re-enable if "seluruh" is not checked
                        if (!document.getElementById('seluruh').checked && !tniCheckbox.checked) {
                            checkbox.disabled = false;
                        }
                    }
                });
            });
        }
        
        // Validate form before submit
        const exportForm = document.getElementById('exportForm');
        if (exportForm) {
            exportForm.addEventListener('submit', function(event) {
                const checkedBoxes = document.querySelectorAll('input[name="jenis[]"]:checked');
                if (checkedBoxes.length === 0) {
                    event.preventDefault();
                    alert('Pilih minimal satu jenis personel untuk di-export');
                    return false;
                }
                
                // Show loading indicator
                const submitBtn = this.querySelector('button[type="submit"]');
                if (submitBtn) {
                    submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin me-2"></i> Memproses...';
                    submitBtn.disabled = true;
                }
            });
        }
    });
</script>
@endsection