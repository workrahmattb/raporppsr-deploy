---
title: "Relasi Data Rapor PPSR"
tags:
  - raporppsr
  - dokumentasi
updated: 2026-11-24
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
| KenaikanKelas | relasi siswa dan semester; keberadaan model bukan bukti alur promosi lengkap |
| RaporSetting / `rapor_settings` | pengaturan singleton, field Putra/Putri; bukan tabel terpisah per kategori |

## Kategori

`kategori` bernilai Putra atau Putri pada kelas, siswa, penugasan; tidak disimpulkan dari jenis kelamin. Siswa dan kelas harus sesuai kategori. Penugasan mencari kelas berdasarkan tingkat dan kategori. Guru/mapel tidak digandakan per kategori.

Scope admin biasa di model membatasi sekolah/kategori. Super Admin melewati scope kategori admin tersebut; pembatasan sekolah lain harus ditelusuri di komponen. Scope Eloquent tidak otomatis diterapkan pada `DB::table`; beberapa query membatasi melalui subquery model.

## Periode akademik

- `tahun_ajarans.tahun` adalah label tahun (bukan `nama`). `Semester::nama_lengkap` menggabungkan tahun dan nama semester.
- `users.session_tahun_ajaran_id`/`session_semester_id` tersedia melalui `SelectAcademicPeriod` dan helper User. Jangan menganggap semua fitur membaca kedua field ini.
- Input nilai memilih semester `is_active`; daftar kelas guru mengikuti tahun aktif. Cetak admin menggunakan filter tahun/semester tersendiri. Cetak wali mengikuti tahun kelas wali.
- Preview admin mencari siswa, semester, kemudian kelas siswa pada tahun semester. Jika tidak cocok, `firstOrFail` dapat menghasilkan 404 sebelum mPDF dipanggil. Pilih semester yang sesuai data kelas; jangan menghilangkan pembatasan ini untuk menyembunyikan masalah.
- Konsistensi antara tahun aktif, semester aktif, dan pilihan per halaman belum diaudit menyeluruh. Temuan query lama pada fitur kehadiran/catatan dicatat terpisah.

## Migrasi dan data lama

Enam migrasi November menambahkan kategori kelas, pengaturan Putra, kategori penugasan, tampilan/logo, role super_admin, serta kategori admin/siswa. Migrasi mengawali kelas/penugasan lama sebagai Putri dan mengubah akun admin lama sesuai logika migrasi. Baca setiap migrasi sebelum menjalankan pada database lain.

Migrasi Maret `2026_03_15_000001_change_kelas_id_to_tingkat_in_guru_mata_pelajaran_table.php` memakai SQL MySQL, memilih foreign key tanpa filter kolom, dan mengganti ID kelas ke string tanpa memetakan tingkat. Hosting pernah memakai modifikasi manual. Jangan menjalankan ulang, menandai Ran manual, atau rollback tanpa pemeriksaan skema/data aktual dan backup. Instalasi SQLite dari seluruh migrasi tidak dijamin bekerja.

Gunakan Boost `database-schema` sebelum perubahan skema dan `database-query` untuk baca data. Jangan menyimpan dump atau data siswa di dokumentasi.
