---
title: "Peta Fitur Rapor PPSR"
tags:
  - raporppsr
  - dokumentasi
updated: 2026-11-24
---

# Peta Fitur Rapor PPSR

Kembali ke [[Beranda Rapor PPSR]]. Hubungan data: [[Relasi Data Rapor PPSR]].

## Alur utama

Sekolah → tahun ajaran dan semester → kelas Putra/Putri → anggota kelas → guru/mapel bersama → penugasan guru berdasarkan tingkat + kategori → input nilai → kehadiran/catatan → preview/PDF rapor dan leger Excel.

## Role dan pembatasan

| Role | Perilaku |
| --- | --- |
| Super Admin (`super_admin`) | Kedua kategori, Kelola Admin, mutasi tahun ajaran/semester |
| Admin (`admin`) | Satu `kategori_admin`: Putra/Putri; tanpa kategori ditolak middleware |
| Guru (`guru`) | Input nilai sesuai penugasan dan kelas; dapat menjadi wali lewat relasi |
| Wali (`wali_kelas`) | Fitur wali berdasarkan kelas wali yang ditemukan komponen |

Grup `/admin` menerima admin dan super_admin; `/super-admin/admins` hanya super_admin. Grup guru/wali menerima `guru` dan `wali_kelas` di tingkat rute. Role saja tidak membuktikan akses data: telusuri pemeriksaan aksi dan query masing-masing fitur.

`User::isAdmin()` mencakup Super Admin. Scope kategori pada SiswaRapor/KelasRapor hanya otomatis untuk role admin biasa; beberapa komponen menambahkan sekolah secara eksplisit. Jangan menghapus scope atau mengekstrapolasi jaminan lintas sekolah tanpa memeriksa fitur.

## Peta implementasi

| Fitur | Berkas/area utama |
| --- | --- |
| Rute dan role | `routes/web.php`, `app/Http/Middleware/RoleMiddleware.php`, `bootstrap/app.php` |
| Helper akses | `app/Models/User.php`, scope pada `SiswaRapor`, `KelasRapor`, `Semester`, `TahunAjaran` |
| Kelola Admin | `app/Livewire/SuperAdmin/Admins/Index.php`; menu paling bawah sidebar |
| Data siswa/guru/mapel/kelas/tahun | `app/Livewire/Admin/{Siswa,Guru,MataPelajaran,Kelas,TahunAjaran}/` |
| Anggota kelas | `app/Livewire/Admin/Kelas/ManageSiswa.php` |
| Penugasan + pencarian guru/mapel | `app/Livewire/Admin/PenugasanGuru/` |
| Input nilai | `app/Livewire/Guru/InputNilai/{Index,Form}.php` |
| Kehadiran/catatan | `app/Livewire/WaliKelas/{Kehadiran,Catatan}/` |
| Cetak admin/wali | `app/Livewire/{Admin,WaliKelas}/Rapor/{Index,Preview}.php` |
| Leger | `app/Livewire/{Admin,WaliKelas}/LegerKelas/Index.php`, `app/Exports/LegerKelasExport.php` |
| Pengaturan rapor | `app/Livewire/Admin/RaporSettings/Edit.php`, `app/Models/RaporSetting.php` |
| View | `resources/views/livewire/` sesuai area komponen; layout `resources/views/layouts/` |
| Login/profil | Fortify, `app/Actions/Fortify/`, `app/Providers/FortifyServiceProvider.php`, `routes/settings.php` |

## Perilaku penting

- Kelas, siswa, dan penugasan memiliki kategori. Penugasan guru memakai tingkat VII–XII + kategori, bukan satu ID kelas. Guru dan mapel digunakan bersama.
- Detail guru menampilkan username/role; password berupa hash dan tidak ditampilkan. Penyimpanan password yang dapat dibuka kembali dibatalkan pengguna.
- Password minimum 7 karakter, tanpa syarat kombinasi huruf/angka/simbol pada aturan yang disederhanakan. Periksa `AppServiceProvider`, `PasswordValidationRules`, dan formulir akun/guru sebelum mengubah.
- Siswa admin: kolom orang tua pada tabel diganti input Nama Arabic; data orang tua tidak dihapus. Wali juga dapat mengedit Nama Arabic di Cetak Rapor, hanya untuk siswa kelasnya.
- Input Nama Arabic disimpan ketika blur; Enter memanggil blur. Tidak ada tombol Simpan. Mendukung RTL, kosong menjadi null, maksimal 255 karakter. Indikator Tersimpan tersedia.
- Cetak Rapor wali memakai pagination 10 dan nomor urut berlanjut. Cetak Semua mengambil seluruh kelas.
- Cetak admin: tahun mengikuti semester aktif saat pertama dibuka; pilihan semester difilter tahun. Mengganti tahun mereset kelas, semester, dan halaman. Tahun memakai atribut `tahun`, bukan `nama`.
- Wali: kelas pertama yang cocok dengan relasi wali dipakai; tahun ditampilkan dari kelas, belum ada dropdown pemilihan lintas tahun/kelas. Semester Cetak Rapor dibatasi tahun kelas.
- Pengaturan Putra/Putri: tanggal rapor dan kepala MTs/MA terpisah; penyesuaian teks hanya judul/subjudul, ditambah logo. Teks lain tetap format lama. Logo PNG/JPG privat di `storage/app/private/rapor-logos/`, dirender sebagai data URI, fallback `public/img/logo-ppsr.png`.
- PDF: route `admin.rapor.print`/`wali-kelas.rapor.print` memanggil `Preview::print`; cetak seluruh kelas memanggil `Index::printAllByClass`. Rapor menggunakan mPDF; konfigurasi `config/pdf.php`, F4 215×330 mm pada aksi cetak yang diperiksa.

Jangan menganggap semua fitur wali sudah memilih periode dengan cara sama; lihat [[Catatan Pemeriksaan Rapor PPSR]].
