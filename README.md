# E-Rapor Sekolah (Laravel + MySQL)

Aplikasi rapor online untuk kelas 1 SD sampai kelas 9 SMP. Admin mengelola data sekolah,
wali kelas mengisi rapor kelasnya sendiri, dan kepala sekolah memeriksa serta mengesahkan rapor.

## 1. Persyaratan

- XAMPP (PHP 8.2 atau lebih baru, MySQL/MariaDB)
- Composer 2
- Browser modern

## 2. Cara menjalankan dengan XAMPP

1. Nyalakan **Apache** dan **MySQL** dari XAMPP Control Panel.
2. Buka folder proyek ini di VS Code, lalu buka terminal VS Code.
3. Salin konfigurasi:

   ```bash
   copy .env.example .env      # Windows CMD
   # atau: cp .env.example .env
   ```

4. Sesuaikan `DB_DATABASE`, `DB_USERNAME`, dan `DB_PASSWORD` di `.env` bila perlu.
5. Buat database `erapor` di phpMyAdmin (http://localhost/phpmyadmin).
6. Pasang dependensi dan siapkan data awal:

   ```bash
   composer install
   php artisan key:generate
   php artisan migrate:fresh --seed
   ```

7. Jalankan aplikasi:

   ```bash
   php artisan serve
   ```

8. Buka http://127.0.0.1:8000

Jika memakai `php` dari XAMPP langsung di Git Bash:
`/c/xampp/php/php.exe artisan serve`.

## 3. Akun bawaan

| Peran | Username | Password | Kelas |
|---|---|---|---|
| Admin | admin | admin123 | semua data |
| Kepala Sekolah | kepsek | kepsek123 | semua rapor |
| Wali Kelas 1 | liviana | guru1 | Kelas 1 |
| Wali Kelas 2 | mersia | guru2 | Kelas 2 |
| Wali Kelas 3 | fiviani3 | guru3 | Kelas 3 |
| Wali Kelas 4 | luthfi | guru4 | Kelas 4 |
| Wali Kelas 5 | agus | guru5 | Kelas 5 |
| Wali Kelas 6 | fiviani6 | guru6 | Kelas 6 |
| Wali Kelas 7 | frans | smp1 | Kelas 7 |
| Wali Kelas 8 | saiful | smp2 | Kelas 8 |
| Wali Kelas 9 | azizah | smp3 | Kelas 9 |

Semua password disimpan dengan hash Laravel. Wali kelas dapat mengganti password dari menu
**Ganti Password**. Admin dapat mereset password ke password awal di menu **Wali Kelas**.

## 4. Hak akses

- **Admin**: data siswa, kelas, mata pelajaran, akun wali kelas, tahun ajaran, pengaturan
  (identitas sekolah, KKM, predikat, template, backup database), dan semua rapor.
- **Wali Kelas**: hanya kelas tanggung jawabnya. Dibatasi di backend (`role` middleware dan
  pemeriksaan pemilik kelas pada setiap aksi rapor).
- **Kepala Sekolah**: melihat progres semua kelas, melakukan pengesahan atau membuka pengesahan.

## 5. Alur pengisian rapor

1. Admin menyiapkan tahun ajaran, semester aktif, kelas, wali kelas, dan mata pelajaran.
2. Wali kelas membuka **Pengisian Rapor**, memilih kelas dan semester.
3. Isi sikap spiritual dan sosial, nilai pengetahuan dan keterampilan, ekstrakurikuler,
   prestasi, ketidakhadiran, catatan, dan tanggapan orang tua.
4. Predikat dihitung otomatis dari nilai sesuai rentang di Pengaturan. Tombol
   **Isi deskripsi otomatis** memakai kompetensi mata pelajaran.
5. Status berubah otomatis: belum diisi → sedang dikerjakan → sudah lengkap.
6. Kepala sekolah menekan **Sahkan** (per siswa atau semua rapor lengkap per kelas).
7. Cetak lewat **Preview** (A4), **Unduh PDF**, atau **Unduh Word**.

Rata-rata nilai dihitung dari seluruh nilai pengetahuan dan keterampilan. Peringkat hanya
dihitung untuk rapor berstatus lengkap/disahkan, dan nilai rata-rata yang sama mendapat
peringkat yang sama. Fitur peringkat dapat dimatikan admin di Pengaturan.

## 6. Template rapor

Struktur cetak mengikuti dokumen referensi sekolah: identitas siswa, **Pencapaian Kompetensi
Peserta Didik**, sikap spiritual dan sosial, tabel pengetahuan dan keterampilan dengan
Kelompok A/B dan KKM, ekstrakurikuler, prestasi, ketidakhadiran, catatan wali kelas,
tanggapan orang tua, serta tanda tangan orang tua, wali kelas, dan kepala sekolah.
Bagian yang tampil dapat diatur di **Pengaturan → Template Rapor**.

## 7. Impor dan ekspor

- **Data siswa → Export Excel**: semua siswa (atau per kelas) ke file `.xlsx`.
- **Data siswa → Template**: contoh format impor.
- **Data siswa → Import**: unggah `.xlsx`, `.xls`, atau `.csv` dengan kolom
  Nama, NIS, NISN, JK, Tempat Lahir, Tanggal Lahir, Orang Tua, Alamat, Kelas.

## 8. Pengujian

```bash
php artisan test
```

Tes mencakup login semua peran, pembatasan kelas, simpan nilai dan predikat, deskripsi
otomatis, peringkat seri, pengecualian rapor belum lengkap, pengesahan, serta ekspor PDF/Word.

## 9. Catatan

- Logo sekolah diunggah di Pengaturan dan disimpan di `public/uploads`.
- Backup database diunduh dari Pengaturan dalam bentuk `.sql`.
- Data rapor terikat pada tahun ajaran dan semester, sehingga rapor semester lain tetap utuh.
