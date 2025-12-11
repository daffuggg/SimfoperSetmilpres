<!-- Card Distribusi Personel dengan Tombol Export -->
<div class="card mb-4">
    <div class="card-header d-flex justify-content-between align-items-center">
        <div>
            <i class="fas fa-users me-1"></i>
            Distribusi Personel
        </div>
        <a href="export_form.php" class="btn btn-success btn-sm">
            <i class="fas fa-file-export me-1"></i>
            Export Data
        </a>
    </div>
    <div class="card-body">
        <div class="row">
            <!-- TNI AD Card -->
            <div class="col-md-6 mb-3">
                <div class="card">
                    <div class="card-body d-flex align-items-center">
                        <div class="rounded-circle bg-warning p-3 me-3">
                            <i class="fas fa-shield-alt text-white"></i>
                        </div>
                        <div>
                            <h3 class="mb-0"><?php echo $tni_ad_count; ?></h3>
                            <div class="text-muted">TNI AD</div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- POLRI Card -->
            <div class="col-md-6 mb-3">
                <div class="card">
                    <div class="card-body d-flex align-items-center">
                        <div class="rounded-circle bg-primary p-3 me-3">
                            <i class="fas fa-shield-alt text-white"></i>
                        </div>
                        <div>
                            <h3 class="mb-0"><?php echo $polri_count; ?></h3>
                            <div class="text-muted">POLRI</div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Export section removed -->
                    </label>
                </div>
            </div>
            <div class="col-md-6">
                <button type="submit" class="btn btn-success w-100">
                    <i class="fas fa-file-excel me-1"></i>
                    Export ke Excel
                </button>
            </div>
        </form>
    </div>
</div>