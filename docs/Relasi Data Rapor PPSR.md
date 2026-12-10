---
title: "Relasi Data Rapor PPSR"
tags:
  - raporppsr
  - dokumentasi
updated: 2026-12-05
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
| GuruMataPelajaran / `guru_mata_pelajaran` | guru + mapel + `tingkat` + `kategori`; pembeda unik penugasan |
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
