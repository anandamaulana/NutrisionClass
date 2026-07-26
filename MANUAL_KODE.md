 # Manual Book — Dokumentasi Kode & Teknis

## NutriClass — Sistem Pendukung Keputusan Klasifikasi Menu MBG

Dokumen ini menjelaskan arsitektur, struktur kode, skema database, dan algoritma di balik
aplikasi — ditujukan untuk pengembang atau untuk keperluan dokumentasi teknis skripsi (mis. BAB
implementasi). Untuk instalasi lihat **MANUAL_SETUP.md**, untuk cara pakai lihat
**MANUAL_APLIKASI.md**.

---

## 1. Ringkasan Arsitektur

- **Bahasa/Runtime**: PHP 8.2, **native/plain** — sengaja tanpa framework (bukan Laravel).
  Routing tidak ada abstraksi khusus: setiap halaman adalah satu file `.php` di `public/` yang
  diakses langsung lewat URL-nya (mis. `classify.php`).
- **Database**: MySQL 8.0, diakses lewat PDO (prepared statements di semua query yang menerima
  input pengguna).
- **Web server**: Apache (`mod_php`), dengan `DocumentRoot` diarahkan ke `public/` — file di
  `src/`, `db/`, `vendor/` **tidak bisa diakses langsung lewat browser**.
- **Frontend**: server-rendered HTML (PHP mencetak HTML langsung), satu stylesheet bersama
  (`public/assets/style.css`), dan satu file JavaScript vanilla (`public/assets/classify.js`)
  untuk halaman Classify — tidak ada framework frontend (React/Vue/dll).
- **Dependency pihak ketiga**: hanya `dompdf/dompdf` (lewat Composer), dipakai untuk export PDF
  di halaman Reports dan History.
- **Container**: Docker (opsional, lihat MANUAL_SETUP.md) — kode yang sama juga jalan langsung di
  Apache/XAMPP tanpa container.

### Alur Request Umum

```
Browser → Apache (DocumentRoot: public/)
        → file .php terkait (mis. public/foods.php)
             → require src/includes/auth.php   (sesi & hak akses)
             → require src/config/database.php (koneksi PDO)
             → require src/includes/layout.php (header/footer HTML bersama)
             → [logika halaman: query DB, proses form, dst.]
             → render_header() ... HTML ... render_footer()
```

---

## 2. Struktur Direktori

```
docker-compose.yml         # definisi container app (PHP/Apache) + db (MySQL)
docker/php/
  Dockerfile                # php:8.2-apache + pdo_mysql, mbstring, Composer
  000-default.conf          # vhost Apache, DocumentRoot → public/
composer.json / composer.lock / vendor/   # dependency PHP (dompdf)
db/
  init.sql                  # skema database + data awal (sumber kebenaran skema)
  seed_foods.csv            # 1.346 bahan makanan/minuman per 100g, kategori otomatis
public/                     # document root — HANYA folder ini yang bisa diakses browser
  index.php                 # redirect ke dashboard.php atau login.php
  login.php / logout.php    # autentikasi berbasis session
  dashboard.php             # kartu ringkasan + grafik batang
  foods.php / food_form.php # CRUD dataset bahan + import CSV
  food_search.php           # endpoint JSON untuk autocomplete di Classify & Food Dataset
  classify.php              # penyusun menu + klasifikasi KNN
  history.php / classification_view.php   # riwayat klasifikasi + detail
  reports.php                # laporan dengan filter periode + export CSV/PDF
  settings.php / users.php   # admin-only: K value, manajemen pengguna
  assets/style.css            # satu stylesheet bersama seluruh halaman
  assets/classify.js          # JS penyusun menu (search, tambah/hapus bahan, hitung total)
  assets/images/logo.png      # logo aplikasi (lambang resmi Badan Gizi Nasional)
src/
  config/database.php        # get_db_connection(): PDO singleton
  includes/auth.php           # current_user(), require_login(), require_admin()
  includes/layout.php         # render_header(), render_footer(), category_badge(), flash helpers
  includes/constants.php       # FOOD_CATEGORIES (daftar kategori valid)
  includes/insight.php         # render_classification_insight(), render_k_comparison() — dipakai classify.php & classification_view.php
  services/Knn.php             # mesin klasifikasi KNN
  services/ReportRange.php     # resolusi filter periode (monthly/yearly/custom) di Reports
test.prd                    # Product Requirements Document (spesifikasi awal)
```

---

## 3. Skema Database

Empat tabel, dibuat dari `db/init.sql`. Semua kolom nutrisi bertipe `DECIMAL(8,2)`.

### 3.1 `users`

| Kolom | Tipe | Keterangan |
| --- | --- | --- |
| `id` | `INT AUTO_INCREMENT` | Primary key |
| `name` | `VARCHAR(100)` | Nama tampilan |
| `email` | `VARCHAR(150) UNIQUE` | Dipakai untuk login |
| `password` | `VARCHAR(255)` | Hash bcrypt (`password_hash()`) |
| `role` | `ENUM('administrator','nutrition_officer')` | Menentukan akses Settings/Users |
| `created_at` | `TIMESTAMP` | Default `CURRENT_TIMESTAMP` |

### 3.2 `foods` — dataset bahan makanan (rujukan KNN)

| Kolom | Tipe | Keterangan |
| --- | --- | --- |
| `id` | `INT AUTO_INCREMENT` | Primary key |
| `food_name` | `VARCHAR(150)` | Nama bahan |
| `serving_grams` | `DECIMAL(8,2)` DEFAULT `100.00` | Ukuran saji acuan untuk kolom nutrisi di bawah |
| `calories`, `protein`, `fat`, `carbohydrate` | `DECIMAL(8,2)` | Nilai gizi **per `serving_grams`**, bukan per gram |
| `category` | `ENUM('Healthy','Fairly Healthy','Unhealthy')` | Label kesehatan bahan ini |
| `created_at` | `TIMESTAMP` | Default `CURRENT_TIMESTAMP` |

### 3.3 `classifications` — riwayat hasil klasifikasi

| Kolom | Tipe | Keterangan |
| --- | --- | --- |
| `id` | `INT AUTO_INCREMENT` | Primary key |
| `food_name` | `VARCHAR(150)` | Nama menu gabungan, mis. `"Ikan Lele goreng (200g) + Nasi (150g)"` |
| `calories`, `protein`, `fat`, `carbohydrate` | `DECIMAL(8,2)` | **Total** nilai gizi menu (hasil penjumlahan seluruh bahan) |
| `predicted_category` | `ENUM(...)` | Hasil prediksi KNN |
| `k_value` | `INT` | Nilai K yang dipakai saat klasifikasi ini dijalankan |
| `created_by` | `INT` | FK → `users.id` |
| `created_at` | `TIMESTAMP` | Default `CURRENT_TIMESTAMP` |

### 3.4 `settings`

| Kolom | Tipe | Keterangan |
| --- | --- | --- |
| `id` | `INT AUTO_INCREMENT` | Primary key |
| `k_value` | `INT` DEFAULT `3` | Dipakai `Knn::classify()` |
| `normalization` | `VARCHAR(50)` DEFAULT `'minmax'` | Saat ini hanya Min-Max yang diimplementasikan |
| `updated_at` | `TIMESTAMP` | Auto-update saat baris diubah |

### 3.5 Relasi

```
users (1) ──< (N) classifications      (classifications.created_by → users.id)
foods  ── tidak berelasi langsung ke tabel lain secara FK;
          dipakai sebagai himpunan rujukan oleh Knn::classify() saat runtime.
```

---

## 4. Autentikasi & Otorisasi

- **Login** (`login.php`): mencocokkan `email` terhadap tabel `users`, verifikasi password lewat
  `password_verify()` terhadap hash bcrypt. Sesi disimpan di `$_SESSION['user']` (id, name,
  email, role).
- **`src/includes/auth.php`**:
  - `current_user(): ?array` — data user dari session, atau `null`.
  - `require_login(): void` — redirect ke `login.php` jika belum login. Dipanggil di awal semua
    halaman yang butuh login.
  - `require_admin(): void` — memanggil `require_login()`, lalu mengembalikan HTTP 403 jika
    `role !== 'administrator'`. Dipakai di `settings.php` dan `users.php`.
- **Penyimpanan sesi**: default PHP session (file-based, di dalam container/proses Apache) —
  bukan di database. Artinya sesi hilang jika proses PHP/Apache di-restart (relevan saat
  `docker compose up --build` membuat ulang container `app`).

---

## 5. Algoritma Klasifikasi (KNN) — `src/services/Knn.php`

### 5.1 Langkah Algoritma

1. **Ambil seluruh data referensi** dari tabel `foods` (`id, food_name, calories, protein, fat,
   carbohydrate, category`).
2. **Normalisasi Min-Max** dihitung terpisah untuk tiap fitur (`calories`, `protein`, `fat`,
   `carbohydrate`), dengan rentang min/max diambil dari **gabungan** data referensi *dan* nilai
   input (supaya input yang sedikit di luar rentang dataset tetap ternormalisasi wajar):
   ```
   normalized = (value - min) / (max - min)      # 0 jika max == min
   ```
3. **Jarak Euclidean** dihitung antara vektor input yang sudah dinormalisasi dan setiap baris
   referensi yang sudah dinormalisasi:
   ```
   distance = sqrt( Σ (food_i - input_i)^2 )   untuk i ∈ {calories, protein, fat, carbohydrate}
   ```
4. **Urutkan** seluruh baris referensi berdasarkan `distance` menaik.
5. **Ambil K teratas** (`k` dari tabel `settings`, dibatasi antara 1 dan jumlah data yang ada).
6. **Voting mayoritas**: kategori dengan jumlah kemunculan terbanyak di antara K tetangga
   menjadi hasil prediksi. Bila seri, kategori pemenang adalah yang muncul lebih dulu pada
   urutan hasil `arsort()` (dalam praktik condong ke tetangga terdekat karena data sudah terurut
   berdasarkan jarak sebelum voting).
7. **Confidence** = (jumlah tetangga dengan kategori pemenang ÷ K) × 100%.

`Knn::classify(PDO $db, array $input, int $k)` menjalankan ketujuh langkah di atas untuk satu nilai
K. `Knn::classifyMultiple(PDO $db, array $input, array $kValues)` melakukan hal yang sama untuk
**beberapa** nilai K sekaligus (dipakai oleh panel "Perbandingan Nilai K" di `classify.php` dan
`classification_view.php`) — langkah 1&ndash;4 (ambil data, normalisasi, hitung jarak, urutkan)
cuma dijalankan **sekali**, lalu langkah 5&ndash;7 (ambil K teratas, voting, confidence) diulang per
nilai K dari hasil urutan yang sama. Ini menghindari menghitung ulang jarak Euclidean ke seluruh
dataset untuk tiap K yang mau dibandingkan.

### 5.2 Contoh Perhitungan (disederhanakan, 1 fitur)

Misalkan hanya mempertimbangkan kalori, dengan K=3, dan tiga bahan referensi:

| Bahan | Kalori | Kategori |
| --- | --- | --- |
| A | 100 | Healthy |
| B | 300 | Fairly Healthy |
| C | 800 | Unhealthy |

Input: total kalori menu = 850 kkal.

- Min = 100, Max = 850 (termasuk input) → normalisasi: A=0, B=(300-100)/750=0.267, C=(800-100)/750=0.933, input=(850-100)/750=1.0
- Jarak ke input: A=1.0, B=0.733, C=0.067 → urutan terdekat: C, B, A
- K=3 → ketiganya jadi tetangga. Voting: Healthy=1, Fairly Healthy=1, Unhealthy=1 (seri) →
  pemenang condong ke kategori tetangga terdekat (C = Unhealthy).
- Confidence = 1/3 × 100% ≈ 33%.

(Implementasi sesungguhnya memakai 4 fitur sekaligus — Kalori, Protein, Lemak, Karbohidrat —
bukan 1 fitur seperti contoh di atas; ini hanya untuk memudahkan ilustrasi manual perhitungan.)

### 5.3 Mengapa Total Menu, Bukan Bahan Satuan?

Fitur Classify membiarkan pengguna menyusun menu dari beberapa bahan (lihat MANUAL_APLIKASI.md
bab 4). Sebelum masuk ke `Knn::classify()`, `classify.php` **menjumlahkan** nilai gizi seluruh
bahan yang dipilih (masing-masing sudah di-scale sesuai gram yang diminta terhadap
`serving_grams` acuannya) menjadi satu vektor total — vektor totallah yang dibandingkan ke
dataset `foods`, bukan tiap bahan satu-satu. Ini dihitung ulang di server (bukan dipercaya dari
angka yang ditampilkan browser) supaya tidak bisa dimanipulasi lewat request yang dipalsukan.

---

## 6. Metodologi Pelabelan Kategori Dataset

Dataset `db/seed_foods.csv` (1.346 baris) berasal dari data komposisi pangan Indonesia per 100
gram yang **tidak memiliki kolom kategori kesehatan aslinya**. Kategori (`Healthy` / `Fairly
Healthy` / `Unhealthy`) di-generate secara terprogram lewat aturan *nutrient profiling*
sederhana berbasis rasio energi dari lemak, densitas kalori, dan kandungan protein:

```
fat_ratio = (fat_gram × 9) / calories        # 9 kkal per gram lemak

Unhealthy       jika fat_ratio > 0.45   ATAU   calories > 400
Healthy         jika (calories ≤ 150 DAN fat_gram ≤ 3)
                  ATAU (protein_gram ≥ 15 DAN fat_ratio ≤ 0.30)
Fairly Healthy  selain kondisi di atas

# Kasus khusus calories == 0: Healthy jika fat_gram ≤ 1, selain itu Fairly Healthy
```

**Catatan penting untuk keperluan skripsi**: aturan ini adalah heuristik yang masuk akal secara
gizi (rasio energi dari lemak tinggi dan kalori padat berkorelasi dengan makanan yang kurang
sehat), **bukan** standar klinis yang tervalidasi atau dikutip dari sumber akademis tertentu. Jika
bab metodologi skripsi memerlukan rujukan pada model *nutrient profiling* yang baku (mis. model
WHO, Ofcom/FSA UK, atau lainnya), ambang batas di atas perlu ditinjau ulang dan disesuaikan
dengan model yang dipilih, lalu didokumentasikan alasannya.

Distribusi hasil pada 1.346 baris: **Healthy 643**, **Fairly Healthy 356**, **Unhealthy 347**.

---

## 7. Referensi Halaman (setara dokumentasi endpoint)

Semua halaman di bawah ini memerlukan sesi login (`require_login()`), kecuali disebutkan lain.

| File | Method | Fungsi |
| --- | --- | --- |
| `index.php` | GET | Redirect ke `dashboard.php` (sudah login) atau `login.php`. |
| `login.php` | GET/POST | Form login; POST memverifikasi kredensial, set session. |
| `logout.php` | GET | Hapus session, redirect ke login. |
| `dashboard.php` | GET | Kartu ringkasan + 2 grafik batang (agregat dari `foods` & `classifications`) + tabel 10 menu `Healthy` terbaru dari `classifications`. |
| `foods.php` | GET/POST | List+cari+paginate (`GET`, windowed — halaman saat ini ±2 + first/last + tombol Prev/Next); kotak cari punya dropdown suggestion live (`assets/foods_search.js`, panggil `food_search.php`) — klik saran langsung submit form; dropdown filter `category` (salah satu `FOOD_CATEGORIES`, dikombinasikan lewat `AND` dengan pencarian nama) dibawa terus lewat parameter pagination; `?action=template` (`GET`) unduh CSV kosong berisi header + 3 baris contoh (satu per kategori) yang bisa langsung diisi lalu diupload lagi; hapus & import CSV (`POST`, param `action`). |
| `food_form.php` | GET/POST | Form tambah (`?id` kosong) / edit (`?id=<id>`) satu bahan. |
| `food_search.php` | GET | **JSON** — `?q=<keyword>`, maks 12 hasil, dipakai `classify.js` dan `foods_search.js`. |
| `classify.php` | GET/POST | GET: form kosong. POST: terima `items[i][food_id]`/`items[i][grams]`, hitung total di server, jalankan `Knn::classify()`, simpan ke `classifications`. Hasil juga menampilkan panel **Kesimpulan** (`render_classification_insight()` — total gizi, rasio lemak, dan pedoman ambang pelabelan dataset, dengan catatan bahwa hasil aktual berasal dari voting tetangga, bukan menjalankan ulang pedoman itu) dan **Perbandingan Nilai K** (`render_k_comparison()` — hasil `Knn::classifyMultiple()` untuk K=3,5,7,9,11 plus K yang sedang dipakai, ditampilkan sebagai bar chart per kategori; murni informasi, tidak memengaruhi baris yang disimpan). |
| `history.php` | GET/POST | List riwayat + filter tanggal (`GET`); hapus (`POST`, cek kepemilikan/role). |
| `classification_view.php` | GET | Detail satu baris riwayat; menghitung ulang tabel tetangga dari data tersimpan; panel **Kesimpulan** dan **Perbandingan Nilai K** yang sama seperti `classify.php`, dihitung ulang dari total gizi tersimpan; bagian Report (link ke `reports.php?id=` untuk preview/CSV/PDF) dan tombol Cetak (`window.print()`, dibantu CSS `@media print` untuk sembunyikan nav & tombol non-cetak). |
| `reports.php` | GET | Preview (default), atau export via `?format=csv` / `?format=pdf`; filter `?period=monthly\|yearly\|custom`, atau `?id=<id>` untuk satu baris. |
| `settings.php` | GET/POST | **Admin only.** Ubah `k_value`; field-nya disertai catatan singkat kenapa K kecil/besar/ganjil dipilih, dan pointer ke panel Perbandingan Nilai K di Classify untuk membandingkan sebelum menetapkan. |
| `users.php` | GET/POST | **Admin only.** List, tambah (`action=create`), hapus (`action=delete`) user. |

---

## 8. Keamanan

- **SQL Injection**: seluruh query yang menyertakan input pengguna memakai **prepared
  statement** PDO (`->prepare()` + `->execute([...])`), tidak ada string concatenation nilai
  pengguna ke SQL.
- **XSS**: semua output HTML dari data dinamis dibungkus `htmlspecialchars()` di setiap halaman.
- **Password**: disimpan sebagai hash `password_hash()` (bcrypt), diverifikasi dengan
  `password_verify()` — tidak pernah disimpan/dibandingkan dalam bentuk plain text.
- **Role-based access control**: `require_admin()` mengembalikan HTTP 403 untuk non-admin yang
  mengakses `settings.php`/`users.php` secara langsung (bukan hanya menyembunyikan link navigasi).
- **Kepemilikan data**: `history.php` memverifikasi `created_by` sebelum mengizinkan hapus untuk
  role `nutrition_officer` (Administrator boleh hapus baris manapun).
- **Upload CSV**: divalidasi per baris (`is_numeric` untuk kolom angka, `in_array` ketat untuk
  Category terhadap `FOOD_CATEGORIES`) — baris yang tidak valid dilewati (`skipped`), bukan
  membuat proses gagal total.

---

## 9. Dependency Pihak Ketiga

| Package | Kegunaan | Dipasang lewat |
| --- | --- | --- |
| `dompdf/dompdf` | Render HTML → PDF untuk export di `reports.php` dan `classification_view.php`/History | Composer (`composer.json`), butuh extension PHP `mbstring` |

Tidak ada dependency JavaScript pihak ketiga — `assets/classify.js` murni vanilla JS (`fetch`,
manipulasi DOM), tanpa CDN maupun bundler.
