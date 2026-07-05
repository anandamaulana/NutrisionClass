# NutriClass

Sistem Pendukung Keputusan untuk klasifikasi menu Program Makan Bergizi Gratis (MBG) ke dalam
kategori **Healthy** / **Fairly Healthy** / **Unhealthy**, menggunakan algoritma **K-Nearest
Neighbor (KNN)**. Dibangun dengan PHP native (tanpa framework), MySQL, dan Docker.

## Quick Start

```bash
docker compose up -d --build
```

Buka `http://localhost:8080`, login dengan `admin@nutriclass.local` / `admin123`.

## Dokumentasi

| Dokumen | Isi |
| --- | --- |
| [`MANUAL_SETUP.md`](MANUAL_SETUP.md) | Instalasi & menjalankan aplikasi (Docker atau XAMPP) |
| [`MANUAL_APLIKASI.md`](MANUAL_APLIKASI.md) | Panduan penggunaan tiap fitur + peran pengguna |
| [`MANUAL_KODE.md`](MANUAL_KODE.md) | Arsitektur, skema database, algoritma KNN, dokumentasi teknis |
| [`test.prd`](test.prd) | Product Requirements Document |
| [`CLAUDE.md`](CLAUDE.md) | Catatan untuk pengembangan dengan Claude Code |

## Fitur

- Autentikasi berbasis role (Administrator / Nutrition Officer)
- Dataset bahan makanan (CRUD + import CSV), 1.346 bahan per 100 gram
- Classify: susun menu dari beberapa bahan dengan pencarian otomatis, klasifikasi KNN
- Riwayat klasifikasi dengan filter tanggal dan detail tetangga terdekat
- Laporan dengan filter periode, export CSV & PDF
- Manajemen pengguna dan pengaturan nilai K (khusus Administrator)
