# Manual Book — Panduan Penggunaan Aplikasi

## NutriClass — Sistem Pendukung Keputusan Klasifikasi Menu MBG

Dokumen ini menjelaskan cara memakai aplikasi setelah berjalan (lihat **MANUAL_SETUP.md** untuk
instalasi). Urutan bab mengikuti alur pemakaian: **Login → Dashboard → Food Dataset → Classify →
History → Reports → Settings/Users**.

---

## 1. Login

Buka alamat aplikasi (Docker: `http://localhost:8080`, XAMPP: sesuai bagian 3.2 di
MANUAL_SETUP.md) — otomatis diarahkan ke halaman Login.

| Email | Password |
| --- | --- |
| `admin@nutriclass.local` | `admin123` |

---

## 2. Dashboard

Halaman pertama setelah login. Menampilkan:

- **Kartu ringkasan**: Total Foods, Total Classification, Healthy Menus, Unhealthy Menus.
- **Grafik Classification Statistics**: distribusi kategori dari seluruh riwayat klasifikasi.
- **Grafik Nutrition Distribution**: distribusi kategori pada dataset bahan makanan (`foods`).

---

## 3. Food Dataset

Halaman untuk mengelola dataset bahan makanan yang menjadi rujukan klasifikasi KNN.

### 3.1 Cari & Lihat

Kotak pencarian berdasarkan nama bahan, dengan pagination (20 baris per halaman).

### 3.2 Tambah / Edit

Tombol **+ Add Food** atau **Edit** pada tiap baris. Field yang diisi:

| Field | Keterangan |
| --- | --- |
| Food Name | Nama bahan makanan |
| Serving Size (gram) | Ukuran saji acuan (mis. 100 gram) |
| Calories, Protein, Fat, Carbohydrate | Nilai gizi **sesuai ukuran saji di atas**, bukan per gram |
| Category | `Healthy` / `Fairly Healthy` / `Unhealthy` |

### 3.3 Hapus

Tombol **Delete** pada tiap baris (meminta konfirmasi).

### 3.4 Import CSV

Di bagian bawah halaman, unggah file CSV dengan kolom:

```
Food Name, Serving Grams, Calories, Protein, Fat, Carbohydrate, Category
```

Dataset referensi utama (1.346 bahan makanan/minuman/buah per 100 gram, file `db/seed_foods.csv`)
sudah diimpor lewat fitur ini. Kategori pada dataset ini dihasilkan otomatis lewat aturan
nutrient-profiling — lihat **MANUAL_KODE.md** bagian metodologi kategori untuk rumus persisnya.

> Data pada tabel `foods` inilah yang menjadi **referensi tetangga (neighbor)** saat KNN
> dijalankan, sekaligus sumber saran (suggestion) di halaman Classify — semakin lengkap datanya,
> semakin akurat hasil klasifikasi.

---

## 4. Classify — Susun & Klasifikasikan Menu

Ini halaman inti aplikasi: menyusun satu menu dari beberapa bahan, lalu mengklasifikasikannya.

1. Ketik nama bahan di kotak **Cari Bahan** (mis. `ikan lele`, `nasi`, `jeruk`, `tempe`) — saran
   muncul otomatis dari dataset, lengkap dengan kalori per porsi dan kategorinya.
2. Klik salah satu saran untuk menambahkannya ke daftar menu. Ulangi untuk bahan lain.
3. Sesuaikan **gram** tiap bahan sesuai porsi sebenarnya — nilai gizi (kalori/protein/lemak/
   karbohidrat) otomatis disesuaikan (di-scale secara proporsional) dan baris **Total** ikut
   ter-update langsung.
4. Hapus bahan yang salah lewat tombol **Remove**.
5. Klik **Classify**. Sistem akan:
   - Menjumlahkan nilai gizi seluruh bahan yang ditambahkan.
   - Menormalisasi (Min-Max) total tersebut beserta seluruh data di `foods`.
   - Menghitung jarak Euclidean ke setiap bahan referensi.
   - Mengambil **K tetangga terdekat** (nilai K diatur di halaman Settings).
   - Menentukan kategori lewat **voting mayoritas** dan menghitung tingkat keyakinan (confidence).
6. Hasil ditampilkan sebagai kartu **Prediction** + **Confidence** + **Total Calories**, dan tabel
   **Nearest Neighbors** (bahan, jarak, kategori).
7. Setiap klasifikasi otomatis tersimpan ke **History**, dengan nama menu gabungan, contoh:

   > `Ikan Lele goreng (200g) + Nasi (150g) + Jeruk Manis (100g)` → **Unhealthy**, confidence 100%

---

## 5. History — Riwayat Klasifikasi

- **Filter** berdasarkan rentang tanggal.
- **View**: melihat detail lengkap suatu klasifikasi, termasuk tabel tetangga terdekat yang
  dihitung ulang dari data input yang tersimpan.
- **PDF**: mengunduh laporan PDF untuk satu baris klasifikasi.
- **Delete**: Administrator dapat menghapus baris manapun; Nutrition Officer hanya dapat
  menghapus klasifikasi miliknya sendiri.

---

## 6. Reports — Laporan

- Pilih periode: **Monthly** (bulan tertentu), **Yearly** (tahun tertentu), atau **Custom**
  (rentang tanggal bebas).
- Klik **Preview** untuk melihat data yang akan diekspor.
- **Export Excel (CSV)**: mengunduh file `.csv` yang bisa dibuka langsung di Excel.
- **Export PDF**: mengunduh laporan PDF siap cetak.

---

## 7. Settings *(khusus Administrator)*

Mengatur **K Value** (jumlah tetangga terdekat yang dipakai KNN, 1–50). Metode normalisasi saat
ini tetap Min-Max (ditampilkan sebagai info, belum ada metode lain yang diimplementasikan).

---

## 8. Users — Manajemen Pengguna *(khusus Administrator)*

Menambah, melihat, dan menghapus akun pengguna. Setiap akun baru harus memilih peran:
**Administrator** atau **Nutrition Officer**. Administrator tidak dapat menghapus akunnya sendiri
(mencegah terkunci dari sistem).

---

## 9. Peran Pengguna

| Fitur | Administrator | Nutrition Officer |
| --- | :---: | :---: |
| Dashboard | ✅ | ✅ |
| Food Dataset (CRUD + Import) | ✅ | ✅ |
| Classify | ✅ | ✅ |
| History (lihat semua) | ✅ | ✅ |
| History (hapus) | Semua baris | Hanya miliknya |
| Reports | ✅ | ✅ |
| Settings (K Value) | ✅ | ❌ (403 Forbidden) |
| Users (kelola akun) | ✅ | ❌ (403 Forbidden) |

---

## 10. Troubleshooting Pemakaian

| Gejala | Penyebab & Solusi |
| --- | --- |
| Halaman menampilkan 403 Forbidden | Akun yang sedang login bukan Administrator — Settings/Users memang dibatasi hanya untuk Administrator. |
| Tombol Classify tidak bisa diklik | Belum ada bahan yang ditambahkan ke daftar menu — cari dan klik minimal satu saran dulu. |
| Bahan yang dicari tidak muncul di saran | Ketik minimal 2 huruf; jika tetap tidak muncul, bahan tersebut belum ada di dataset — tambahkan lewat halaman Food Dataset. |
| Hasil klasifikasi tidak berubah walau K diganti | K yang dipakai adalah nilai di Settings **saat klasifikasi dijalankan** — ubah dulu di Settings sebelum klik Classify lagi. |
| Import CSV gagal / baris terlewat | Pastikan urutan kolom sesuai dan Category persis salah satu dari `Healthy`, `Fairly Healthy`, `Unhealthy`. |
