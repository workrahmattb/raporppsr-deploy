---
title: "Peta Fitur Rapor PPSR"
tags:
  - raporppsr
  - dokumentasi
updated: 2026-12-10
---

# Peta Fitur Rapor PPSR

Kembali ke [[Beranda Rapor PPSR]]. Hubungan data: [[Relasi Data Rapor PPSR]].

## Alur utama

Sekolah → tahun ajaran dan semester → kelas Putra/Putri → anggota kelas → guru/mapel bersama → penugasan guru berdasarkan tingkat + kategori + semester → input nilai → kehadiran/catatan → preview/PDF rapor dan leger Excel.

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
| Anggota kelas | `app/Livewire/Admin/Kelas/ManageSiswa.php`, `app/Actions/EnrollStudentInClass.php` |
| Kenaikan/kelulusan massal | `app/Livewire/Admin/Kelas/Promotion.php`, `app/Actions/PromoteClassStudents.php` |
| Penugasan + pencarian guru/mapel | `app/Livewire/Admin/PenugasanGuru/` |
| Input nilai | `app/Livewire/Guru/InputNilai/{Index,Form}.php` |
| Kehadiran/catatan | `app/Livewire/WaliKelas/{Kehadiran,Catatan}/` |
| Cetak admin/wali | `app/Livewire/{Admin,WaliKelas}/Rapor/{Index,Preview}.php` |
| Leger | `app/Livewire/{Admin,WaliKelas}/LegerKelas/Index.php`, `app/Exports/LegerKelasExport.php` |
| Pengaturan rapor | `app/Livewire/Admin/RaporSettings/Edit.php`, `app/Models/RaporSetting.php` |
| View | `resources/views/livewire/` sesuai area komponen; layout `resources/views/layouts/` |
| Login/profil | Fortify, `app/Actions/Fortify/`, `app/Providers/FortifyServiceProvider.php`, `routes/settings.php` |

## Perilaku penting

- Kelas, siswa, dan penugasan memiliki kategori. Penugasan guru memakai tingkat VII–XII + kategori + semester (tahun melalui semester), bukan satu ID kelas. Guru dan mapel digunakan bersama.
- Detail guru menampilkan username/role; password berupa hash dan tidak ditampilkan. Penyimpanan password yang dapat dibuka kembali dibatalkan pengguna.
- Password minimum 7 karakter, tanpa syarat kombinasi huruf/angka/simbol pada aturan yang disederhanakan. Periksa `AppServiceProvider`, `PasswordValidationRules`, dan formulir akun/guru sebelum mengubah.
- Siswa admin: kolom orang tua pada tabel diganti input Nama Arabic; data orang tua tidak dihapus. Wali juga dapat mengedit Nama Arabic di Cetak Rapor, hanya untuk siswa kelasnya.
- Input Nama Arabic disimpan ketika blur; Enter memanggil blur. Tidak ada tombol Simpan. Mendukung RTL, kosong menjadi null, maksimal 255 karakter. Indikator Tersimpan tersedia.
- Cetak Rapor wali memakai pagination 10 dan nomor urut berlanjut. Cetak Semua mengambil seluruh kelas.
- Cetak admin: tahun mengikuti tahun ajaran aktif sekolah saat pertama dibuka; semester awal dicari hanya pada tahun tersebut; pilihan semester difilter tahun. Mengganti tahun mereset kelas, semester, dan halaman. Tahun memakai atribut `tahun`, bukan `nama`.
- Admin (Leger Kelas): pilihan Tahun Ajaran default tahun aktif sekolah; kelas dan semester dibatasi tahun pilihan. Ganti tahun mengosongkan kelas dan hasil lama, memilih semester aktif atau semester terbaru yang tersedia. Tahun sebelumnya tetap bisa dibaca/diekspor. Server memeriksa sekolah serta kecocokan tahun kelas/semester saat memuat dan ekspor.
- Wali (Cetak Rapor/Leger): pemilih Tahun Ajaran dan Kelas, default tahun aktif sekolah. Kelas hanya yang diwalikan akun tersebut pada tahun pilihan; semester dibatasi tahun kelas. Bila belum ada penugasan tahun aktif, halaman menjelaskan bahwa admin perlu menetapkan wali. Tahun lama tetap bisa dipilih.
- Pengaturan Putra/Putri: tanggal rapor dan kepala MTs/MA terpisah; penyesuaian teks hanya judul/subjudul, ditambah logo. Teks lain tetap format lama. Logo PNG/JPG privat di `storage/app/private/rapor-logos/`, dirender sebagai data URI, fallback `public/img/logo-ppsr.png`.
- PDF: route `admin.rapor.print`/`wali-kelas.rapor.print` memanggil `Preview::print`; cetak seluruh kelas memanggil `Index::printAllByClass`. Rapor menggunakan mPDF; konfigurasi `config/pdf.php`, F4 215×330 mm pada aksi cetak yang diperiksa.

Jangan menganggap semua fitur wali sudah memilih periode dengan cara sama; lihat [[Catatan Pemeriksaan Rapor PPSR]].

## Keanggotaan dan kenaikan kelas (5 Desember 2026)

Siswa aktif boleh memiliki keanggotaan di tahun berbeda, tetapi penambahan manual dan aksi kenaikan menolak kelas kedua pada tahun yang sama. Riwayat tidak dihapus. Akses mengikuti sekolah dan kategori pada server.

Buka Kelola Kelas → Kelola Siswa → Kenaikan / Kelulusan. Pilih semester Genap kelas asal, keputusan, siswa, dan (untuk Naik/Tinggal) tahun serta kelas tujuan. Naik menaikkan satu tingkat, Tinggal tetap pada tingkat yang sama; keduanya harus menuju tahun yang tanggal mulainya setelah tahun asal. Lulus hanya kelas akhir VI/IX/XII dan mengubah status siswa. Siswa yang sudah punya kelas tahun berikutnya tidak bisa diluluskan dari tahun lama.

Satu kelompok diproses dalam transaksi, dengan penguncian siswa. Jika konflik/validasi gagal, seluruh kelompok dibatalkan. Keputusan siswa per semester tidak ditimpa, termasuk keputusan lama. Belum ada pembatalan keputusan lewat UI; koreksi keputusan yang sudah disimpan memerlukan peninjauan tersendiri. Fitur tidak memindahkan nilai atau menghapus kelas lama.

Migrasi baru: `2026_12_04_192208_add_class_history_to_kenaikan_kelas_table.php`. Harus dijalankan sebelum fitur digunakan. Database produksi tidak diubah selama implementasi lokal.

## Keluarkan beberapa siswa dari kelas — 8 Desember 2026

Kelola Siswa menyediakan checkbox per baris, Pilih semua di halaman ini, Kosongkan pilihan, penghitung lintas halaman, serta Keluarkan yang dipilih. Pilihan tetap tersimpan saat pagination. Dialog mengonfirmasi jumlah siswa dan kelas/tahun sebelum menghapus hanya baris `kelas_siswa` kelas tersebut. Data master siswa, nilai, keputusan kenaikan, dan keanggotaan kelas lain tidak dihapus. Akses rapor lama yang membutuhkan keanggotaan tersebut dapat terpengaruh; dialog menyebutkan dampak ini.

ID kelas dan daftar siswa yang telah dikonfirmasi dikunci terhadap perubahan klien. Server memeriksa role, sekolah, kategori, dan keanggotaan pada konfirmasi serta sebelum penyimpanan transaksi. Pilihan yang kedaluwarsa atau berisi bukan anggota ditolak seluruhnya. Penghapusan satu siswa tetap tersedia melalui pemeriksaan yang sama. Tidak ada migrasi baru untuk fitur ini.

## Pindah kelas paralel — 8 Desember 2026

Di Kelola Siswa, gunakan checkbox yang sama, pilih kelas tujuan, lalu Pindahkan yang dipilih dan konfirmasi. Pilihan tujuan dibatasi kelas lain dengan sekolah, kategori, tingkat, dan tahun ajaran yang sama; beda tingkat/tahun menggunakan proses kenaikan.

`app/Actions/TransferClassStudents.php` memeriksa ulang akses, keanggotaan dan status aktif, serta menolak siswa yang sudah memiliki keputusan kenaikan pada tahun asal. Seluruh kelompok diproses dalam transaksi dan penguncian siswa; konflik penempatan membatalkan seluruh kelompok. Keanggotaan asal diganti tujuan dengan nomor absen null. Nilai kelas asal pada semester tahun yang sama diubah kelas_id-nya ke tujuan tanpa mengubah angka atau guru pencatat. Kehadiran/sikap/catatan berbasis siswa+semester tetap, begitu pula keanggotaan/nilai tahun lain. Riwayat keputusan kenaikan tidak ditulis ulang. Fitur belum memiliki jurnal khusus perpindahan atau pembatalan lewat UI.

## Periode wali kelas — 10 Desember 2026

`app/Concerns/SelectsHomeroomClass.php` dipakai Cetak Rapor dan Leger untuk pemilihan tahun/kelas yang konsisten. Jika tidak ada tahun aktif, default tahun terbaru yang memiliki kelas wali; jika tahun aktif ada tetapi belum ditugaskan, jangan diam-diam mengambil kelas lama. Form pemilih: `resources/views/components/homeroom-filters.blade.php`.

Pergantian tahun/kelas mereset semester dan draft Rapor/pagination atau menghitung ulang Leger. Preview/PDF satu siswa mencari membership pada tahun semester serta wali pemiliknya; link membawa kelasId. Cetak Semua membawa kelasId dan membaca semua anggota kelas tanpa batas pagination. Ekspor leger memuat ulang data dan otorisasi pada server. Nama Arabic/catatan tidak boleh menulis siswa kelas lain.

Perubahan ini hanya pada Cetak Rapor, Preview/PDF, dan Leger wali, bukan formulir Kehadiran/Catatan terpisah yang masih memiliki temuan lama. Tidak ada migrasi tambahan. Tahun ajaran, semester, kelas baru, penempatan siswa dan wali harus sudah diisi admin untuk menampilkan data baru.

## Semester Input Nilai Guru — 10 Desember 2026

Form Input Nilai memilih semester aktif hanya dari tahun ajaran kelas yang dibuka. Saat load/simpan, semesterId diperiksa ulang terhadap tahun kelas dan status aktif; jika salah atau dinonaktifkan, simpan ditolak dengan pesan di form. Penugasan dan keanggotaan siswa tetap diperiksa seperti sebelumnya. Daftar kelas tetap mengikuti tahun aktif. Pembaruan mode lihat semester dijelaskan di bawah. Perbaikan ini tidak mengubah alur input atau navigasi lainnya dan tidak memerlukan migrasi.

## Lihat nilai semester tidak aktif — 10 Desember 2026

Form Input Nilai Guru menyediakan dropdown semester dalam tahun ajaran kelas. Default tetap semester aktif; pilihan tidak aktif berlabel Lihat saja. Perubahan pilihan memuat ulang nilai kelas/mapel/semester dan mengosongkan draft sebelumnya. Semester tidak aktif ditampilkan sebagai teks tanpa input dan tanpa Simpan. Server memeriksa penugasan/tahun pada pembacaan; save juga mewajibkan is_active. Perilaku tanpa semester aktif saat membuka form tetap mengikuti redirect lama; tidak menambahkan pemilih tahun ajaran atau mengubah daftar kelas.

## Filter periode di daftar Input Nilai Guru — 10 Desember 2026

Pilihan Tahun Ajaran dan Semester kini berada di halaman daftar sebelum tombol aksi, bukan di dalam form. Default tahun aktif sekolah; semester aktif pada tahun itu diprioritaskan, atau semester tersedia terbaru untuk melihat arsip. Tahun pilihan memfilter kelas menurut penugasan guru yang saat ini tersimpan (tingkat/mapel/kategori); belum ada histori penugasan per tahun yang terpisah.

Tombol Input Nilai muncul untuk tahun dan semester aktif, selain itu Lihat Nilai. Link membawa semesterId; form membaca periode tersebut, dan tautan kembali membawa tahun/semester agar pilihan tetap. Form menampilkan ringkasan periode dan mode baca, tanpa dropdown semester. Server juga melarang simpan pada tahun nonaktif meskipun flag semester lama masih aktif. Tahun/semester lintas sekolah atau tidak cocok dengan kelas ditolak. Membuka arsip dengan semester tidak aktif tetap diizinkan walaupun tidak ada semester aktif pada tahun lama; jika tahun kelas belum punya semester sama sekali, form mengarah ke daftar.

## Penugasan guru per tahun/semester — 10 Desember 2026

- Tahun Ajaran/Semester tersedia pada daftar, tambah dan edit. Tahun berasal dari relasi semester, sehingga tidak menyimpan dua foreign key periode yang bisa bertentangan. Kategori/tingkat dan pencarian guru/mapel tetap.
- Salin Penugasan pada daftar: pilih periode tujuan, periode sumber yang tanggal mulainya lebih awal, dan kategori. Aksi CopyTeacherAssignments menambahkan yang belum ada, melewati duplikat, serta tidak menyalin/mengubah nilai atau sumber. Bisa diulang tanpa penambahan ganda. Tidak menimpa atau menghapus penugasan tujuan yang sudah ada.
- SaveTeacherAssignment memeriksa periode, sekolah, kategori dan duplikat. Penugasan dengan nilai tidak boleh diganti atau dihapus, termasuk perubahan guru/mapel/periode; gunakan baris baru untuk periode berikutnya. Penugasan tanpa nilai tetap bisa diedit/dihapus. Hasil simpan tetap redirect SPA ke daftar periode terkait.
- Input Nilai Guru mengambil penugasan semester pilihan dan mengotorisasi ulang saat load/save. Akses tahun lama mengikuti penugasan periode lama, bukan daftar penugasan global terbaru. Periode tidak aktif tetap hanya lihat; penugasan nilai lama yang sudah hilang dipulihkan berdasarkan guru pencatat oleh migrasi.
- Leger admin/wali mengambil mapel dari penugasan periode itu atau mapel yang benar-benar punya nilai kelas/semester tersebut. Dengan demikian, kolom nilai lama tetap ada meski penugasannya tidak ada. Statistik penugasan Dashboard Guru dibatasi periode aktif.
- Data model: GuruMataPelajaran.semester(), semester_id pada pivot relasi Guru/Mapel; aksi dan trait SelectsAssignmentPeriod menjadi rujukan. Format rapor, formula/ranking, anggota kelas, kategori akses, dan aturan angka nilai tidak diganti.
- Arsip lama tanpa periode tampil melalui pilihan Tampilkan arsip tanpa periode. Arsip tidak berlaku sebagai izin global. Migrasi tidak menebak periode lain yang tidak aktif dan belum ada bukti nilai; admin perlu meninjau/menyalin atau membuat penugasan periode tersebut.

Cetak Semua Rapor Admin/Wali memakai `chunkLoadView` dengan batas bagian per siswa pada template bersama `print-all`, agar HTML satu kelas tidak dikirim sekaligus ke parser mPDF. Hasil tetap satu PDF dengan pemisah halaman yang sama; tidak menaikkan batas PHP hosting.
