# Manual Book — Instalasi & Setup

## NutriClass — Sistem Pendukung Keputusan Klasifikasi Menu MBG

Dokumen ini menjelaskan cara memasang dan menjalankan aplikasi NutriClass dengan dua metode:
**Docker** (direkomendasikan) atau **XAMPP** (tanpa Docker). Pilih salah satu — jangan
menjalankan keduanya sekaligus di komputer yang sama (lihat bagian 3.6).

Untuk cara memakai aplikasinya setelah berjalan, lihat **MANUAL_APLIKASI.md**.
Untuk penjelasan arsitektur dan kode, lihat **MANUAL_KODE.md**.

---

## 1. Prasyarat

| Kebutuhan | Metode Docker | Metode XAMPP |
| --- | --- | --- |
| Docker Desktop | Wajib | Tidak perlu |
| XAMPP (Apache + MySQL + PHP 8.x) | Tidak perlu | Wajib |
| Composer | Tidak perlu (sudah di dalam image) | Tidak perlu, selama folder `vendor/` ikut disalin |
| DBeaver (opsional) | Untuk lihat isi database | Untuk lihat isi database |

---

## 2. Metode 1 — Menjalankan dengan Docker

### 2.1 Menjalankan Aplikasi

Dari folder project, jalankan:

```
docker compose up -d --build
```

Perintah ini akan:
1. Membangun image PHP 8.2 + Apache, termasuk Composer dan library `dompdf` (untuk export PDF).
2. Menjalankan container MySQL 8.0 dan mengisi skema + data awal (`db/init.sql`) jika database
   masih kosong.
3. Menjalankan container aplikasi di **http://localhost:8080**.

### 2.2 Perintah Lain yang Sering Dipakai

| Perintah | Kegunaan |
| --- | --- |
| `docker compose down` | Menghentikan aplikasi (data tetap tersimpan). |
| `docker compose down -v` | Menghentikan **dan menghapus** seluruh data MySQL — mulai bersih dari awal (`db/init.sql` akan dijalankan ulang). |
| `docker compose logs -f app` | Melihat log PHP/Apache secara langsung untuk debug. |
| `docker compose exec app composer install` | Memasang ulang dependency PHP (`vendor/`) jika `composer.json` berubah. |
| `docker compose ps` | Melihat status container (`app` dan `db`). |

### 2.3 Konfigurasi (`.env`)

| Variabel | Kegunaan | Default |
| --- | --- | --- |
| `APP_PORT` | Port aplikasi di host | `8080` |
| `DB_HOST` | Host MySQL (dipakai container `app`) | `db` |
| `DB_DATABASE` | Nama database | `nutriclass` |
| `DB_USERNAME` / `DB_PASSWORD` | Kredensial MySQL aplikasi | `nutriclass` / `nutriclass` |
| `DB_ROOT_PASSWORD` | Password root MySQL | `root` |
| `DB_EXTERNAL_PORT` | Port MySQL yang dibuka ke host (untuk DBeaver) | `3306` |

> **Penting:** `db/init.sql` hanya dijalankan MySQL saat volume data masih kosong (pertama kali
> container `db` dibuat). Kalau Anda mengubah skema di `db/init.sql`, harus
> `docker compose down -v` dulu sebelum `up` lagi supaya perubahannya benar-benar diterapkan —
> perintah ini **menghapus semua data** di database, jadi ekspor dulu kalau ada data penting.

---

## 3. Metode 2 — Menjalankan dengan XAMPP (Tanpa Docker)

### 3.1 Yang Perlu Disiapkan

- XAMPP sudah terpasang (PHP 8.x).
- Folder proyek lengkap — **pastikan folder `vendor/` ikut disalin/di-zip**. Folder ini berisi
  library `dompdf` untuk export PDF; tanpanya, halaman Reports tidak berfungsi. Kalau tidak ada,
  pasang [Composer](https://getcomposer.org) lalu jalankan `composer install` di folder proyek.

### 3.2 Arahkan Document Root ke Folder `public/`

Aplikasi sengaja memisahkan folder `public/` (boleh diakses browser) dari `src/`, `db/`,
`vendor/` (tidak boleh). Jangan taruh seluruh folder proyek sebagai document root.

**Cara A — Junction folder (paling mudah, tanpa edit konfigurasi):**

```
mklink /J "C:\xampp\htdocs\nutriclass" "<lokasi-folder-proyek>\public"
```

Buka **http://localhost/nutriclass/**.

**Cara B — Virtual Host (kalau ingin domain sendiri, mis. `nutriclass.local`):**

1. Edit `C:\xampp\apache\conf\extra\httpd-vhosts.conf`, tambahkan:
   ```apache
   <VirtualHost *:80>
       ServerName nutriclass.local
       DocumentRoot "<lokasi-folder-proyek>/public"
       <Directory "<lokasi-folder-proyek>/public">
           AllowOverride All
           Require all granted
       </Directory>
   </VirtualHost>
   ```
2. Tambahkan baris `127.0.0.1 nutriclass.local` ke `C:\Windows\System32\drivers\etc\hosts`.
3. Restart Apache lewat XAMPP Control Panel, buka **http://nutriclass.local/**.

### 3.3 Aktifkan Extension PHP

Lewat XAMPP Control Panel → Apache → **Config** → `php.ini`, pastikan baris berikut **tidak**
diawali titik koma (biasanya sudah aktif secara default):

```ini
extension=pdo_mysql
extension=mbstring
extension=gd
```

`gd` dibutuhkan karena laporan PDF (halaman **Reports**) menyisipkan logo aplikasi ke dalam
file PDF-nya — tanpa extension ini, export PDF akan gagal dengan error `Fatal error: Uncaught
Exception: The PHP GD extension is required, but is not installed.` Simpan dan restart Apache
jika ada perubahan.

### 3.4 Siapkan Database Lewat phpMyAdmin

1. Jalankan **Apache** dan **MySQL** dari XAMPP Control Panel.
2. Buka **http://localhost/phpmyadmin**.
3. Buat database baru bernama `nutriclass`.
4. Pilih database tersebut → tab **Import** → pilih file `db/init.sql` dari folder proyek → **Go**.
   Ini membuat seluruh tabel (`users`, `foods`, `classifications`, `settings`) beserta akun admin
   bawaan.
5. Koneksi database di kode (`src/config/database.php`) sudah memakai nilai default yang cocok
   dengan MySQL bawaan XAMPP (`localhost`, user `root`, tanpa password) — **tidak perlu setting
   tambahan** selama MySQL XAMPP masih memakai konfigurasi default tersebut.

### 3.5 Isi Dataset Bahan Makanan

Login (`admin@nutriclass.local` / `admin123`), buka halaman **Food Dataset**, unggah
`db/seed_foods.csv` lewat form **Import CSV** di bagian bawah halaman (kolom: `Food Name,
Serving Grams, Calories, Protein, Fat, Carbohydrate, Category`). Ini mengisi 1.346 bahan
makanan/minuman/buah yang menjadi rujukan klasifikasi KNN dan sumber saran di halaman Classify.

### 3.6 Catatan Penting

- **Jangan jalankan Docker dan XAMPP secara bersamaan** di komputer yang sama — keduanya sama-sama
  memakai port MySQL `3306` secara default, salah satu akan gagal start. Matikan salah satu
  (`docker compose down` atau hentikan MySQL di XAMPP Control Panel) sebelum menjalankan yang lain.
- Semua langkah penggunaan aplikasi (lihat **MANUAL_APLIKASI.md**) berlaku sama persis di kedua
  metode — yang berbeda hanya cara menjalankan server dan database-nya.

---

## 4. Login Default

| Email | Password |
| --- | --- |
| `admin@nutriclass.local` | `admin123` |

Segera buat akun tambahan lewat halaman **Users** (khusus Administrator) untuk pemakaian
sehari-hari — lihat MANUAL_APLIKASI.md bagian Users.

---

## 5. Menghubungkan Database lewat DBeaver

| Field | Nilai (Docker) | Nilai (XAMPP) |
| --- | --- | --- |
| Host | `localhost` | `localhost` |
| Port | `3306` | `3306` |
| Database | `nutriclass` | `nutriclass` |
| Username | `nutriclass` | `root` |
| Password | `nutriclass` | *(kosong)* |

Tabel yang tersedia: `users`, `foods`, `classifications`, `settings`.

---

## 6. Troubleshooting Setup

| Gejala | Penyebab & Solusi |
| --- | --- |
| Diminta login lagi setelah `docker compose up --build` | Normal — sesi login tersimpan di memori container `app` dan hilang saat container dibuat ulang. Login kembali. |
| Perubahan `db/init.sql` tidak muncul | MySQL hanya menjalankan `init.sql` saat volume data masih kosong. Jalankan `docker compose down -v` lalu `up -d --build`. |
| Import CSV gagal / baris terlewat | Pastikan urutan kolom `Food Name, Serving Grams, Calories, Protein, Fat, Carbohydrate, Category` dan nilai Category persis salah satu dari `Healthy`, `Fairly Healthy`, `Unhealthy`. |
| Tidak bisa konek dari DBeaver (Docker) | Pastikan container `db` berjalan (`docker compose ps`) dan port `3306` tidak dipakai aplikasi lain. |
| Reports (PDF) error / halaman putih | Folder `vendor/` tidak ada atau tidak lengkap — jalankan `composer install` (Docker: `docker compose exec app composer install`). |
| XAMPP: halaman Reports tidak bisa export PDF | Extension `mbstring` atau `gd` belum aktif di `php.ini` (lihat bagian 3.3), atau folder `vendor/` tidak ikut disalin. |
| XAMPP: PDF error "The PHP GD extension is required, but is not installed" | Extension `gd` belum diaktifkan di `php.ini`. Buka XAMPP Control Panel → Apache → Config → `php.ini`, hapus tanda `;` di depan `extension=gd`, lalu restart Apache. |
| Docker dan XAMPP dijalankan bersamaan lalu salah satu gagal start | Rebutan port MySQL 3306 — matikan salah satu. |
