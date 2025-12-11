// Utility Functions
const Toast = Swal.mixin({
    toast: true,
    position: 'top-end',
    showConfirmButton: false,
    timer: 3000,
    timerProgressBar: true
});

function showToast(message, icon = 'success') {
    Toast.fire({
        icon: icon,
        title: message
    });
}

function showLoading(message = 'Memproses...') {
    return Swal.fire({
        title: message,
        allowOutsideClick: false,
        allowEscapeKey: false,
        allowEnterKey: false,
        didOpen: () => {
            Swal.showLoading();
        }
    });
}

// User Management
const UserManager = {
    async handleDelete(userId, username) {
        try {
            const result = await Swal.fire({
                title: 'Konfirmasi Hapus',
                text: `Anda yakin ingin menghapus user "${username}"?`,
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#d33',
                cancelButtonColor: '#3085d6',
                confirmButtonText: 'Ya, Hapus!',
                cancelButtonText: 'Batal',
                reverseButtons: true
            });

            if (!result.isConfirmed) return;

            const loading = showLoading('Menghapus user...');
            
            const formData = new FormData();
            formData.append('userId', userId);

            const response = await fetch('../../api/admin/delete_user.php', {
                method: 'POST',
                body: formData
            });

            const data = await response.json();
            loading.close();

            if (data.success) {
                await Swal.fire({
                    icon: 'success',
                    title: 'Berhasil!',
                    text: data.message,
                    timer: 1500
                });
                return true;
            } else {
                throw new Error(data.message);
            }
        } catch (error) {
            console.error('Error:', error);
            await Swal.fire({
                icon: 'error',
                title: 'Error',
                text: error.message || 'Terjadi kesalahan saat menghapus user'
            });
            return false;
        }
    },

    async handlePasswordUpdate(userId, username) {
        try {
            const { value: formValues } = await Swal.fire({
                title: 'Ganti Password',
                html: `
                    <div class="mb-3">
                        <label class="form-label">Password Baru untuk ${username}</label>
                        <input type="password" id="swal-input-password" class="form-control">
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Konfirmasi Password</label>
                        <input type="password" id="swal-input-confirm" class="form-control">
                    </div>
                `,
                showCancelButton: true,
                confirmButtonText: 'Update',
                cancelButtonText: 'Batal',
                preConfirm: () => {
                    const password = document.getElementById('swal-input-password').value;
                    const confirm = document.getElementById('swal-input-confirm').value;
                    
                    if (!password || !confirm) {
                        Swal.showValidationMessage('Semua field harus diisi');
                        return false;
                    }
                    
                    if (password !== confirm) {
                        Swal.showValidationMessage('Password tidak cocok');
                        return false;
                    }
                    
                    return { password };
                }
            });

            if (!formValues) return false;

            const loading = showLoading('Mengupdate password...');
            
            const formData = new FormData();
            formData.append('userId', userId);
            formData.append('newPassword', formValues.password);

            const response = await fetch('../../api/admin/update_user_password.php', {
                method: 'POST',
                body: formData
            });

            const data = await response.json();
            loading.close();

            if (data.success) {
                await Swal.fire({
                    icon: 'success',
                    title: 'Berhasil!',
                    text: data.message,
                    timer: 1500
                });
                return true;
            } else {
                throw new Error(data.message);
            }
        } catch (error) {
            console.error('Error:', error);
            await Swal.fire({
                icon: 'error',
                title: 'Error',
                text: error.message || 'Terjadi kesalahan saat mengupdate password'
            });
            return false;
        }
    }
};