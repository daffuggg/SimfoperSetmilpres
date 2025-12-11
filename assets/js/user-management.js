// User Management Functions
const UserManagement = {
    async updatePassword(userId, username) {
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

            if (!formValues) return;

            const formData = new FormData();
            formData.append('userId', userId);
            formData.append('newPassword', formValues.password);

            const response = await fetch('../../api/admin/update_user_password.php', {
                method: 'POST',
                body: formData
            });

            const result = await response.json();
            
            if (result.success) {
                await Swal.fire({
                    icon: 'success',
                    title: 'Berhasil',
                    text: result.message,
                    timer: 1500
                });
                return true;
            } else {
                throw new Error(result.message);
            }
        } catch (error) {
            await Swal.fire({
                icon: 'error',
                title: 'Error',
                text: error.message || 'Terjadi kesalahan saat mengupdate password'
            });
            return false;
        }
    },

    async deleteUser(userId, username) {
        try {
            const result = await Swal.fire({
                title: 'Hapus User',
                text: `Apakah Anda yakin ingin menghapus user "${username}"?`,
                icon: 'warning',
                showCancelButton: true,
                confirmButtonText: 'Ya, Hapus',
                cancelButtonText: 'Batal',
                confirmButtonColor: '#dc3545'
            });

            if (!result.isConfirmed) return false;

            const formData = new FormData();
            formData.append('userId', userId);

            const response = await fetch('../../api/admin/delete_user.php', {
                method: 'POST',
                body: formData
            });

            const data = await response.json();
            
            if (data.success) {
                await Swal.fire({
                    icon: 'success',
                    title: 'Berhasil',
                    text: data.message,
                    timer: 1500
                });
                return true;
            } else {
                throw new Error(data.message);
            }
        } catch (error) {
            await Swal.fire({
                icon: 'error',
                title: 'Error',
                text: error.message || 'Terjadi kesalahan saat menghapus user'
            });
            return false;
        }
    }
};