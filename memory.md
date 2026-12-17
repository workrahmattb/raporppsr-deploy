# Memory - Edit Session

## Tanggal
24 April 2026

---

## 1. Penugasan Guru - Tambah Tingkat Kelas X, XI, XII

### Files Edited:
- `app/Livewire/Admin/PenugasanGuru/Create.php`
- `app/Livewire/Admin/PenugasanGuru/Edit.php`
- `resources/views/livewire/admin/penugasan-guru/index.blade.php`

### Perubahan:
- Validasi tingkat: `VII,VIII,IX` → `VII,VIII,IX,X,XI,XII`
- Dropdown options tingkat di Create & Edit
- Filter dropdown di Index page

---

## 2. Admin/Guru/Create.php - Redirect SPA Fix

### File Edited:
- `app/Livewire/Admin/Guru/Create.php`

### Perubahan:
- Line 92: `return redirect()->route('admin.guru.index')` → `$this->redirectRoute('admin.guru.index', navigate: true)`
- Membuat save button menggunakan SPA behavior (tanpa full page reload)

---

## 3. Semua Tombol Batal - Tambahkan wire:navigate

### Files Edited:

#### Create Pages:
- `resources/views/livewire/admin/guru/create.blade.php`
- `resources/views/livewire/admin/siswa/create.blade.php`
- `resources/views/livewire/admin/kelas/create.blade.php`
- `resources/views/livewire/admin/mata-pelajaran/create.blade.php`
- `resources/views/livewire/admin/tahun-ajaran/create.blade.php`
- `resources/views/livewire/admin/penugasan-guru/create.blade.php` (sudah ada)

#### Edit Pages:
- `resources/views/livewire/admin/kelas/edit.blade.php`
- `resources/views/livewire/admin/tahun-ajaran/edit.blade.php`

### Perubahan:
- Semua `<a href="{{ route(...) }}">` → `<a href="{{ route(...) }}" wire:navigate>`
- Back button & Batal button sekarang tidak full page reload

---

## 4. Link Back (Header) di Create Pages - Tambahkan wire:navigate

### Files Edited:
- `resources/views/livewire/admin/tahun-ajaran/create.blade.php`
- `resources/views/livewire/admin/mata-pelajaran/create.blade.php`
- `resources/views/livewire/admin/kelas/create.blade.php`
- `resources/views/livewire/admin/siswa/create.blade.php`
- `resources/views/livewire/admin/guru/create.blade.php`

### Perubahan:
- Back button (icon panah) sudah pakai `wire:navigate`

---

## 5. Index Pages - Semua Link Navigasi Pakai wire:navigate

### Files Edited:
- `resources/views/livewire/admin/tahun-ajaran/index.blade.php`
  - Tambah button + Edit link
- `resources/views/livewire/dashboard.blade.php`
  - Kelola Tahun Ajaran link
  - Enable & fix link Kelola Siswa, Kelola Kelas (temporarily disabled)
  - Enable & fix link Rekap Nilai, Cetak Rapor (temporarily disabled)

---

## Ringkasan

| Kategori | Jumlah Edit |
|----------|-------------|
| PHP Files | 3 |
| Blade Files | 11 |
| Total Link Diperbaiki | 20+ |

**Semua navigasi sekarang menggunakan SPA behavior Livewire (tanpa full page reload)**

---

## Tanggal
5 Mei 2026

---

## 1. Perbaikan Identity Section - Border & Alignment

### Files Edited:
- `resources/views/livewire/admin/rapor/print.blade.php`
- `resources/views/livewire/admin/rapor/print-all.blade.php`
- `resources/views/livewire/wali-kelas/rapor/print.blade.php`

### Perubahan:
- Menambahkan double border (`3px double #000`) pada `.identity-box`
- Menambahkan `border-collapse: collapse` pada `.identity-table`
- Menghapus border dalam cell (`border: none`)
- Menambahkan `text-align: right` pada nama siswa Arabic, tahun ajaran, kelas, semester
- Memperbaiki padding dan width separator agar lebih dekat

---

## 2. Fix Function Redeclaration Error

### Masalah:
Error `Cannot redeclare function toArabicNumerals()` saat cetak rapor semua siswa (print-all-class).

### Files Edited:
- `resources/views/livewire/admin/rapor/print.blade.php`
- `resources/views/livewire/admin/rapor/print-all.blade.php`
- `resources/views/livewire/wali-kelas/rapor/print.blade.php`

### Solusi:
Menambahkan `function_exists()` check sebelum mendeklarasikan fungsi:
```php
if (!function_exists('toArabicNumerals')) {
    function toArabicNumerals($number) { ... }
}
```

---

## 3. Menghapus Tanda Kurung di Nama Wali Kelas

### Files Edited:
- `resources/views/livewire/admin/rapor/print.blade.php`
- `resources/views/livewire/admin/rapor/print-all.blade.php`
- `resources/views/livewire/wali-kelas/rapor/print.blade.php`

### Perubahan:
- Menghapus `(....................................)` di area tanda tangan
- Menggunakan string kosong jika nama kosong

---

## 4. Menambahkan Fitur Cetak Semua Siswa untuk Wali Kelas

### Files Created/Edited:

#### a. Controller
- `app/Livewire/WaliKelas/Rapor/Index.php`
  - Method baru: `printAllByClass()`
  - Load kelas langsung dari database (tidak menggunakan $this->kelas)
  - Validasi semester dari query string
  - Verifikasi user adalah wali kelas yang benar

#### b. Route
- `routes/web.php` (line 117)
  ```php
  Route::get('/print-all-class', [\App\Livewire\WaliKelas\Rapor\Index::class, 'printAllByClass'])->name('print-all-class');
  ```

#### c. View
- `resources/views/livewire/wali-kelas/rapor/index.blade.php`
  - Button "Cetak Semua" muncul setelah pilih semester
  - Link ke route `wali-kelas.rapor.print-all-class` dengan parameter semesterId

---

## 5. Sinkronisasi UI Admin & Wali Kelas

### Files Disinkronkan:
- `print.blade.php` (admin)
- `print.blade.php` (wali-kelas)
- `print-all.blade.php` (admin)

### Hasil:
- Ketiga file sekarang memiliki UI yang konsisten
- Menghapus comment yang tidak diperlukan
- Menyatukan format signature/tanda tangan

---

## Ringkasan

| Kategori | Jumlah File |
|----------|-------------|
| PHP Files | 4 |
| Blade Files | 3 |
| Routes | 1 |

| Fitur | Status |
|-------|--------|
| Border identity section | ✅ Selesai |
| Alignment Arabic text | ✅ Selesai |
| Hapus tanda kurung nama | ✅ Selesai |
| Fix function error | ✅ Selesai |
| Print all (Admin) | ✅ Selesai |
| Print all (Wali Kelas) | ✅ Selesai |
| Sinkronisasi UI | ✅ Selesai |

**Semua perbaikan telah diuji dan berjalan dengan baik**
---

## Tanggal
17 November 2026

## Fitur dan keputusan terbaru

- Detail guru: tombol View pada daftar guru; halaman menampilkan identitas, kontak, kepegawaian, username, dan role. Password tetap berupa hash dan tidak ditampilkan. Usulan penyimpanan password yang dapat dibuka kembali dibatalkan pengguna.
- Kelas memiliki kategori Putra/Putri. Kelas dan penugasan lama diberi nilai awal Putri.
- Penugasan guru memiliki kategori Putra/Putri, termasuk validasi duplikasi berdasarkan guru, mapel, tingkat, dan kategori. Pilihan guru/mapel dapat dicari lewat dropdown pada formulir tambah/edit.
- Daftar input nilai mengikuti tingkat serta kategori penugasan. Form input nilai memeriksa akses saat membuka/menyimpan; ID kelas/mapel dikunci dan siswa yang dikirim harus anggota kelas tersebut.
- Leger menyesuaikan mata pelajaran dengan kategori kelas.
- Pengaturan rapor Putra/Putri memisahkan tanggal rapor, kepala MTs, dan kepala MA. Penyesuaian tampilan dibatasi oleh keputusan pengguna: **hanya logo, judul rapor, dan subjudul/nama pondok**. Teks lainnya mengikuti format lama yang sama.
- Logo PNG/JPG disimpan di `storage/app/private/rapor-logos/`, lalu disisipkan sebagai data URI pada hasil cetak. Jangan memasukkan unggahan privat ke Git.
- Akun berusername `admin` menjadi Super Admin (`super_admin`) dan tetap dapat mengakses kedua bagian. Password lama dipertahankan.
- Admin biasa tetap ber-role `admin`, dengan kolom `kategori_admin` Putra/Putri. Admin tanpa kategori ditolak. Guru dan mata pelajaran dipakai bersama sesuai keputusan pengguna.
- Pembatasan kategori diterapkan pada siswa, kelas, penugasan, rapor, leger, dan pengaturan rapor, termasuk akses URL/aksi simpan/ekspor. Siswa memiliki kategori tersendiri, tidak disimpulkan hanya dari jenis kelamin.
- Super Admin memiliki menu Kelola Admin untuk membuat/mengedit akun admin dan menentukan kategorinya. Menu ini berada **paling bawah sidebar** dan hanya terlihat bagi Super Admin.
- Tahun ajaran/semester dipakai bersama; mutasinya dibatasi ke Super Admin untuk menghindari perubahan atau penghapusan kelas lintas bagian.
- Middleware role didaftarkan sebagai persistent middleware Livewire agar pemeriksaan tetap berjalan pada permintaan lanjutan.

## Verifikasi lokal dan batasnya

- Pengujian akses terakhir: 22 tes, 92 assertion lulus. Tes sementara berada di `/private/tmp/AdminCategoryAccessTest.php`; belum menjadi suite regresi yang tersimpan di repositori.
- Pengujian penyesuaian rapor sebelumnya: 9 tes, 58 assertion lulus. Contoh PDF telah diperiksa secara visual dengan mPDF.
- Pint, kompilasi Blade, build Vite, dan validasi Composer berhasil pada pemeriksaan lokal.
- Pemeriksaan ini bukan audit menyeluruh. Pengguna sedang memeriksa seluruh fitur di hosting; hasil pemeriksaan lengkap belum dilaporkan.

## Deploy cPanel yang telah dilakukan pengguna

- Domain: `https://rpi.ppsyafaaturrasul.com`.
- Document Root berdasarkan tangkapan layar cPanel: `$HOME/public_html/rpi.ppsyafaaturrasul.com`.
- Root proyek pada Terminal bernama `raporppsr-deploy`; **folder publik domain terpisah dari `public` proyek**. Jangan mengasumsikan keduanya sama.
- Pengguna melaporkan PHP CLI 8.4.27. Dependency lock saat ini membutuhkan PHP >= 8.4.
- Update hosting berhasil fast-forward dari `24d58f2` ke `eda597e`.
- `composer install --no-dev --prefer-dist --optimize-autoloader --no-interaction` dan pemeriksaan platform berhasil. Cache lama dibersihkan.
- Keenam migrasi November selesai `DONE`, lalu tercatat `Ran` pada batch 15 menurut output hosting. Migrasi Maret tetap `Ran` pada batch 14.
- Pengguna menyatakan website kembali bisa diakses setelah perbaikan CSS. Jangan menyamakan pernyataan ini dengan verifikasi seluruh fitur/data produksi.

## Backup dan perubahan khusus hosting

- Sebelum update, pengguna menjalankan maintenance dan membuat arsip `.env`, `storage`, `public`, migrasi, serta file Composer pada `$HOME/rapor-backups/<timestamp>/file-sebelum-update.tar.gz`. Arsip berhasil dibaca dengan `tar -tzf`.
- Arsip tersebut **tidak mencakup database**. Backup SQL diminta berulang kali, tetapi konfirmasi eksplisit keberadaan/hasil pemulihannya belum diberikan dalam percakapan.
- Git stash hosting berhasil dibuat dengan pesan `backup perubahan hosting sebelum update`, mencakup perubahan migrasi Maret dan file terlacak dalam `storage`. Jangan melakukan `stash pop` seluruhnya karena cache lama sudah dilepas dari Git.
- Instruksi pemulihan selektif migrasi Maret dan `storage/fonts` sudah diberikan. Pengguna tidak mengirim output khusus langkah tersebut; pelaksanaannya belum diverifikasi secara terpisah.
- Migrasi Maret di hosting pernah diedit manual: menghapus `kelas_id`, membuat `tingkat`, dan memulihkan foreign key guru. Ada berkas `.bak`. Jangan menimpa, menjalankan ulang, atau rollback migrasi ini sembarangan.
- Cache mPDF, cache Blade di `public/storage`, dan log telah dilepas dari pelacakan Git; file runtime/unggahan privat diabaikan melalui `.gitignore`. Penghapusan `delete mode` dalam pull berkaitan dengan file terlacak tersebut, bukan penghapusan tabel siswa/nilai.

## Insiden CSS dan prosedur deploy berikutnya

- Setelah pull, manifest meminta `app-7yltKew0.css`. Pemeriksaan HTTP awal menunjukkan CSS baru 404, sementara CSS lama `app-2tDBhRDi.css` masih 200.
- Izin `public/build` proyek sudah diperbaiki, tetapi penyebab utama yang terkonfirmasi adalah **build baru belum disalin ke Document Root domain yang terpisah**.
- Pengguna menyalin hanya `public/build/.` ke `$HOME/public_html/rpi.ppsyafaaturrasul.com/build/`, lalu mengatur direktori 755 dan file 644. Database, `.env`, index publik, dan unggahan tidak disalin oleh langkah ini.
- Sesudah penyalinan, pemeriksaan HTTP langsung atas CSS baru menghasilkan **200, Content-Type text/css, Content-Length 229614**. Pengguna mengonfirmasi tampilan kembali normal.
- `umask 077` hanya digunakan untuk backup privat; kembalikan `umask 022` sebelum Git/Composer/build agar file publik baru tidak terlalu ketat izinnya. Hal ini merupakan potensi masalah izin yang ditangani, bukan satu-satunya penyebab CSS pada insiden ini.
- Untuk deploy berikutnya: backup dan periksa migrasi, update kode, install dependensi terkunci, jalankan migrasi tambahan yang sudah diverifikasi, optimasi cache, serta **sinkronkan `public/build` ke folder publik domain**. Jangan menyalin seluruh proyek ke Document Root atau menimpa `index.php`/`.htaccess` hosting tanpa memeriksa susunannya.
- Panduan lengkap: `docs/Panduan Deploy cPanel Aman.md`. Panduan lokal telah ditambahkan penjelasan pengembalian umask setelah backup.
- Pertahankan `.env`, `APP_KEY`, database hosting, storage, backup, dan stash selama pemeriksaan. Jangan memakai `composer setup`, `key:generate`, `migrate:fresh`, `migrate:refresh`, seeder, reset/clean paksa, atau rollback otomatis pada update berisi data.

## Pembaruan 18 November 2026

- Cetak Rapor wali kelas: pagination 10 siswa per halaman, nomor urut berlanjut antarhalaman, dan kolom Nama Arabic yang dapat diedit langsung. Cetak Semua tetap mengambil seluruh siswa kelas, bukan hanya halaman aktif.
- Tabel Siswa admin: kolom Nama Orang Tua diganti Nama Arabic. Data orang tua tetap tersimpan; hanya tampilan kolom yang diganti.
- Pada kedua tabel, tombol Simpan telah dihapus atas permintaan pengguna. Nama Arabic disimpan saat input kehilangan fokus (`wire:blur`), termasuk klik tempat lain atau Tab. Enter memanggil `$el.blur()` agar memakai alur simpan yang sama. Input mendukung RTL, maksimal 255 karakter, nilai kosong menjadi null, dan indikator Tersimpan tersedia.
- Penyimpanan Nama Arabic memeriksa akses: wali kelas hanya siswa kelas yang diwalikan pada sekolahnya; admin mengikuti kategori Putra/Putri dan sekolah; Super Admin tetap dibatasi sekolah pada aksi simpan ini. Catatan wali kelas juga memverifikasi keanggotaan siswa dan semester tahun ajaran kelas.
- Pengujian lokal tabel: 8 tes, 28 assertion lulus (tes sementara `/private/tmp/AdminArabicTableTest.php` dan `/private/tmp/WaliRaporTableTest.php`, belum menjadi suite regresi di repositori). Kompilasi Blade, Pint, dan build Vite berhasil. Aset build yang dihasilkan `app-Br1n9PAa.css`.
- Pengguna berhasil pull hosting dari `e6d1d47` ke `7ba581f` (perubahan input Nama Arabic). Penyalinan build awal gagal karena variabel `WEB_ROOT` kosong dan mengarah ke `/build`; instruksi menetapkan ulang variabel ke `$HOME/public_html/rpi.ppsyafaaturrasul.com` telah diberikan. Output keberhasilan penyalinan ulang tidak dikirim.
- Diagnosis Cetak PDF hosting: GD dan Mbstring asli aktif di CLI; tes mPDF sederhana berhasil menghasilkan PDF 14689 byte. Route admin Cetak PDF terdaftar. Tangkapan layar menunjukkan 404 untuk siswa 452 dan semester 5, bukan error renderer PDF. Pengguna menemukan penyebabnya adalah semester yang dipilih tidak sesuai data dan menyatakan sudah menemukan solusi. Tidak ada perubahan konfigurasi PDF pada diagnosis ini.
- Perbaikan terbaru tampilan Tahun Ajaran: `resources/views/livewire/admin/rapor/index.blade.php` mengganti `$ta->nama` menjadi `$ta->tahun`; `resources/views/livewire/wali-kelas/rapor/index.blade.php` mengganti `$kelas->tahunAjaran->nama` menjadi `$kelas->tahunAjaran->tahun`. Model TahunAjaran memakai kolom `tahun`, tanpa atribut `nama`, sehingga label sebelumnya kosong.
- Perbaikan Tahun Ajaran hanya memperbaiki label yang sudah ada: admin memiliki dropdown, wali kelas menampilkan tahun pada informasi kelas dan belum memiliki dropdown Tahun Ajaran tersendiri. Tidak menambahkan pemilihan lintas tahun/kelas.
- Kompilasi Blade dan `git diff --check` untuk perbaikan label Tahun Ajaran berhasil. Tidak ada migrasi atau perubahan dependensi. Perbaikan label masih lokal; belum ada push atau deploy yang dilakukan/dikonfirmasi untuk perubahan ini.


## Pembaruan dokumentasi 24 November 2026

- Pengguna meminta dokumentasi dirapikan agar AI memiliki panduan lengkap dengan bukti kode. README, Beranda, Peta Fitur, Relasi Data, Panduan Pengembangan, Catatan Pemeriksaan, dan panduan cPanel diselaraskan. AGENTS diberi pintu masuk dokumentasi; pengantar CLAUDE lama tentang Laravel 12/13 dan donasi diganti, blok Boost dipertahankan.
- Kondisi kode sekarang: Cetak Rapor admin mengawali tahun dari semester aktif, daftar semester hanya tahun terpilih, perubahan tahun mengosongkan kelas/semester serta mereset pagination. Label tahun memakai `tahun`. Wali mengikuti tahun kelas; belum ada dropdown tahun tersendiri. Riwayat filter semester: 1 tes/7 assertion pernah lulus; tidak dijalankan ulang untuk pekerjaan dokumentasi.
- Commit lokal terakhir yang diperiksa sebelumnya adalah d60b061; pengguna telah diberi panduan pull, belum mengirim konfirmasi hosting untuk commit tersebut. Jangan menyatakan fitur terakhir sudah ter-deploy tanpa memeriksa server.
- Dicatat temuan belum diperbaiki: query semester `status = Aktif` pada Kehadiran/Catatan wali berbeda dari kolom `is_active` pada model/migrasi. Tidak mengubah kode aplikasi dalam pekerjaan dokumentasi.
- README tidak lagi menjanjikan PHP 8.2 atau instalasi SQLite tanpa kendala. Platform dependensi saat ini PHP >=8.4; migrasi Maret memakai SQL MySQL dan memerlukan tinjauan konversi data.
- Panduan deploy membedakan update Git rutin dari checkout terpisah/rsync, menyertakan penetapan ulang WEB_ROOT dan sinkronisasi build hanya jika berubah. Riwayat backup/status produksi tetap dipisahkan dari fakta lokal.
- Tidak menambahkan suite tes atau mengklaim audit menyeluruh; tes historis sementara tidak menjadi regresi portabel. Tidak menjalankan migrasi, seeder, push, atau deployment pada pembaruan dokumentasi ini.


## Kenaikan kelas dan riwayat siswa — 5 Desember 2026

- User menyetujui implementasi perbaikan keanggotaan per tahun dan proses massal Naik/Tinggal/Lulus. Dropdown ManageSiswa tidak lagi mengecualikan siswa dari semua tahun; hanya siswa aktif dengan kategori/sekolah sama yang belum punya kelas di tahun target yang ditawarkan.
- Aksi `EnrollStudentInClass` digunakan penambahan manual dan kenaikan: otorisasi admin, kategori/sekolah, status aktif, satu kelas per siswa per tahun, transaksi dan row lock siswa. Riwayat tahun lama dipertahankan. Constraint pivot lama tetap per kelas+siswa; invariant per tahun dijaga aksi, bukan constraint lintas tabel. Data lama tidak diubah otomatis.
- Halaman baru `Admin/Kelas/Promotion` dan route `admin.kelas.promotion` (`/{kelasId}/kenaikan`) ditautkan dari Kelola Siswa. Pilih semester Genap kelas asal, siswa massal, keputusan, tahun/kelas tujuan. Naik satu tingkat, Tinggal tingkat sama; tahun tujuan harus setelah tahun asal. Kelulusan hanya VI/IX/XII; ditolak jika sudah punya penempatan tahun berikutnya. Keputusan yang sudah ada tidak ditimpa. Seluruh batch rollback jika satu siswa gagal.
- Migrasi `2026_12_04_192208_add_class_history_to_kenaikan_kelas_table.php` menambah Lulus pada enum dan ID kelas asal/tujuan nullable; data keputusan lama dipertahankan. Belum menjalankan migrasi pada database aplikasi/hosting; Boost schema saat pemeriksaan mengembalikan tables kosong. Verifikasi skema produksi sebelum deployment. Tidak ada perubahan dependensi.
- 14 tes/67 assertion lulus pada SQLite in-memory di `/private/tmp/ClassProgressionTest.php` (bukan suite tersimpan repo). Cakupan: manual lintas tahun, duplikat tahun, kategori/sekolah, batch rollback, naik/tinggal/lulus, keputusan berulang/legacy, semester, akses rute, dan Preview tahun lama/baru beserta nilai/catatan. Migrasi Maret MySQL khusus diadaptasi hanya pada fixture tes; DDL MySQL baru belum diuji di server produksi.
- Pint, cache Blade, route-list, build Vite berhasil. Aset baru `app-Ccr52e2E.css`; deployment nanti perlu sinkronisasi public/build ke Document Root domain terpisah. Belum commit/push/deploy dalam pekerjaan ini.
- Graf Graphify lama tidak otomatis diperbarui dan belum mencakup fitur baru. Dokumentasi peta fitur/relasi diperbarui; kode dan migrasi menjadi rujukan utama.


## Diagnosis hosting dan sinkronisasi dokumentasi — 5 Desember 2026

- Tangkapan layar proses kenaikan kelas VII→VIII menunjukkan Livewire 500. Lampiran output hosting menunjukkan migrasi `2026_12_04_192208_add_class_history_to_kenaikan_kelas_table` Pending dan PDO 42S22/1054 Unknown column kelas_asal_id pada INSERT. Penyebab terkonfirmasi: skema fitur baru belum dimigrasikan.
- Diberikan instruksi backup database, artisan down, migrate --force --path ke migrasi tersebut, lalu optimize:clear/optimize/up hanya jika DONE. User berterima kasih; belum ada output DONE/Ran atau konfirmasi hasil proses ulang. Status penyelesaian produksi belum diverifikasi.
- Atas permintaan user, README, Peta Fitur, Panduan Deploy, Catatan Pemeriksaan, dan memory diselaraskan; Relasi Data sudah mencakup kenaikan sebelumnya. Klaim tahun awal dari semester aktif pada Peta Fitur dikoreksi menjadi tahun ajaran aktif sekolah. AGENTS/CLAUDE tetap petunjuk kerja, tidak perlu diubah untuk setiap insiden.


## Pilihan massal Kelola Siswa — 8 Desember 2026

- User meminta multiple choice untuk menghapus siswa dari kelas. Ditambahkan `selectedSiswaIds`, checkbox, pilih semua halaman aktif, kosongkan pilihan, penghitung pilihan lintas halaman, dan tombol Keluarkan yang dipilih pada ManageSiswa. Dialog menyebut jumlah serta kelas/tahun dan dampak ke akses rapor lama.
- Penghapusan hanya membership `kelas_siswa` pada kelas tujuan aksi, tidak menghapus master siswa, nilai, keputusan kenaikan, atau membership tahun lain. Daftar konfirmasi dan kelasId memakai Locked; validasi semua ID anggota pada konfirmasi dan saat transaksi. Siswa dikunci saat transaksi agar selaras dengan aksi pendaftaran/kenaikan. Pilihan stale/nonanggota membatalkan keseluruhan aksi. Tombol hapus tunggal memakai alur yang sama.
- Tambahan pembatasan kelas ke sekolah akun termasuk Super Admin; query anggota memakai sekolah dan kategori. Pagination anggota kembali halaman pertama setelah penghapusan; pilihan yang dihapus dibersihkan. Dropdown siswa tersedia ikut terbarui.
- Verifikasi lokal: 8 tes/39 assertion lulus di `/private/tmp/BulkClassRemovalTest.php`, bukan suite tersimpan repo. Mencakup multi-halaman, validasi, pembatalan, membership berubah, scope akses, lock daftar, serta preservasi data lain. Pint, view:cache, Vite build, diff-check berhasil. Aset baru `app-CXncEnrr.css`.
- Tanpa migrasi atau perubahan dependensi. Perubahan masih lokal, belum commit/push/deploy oleh agen. Deploy membutuhkan salinan public/build ke Document Root terpisah bila aset ini diterbitkan. Peta fitur diperbarui; graf Graphify lama belum diperbarui.


## Pindah kelas paralel — 8 Desember 2026

- User meminta fitur pindah kelas. Ditambahkan dropdown kelasPindahId dan tombol Pindahkan yang dipilih pada ManageSiswa, menggunakan checkbox lintas halaman yang sama. Konfirmasi menyebut jumlah, kelas tujuan, dan nilai tahun ini ikut dikaitkan. Tujuan harus sekolah, kategori, tingkat, dan tahun yang sama (kelas paralel), serta bukan asal.
- Aksi `TransferClassStudents` melakukan otorisasi/validasi ulang, lock siswa, hapus membership asal lalu gunakan EnrollStudentInClass untuk tujuan dalam satu transaksi. Batch rollback jika ada konflik/nonanggota/nonaktif. Nomor absen tujuan null. Siswa yang sudah punya keputusan kenaikan pada semester tahun asal ditolak agar keputusan tidak menjadi tak sesuai. Tidak ada jurnal perpindahan khusus atau undo UI.
- Nilai siswa terpilih pada kelas asal dan semester tahun yang sama dipindahkan kelas_id-nya ke tujuan; angka, guru, kehadiran/catatan/sikap, dan data tahun lain dipertahankan. Tidak membuat/menghapus master siswa atau mengubah status.
- Tes transfer 7/49 assertion dan regresi pengeluaran 8/39 assertion: total 15 tes/88 assertion lulus; tes sementara di /private/tmp/TransferClassStudentsTest.php dan BulkClassRemovalTest.php. Cakupan termasuk nilai lintas tahun, transaksi rollback, kategori/sekolah, guru ditolak, status, dan keputusan yang sudah diproses. Pint, view:cache, build, diff-check lulus.
- Tanpa migrasi/dependensi baru. Build tetap app-CXncEnrr.css. Belum commit/push/deploy; dokumentasi peta fitur diperbarui. Graf Graphify belum diperbarui.

## Navigasi SPA dan tampilan aksi siswa — 10 Desember 2026

- Atas permintaan pengguna, menu Keluarkan/Pindah Kelas dan penghitung/Kosongkan pilihan pada ManageSiswa hanya ditampilkan bila minimal satu siswa dicentang. Tombol Pilih semua di halaman ini tetap terlihat. Perubahan Blade dikompilasi dengan view:cache; tidak mengubah aksi server.
- Edit Penugasan Guru sudah memakai form wire:submit, tetapi redirect setelah save masih biasa. Hanya satu baris pada app/Livewire/Admin/PenugasanGuru/Edit.php diubah menjadi redirectRoute('admin.penugasan-guru.index', navigate: true). Validasi, pemeriksaan duplikasi, otorisasi, data dan tujuan redirect tidak diubah.
- Tes sementara /private/tmp/AssignmentEditSpaTest.php: 3 tes/14 assertion lulus, mencakup simpan dan efek redirectUsingNavigate, input tidak valid, dan duplikat. Pint dan diff-check berhasil. Tidak ada migrasi atau perubahan aset untuk koreksi redirect ini.
- Pemeriksaan SPA berbasis kode, bukan pengujian browser seluruh halaman: redirect sukses sudah SPA pada tambah/edit Guru, tambah/edit Mata Pelajaran, tambah/edit Penugasan Guru, dan Edit Siswa. Banyak tautan antarmodul memakai wire:navigate. Aksi simpan di tempat (nilai, pengaturan rapor, akun admin, Nama Arabic, keanggotaan/kenaikan kelas) memakai Livewire tanpa perlu redirect.
- Yang masih redirect biasa: Tambah Siswa, tambah/edit Kelas, tambah/edit Tahun Ajaran, simpan Kehadiran/Catatan wali, SelectAcademicPeriod, dan pengalihan Input Nilai ketika semester aktif tidak ada. Profile resend-verification memiliki redirectIntended tanpa navigate pada cabang email sudah terverifikasi. Halaman autentikasi/logout juga memakai permintaan biasa; tautan PDF/download memang bukan navigasi SPA halaman.
- Khusus akun Guru: buka formulir Input Nilai dan tautan kembali sudah wire:navigate; simpan nilai di tempat memakai Livewire. Tautan Dashboard guru/wali dan Profile pada layout, Logout, serta pengalihan ketika tidak ada semester aktif belum SPA. Jangan menyebut seluruh navigasi akun Guru sudah SPA.
- Pengguna meminta bagian lain hanya diperiksa/dilaporkan; tidak mengubah navigasi atau alur lain. Koreksi redirect Edit Penugasan Guru masih terlihat pada diff lokal saat catatan ini dibuat; belum push/deploy oleh agen dan belum ada konfirmasi penerapan hosting.


## Cetak Rapor/Leger wali tahun baru — 10 Desember 2026

- User melaporkan tahun baru tidak muncul di akun wali. Kode lama memilih kelas wali pertama tanpa tahun, Leger memakai semester aktif global, dan Preview wali mengambil kelas pivot pertama siswa. Riwayat setelah naik kelas membuat pemilihan pertama tetap kelas lama.
- Ditambahkan trait SelectsHomeroomClass dan komponen Blade homeroom-filters untuk Cetak Rapor/Leger: tahun aktif sekolah sebagai default, kelas hanya milik wali di tahun pilihan, semester sesuai tahun kelas. Jika tahun aktif ada tetapi belum ada kelas wali, tampilkan pesan minta admin menetapkan wali; tidak fallback diam-diam ke tahun lama. Jika tak ada tahun aktif, pakai tahun kelas wali terbaru. Bisa pilih tahun lama dan beberapa kelas yang diwalikan.
- Pergantian filter membersihkan draft/pagination rapor atau menghitung ulang leger. Simpan Arabic/catatan tetap memverifikasi siswa pada kelas yang dipilih. PDF preview/satu siswa memverifikasi school, wali, semester dan kelas; link membawa kelasId. PrintAll memverifikasi kelas pemilik dan periode, mengikutkan seluruh siswa bukan hanya halaman. Export leger memuat ulang data/otorisasi, tidak percaya public arrays lama.
- 10 tes/47 assertion lulus di /private/tmp/HomeroomAcademicYearTest.php, bukan suite repo. PDF renderer dimock dan Excel fake untuk verifikasi data pemilihan; bukan pemeriksaan visual dokumen penuh. Cakupan tahun lama/baru, nilai perperiode, kelas ganda wali, tanpa penugasan, authorization stale, semester asing, cetak >10siswa, draft reset, export. Pint, Blade cache, Vite build berhasil; aset tetap app-CXncEnrr.css.
- Tanpa migrasi/dependensi baru; kode tidak mengisi atau mengubah penugasan wali di data. Admin perlu membuat kelas/tahun/semester/anggota dan menetapkan guru sebagai wali pada kelas baru. Belum deploy atau diverifikasi di hosting. Perubahan PenugasanGuru/Edit sebelumnya dipertahankan. Peta fitur/relasi/catatan pemeriksaan diperbarui; graf lama belum diperbarui.


## Semester Input Nilai Guru sesuai tahun kelas — 10 Desember 2026

- User meminta hanya memperbaiki semester Input Nilai Guru agar sesuai tahun ajaran kelas dan diperiksa saat simpan, tanpa mengubah alur lainnya.
- Form::mount kini mencari Semester aktif dengan tahun_ajaran_id kelas. Tidak lagi mengambil semester aktif global pertama. Jika tidak ditemukan tetap redirect biasa ke daftar, dengan pesan menyebut tahun ajaran kelas; tidak menambahkan pemilih periode atau mengubah daftar penugasan.
- authorizeAssignment tetap memeriksa penugasan tingkat/kategori/sekolah lalu memeriksa semesterId milik tahun kelas dan masih is_active, sebelum load/simpan. Semester salah tahun, hilang, atau dinonaktifkan ditolak melalui ValidationException pada semesterId; pesan ditampilkan di info form. Konteks kelas/semester diambil ulang dari database, bukan public model klien.
- Tidak mengubah formula, pengolahan nilai kosong/nol, daftar siswa, batas validasi angka, penugasan, navigasi, atau struktur penyimpanan nilai yang sudah ada. Tidak ada migrasi/dependensi/build baru.
- Tes sementara /private/tmp/GradeSemesterYearTest.php: 6 tes/26 assertion lulus (SQLite in-memory). Cakupan pemilihan tahun benar, nilai lama dipertahankan, semester lintas tahun/inaktif/stale, tanpa semester aktif, siswa nonanggota, dan penugasan dicabut. Pint, view:cache, diff-check lulus. Belum commit/push/deploy oleh agen.


## Riwayat semester Input Nilai Guru — 10 Desember 2026

- User menyetujui dropdown untuk melihat semester sebelumnya saja, edit hanya semester aktif, alur lain tetap. Dropdown di form berisi semester tahun kelas; default aktif tetap. Semester tidak aktif tampil sebagai teks, tanpa input dan tanpa tombol Simpan. Tidak menambahkan pemilih tahun atau mengubah daftar kelas yang mengikuti tahun aktif. Jika tak ada semester aktif saat pertama membuka form, redirect lama tetap.
- authorizeAssignment(forWriting: false) mengizinkan baca semester dalam tahun kelas setelah pemeriksaan penugasan. save memanggil forWriting true dan menolak semester inaktif/salah tahun di server. Render menentukan canEdit dari data semester aktual, bukan flag public yang dapat dipalsukan. Pergantian semester mereset validasi dan nilaiData lalu memuat nilai tersimpan; draft tak dibawa ke periode lain. Ada pengingat simpan sebelum berpindah.
- Tes riwayat 5 tes/26 assertion plus regresi periode 6/26: total 11 tes/52 assertion lulus pada SQLite in-memory. File sementara /private/tmp/GradeSemesterHistoryTest.php dan GradeSemesterYearTest.php, bukan suite repo. Cakupan tampilan baca saja, save paksa ditolak, tahun asing, penugasan dicabut, draft reset, simpan semester aktif, semester stale dan preservasi nilai lama.
- Pint, view:cache, build, diff-check lulus. Build tetap app-CXncEnrr.css, tanpa migrasi/dependensi baru. Perubahan masih lokal, belum commit/push/deploy oleh agen. Peta Fitur diperbarui; graf belum diperbarui.


## Dropdown periode sebelum aksi Input Nilai — 10 Desember 2026

- User mengoreksi lokasi filter: tahun ajaran/semester harus ada di daftar Input Nilai sebelum membuka aksi. Ditambahkan tahunAjaranId/semesterId dengan query string ke Guru/InputNilai/Index; default tahun aktif sekolah dan semester aktif/tersedia terbaru. Tahun berubah memuat semester tahun tersebut, kelas sesuai penugasan tingkat+kategori serta sekolah.
- Label tombol Input Nilai hanya saat tahun DAN semester aktif; periode lain Lihat Nilai. Link membawa semesterId ke form. Form tidak lagi memiliki dropdown, hanya ringkasan; kembali/Batal mempertahankan tahun/semester via query. Tahun lama dibaca sesuai penugasan guru yang sekarang ada, bukan jurnal historis penugasan.
- Form mount menerima semester dari query/parameter dan memastikan tahun cocok. Dapat membaca arsip tanpa semester aktif; fallback semester tersedia terbaru bila URL lama tanpa parameter. Jika tidak ada semester sama sekali, redirect lama tetap. Save mengecek tahun ajaran kelas juga aktif untuk mencegah edit tahun lama dengan flag semester aktif yang tertinggal. Load hanya baca tetap sesuai sekolah/penugasan dan periode.
- 11 tes/58 assertion lulus: GradePeriodListTest.php (6) + GradeSemesterHistoryTest.php (5), sementara di /private/tmp, bukan suite repo. Cakupan lokasi filter, default dan ganti tahun, URL pilihan kembali, kelas sesuai penugasan, tahun lama readonly meski semester aktif, arsip tanpa semester aktif, kelas/tahun asing, mode baca, save paksa, dan nilai lama tetap. Pint/view:cache/build/diff-check lulus. Build tetap app-CXncEnrr.css.
- Tanpa migrasi/dependensi baru; belum commit/push/deploy oleh agen. Peta fitur diperbarui. Catatan terdahulu tentang dropdown di form/tidak ada filter tahun sudah digantikan perubahan ini; graf belum diperbarui.


## Penugasan Guru per periode + salin — 10 Desember 2026

- User menyetujui penugasan per tahun/semester dan salin periode sebelumnya, dengan nilai lama tetap aman. semester_id nullable ditambahkan ke guru_mata_pelajaran; tahun berasal dari semester, unique kini guru/mapel/tingkat/kategori/semester. Form baru wajib periode. Kategori, tingkat, pencarian dan redirect SPA dipertahankan.
- Migrasi 2026_12_10_063625_add_semester_to_guru_mata_pelajaran_table mempertahankan seluruh baris/ID lama sebagai arsip null. Membuat assignment konkret periode aktif di tahun aktif sekolah dan periode dari bukti nilais yang tahun kelas/sekolah guru/mapel sesuai. Memulihkan penugasan historis semua guru pencatat walaupun baris global sudah dihapus. Tidak mengubah nilai/siswa/kelas/catatan. Tidak menebak periode yang tidak aktif dan belum ada bukti. Down menolak rollback; up diberi guard schema/index + dedup untuk inspeksi pemulihan, tetap jangan rerun migrasi gagal tanpa review.
- Trait SelectsAssignmentPeriod + komponen assignment-period/copy; daftar filter periode/arsip. CopyTeacherAssignments memeriksa sekolah/kategori/sumber lebih awal, menambah saja, skip duplicates, tidak menimpa tujuan/sumber atau menyalin nilai. SaveTeacherAssignment memeriksa data/duplikat, melarang perubahan pada assignment yang sudah bernilai. Hapus juga ditolak jika bernilai. Arsip null tidak memberikan akses global.
- Input Nilai Index dan authorizeAssignment mengharuskan semester_id cocok. Save nilai dalam transaksi + lock semester; mutasi assignment mengunci periode terkait agar pemeriksaan riwayat selaras. Leger admin/wali memakai mapel penugasan periode ATAU mapel pada nilai kelas/semester, menjaga kolom historis. Dashboard Guru menghitung penugasan periode aktif. Relasi Guru/Mapel menyertakan semester_id.
- 17 tes/75 assertion lulus pada /private/tmp/AssignmentPeriodsTest.php (sementara, bukan suite repo), termasuk migrasi/rerun/dedup, preservasi nilai, historis guru tanpa assignment, copy, sekolah/kategori/role, create/edit/delete, protected history, guru input/save dan leger lama admin/wali. SQLite in-memory, tidak menguji DDL MySQL produksi atau konkurensi proses nyata. Boost schema saat pemeriksaan tables kosong, database hosting tidak diakses.
- Pint, view cache, route list, Vite build, diff-check lulus; CSS baru app-DjKzpm4u.css. Belum migrate aplikasi/hosting, commit, push atau deploy oleh agen. Deployment wajib backup database, maintenance, migrasi baru, sinkronisasi build domain terpisah, validasi lalu up. Tidak ada dependensi baru. README/Peta Fitur/Relasi/Catatan Pemeriksaan/Panduan Deploy diperbarui. Graf lama belum diperbarui.

## Kolom kelas aktif pada Menu Siswa — 10 Desember 2026

- Kolom Kontak pada tabel Admin/Siswa diganti Kelas. Menampilkan kelas siswa hanya dari tahun ajaran aktif sekolah pengguna beserta label tahun; relasi kelas dimuat sekaligus agar tidak query per siswa.
- Siswa tanpa keanggotaan tahun aktif menampilkan “Belum masuk kelas”. Jika sekolah tidak memiliki tahun aktif, tampil “Belum ada tahun ajaran aktif”; tidak mengambil kelas tahun lama atau tahun aktif sekolah lain. Bila data lama memiliki beberapa kelas pada tahun aktif, seluruh nama ditampilkan.
- Data telepon/email, keanggotaan kelas, nilai, filter, pagination, dan edit nama Arabic tidak diubah. Tidak ada migrasi, dependensi atau perubahan aset build untuk perubahan ini.
- Verifikasi sementara /private/tmp/StudentActiveClassColumnTest.php: 2 tes/10 assertions lulus pada SQLite in-memory, mencakup kelas tahun aktif, tanpa tahun aktif, isolasi tahun sekolah lain, serta data kontak dan keanggotaan lama tetap ada. Pint dan view:cache lulus. Bukan suite permanen repo; hosting belum diverifikasi.
- Saat menulis catatan ini, perubahan lokal hanya Index.php Admin/Siswa, view tabel siswa dan memory.md. Belum commit/push/deploy oleh agen. Deployment tetap backup database/file, pull fast-forward dan bersihkan cache; periksa pending migration dari commit lain sebelum melanjutkan. Document root cPanel terpisah: $HOME/public_html/rpi.ppsyafaaturrasul.com; sinkronkan public/build bila pull juga membawa perubahan aset.


## Filter Tahun Ajaran Leger Admin — 16 Desember 2026

- Ditambahkan tahunAjaranId pada Admin/LegerKelas/Index dan dropdown Tahun Ajaran sebelum Kelas/Semester. Default tahun aktif sekolah pengguna; tanpa tahun aktif tidak otomatis mengambil tahun lama. Kelas dan semester hanya tahun pilihan/sekolah pengguna, termasuk Super Admin; scope kategori admin tetap berlaku.
- Pergantian tahun mengosongkan kelas, tabel, mapel, rata-rata/ranking, lalu memilih semester aktif atau terbaru tersedia pada tahun tersebut. Tahun lama dapat dipilih. loadLegerData dan export memverifikasi tahun milik sekolah dan kelas/semester cocok tahun; ID lintas tahun/sekolah ditolak. Rumus nilai/rata-rata/ranking dan format Excel tidak diubah.
- Klarifikasi untuk pengguna: reset saat mengganti tahun hanya mengosongkan pilihan kelas dan hasil yang tampil pada halaman. Tidak menghapus kelas, keanggotaan, atau nilai di database; pilih kembali tahun lama untuk melihat leger lama.
- Hasil tes: 6 tes / 23 assertions lulus.
- Verifikasi sementara /private/tmp/AdminLegerYearTest.php menggunakan SQLite in-memory dengan adapter migrasi MySQL lama, bukan suite repo atau database produksi: default/ganti tahun, tanpa tahun aktif/tanpa kelas/semester, penolakan kelas dan semester tahun lain, isolasi sekolah Super Admin, serta ekspor tahun sebelumnya melalui Excel fake. Tidak memeriksa visual file Excel/browser/hosting.
- Pint, Blade cache, Vite build dan diff-check dijalankan. Build tetap app-DjKzpm4u.css; tanpa migrasi/dependensi baru. Perubahan lokal, belum commit/push/deploy oleh agen. Peta Fitur diperbarui; graf lama tidak dibangun ulang.


## Cetak Semua Rapor: batas HTML mPDF — 17 Desember 2026

- Pengguna melaporkan HTTP 500 saat Cetak Semua per kelas pada Admin dan Wali Kelas. Log lokal terakhir masih November (koneksi MySQL), bukan bukti error hosting terbaru; log hosting diminta tetapi belum diterima.
- Reproduksi lokal dengan template aktual, logo bawaan dan 30 siswa simulasi tanpa nilai menghasilkan HTML 4.400.087 byte; mPDF 8.2.7 gagal karena pcre.backtrack_limit 1.000.000. Ini penyebab yang terverifikasi lokal, belum konfirmasi log hosting.
- Kedua printAllByClass mengganti loadView menjadi chunkLoadView bawaan carlos-meneses/laravel-mpdf 2.1.13. Template bersama print-all diberi marker HTML rapor-student-chunk sebelum setiap siswa; CSS, isi rapor dan pemisah halaman tetap. Tiap bagian diproses terpisah menjadi satu PDF, tanpa menaikkan konfigurasi PHP/dependensi atau mengubah data/query akademik.
- Setelah perbaikan, reproduksi yang sama berhasil menjadi PDF 30 halaman/282.829 byte. Halaman pertama dirender ke PNG dan diperiksa visual. Dua tes HTTP sementara /private/tmp/ClassReportPdfTest.php lulus 2 tes/6 assertions: route Admin dan Wali Kelas memakai renderer mPDF nyata untuk 30 siswa. Fixture SQLite in-memory/adaptor migrasi MySQL lama, bukan suite repo atau DB produksi; tes simulasi belum mewakili seluruh variasi nilai/logo produksi.
- Pint, view:cache, diff-check lulus. Tidak ada migrasi/build/dependensi baru. Belum commit/push/deploy oleh agen; perubahan Leger sebelumnya tetap dipertahankan. Konfirmasi hosting memerlukan update kode dan uji ulang; jika tetap 500 baca log hosting terbaru, jangan menganggap semua 500 berasal dari batas ini.
