Siap, gas! Kalau targetnya **selesai hari ini**, kita ubah strateginya jadi **sprint ngebut berbasis fase**—fokus ke fitur inti dulu sampai jalan *end-to-end*, baru masuk ke fitur bonus kalau waktu masih aman.

Karena ini *one-day sprint*, kita bikin sesimpel dan seefisien mungkin tanpa *over-engineering* supaya tidak habis waktu di konfigurasi.

---

## Rencana Sprint Hari Ini (Berbasis Fase)

### Fase 1: Setup & Database (Fondasi)

* Pastikan Laravel 13 terpasang di `backend/` dan Vue + Vite di `frontend/`, sambungkan ke database MySQL/MariaDB, lalu aktifkan CORS agar `frontend/` bisa memanggil API `backend/`.
* Buat *migration* untuk `users` (tambah kolom `role`: `admin` / `kasir`), `categories`, `products` (`name`, `sku`, `category_id`, `purchase_price`, `selling_price`, `stock`), `transactions` (`invoice_number`, `user_id`, `total_amount`), dan `transaction_items` (`transaction_id`, `product_id`, `quantity`, `unit_price`, `subtotal`).
* Buat *seeder* berisi 1 akun **Admin**, 1 akun **Kasir**, dan minimal 5 produk contoh agar bisa langsung diuji lewat `php artisan migrate --seed`.


* Buat *endpoint* login/logout dan *middleware* pembatasan akses `admin` vs `kasir`.


* **Checkpoint Commit 1:** *Setup project, schema database, seeder, dan auth.*



### Fase 2: CRUD Kategori & Produk (Khusus Admin)

* Buat API CRUD untuk **Kategori** dan **Produk** beserta validasi inputnya.


* Buat halaman Login, navigasi sesuai *role*, serta halaman kelola Kategori & Produk di Vue (tambah, edit, hapus, lihat stok).


* **Checkpoint Commit 2:** *CRUD kategori & produk berjalan.*



### Fase 3: Transaksi Kasir Multi-Item & Laporan Ringkas

* Buat *endpoint* transaksi multi-item: terima daftar item (`product_id`, `quantity`), cek stok cukup (tolak jika `quantity > stock`), hitung `subtotal` dan `total_amount` di *backend*, simpan transaksi + item, lalu kurangi stok produk.


* Buat halaman Kasir di Vue tanpa *reload* halaman: pilih beberapa produk, atur jumlah, lihat subtotal & total otomatis, lalu simpan transaksi.


* Buat halaman **Laporan Ringkas**: filter berdasarkan rentang tanggal, tampilkan riwayat transaksi, total transaksi, dan total omzet.


* **Checkpoint Commit 3:** *Transaksi multi-item, validasi stok, dan laporan ringkas selesai (MVP siap).*



### Fase 4: Fitur Bonus (Jika Waktu Masih Ada)

* Bungkus proses penyimpanan transaksi dan pengurangan stok dengan `DB::transaction()` agar aman saat terjadi *error*.


* Tambah tabel & halaman **Kartu Stok (Audit Log)** untuk mencatat mutasi stok masuk/keluar, jumlah perubahan, dan sisa stok.


* **Checkpoint Commit 4:** *Fitur bonus & rapikan `README.md`.*



### Fase 5: Finalisasi Repo (Wajib Sebelum Kumpul)

* Cek `.gitignore` agar `vendor/` dan `node_modules/` tidak ikut ter-*upload*, pastikan tidak membuat PR ke repo utama, lalu isi bagian **Catatan Peserta** di `README.md` (akun demo, fitur selesai, dan cara menjalankan `backend/` + `frontend/`).



---

Kita langsung eksekusi **Fase 1** sekarang: cek apakah di `backend/` sudah ada `composer.json` / `artisan` dan di `frontend/` sudah ada `package.json`, atau masih benar-benar kosong?