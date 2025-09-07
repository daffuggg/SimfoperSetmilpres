# 🧪 PANDUAN TEST APPROVAL SYSTEM

## ✅ Status: SISTEM SUDAH DIPERBAIKI!

### 🔧 **Masalah yang Sudah Diperbaiki:**
- ❌ **Sebelumnya**: Admin approve hanya mengubah status di `update_history`, data di tabel `personnel` tidak berubah
- ✅ **Sekarang**: Admin approve akan mengaplikasikan semua perubahan ke tabel `personnel` + update status

### 📋 **Cara Test:**

#### **Step 1: Login sebagai User (budisantoso)**
1. Buka: `http://localhost:8000/auth/login.php`
2. Username: `budisantoso`
3. Password: `password123`

#### **Step 2: Ubah Data di Profile**
1. Pergi ke: `http://localhost:8000/pages/user/profile.php`
2. Ubah beberapa field, contoh:
   - Pangkat: Serka → **Letda**
   - Korp: Artileri → **Kavaleri** 
   - Jabatan Setneg: Pleton Commander → **Staff Operasi**
   - Satker: Kodam Brawijaya → **Kodam Jaya**
3. Klik **Submit**

#### **Step 3: Cek Riwayat Perubahan**
- Field akan tetap menampilkan data lama
- Bagian "Riwayat Perubahan" akan menampilkan status pending
- Data masuk ke admin dashboard untuk approval

#### **Step 4: Login sebagai Admin**
1. Logout dari user
2. Login sebagai admin:
   - Username: `admin`
   - Password: `admin123`
3. Pergi ke: `http://localhost:8000/pages/admin/dashboard.php`

#### **Step 5: Approve Data**
1. Lihat section "Data Personnel Menunggu Persetujuan"
2. Klik **Approve** pada data budisantoso
3. Akan muncul pesan sukses

#### **Step 6: Login Kembali sebagai User**
1. Logout dari admin
2. Login kembali sebagai budisantoso
3. Pergi ke profile page
4. **SEKARANG**: Form akan terisi dengan data yang sudah di-approve!

### 🎯 **Expected Results:**

**✅ Yang Harus Terjadi:**
- Field pangkat berubah dari "Serka" → "Letda"
- Field korp berubah dari "Artileri" → "Kavaleri"
- Field jabatan berubah dari "Pleton Commander" → "Staff Operasi"
- Field satker berubah dari "Kodam Brawijaya" → "Kodam Jaya"
- Semua field terisi lengkap (tidak ada yang kosong)
- Auto-refresh setiap 30 detik akan mengambil data terbaru

### 🔍 **Untuk Debug:**

**Cek Database:**
```sql
-- Cek data personnel
SELECT nama, pangkat, korp, jabatan_setneg, satker, status_data, updated_at 
FROM personnel WHERE user_id = 15;

-- Cek update history  
SELECT field_name, old_value, new_value, status, created_at 
FROM update_history WHERE personnel_id = (SELECT id FROM personnel WHERE user_id = 15);
```

**Test API:**
```bash
# Test API dengan session budisantoso
curl -X GET 'http://localhost:8000/api/user/get-user-profile.php' \
     -H 'Cookie: PHPSESSID=...'
```

### 🚨 **Jika Masih Bermasalah:**

1. **Clear browser cache** (hard refresh: Cmd+Shift+R)
2. **Check console errors** (F12 → Console)
3. **Verify session** (pastikan login sebagai user yang benar)
4. **Check API response** (Network tab di DevTools)

### 📝 **Current Data (untuk referensi):**
```
Nama: Serda Budi Santoso
Pangkat: Serka  
Korp: Artileri
Jabatan: Pleton Commander
Satker: Kodam Brawijaya
Pendidikan: S1
Status: approved
Updated: 2025-09-01 23:27:25
```

Silakan test sekarang dan beri tahu saya hasilnya! 🚀
