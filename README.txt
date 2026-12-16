# Bucket Storage - PHP Native + MySQL

## Kebutuhan
- XAMPP (Apache, MySQL, PHP 8.x)
- Browser
- VS Code (opsional)

## Instalasi lokal
1. Ekstrak folder `bucket_storage_project`.
2. Pindahkan folder tersebut ke `C:\xampp\htdocs\`.
3. Buka XAMPP Control Panel, klik **Start** pada Apache dan MySQL.
4. Buka `http://localhost/phpmyadmin`.
5. Pilih menu **Import**, pilih file `database.sql`, lalu klik **Import/Go**.
6. Pastikan folder `uploads` ada di dalam folder project dan dapat ditulisi oleh PHP.
7. Buka `http://localhost/bucket_storage_project/`.

## Cara menguji sesuai tugas
1. Pastikan ada 5 bucket awal: akademik, dosen, materi, administrasi, arsip.
2. Masuk ke setiap bucket dan buat folder tambahan jika diperlukan.
3. Unggah minimal 3 file ke setiap bucket (PDF, DOCX, XLSX, atau JPG).
4. Gunakan kolom pencarian untuk mencari nama file.
5. Coba unduh file dan hapus satu file uji.
6. Uji tombol hapus bucket hanya pada bucket percobaan karena seluruh isi bucket ikut terhapus.

## Catatan deployment publik
Aplikasi ini menyimpan file pada folder `uploads` di server PHP dan metadata pada MySQL. Untuk memenuhi akses publik, unggah folder aplikasi ke hosting yang mendukung PHP + MySQL, impor `database.sql`, lalu sesuaikan konfigurasi database di `index.php` dan `download.php` dengan kredensial hosting. Pastikan folder `uploads` memiliki izin tulis.
Ini merupakan simulasi aplikasi Bucket Storage pada server web; belum terhubung ke layanan object storage seperti Amazon S3 atau Google Cloud Storage.
