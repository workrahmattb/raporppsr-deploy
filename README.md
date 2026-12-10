# Rapor PPSR — Rapor Pondok

Aplikasi manajemen rapor madrasah berbasis Laravel 12 dan Livewire 4: data siswa/guru/kelas, penugasan guru, nilai, kehadiran, catatan wali kelas, PDF rapor berbahasa Arab, serta ekspor leger Excel. Kenaikan kelas massal mendukung Naik, Tinggal, dan Lulus dengan riwayat keanggotaan lintas tahun. Data akademik dipisahkan menurut kategori Putra/Putri; guru dan mata pelajaran digunakan bersama dalam sekolah.

Dokumentasi diperbarui hingga **10 Desember 2026**; pemeriksaan dilakukan bertahap pada area yang dicatat. Ini bukan hasil audit menyeluruh atau pemeriksaan langsung database produksi.

## Mulai membaca

1. [AGENTS.md](AGENTS.md) — aturan kerja AI dan Laravel Boost.
2. [Beranda dokumentasi](docs/Beranda%20Rapor%20PPSR.md) — urutan baca dan sumber kebenaran.
3. [Peta fitur](docs/Peta%20Fitur%20Rapor%20PPSR.md) — role, akses, alur, dan lokasi implementasi.
4. [Relasi data](docs/Relasi%20Data%20Rapor%20PPSR.md) — kategori, periode akademik, dan hubungan tabel.
5. [Panduan pengembangan](docs/Panduan%20Pengembangan%20Rapor%20PPSR.md) — tooling dan pemeriksaan perubahan.
6. [Catatan pemeriksaan](docs/Catatan%20Pemeriksaan%20Rapor%20PPSR.md) — batas verifikasi dan masalah yang perlu ditelusuri.
7. [Panduan deploy cPanel](docs/Panduan%20Deploy%20cPanel%20Aman.md) — update hosting tanpa menimpa data.
8. [memory.md](memory.md) — riwayat keputusan; bukan pengganti kode terbaru.

## Role

| Role | Akses utama |
| --- | --- |
| `super_admin` | Kedua kategori, Kelola Admin, dan perubahan tahun ajaran/semester |
| `admin` | Data akademik menurut `kategori_admin` Putra atau Putri; guru/mapel bersama |
| `guru` | Input nilai sesuai penugasan tingkat dan kategori; dapat menjadi wali jika memiliki kelas wali |
| `wali_kelas` | Kehadiran, catatan, rapor, dan leger kelas yang diwalikan |

Role disimpan sebagai satu nilai pada User. Guru yang menjadi wali dikenali melalui relasi kelas, bukan array multi-role. Periksa pembatasan data di komponen/model selain middleware rute; jangan menganggap Super Admin otomatis memiliki jaminan isolasi lintas sekolah pada semua fitur.

## Teknologi

Versi terpasang saat pemeriksaan: Laravel **12.49.0**, Livewire **4.1.0**, Flux **2.11.1**, Fortify **1.34.0**, Boost **2.10.3**, PHPUnit **11.5.50**, Laravel mPDF **2.1.13**, Laravel Excel **3.1.67**. Tailwind 4 dan Vite 7 digunakan untuk aset. Verifikasi ulang dengan `composer show --direct` dan lockfile frontend.

**Gunakan PHP 8.4 atau lebih baru yang kompatibel dengan lockfile.** Deklarasi dasar `composer.json` masih `^8.2`, tetapi dependensi terpasang mensyaratkan >=8.4. GD dan Mbstring diperlukan untuk PDF. DomPDF juga terpasang, tetapi jalur cetak rapor yang diperiksa menggunakan mPDF.

## Menyiapkan lingkungan pengembangan

```bash
git clone https://github.com/workrahmattb/raporppsr-deploy.git
cd raporppsr-deploy
composer install
npm ci
```

Untuk instalasi baru, salin `.env.example` ke `.env`, buat APP_KEY baru, dan atur **database pengembangan kosong yang terpisah**. Periksa migrasi sebelum menjalankannya: migrasi `2026_03_15_000001...` memakai SQL khusus MySQL serta konversi kelas ke tingkat yang perlu ditinjau. Jangan menjanjikan SQLite bekerja langsung atau menjalankan instalasi otomatis tanpa pemeriksaan ini.

`DatabaseSeeder` memanggil `SekolahSeeder` dan `AdminUserSeeder`; seeder admin membuat akun Super Admin dengan kredensial bawaan di sumber. Hanya gunakan untuk lingkungan baru yang terkendali dan ubah password. Jangan menjalankan seeder pada produksi yang sudah berisi data.

Setelah database siap:

```bash
npm run build
composer run dev
```

`composer setup` menjalankan pembuatan APP_KEY dan migrasi; **bukan prosedur update hosting**. Untuk aplikasi lama, pertahankan `.env`, APP_KEY, database, dan storage. Ikuti panduan deploy terpisah.

## Verifikasi

Gunakan pengujian yang relevan jika tersedia, Pint untuk PHP yang berubah, dan build untuk perubahan aset. PHPUnit terpasang, tetapi saat pemeriksaan ini belum ada folder `tests/` atau `phpunit.xml` di repositori. Tes sementara yang tercatat di memory tidak merupakan suite regresi yang bisa diasumsikan tersedia pada komputer lain.

Tidak semua fitur memakai periode pada akun; lihat penjelasan per fitur dalam dokumentasi. Tidak ada jaminan bahwa semua daftar dipaginasi, semua query bebas N+1, atau seluruh otorisasi telah diaudit.

## Keanggotaan dan kenaikan kelas

Buka Kelola Kelas → Kelola Siswa → Kenaikan / Kelulusan. Siswa aktif boleh masuk kelas pada tahun berbeda, tetapi aksi penambahan menolak kelas kedua pada tahun yang sama. Naik/Tinggal menambahkan keanggotaan baru; Lulus mengubah status. Nilai, catatan, dan kelas lama tidak dipindahkan atau dihapus. Lihat peta fitur untuk aturan tingkat, kategori, dan semester.

Fitur membutuhkan migrasi `2026_12_04_192208_add_class_history_to_kenaikan_kelas_table.php`. Jika kode sudah diperbarui tetapi migrasi masih Pending, proses dapat gagal 500 karena kolom `kelas_asal_id` belum ada. Ikuti panduan deploy dan jangan menggunakan migrate:fresh.

## Penugasan guru per periode

Penugasan disimpan per semester, dengan tahun ajaran ditentukan melalui relasi semester. Admin memilih Tahun Ajaran/Semester pada daftar dan formulir, lalu dapat menyalin penugasan dari periode lebih awal per Putra/Putri. Duplikat dilewati tanpa menimpa data. Penugasan yang memiliki nilai tidak dapat diubah/dihapus lewat UI agar akses riwayat tetap tersedia.

Migrasi `2026_12_10_063625_add_semester_to_guru_mata_pelajaran_table.php` wajib sebelum memakai kode ini. Baris penugasan lama tetap sebagai arsip tanpa periode; migrasi membuat baris periode aktif sekolah dan periode yang terbukti dari nilai, termasuk guru pencatat yang penugasan lamanya sudah dihapus. Nilai tidak ditulis ulang. Periksa daftar tiap periode setelah migrasi dan gunakan fitur salin untuk periode baru. Ikuti panduan cPanel untuk backup, maintenance, migrasi, dan sinkronisasi build.
