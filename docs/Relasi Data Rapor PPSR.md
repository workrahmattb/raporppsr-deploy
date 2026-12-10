---
title: "Relasi Data Rapor PPSR"
tags:
  - raporppsr
  - dokumentasi
updated: 2026-12-10
---

# Relasi Data Rapor PPSR

Kembali ke [[Beranda Rapor PPSR]]. Ringkasan berdasarkan model/migrasi, bukan inspeksi database produksi.

| Model / tabel | Hubungan dan kunci penting |
| --- | --- |
| Sekolah / `sekolahs` | User, tahun, siswa, guru, mata pelajaran |
| User / `users` | `role`, `kategori_admin`, `sekolah_id`, profil guru, periode pilihan akun |
| TahunAjaran / `tahun_ajarans` | `tahun`, sekolah, `is_active`; memiliki semester dan kelas |
| Semester / `semesters` | `tahun_ajaran_id`, `nama`, `is_active`; periode nilai/kehadiran/catatan |
| KelasRapor / `kelas_rapor` | tahun, `tingkat`, `kategori`, `wali_kelas_id` mengarah GuruRapor |
| SiswaRapor / `siswas_rapor` | sekolah, kategori, `nama_arabic`, identitas; SoftDeletes |
| `kelas_siswa` | `kelas_id`, `siswa_id`, `nomor_absen`; keanggotaan siswa pada kelas |
| GuruRapor / `gurus_rapor` | sekolah, akun User, penugasan, kelas wali |
| MataPelajaran / `mata_pelajarans` | sekolah, nama Arab, kelompok, KKM, tingkat pada data mapel |
| GuruMataPelajaran / `guru_mata_pelajaran` | guru + mapel + `tingkat` + `kategori` + `semester_id`; pembeda unik penugasan, tahun lewat semester |
| Nilai / `nilais` | siswa, kelas, mapel, semester, guru |
| NilaiSikap, Kehadiran, CatatanWaliKelas | siswa dan semester; periksa atribut model/migrasi untuk detail |
| KenaikanKelas / `kenaikan_kelas` | siswa + semester unik, keputusan Naik/Tinggal/Lulus, nama kelas tujuan, ID kelas asal/tujuan nullable |
| RaporSetting / `rapor_settings` | pengaturan singleton, field Putra/Putri; bukan tabel terpisah per kategori |

## Kategori

`kategori` bernilai Putra atau Putri pada kelas, siswa, penugasan; tidak disimpulkan dari jenis kelamin. Siswa dan kelas harus sesuai kategori. Penugasan mencari kelas berdasarkan tingkat dan kategori. Guru/mapel tidak digandakan per kategori.

Scope admin biasa di model membatasi sekolah/kategori. Super Admin melewati scope kategori admin tersebut; pembatasan sekolah lain harus ditelusuri di komponen. Scope Eloquent tidak otomatis diterapkan pada `DB::table`; beberapa query membatasi melalui subquery model.

## Periode akademik

- `tahun_ajarans.tahun` adalah label tahun (bukan `nama`). `Semester::nama_lengkap` menggabungkan tahun dan nama semester.
- `users.session_tahun_ajaran_id`/`session_semester_id` tersedia melalui `SelectAcademicPeriod` dan helper User. Jangan menganggap semua fitur membaca kedua field ini.
- Input nilai memilih semester `is_active`; daftar kelas guru mengikuti tahun aktif. Cetak admin menggunakan filter tahun/semester tersendiri. Cetak Rapor/Leger wali kini memiliki pemilih tahun dan kelas yang diwalikan, default tahun aktif sekolah; semester dibatasi tahun kelas (perbaikan 10 Desember 2026).
- Preview admin mencari siswa, semester, kemudian kelas siswa pada tahun semester. Jika tidak cocok, `firstOrFail` dapat menghasilkan 404 sebelum mPDF dipanggil. Pilih semester yang sesuai data kelas; jangan menghilangkan pembatasan ini untuk menyembunyikan masalah.
- Konsistensi antara tahun aktif, semester aktif, dan pilihan per halaman belum diaudit menyeluruh. Temuan query lama pada fitur kehadiran/catatan dicatat terpisah.

## Migrasi dan data lama

Enam migrasi November menambahkan kategori kelas, pengaturan Putra, kategori penugasan, tampilan/logo, role super_admin, serta kategori admin/siswa. Migrasi mengawali kelas/penugasan lama sebagai Putri dan mengubah akun admin lama sesuai logika migrasi. Baca setiap migrasi sebelum menjalankan pada database lain.

Migrasi Maret `2026_03_15_000001_change_kelas_id_to_tingkat_in_guru_mata_pelajaran_table.php` memakai SQL MySQL, memilih foreign key tanpa filter kolom, dan mengganti ID kelas ke string tanpa memetakan tingkat. Hosting pernah memakai modifikasi manual. Jangan menjalankan ulang, menandai Ran manual, atau rollback tanpa pemeriksaan skema/data aktual dan backup. Instalasi SQLite dari seluruh migrasi tidak dijamin bekerja.

Gunakan Boost `database-schema` sebelum perubahan skema dan `database-query` untuk baca data. Jangan menyimpan dump atau data siswa di dokumentasi.

## Riwayat kenaikan kelas

Keanggotaan `kelas_siswa` menyimpan kelas lintas tahun. Aksi `EnrollStudentInClass` mengunci siswa dan menolak kelas kedua pada tahun yang sama; belum ada constraint database yang menghitung tahun lewat relasi kelas. Semua jalur penambahan baru harus memakai aksi tersebut. Data ganda lama tidak dibersihkan otomatis.

`PromoteClassStudents` menambahkan keanggotaan tujuan serta mencatat `kenaikan_kelas`; kelulusan mengubah status tanpa menghapus keanggotaan. Migrasi Desember memperluas enum keputusan dan menambah foreign key nullable `kelas_asal_id`/`kelas_tujuan_id`. Baris lama dipertahankan tanpa backfill tebakan. Rollback menolak bila sudah ada keputusan Lulus; penghapusan kolom riwayat juga bersifat kehilangan informasi, sehingga gunakan forward fix pada produksi.

## Periode penugasan — 10 Desember 2026

Migrasi `2026_12_10_063625...` menambah semester_id nullable dengan foreign key restrictOnDelete, serta unique guru/mapel/tingkat/kategori/semester. Nullable hanya untuk arsip penugasan lama; formulir baru mewajibkan periode. Tahun tidak diduplikasi ke kolom lain. Baris arsip dan ID-nya tetap; baris konkret baru dibuat untuk periode aktif pada tahun aktif sekolah serta bukti nilai valid. Bukti menghubungkan nilai, guru, mapel, kelas (tingkat/kategori), dan semester dengan sekolah serta tahun kelas yang sesuai. Guru/mapel/kelas yatim atau tahun yang bertentangan tidak dipetakan dengan dugaan. Nilai, siswa, kelas, keanggotaan, dan catatan tidak diubah migrasi.

Penugasan historis berdasarkan semua nilai valid juga dipulihkan meski tidak ada baris penugasan global lagi. Semua query operasional memakai semester konkret; arsip null tidak menjadi hak akses otomatis. Copy menambahkan periode baru tanpa backfill semua semester secara membabi buta. Review data sesudah migrasi, terutama periode tanpa nilai dan tanpa periode aktif.

Up mempunyai guard untuk kolom/index dan deduplikasi backfill agar aman diperiksa kembali bila ada DDL parsial, tetapi jangan mengulang migrasi gagal tanpa meninjau skema. Down sengaja menolak rollback yang akan menghilangkan riwayat periode; gunakan forward fix setelah backup. Migrasi diuji pada SQLite in-memory, belum diverifikasi terhadap skema MySQL hosting yang pernah dimodifikasi manual.
