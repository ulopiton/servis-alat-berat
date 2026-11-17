# Migration Audit Guidelines

## 1. Audit Seluruh File Migration

Lakukan pemeriksaan menyeluruh terhadap seluruh file migration yang berada di direktori `database/migrations/`.

Jangan hanya memeriksa migration secara individual. Periksa juga hubungan, ketergantungan, urutan eksekusi, dan konsistensi antar-migration.

## 2. Pemeriksaan Duplikasi Migration

Identifikasi apakah terdapat:
- Beberapa migration yang membuat tabel dengan fungsi atau tujuan yang sama.
- Migration baru yang sebenarnya dapat digabungkan ke migration sebelumnya.
- Migration yang mengubah struktur tabel padahal perubahan tersebut seharusnya dapat dimasukkan ke migration awal.
- Kolom yang dibuat berulang kali pada migration berbeda.
- Foreign key atau index yang didefinisikan secara berulang.
- Migration yang memiliki fungsi tumpang tindih.

Berikan rekomendasi apakah migration tersebut sebaiknya dipertahankan, digabungkan, atau direstrukturisasi.

## 3. Pemeriksaan Migration Tidak Berguna

Identifikasi migration yang:
- Tidak memiliki perubahan struktur database yang berarti.
- Tidak melakukan perubahan apa pun pada database.
- Mengandung kode yang tidak diperlukan.
- Membuat tabel atau kolom yang tidak digunakan oleh struktur aplikasi.
- Mengulang perubahan yang sudah dilakukan migration sebelumnya.
- Tidak lagi memiliki tujuan yang jelas.

Jangan langsung menganggap migration tidak berguna hanya karena tidak ditemukan penggunaannya di controller atau model. Periksa seluruh referensi terlebih dahulu.

## 4. Pemeriksaan Konsistensi Database

Periksa seluruh migration untuk memastikan:

- Konsistensi penamaan tabel dan kolom.
- Konsistensi tipe data.
- Konsistensi panjang karakter.
- Penggunaan nullable dan default value.
- Penggunaan primary key dan unique constraint.
- Penggunaan foreign key.
- Kesesuaian relasi antar-tabel.
- Penggunaan onDelete dan onUpdate.
- Penggunaan index yang diperlukan.
- Tidak terdapat kolom duplikat.
- Tidak terdapat relasi yang tidak memiliki tujuan jelas.

Periksa juga apakah tipe data foreign key sesuai dengan tipe data primary key yang dirujuk.

## 5. Pemeriksaan Urutan Migration

Periksa apakah urutan file migration sudah benar berdasarkan ketergantungan antar-tabel.

Pastikan:
- Tabel yang menjadi referensi dibuat sebelum tabel yang menggunakan foreign key.
- Tidak ada foreign key yang merujuk tabel atau kolom yang belum tersedia.
- Tidak ada migration yang bergantung pada struktur tabel yang belum dibuat.
- Tidak ada ketergantungan melingkar yang menyebabkan migration gagal dijalankan.

## 6. Pemeriksaan Method up() dan down()

Periksa setiap migration untuk memastikan:
- Method up() menjalankan perubahan yang sesuai dengan tujuan migration.
- Method down() dapat membatalkan perubahan yang dilakukan method up().
- Tidak ada perubahan dalam up() yang tidak diperhitungkan dalam down().
- Tidak ada operasi penghapusan tabel atau kolom yang berpotensi menghapus data secara tidak sengaja.

## 7. Pemeriksaan Kesesuaian dengan Aplikasi

Bandingkan struktur database hasil seluruh migration dengan:
- Model.
- Controller.
- Query Builder.
- Relasi antar-tabel.
- Seeder dan factory.
- Validasi request.
- Fitur aplikasi yang sudah diimplementasikan.

Identifikasi ketidaksesuaian antara struktur database dan implementasi aplikasi.

## 8. Aturan dan Batasan Audit

WAJIB mengikuti aturan berikut:

1. Jangan mengubah file migration selama proses audit.
2. Jangan menghapus file migration.
3. Jangan membuat migration baru.
4. Jangan menjalankan migrate:fresh atau migrate:refresh.
5. Jangan menjalankan perintah yang dapat mengubah atau menghapus data database.
6. Jangan mengubah struktur database secara langsung.
7. Lakukan pemeriksaan terhadap seluruh file migration, bukan hanya beberapa file.
8. Jika menemukan masalah, jelaskan alasan dan dampaknya.
9. Jika menemukan potensi duplikasi, tunjukkan file yang saling berkaitan.
10. Bedakan antara masalah yang benar-benar terbukti dan sekadar rekomendasi perbaikan.

## 9. Format Laporan Audit

Setelah pemeriksaan selesai, buat laporan dengan struktur berikut:

### A. Ringkasan Audit
- Jumlah file migration yang diperiksa.
- Jumlah migration yang bermasalah.
- Jumlah potensi duplikasi.
- Jumlah migration yang berpotensi tidak diperlukan.
- Jumlah masalah relasi dan foreign key.

### B. Daftar Temuan

Untuk setiap temuan, tampilkan:
- Nama file migration.
- Baris kode yang bermasalah jika memungkinkan.
- Jenis masalah.
- Penjelasan masalah.
- Dampak terhadap database.
- Rekomendasi perbaikan.

### C. Analisis Duplikasi
Tampilkan migration yang memiliki fungsi serupa dan jelaskan apakah dapat digabungkan.

### D. Analisis Migration Tidak Diperlukan
Tampilkan migration yang berpotensi tidak berguna beserta alasannya.

### E. Rekomendasi Struktur Migration
Berikan rekomendasi struktur migration yang lebih efisien, konsisten, dan mudah dipelihara.

### F. Prioritas Perbaikan
Kelompokkan temuan menjadi:
- Critical: Berpotensi menyebabkan kegagalan migration atau kerusakan data.
- High: Kesalahan struktur database atau relasi yang signifikan.
- Medium: Duplikasi atau ketidakefisienan struktur migration.
- Low: Masalah penamaan, konsistensi, dan kerapian kode.

## 10. Ketentuan Akhir

Pada tahap ini, tugas kamu hanya melakukan AUDIT DAN ANALISIS.

Jangan melakukan perubahan kode apa pun.

Tunggu persetujuan saya sebelum melakukan perbaikan terhadap file migration yang ditemukan bermasalah.