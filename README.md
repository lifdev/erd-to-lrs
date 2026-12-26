# ERD2LRS

Tools web berbasis Laravel untuk membuat diagram **ERD**, **Transformasi ERD ke LRS**, dan **LRS** dari satu teks skema yang sama. Semua data skema, posisi tabel, dan preferensi tema disimpan langsung di `localStorage` browser tanpa perlu akun atau database server.

![Halaman Utama ERD2LRS](docs/screenshots/homepage.png)

## Fitur Utama

- **Satu sumber skema**: ubah tabel atau relasi sekali, lalu buka halaman ERD, Transformasi, atau LRS tanpa mengetik ulang.
- **Diagram ERD (`/erd`)**: entitas, atribut (`PK`/`FK`), belah ketupat nama relasi, kardinalitas `1` atau `M`, drag & drop, rapikan otomatis, zoom, dan ekspor PNG.
- **Transformasi ERD ke LRS (`/transformasi`)**: kotak putus-putus biru menandai pengelompokan entitas dan relasi yang melebur menjadi satu tabel LRS (`1:M`, `1:1`, dan `M:M`), plus ekspor PNG.
- **Diagram LRS (`/lrs`)**: tabel dengan penanda `PK`/`FK`, garis relasi crow's foot (dengan opsi label `1 / M`), form tambah relasi lewat dropdown, impor CSV / `information_schema` MySQL / SQLite (`.db`, `.sqlite`, `.sqlite3`), ekspor CSV, `.db`, dan PNG, serta tombol urungkan impor.
- **Mode terang & gelap**: default mode terang dengan tombol toggle tema yang tersimpan di browser.
- **Responsif**: mendukung tampilan desktop, tablet, dan mobile (dengan switcher panel `Diagram` / `Skema`).

## Format Sintaks Skema

Tulis langsung di panel **Skema**:

```text
table kategori
  id Bigint pk
  nama Varchar

table produk
  id Bigint pk
  kategori_id Bigint fk
  nama Varchar
  harga Decimal

rel kategori.id 1:0M produk.kategori_id memiliki
```

| Bagian       | Format                          | Keterangan                                                                                  |
| ------------ | ------------------------------- | ------------------------------------------------------------------------------------------- |
| Tabel        | `table nama_tabel`              | Membuka definisi entitas atau tabel baru.                                                   |
| Kolom        | `nama tipe pk\|fk`              | Nama kolom, tipe data, dan opsional `pk` atau `fk`.                                         |
| Relasi       | `rel a.id 1:0M b.a_id memiliki` | Menghubungkan dua kolom; nama relasi dipakai di ERD dan Transformasi (default: `memiliki`). |
| Kardinalitas | `1`, `01`, `M`, `1M`, `0M`      | Ditulis di kedua sisi titik dua pada baris `rel`.                                           |

## Menjalankan Secara Lokal

### Kebutuhan

- PHP `>= 8.3`
- Composer

### Langkah

1. Pasang dependensi PHP:
    ```bash
    composer install
    ```
2. Salin konfigurasi environment dan buat app key (jika belum ada):
    ```bash
    cp .env.example .env
    php artisan key:generate
    ```
3. Jalankan server lokal:
    ```bash
    php artisan serve
    ```
4. Buka `http://127.0.0.1:8000` di browser.

## Daftar Route

| Route           | Halaman                                       |
| --------------- | --------------------------------------------- |
| `/`             | Halaman utama                                 |
| `/erd`          | Editor diagram ERD                            |
| `/transformasi` | Visualisasi transformasi ERD ke LRS           |
| `/lrs`          | Editor diagram LRS, impor/ekspor CSV & SQLite |

## Lisensi

[MIT License](https://opensource.org/licenses/MIT).
