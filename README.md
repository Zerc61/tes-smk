# Seleksi Magang Web Developer — Mini POS & Inventory System

Selamat datang di tahap seleksi teknis magang. Pada tes ini, Anda diminta membangun aplikasi web pencatatan stok barang dan transaksi penjualan harian sederhana.

* **Durasi Pengerjaan:** 3–4 Hari
* **Tech Stack Wajib:** Laravel & MySQL (Nilai tambah jika menggunakan REST API / Vue.js / Tailwind CSS)
* **Metode Pengumpulan:** Fork repository ini dan kumpulkan link hasil fork melalui Google Form.

---

## 1. Alur Pengerjaan & Aturan Git (Wajib Dibaca)

1. Klik tombol **Fork** di pojok kanan atas repository ini untuk menyalin repository ke akun GitHub pribadi Anda.
2. Pastikan repository hasil fork Anda berstatus **Public**.
3. Lakukan `git clone` dari repository hasil fork Anda ke komputer lokal, lalu inisialisasi project Laravel di dalamnya.
4. Lakukan *commit* secara bertahap sesuai progres fitur yang dikerjakan (hindari mengunggah seluruh project dalam 1 kali *commit* di hari terakhir).
5. Pastikan folder `vendor/` dan `node_modules/` tidak ikut ter-upload (gunakan `.gitignore`).
6. **DILARANG membuat Pull Request (PR)** ke repository utama ini agar hasil pekerjaan Anda tidak dilihat oleh peserta lain.
7. Setelah selesai, ubah bagian **Catatan Peserta** di bagian paling bawah file `README.md` pada repository fork Anda, lalu kumpulkan link repository fork Anda ke Google Form.

---

## 2. Spesifikasi Tugas

### A. Fitur Wajib (Core Features)
1. **Autentikasi & Hak Akses:**
   * Halaman login dengan minimal 2 role: **Admin** (kelola master data & laporan) dan **Kasir** (hanya dapat mengakses halaman transaksi kasir dan riwayat transaksinya).
2. **Manajemen Kategori & Produk (CRUD):**
   * Admin dapat menambah, mengubah, dan menghapus kategori serta produk (`Nama Produk`, `Kode/SKU`, `Kategori`, `Harga Beli`, `Harga Jual`, `Stok`).
3. **Transaksi Kasir (Multi-Item):**
   * Kasir dapat membuat 1 transaksi yang berisi **lebih dari 1 jenis produk** sekaligus.
   * Sistem otomatis menghitung subtotal per item dan total keseluruhan transaksi.
   * Saat transaksi disimpan, **stok produk otomatis berkurang** sesuai jumlah yang dibeli.
   * **Validasi Stok:** Transaksi wajib ditolak jika jumlah pembelian melebihi stok yang tersedia (stok tidak boleh minus).
4. **Laporan Ringkas:**
   * Halaman rekap riwayat transaksi yang dapat difilter berdasarkan rentang tanggal, serta menampilkan total transaksi dan total omzet.

### B. Fitur Tantangan (Nilai Tambah / Bonus)
*Kerjakan bagian ini apabila seluruh Fitur Wajib di atas sudah selesai dan berjalan dengan baik:*
1. **Database Transaction:** Menggunakan `DB::transaction()` pada proses penyimpanan transaksi agar stok dan data transaksi tetap konsisten jika terjadi error.
2. **Kartu Stok (Audit Log):** Halaman riwayat mutasi stok (mencatat waktu, produk, jenis mutasi masuk/keluar, jumlah perubahan, dan sisa stok).
3. **Interaktivitas / REST API:** Halaman kasir dibuat dinamis tanpa *reload* halaman menggunakan Vue.js atau Fetch/AJAX ke *endpoint* API Laravel.

---

## 3. Ketentuan Teknis Repository

* Wajib menyertakan **Database Migration & Seeder** yang berisi:
  * 1 akun demo **Admin**
  * 1 akun demo **Kasir**
  * Minimal 5 data produk contoh
* Aplikasi harus bisa langsung dijalankan di komputer penguji dengan perintah standar (`composer install`, `cp .env.example .env`, `php artisan key:generate`, `php artisan migrate --seed`, `php artisan storage:link`, `php artisan serve`).

---

## 4. Catatan Peserta (Wajib Diisi di Repo Fork Anda)

* **Nama Lengkap:** Anjar Wicaksono
* **Asal Sekolah:** SMKS BAHRUL ULUM SURABAYA

### Cara Menjalankan Aplikasi

**Backend (Laravel 13):**

```bash
cd backend
composer install
cp .env.example .env
php artisan key:generate
# Pastikan MySQL/MariaDB berjalan dan database sudah dibuat:
# CREATE DATABASE mini_pos CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
# Sesuaikan DB_USERNAME / DB_PASSWORD di .env dengan kredensial lokal Anda.
php artisan migrate --seed
php artisan storage:link
php artisan serve
```

**Frontend (Vue 3 + Vite) — jalankan di terminal terpisah:**

```bash
cd frontend
npm install
cp .env.example .env
npm run dev
```

> `cp .env.example .env` pada frontend bersifat opsional karena `VITE_API_URL` sudah memiliki nilai default `http://127.0.0.1:8000/api`. Untuk build produksi, jalankan `npm run build`.

**Akun Demo Login** *(sesuai `database/seeders/UserSeeder.php`)*:

* **Admin:** `admin@test.com` | Password: `password`
* **Kasir:** `kasir@test.com` | Password: `password`

**Akses Menu Frontend:**

* **Admin:** Dashboard, Produk, Kategori, Daftar Stok, Kartu Stok, Rekap Transaksi. Menu admin memakai sidebar berkelompok (Ringkasan, Inventori, Laporan) dan berubah menjadi drawer pada layar kecil.
* **Kasir:** Kasir dan Riwayat — navigasi atas tanpa menu master data, daftar stok, kartu stok, atau laporan.
* **Riwayat Kasir:** menampilkan transaksi milik kasir yang sedang login. Klik transaksi untuk melihat dan mencetak struk.

**Daftar Fitur yang Berhasil Diselesaikan:**

- [x] Autentikasi & Role Admin/Kasir
- [x] CRUD Kategori & Produk
- [x] Transaksi Multi-Item & Pengurangan Stok Otomatis
- [x] Konfirmasi "Buat Transaksi" + Struk Transaksi
- [x] Riwayat Transaksi Kasir + Lihat/Cetak Struk
- [x] Laporan Ringkas
- [x] *(Bonus)* DB Transaction
- [x] *(Bonus)* Audit Log Kartu Stok
- [x] *(Bonus)* REST API / Vue.js

---
