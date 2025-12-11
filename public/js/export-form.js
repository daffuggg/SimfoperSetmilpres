/**
 * Script untuk handling form export data personel
 */
(function($) {
    'use strict';
    
    // Jalankan ketika dokumen siap
    $(document).ready(function() {
        // Handler untuk checkbox 'Personel seluruh'
        $('#seluruh').on('change', function() {
            if ($(this).is(':checked')) {
                // Disable semua checkbox lainnya
                $('input[name="jenis[]"]').not(this).prop('checked', false).prop('disabled', true);
            } else {
                // Enable kembali semua checkbox
                $('input[name="jenis[]"]').prop('disabled', false);
            }
        });

        // Handler untuk checkbox 'Personel seluruh TNI'
        $('#tni').on('change', function() {
            if ($(this).is(':checked')) {
                // Disable checkbox TNI AD, AU, AL
                $('#tni_ad, #tni_au, #tni_al').prop('checked', false).prop('disabled', true);
            } else {
                // Jika 'seluruh' tidak dicentang, enable kembali
                if (!$('#seluruh').is(':checked')) {
                    $('#tni_ad, #tni_au, #tni_al').prop('disabled', false);
                }
            }
        });

        // Validasi form sebelum submit
        $('#exportForm').on('submit', function(e) {
            var checked = $('input[name="jenis[]"]:checked').length;
            if (!checked) {
                e.preventDefault();
                alert('Pilih minimal satu jenis personel untuk di-export');
                return false;
            }
            return true;
        });
    });
})(jQuery);
