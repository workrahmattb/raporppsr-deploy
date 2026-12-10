---
title: "Catatan Pemeriksaan Rapor PPSR"
tags:
  - raporppsr
  - dokumentasi
updated: 2026-12-10
---

# Catatan Pemeriksaan Rapor PPSR

Kembali ke [[Beranda Rapor PPSR]]. Ditinjau 24 November 2026; penelusuran kode/dokumen lokal, bukan audit keamanan lengkap atau pengujian browser seluruh fitur.

## Terverifikasi dari berkas lokal

- Empat role: super_admin, admin, guru, wali_kelas. Model User dan middleware memiliki helper/kategori; Super Admin mengelola akun admin.
- Kategori Putra/Putri pada kelas/siswa/penugasan; guru/mapel bersama.
- Cetak admin memakai tahun pilihan untuk memfilter semester; pergantian tahun mereset kelas/semester. Wali mengikuti tahun kelas pertama yang ditemukan sebagai kelas wali.
- Nama Arabic dapat diedit dari Siswa admin dan Cetak Rapor wali, simpan blur/Enter; wali memakai pagination 10.
- Pengaturan rapor dan pipeline mPDF/Excel tersedia. Logo privat, judul/subjudul, tanggal dan kepala sekolah dapat mengikuti kategori.
- `EnsureAcademicPeriodSelected::handle` hanya meneruskan request dan tidak didaftarkan sebagai alias di `bootstrap/app.php`; jangan menganggap middleware itu memaksa semua pengguna memilih periode.
- Versi terpasang: Laravel 12.49.0, Livewire 4.1.0, Flux 2.11.1, Fortify 1.34.0, Boost 2.10.3, PHPUnit 11.5.50. Platform check dependensi meminta PHP >=8.4 meski deklarasi proyek masih ^8.2.

## Temuan yang belum diperbaiki pada pekerjaan dokumentasi

| Area | Bukti dan batas |
| --- | --- |
| Kehadiran/Catatan wali | `app/Livewire/WaliKelas/{Kehadiran,Catatan}/{Index,Form}.php` memuat pencarian semester `where('status', 'Aktif')`; migrasi/model memakai `is_active`. Perlu pengujian fitur dan pemeriksaan skema aktual sebelum perbaikan. |
| Periode akademik | Pilihan akun, semester aktif, dan filter per halaman belum seragam; jangan klaim semua query memakai session periode. |
| Banyak kelas wali | Diperbaiki pada Cetak Rapor/Leger 10 Desember: pemilih tahun dan kelas milik wali, default tahun aktif. Modul wali lain belum ditinjau ulang. |
| Instalasi database | Migrasi Maret menggunakan SQL MySQL dan konversi tingkat berisiko; setup SQLite otomatis tidak dijamin. |
| Pengujian regresi | Tidak ditemukan `tests/`/`phpunit.xml` di repositori. PHPUnit tersedia; tes historis sementara bukan suite portabel. |
| Cakupan akses | Belum audit menyeluruh lintas sekolah/role. Scope kategori admin tidak otomatis berlaku bagi Super Admin atau raw query. |

## Riwayat verifikasi, bukan hasil tes hari ini

Menurut [[memory]]/percakapan: pengujian akses 22 tes/92 assertion, pengaturan cetak 9/58, tabel Nama Arabic + wali 8/28, filter semester 1/7 pernah lulus pada lingkungan lokal. Ini bukan klaim suite tersebut dijalankan ulang saat merapikan dokumentasi.

Pengguna melaporkan hosting bisa diakses setelah sinkronisasi CSS ke Document Root terpisah. Tes mPDF sederhana CLI menghasilkan PDF; kasus cetak 404 ditelusuri pengguna ke semester tidak sesuai data. Hasil tersebut bukan bukti seluruh fitur/data produksi terverifikasi.

Status push/pull terbaru yang dikonfirmasi: output hosting untuk `7ba581f` pernah dikirim. Panduan deploy untuk `d60b061` telah diberikan; keberhasilan penerapannya belum dikonfirmasi. Periksa Git hosting sebelum menyimpulkan versi produksi.

## Pemeriksaan dokumentasi

Pekerjaan 24 November menyelaraskan README, panduan AI, peta fitur/data, panduan pengembangan, serta catatan operasional. Hanya dokumen yang diubah. Tidak menjalankan migrasi, seeder, perubahan dependensi, atau deployment. Dokumen tetap harus diperbarui setelah perubahan kode berikutnya.


## Pembaruan 5 Desember 2026

- Nilai awal pilihan tahun pada Kelas/Tambah Kelas/Cetak Rapor mengikuti tahun aktif sekolah; Edit Kelas mempertahankan tahun data. Semester awal dicari di tahun itu. Riwayat tes lokal: 3 tes/12 assertion.
- Keanggotaan lintas tahun dan halaman kenaikan/kelulusan telah dibuat. 14 tes/67 assertion SQLite in-memory lulus, termasuk histori Preview, rollback batch, konflik tahun, akses kategori/sekolah, dan preservasi keputusan lama. Tes sementara di `/private/tmp/ClassProgressionTest.php`; bukan suite repo.
- Hosting menampilkan halaman kenaikan tetapi proses gagal 500. Output migrate:status menunjukkan migrasi Desember Pending; log menyebut kolom kelas_asal_id belum ada. Instruksi migrasi terarah setelah backup diberikan. User berterima kasih, tetapi belum mengirim output DONE/Ran atau hasil proses ulang; jangan menyatakan keberhasilan produksi telah diverifikasi.
- Graphify di graphify-out dibuat sebelum fitur kenaikan; graf belum diperbarui. Folder hasil pemetaan diabaikan Git. Fakta kode terkini didahulukan bila graf berbeda.

## Pemeriksaan periode wali — 10 Desember 2026

Penyebab kode yang ditemukan: Rapor/Leger mengambil kelas wali pertama tanpa tahun, Leger mengambil semester aktif global, dan Preview wali mengambil pivot kelas pertama. Diperbaiki dengan pemilihan tahun/kelas dan validasi konteks semester pada halaman, PDF serta export. Status penugasan/data hosting pengguna belum diperiksa langsung.

10 tes/47 assertion lulus dalam SQLite in-memory (`/private/tmp/HomeroomAcademicYearTest.php`, tes sementara): default tahun baru, beralih tahun/kelas, nilai 81 tahun lama versus 92 tahun baru, reset draft/pagination, belum ditugaskan, semester tidak cocok, kelas milik wali lain, Preview, Cetak Semua lebih dari satu halaman (renderer PDF dimock), dan export data terpilih (Excel fake). Ini memeriksa data/alur, bukan tampilan visual PDF/XLSX penuh. Pint, kompilasi Blade, build lulus. Build tetap app-CXncEnrr.css pada pemeriksaan ini.

## Verifikasi penugasan per periode — 10 Desember 2026

17 tes/75 assertion lokal lulus pada `/private/tmp/AssignmentPeriodsTest.php` (sementara, bukan suite repo). Cakupan: migrasi mempertahankan ID arsip dan nilai, backfill periode aktif/bukti riwayat termasuk guru tanpa penugasan, up ulang tidak menggandakan, unique periode, copy idempotent dan batas kategori/sekolah/tanggal, tambah/edit/hapus, riwayat dengan nilai dilindungi, akses input nilai periode, simpan periode aktif, baca saja arsip, dan kolom leger historis admin/wali.

Pint, Blade cache, route-list dan Vite build lulus. SQLite memakai adapter fixture untuk migrasi Maret MySQL lama; bukan verifikasi DDL MySQL produksi atau uji konkurensi antarproses. Boost schema yang tersedia mengembalikan daftar tabel kosong; skema hosting belum diperiksa langsung. Migrasi aplikasi/hosting, push, deploy tidak dilakukan agen. Build baru app-DjKzpm4u.css harus mengikuti manifest saat diterbitkan.
