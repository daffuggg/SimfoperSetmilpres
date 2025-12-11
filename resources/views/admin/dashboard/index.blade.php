@extends('layouts.admin')

@section('content')
<h1 class="mt-4">Dashboard</h1>
<ol class="breadcrumb mb-4">
    <li class="breadcrumb-item active">Dashboard</li>
</ol>

<!-- Card Export Data -->
<div class="row mt-4">
    <div class="col-xl-12">
        <div class="card mb-4">
            <div class="card-header">
                <i class="fas fa-file-export me-1"></i>
                Export Data Distribusi Personel
            </div>
            <div class="card-body">
                <form id="exportForm" method="POST" action="{{ route('admin.exportPersonelExcel') }}">
                    @csrf
                    <div class="row mb-3">
                        <div class="col-md-6">
                            <h5>Pilih Kategori Personel:</h5>
                            <div class="form-check mb-2">
                                <input class="form-check-input" type="checkbox" name="jenis[]" value="tni_ad" id="tni_ad">
                                <label class="form-check-label" for="tni_ad">Personel TNI AD</label>
                            </div>
                            <div class="form-check mb-2">
                                <input class="form-check-input" type="checkbox" name="jenis[]" value="tni_au" id="tni_au">
                                <label class="form-check-label" for="tni_au">Personel TNI AU</label>
                            </div>
                            <div class="form-check mb-2">
                                <input class="form-check-input" type="checkbox" name="jenis[]" value="tni_al" id="tni_al">
                                <label class="form-check-label" for="tni_al">Personel TNI AL</label>
                            </div>
                            <div class="form-check mb-2">
                                <input class="form-check-input" type="checkbox" name="jenis[]" value="tni" id="tni">
                                <label class="form-check-label" for="tni">Personel seluruh TNI</label>
                            </div>
                            <div class="form-check mb-2">
                                <input class="form-check-input" type="checkbox" name="jenis[]" value="polri" id="polri">
                                <label class="form-check-label" for="polri">Personel POLRI</label>
                            </div>
                            <div class="form-check mb-2">
                                <input class="form-check-input" type="checkbox" name="jenis[]" value="seluruh" id="seluruh">
                                <label class="form-check-label" for="seluruh">Personel seluruh</label>
                            </div>
                        </div>
                    </div>
                    <button type="submit" class="btn btn-success">
                        <i class="fas fa-file-download me-2"></i> Export Data
                    </button>
                </form>
                
                @if(session('error'))
                <div class="alert alert-danger mt-3">
                    {{ session('error') }}
                </div>
                @endif
                
                @if(session('success'))
                <div class="alert alert-success mt-3">
                    {{ session('success') }}
                </div>
                @endif
            </div>
        </div>
    </div>
</div>

@endsection

@section('scripts')
<script>
    // Export form functionality
    document.addEventListener('DOMContentLoaded', function() {
        const exportForm = document.getElementById('exportForm');
        if (exportForm) {
            // Handle "Personel seluruh" checkbox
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
            
            // Handle "Personel seluruh TNI" checkbox
            const tniCheckbox = document.getElementById('tni');
            if (tniCheckbox) {
                tniCheckbox.addEventListener('change', function() {
                    const tniAdCheckbox = document.getElementById('tni_ad');
                    const tniAuCheckbox = document.getElementById('tni_au');
                    const tniAlCheckbox = document.getElementById('tni_al');
                    
                    [tniAdCheckbox, tniAuCheckbox, tniAlCheckbox].forEach(function(checkbox) {
                        if (checkbox) {
                            checkbox.checked = false;
                            checkbox.disabled = tniCheckbox.checked;
                        }
                    });
                });
            }
            
            // Form validation
            exportForm.addEventListener('submit', function(event) {
                const checkedBoxes = document.querySelectorAll('input[name="jenis[]"]:checked');
                if (checkedBoxes.length === 0) {
                    event.preventDefault();
                    alert('Pilih minimal satu jenis personel untuk di-export');
                }
            });
        }
    });
</script>
@endsection