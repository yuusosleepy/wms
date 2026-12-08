# Warehouse Management System (WMS)

Aplikasi berbasis web yang dibangun menggunakan **Laravel** untuk mengelola operasional gudang secara terstruktur, mulai dari pencatatan stok masuk/keluar, manajemen multi-gudang & rak, retur barang, hingga pelaporan dan cetak label barcode.

## Fitur Utama

* **Manajemen Multi-Gudang & Rak:** Pengelolaan lokasi penyimpanan barang berdasarkan gudang dan kode rak (*rack*).
* **Transaksi Barang:** Pencatatan barang masuk (*Incoming*), barang keluar (*Outgoing*), mutasi antar-gudang, dan retur produk (*Product Return*).
* **Stock Opname & Monitoring:** Pengecekan selisih stok fisik dan sistem secara berkala.
* **Master Data:** Pengelolaan data produk, kategori, supplier, customer, dan manajemen pengguna berdasarkan hak akses (*Role-based Access*).
* **Cetak Dokumen & Barcode:** Fitur cetak surat jalan/bukti transaksi serta label barcode untuk produk dan rak.
* **Laporan & Ekspor Excel:** Laporan stok, transaksi masuk/keluar, dan stock opname yang dapat diekspor ke format Excel (`.xlsx`).

## Cara Instalasi Lokal

1. **Clone repository ini:**
   ```bash
   git clone https://github.com/yuusosleepy/wms
   cd wms
   ```

2. **Install dependency PHP dan JavaScript:**
   ```bash
   composer install
   npm install
   ```

3. **Konfigurasi file environment:**
   Salin file `.env.example` menjadi `.env`, lalu sesuaikan pengaturan koneksi database (`DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD`).
   ```bash
   cp .env.example .env
   php artisan key:generate
   ```

4. **Jalankan migrasi dan seeder database:**
   ```bash
   php artisan migrate --seed
   ```

5. **Jalankan server aplikasi:**
   ```bash
   npm run build
   php artisan serve
   ```
   Akses aplikasi melalui browser di `http://127.0.0.1:8000`.

## Akun Demo

Gunakan akun berikut untuk menguji hak akses masing-masing *role*:

| Role | Email | Password |
| :--- | :--- | :--- |
| **Super Admin** | `superadmin@wms.com` | `admin123` |
| **Admin Warehouse** | `warehouse@wms.com` | `warehouse123` |
| **Supervisor** | `supervisor@wms.com` | `supervisor123` |
