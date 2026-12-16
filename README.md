# Sistem Manajemen Gudang dan Supplier (WMS Inventory)

### Anggota Kelompok

| No | Nama | NIM |
|---|---|---|
| 1 | Fajri Fakhrurrozi | 4112755201250009 |
| 2 | Muhammad Fauzi | 42112755201250060 |
| 3 | Ratika Pitriani | 42112755201250010 |

Aplikasi web **Warehouse Management System (WMS Inventory)** berbasis PHP dan MySQL untuk mengelola persediaan barang gudang, data supplier, pengajuan permintaan stok, penerbitan *Purchase Order* (PO), penerimaan barang, mutasi kartu stok, hingga laporan inventaris.

---

## Fitur Utama

- **Dashboard Operasional:** Ringkasan KPI (*Total SKU*, *Stok Menipis*, *Permintaan Menunggu*, *PO Berjalan*, *Total Supplier*), grafik area pergerakan stok harian, grafik donat status ketersediaan SKU, daftar barang di bawah stok minimum, dan riwayat mutasi terbaru.
- **Master Data:** Pengelolaan data **Barang** (`items`), **Kategori Barang** (`categories`), **Supplier** (`suppliers`), dan **Pengguna** (`users`).
- **Alur Pengadaan Barang:**
  1. **Permintaan Barang:** Pengajuan restok oleh Admin (termasuk fitur *Isi Otomatis Barang Stok Menipis*) dan persetujuan/penolakan oleh Kepala Gudang.
  2. **Surat Pesanan (Purchase Order / PO):** Pembuatan PO ke supplier berdasarkan permintaan yang disetujui, pembaruan status pengiriman, serta halaman cetak dokumen PO (`po_print.php`).
  3. **Penerimaan Barang:** Pencatatan barang datang berdasarkan PO aktif (mendukung penerimaan sebagian maupun penuh) yang otomatis menambah stok dan mencatat riwayat kartu stok.
- **Transaksi & Kartu Stok:** Pencatatan barang masuk/keluar manual dengan validasi ketersediaan stok serta filter riwayat mutasi berdasarkan barang, jenis transaksi, dan rentang tanggal.
- **Laporan & Ekspor:** Rekapitulasi persediaan, mutasi periode, nilai PO, grafik tren, **Unduh CSV**, dan **Cetak Laporan**.
- **Antarmuka Modern:** Mendukung **Mode Terang & Mode Gelap** (*Light/Dark Mode* dengan logo adaptif), *sidebar* responsif yang dapat diringkas, proteksi CSRF, serta validasi peran.

---

## Hak Akses Pengguna

| Peran (`role`) | Akses Menu & Aksi |
|---|---|
| **Admin Gudang** (`admin`) | Akses penuh: Beranda, Master Data (Barang, Kategori, Supplier, Pengguna), Transaksi & Kartu Stok, Permintaan Barang, Surat Pesanan (PO), Penerimaan Barang, dan Laporan. |
| **Kepala Gudang** (`kepala_gudang`) | Beranda, Data Barang (lihat), Transaksi & Kartu Stok, Persetujuan/Penolakan Permintaan Barang, Penerimaan Barang, dan Laporan. |
| **Direktur** (`direktur`) | Beranda, Data Barang (lihat), Permintaan Barang (lihat), Surat Pesanan PO (lihat & cetak), dan Laporan. |

---

## Teknologi yang Digunakan

- **Backend:** PHP 8.3 (PDO & MySQLi, Session Auth, CSRF Protection)
- **Database:** MySQL (`db_manajemen_gudang`)
- **Frontend:** HTML5, CSS3 (*custom studio theme*), Vanilla JavaScript, grafik SVG

---

## Struktur Folder

```text
├── index.php                       # Redirect awal ke login / dashboard
├── frontend/
│   ├── assets/
│   │   ├── css/style.css           # Stylesheet tema terang & gelap
│   │   ├── js/script.js            # Interaksi sidebar, modal/toast, filter & theme toggle
│   │   └── images/
│   │       ├── logo.png            # Logo mode terang
│   │       └── logo-dark.png       # Logo mode gelap
│   ├── includes/
│   │   ├── functions.php           # Koneksi DB, helper sesi, autentikasi, CSRF & format
│   │   ├── layout.php              # Header, sidebar navigasi, topbar, dan footer
│   │   └── charts.php              # Komponen grafik SVG (area, donat, segmented pills)
│   ├── login.php                   # Halaman masuk
│   ├── dashboard.php               # Beranda operasional gudang
│   ├── barang.php                  # Data barang & cek stok minimum
│   ├── kategori.php                # Data kategori barang
│   ├── supplier.php                # Data supplier
│   ├── users.php                   # Manajemen pengguna & peran
│   ├── permintaan.php              # Pengajuan & persetujuan permintaan barang
│   ├── pemesanan.php               # Pembuatan & pengelolaan Purchase Order (PO)
│   ├── po_print.php                # Halaman cetak Surat Pesanan (PO)
│   ├── penerimaan.php              # Pencatatan penerimaan barang dari PO
│   ├── kartu_stok.php              # Transaksi keluar/masuk & riwayat kartu stok
│   └── laporan.php                 # Laporan stok, PO, unduh CSV & cetak
└── backend/
    ├── config/database.php         # Konfigurasi koneksi MySQL (db_manajemen_gudang)
    ├── auth/
    │   ├── login_process.php       # Proses verifikasi login
    │   └── logout.php              # Proses keluar sesi
    ├── barang/                     # tambah.php, edit.php, hapus.php
    ├── kategori/                   # tambah.php, edit.php, hapus.php
    ├── supplier/                   # tambah.php, edit.php, hapus.php
    └── transaksi/                  # permintaan.php, pemesanan.php, penerimaan.php, barang_keluar.php
```

---

## Struktur Tabel Database (`db_manajemen_gudang`)

1. `users` — akun dan peran pengguna
2. `categories` — kategori barang
3. `suppliers` — data pemasok
4. `items` — master barang, stok saat ini, dan stok minimum
5. `stock_requests` — header permintaan pengisian stok
6. `stock_request_details` — rincian item permintaan stok
7. `purchase_orders` — header Surat Pesanan (PO)
8. `purchase_order_details` — rincian item & harga satuan PO
9. `goods_receipts` — header penerimaan barang dari PO
10. `goods_receipt_details` — rincian barang yang diterima
11. `stock_movements` — log mutasi barang masuk/keluar (kartu stok)

---

## Cara Menjalankan di Lokal (Laragon)

1. Pastikan **Apache** dan **MySQL** berjalan di **Laragon**.
2. Clone repository ke folder `C:\laragon\www\SISTEM MANAJEMEN GUDANG DAN SUPPLIER`.
3. Pastikan database `db_manajemen_gudang` beserta tabelnya sudah tersedia di MySQL.
4. Sesuaikan pengaturan koneksi di `backend/config/database.php` jika username/password MySQL lokal berbeda (default Laragon: host `localhost`, user `root`, password kosong).
5. Buka di browser:
   ```text
   http://localhost/SISTEM%20MANAJEMEN%20GUDANG%20DAN%20SUPPLIER/
   ```

### Akun Awal

| Peran | Username | Password |
|---|---|---|
| Admin Gudang | `admin` | `admin123` |
| Kepala Gudang | `kepala` | `kepala123` |
| Direktur | `direktur` | `direktur123` |

---

## Presentasi & Video Demo

- **Slide Presentasi (Canva):** https://canva.link/qoqzcq9azpxk16t
- **Video Demo (Google Drive):** https://drive.google.com/drive/folders/1MRug5J99MN6nkkYgu3EGWU-oUxKKb3do
