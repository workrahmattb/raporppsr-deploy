---
title: "Beranda Rapor PPSR"
tags:
  - raporppsr
  - dokumentasi
updated: 2026-11-24
---

# Beranda Rapor PPSR

Pusat dokumentasi kondisi kode Rapor Pondok. Root proyek juga dipakai sebagai vault Obsidian; catatan berada di `docs`.

## Urutan baca untuk AI

1. [[AGENTS]]: instruksi proyek, skills, Boost, dan aturan perubahan. [[CLAUDE]] mengarahkan ke aturan yang sama.
2. [[README]]: gambaran produk dan kebutuhan runtime.
3. [[Peta Fitur Rapor PPSR]]: role, alur kerja, dan lokasi kode.
4. [[Relasi Data Rapor PPSR]]: kategori dan periode akademik.
5. [[Panduan Pengembangan Rapor PPSR]]: langkah menelusuri dan memverifikasi perubahan.
6. [[Catatan Pemeriksaan Rapor PPSR]]: keterbatasan dan temuan yang belum diperbaiki.
7. [[Panduan Deploy cPanel Aman]] bila berhubungan dengan hosting.
8. Bagian terbaru [[memory]] untuk riwayat keputusan dan status pekerjaan.

## Sumber kebenaran

Dokumentasi merangkum kode yang dibaca pada 24 November 2026. Untuk perilaku aktual, periksa rute, komponen, model, view, migrasi, dan konfigurasi terkait. Skema/data produksi hanya dapat dipastikan dengan pemeriksaan lingkungan produksi yang diizinkan. Riwayat percakapan atau memory tidak membuktikan perubahan sudah terpasang di hosting.

Dokumen tidak otomatis tersinkron dengan kode. Bila menemukan perbedaan, nyatakan perbedaannya dan verifikasi; jangan mengisi kekosongan dengan dugaan. Jangan menyatakan telah memahami seluruh implementasi hanya karena membaca catatan ini.

## Menjaga dokumentasi

- Perubahan fitur: perbarui peta fitur dan relasi bila terdampak.
- Perubahan operasional: perbarui panduan deploy serta catatan pemeriksaan.
- Catat keputusan, pemeriksaan, dan status lokal/commit/push/deploy secara terpisah di memory.
- Gunakan [[Template Catatan Pengembangan]] untuk catatan pekerjaan baru bila diminta.
- Jangan memasukkan `.env`, token, APP_KEY, dump database, atau data pribadi siswa.

Quick Switcher, Backlinks, dan Graph View dapat dipakai untuk menelusuri catatan. Vault tidak memberikan sinkronisasi kode atau pembatasan akses file.
