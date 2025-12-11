# Panduan Menambahkan Field Tempat Lahir

## 1. Menjalankan SQL untuk Menambahkan Kolom

Untuk menambahkan kolom `tempat_lahir` ke dalam database, jalankan SQL berikut:

```sql
ALTER TABLE `personnel` 
ADD COLUMN `tempat_lahir` varchar(100) DEFAULT NULL 
AFTER `tanggal_lahir`;
```

Anda dapat menjalankan SQL ini dengan cara:

1. Masuk ke MySQL melalui terminal: 
   ```
   mysql -u username -p database_name
   ```
2. Jalankan query di atas
3. Atau import file SQL yang telah dibuat: `database/add_tempat_lahir_column.sql`

## 2. Fitur yang Sudah Diupdate

- Form input tempat lahir telah ditambahkan di halaman profil pengguna
- API telah diperbarui untuk menyimpan dan menampilkan data tempat lahir
- Halaman detail personel admin telah diperbarui untuk menampilkan tempat lahir

## 3. Cara Menggunakan

1. Pengguna dapat mengisi tempat lahir pada form profil
2. Admin dapat melihat tempat lahir pada halaman detail personel
3. Data tempat lahir akan disimpan dengan sistem approval yang sama seperti field lainnya

## 4. Informasi Tambahan

Jika Anda melihat nilai "-" pada kolom Tempat Lahir di halaman detail, itu berarti data belum diisi atau belum disetujui oleh admin.