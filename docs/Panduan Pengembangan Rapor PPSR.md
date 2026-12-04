---
title: "Panduan Pengembangan Rapor PPSR"
tags:
  - raporppsr
  - dokumentasi
updated: 2026-11-24
---

# Panduan Pengembangan Rapor PPSR

Kembali ke [[Beranda Rapor PPSR]]. Instruksi utama: [[AGENTS]].

## Sebelum mengubah

1. Baca aturan proyek dan skill sesuai domain. Bila `.ai/rules` ada, baca indeks, aturan sesuai path, dan cari kata kunci terkait. Direktori itu tidak ditemukan pada pemeriksaan 24 November 2026.
2. Baca peta fitur, relasi data, serta temuan pemeriksaan; lanjutkan ke kode yang benar-benar dipakai rute.
3. Periksa `git status --short` dan diff. Jangan menghapus perubahan pengguna atau menganggap commit lokal sudah ter-deploy.
4. Konfirmasi versi lewat `composer show --direct`/lockfile frontend sebelum memakai API. Proyek menggunakan PHP 8.4, Laravel 12, Livewire 4.
5. Telusuri `routes/web.php` → komponen `app/Livewire` → model/query/otorisasi → view. Periksa sibling untuk pola, bukan memaksakan pola generik.

Komponen fitur utama berbentuk class + Blade; ada juga file komponen lain dalam proyek. Struktur modern Laravel memakai `bootstrap/app.php` dan `bootstrap/providers.php`; jangan mengasumsikan Kernel lama. Layout aktual ditentukan komponen/view, bukan kewajiban memakai `<x-app-layout>` pada semua halaman.

## Laravel Boost

Konfigurasi: `boost.json`, `.mcp.json`, `.codex/config.toml`; server memakai `php artisan boost:mcp`. Keberadaan konfigurasi tidak membuktikan koneksi pada semua sesi.

- Periksa info aplikasi/versi bila tersedia.
- `search-docs` sebelum perubahan API Laravel/Livewire; tidak diperlukan untuk koreksi teks saja.
- `database-schema` sebelum model/migrasi, `database-query` untuk query baca.
- `get-absolute-url` sebelum membagikan URL aplikasi, `browser-logs` untuk log terbaru.

## Aturan domain

- Guru/mapel bersama; kelas/siswa/penugasan dibedakan kategori. Query `DB::table` tidak mendapat scope model otomatis.
- Otorisasi ulang aksi Livewire dan validasi input; jangan percaya ID/properti dari browser.
- Jangan menyederhanakan periode akademik menjadi satu global session; perilaku aktual berbeda antarfitur.
- Password hash tidak dapat ditampilkan kembali; jangan menyimpan plaintext/enkripsi reversibel untuk kebutuhan admin melihat password.
- Jangan mengubah dependensi tanpa persetujuan. Jangan menaruh data pribadi, token, atau isi `.env` di catatan.

## Verifikasi sesuai perubahan

```bash
composer show --direct
php artisan route:list --except-vendor --no-interaction
```

Untuk PHP yang diubah: `vendor/bin/pint --dirty --format agent`. Untuk Blade: `php artisan view:cache`. Untuk aset/Tailwind: `npm run build` dan periksa manifest/aset yang dihasilkan. `git diff --check` mendeteksi whitespace. Perintah cache mengubah cache lokal; bukan perubahan perilaku yang menggantikan tes.

PHPUnit terpasang, namun belum ada suite `tests/`/`phpunit.xml` dalam repositori pada pemeriksaan ini. Riwayat pengujian sementara di `/private/tmp` bukan tes yang dijamin bisa dijalankan ulang di checkout lain. Bila menambah tes, ikuti AGENTS dan skill testing; database tes harus terpisah dari produksi. Jangan menyatakan `composer test` lulus tanpa benar-benar menjalankannya dan melihat hasil.

## Setelah perubahan

Periksa diff terhadap permintaan, jalankan verifikasi relevan, dan catat apa yang belum diuji. Perbarui dokumen fitur/data yang terdampak bila dokumentasi diminta/disepakati. Catat keputusan serta status lokal/commit/push/deploy secara terpisah di [[memory]]. Gunakan [[Template Catatan Pengembangan]] bila dibutuhkan.

Tidak perlu build, migrasi, atau deployment untuk perubahan dokumentasi saja. Perubahan aplikasi ke hosting mengikuti [[Panduan Deploy cPanel Aman]].
