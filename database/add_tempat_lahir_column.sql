-- Menambahkan kolom tempat_lahir ke tabel personnel
ALTER TABLE `personnel` 
ADD COLUMN `tempat_lahir` varchar(100) DEFAULT NULL 
AFTER `tanggal_lahir`;