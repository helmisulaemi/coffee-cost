# BrewCost

Aplikasi untuk menghitung modal sebenarnya per gelas kopi dan mengetahui menu mana yang diam-diam rugi. Kasus yang diambil: **Kasus B — Untung Rugi per Gelas Kopi**.

## 1. Cara Menjalankan

- **Tech stack dan versi:**
  - **Backend:** Laravel `^13.17`, PHP `^8.3` (disarankan 8.4), Laravel Sanctum `^4.0`, Laravel Tinker `^3.0`, MySQL, perhitungan desimal memakai `bcmath`.
  - **Frontend:** Nuxt `4.7`, Vue 3, Nuxt UI `4.13`, Tailwind CSS `4.3`, TypeScript `6`. Dependency dikelola dengan pnpm `12.23` (atau npm).

- **Prasyarat yang harus terinstall:**
  - PHP 8.3+ dengan ekstensi `pdo_mysql`, `bcmath`, `mbstring`, `openssl`.
  - Composer 2.
  - MySQL 8+ (server berjalan).
  - Node.js 20+ dan pnpm (atau npm).

- **Cara mengisi konfigurasi (`.env`):**
  ```bash
  cd backend
  cp .env.example .env
  php artisan key:generate
  ```
  Sesuaikan koneksi database MySQL:
  ```env
  DB_CONNECTION=mysql
  DB_HOST=127.0.0.1
  DB_PORT=3306
  DB_DATABASE=coffee_cost
  DB_USERNAME=root
  DB_PASSWORD=
  ```
  Tambahkan kredensial akun demo agar ikut dibuat oleh seeder:
  ```env
  BREWCOST_DEMO_EMAIL=dimas@kedaimasdimas.id
  BREWCOST_DEMO_PASSWORD=password
  ```
  Frontend memanggil API di `http://127.0.0.1:8001/api` (nilai default `runtimeConfig.public.apiBase` di `frontend/nuxt.config.ts`). Ubah bila perlu melalui env `NUXT_PUBLIC_API_BASE`.

- **Cara menyiapkan database:**
  ```bash
  mysql -u root -e "CREATE DATABASE coffee_cost CHARACTER SET utf8mb4;"
  cd backend
  php artisan migrate --seed
  ```
  Seeder mengisi bahan, tujuh pembelian, satu pengolahan, lima menu, dan akun demo (akun hanya dibuat bila `BREWCOST_DEMO_PASSWORD` diisi).

- **Cara menjalankan aplikasi:**
  ```bash
  # Terminal 1 — backend (port 8001 agar cocok dengan apiBase frontend)
  cd backend
  php artisan serve --port=8001

  # Terminal 2 — frontend
  cd frontend
  pnpm install   # atau: npm install
  pnpm dev       # atau: npm run dev
  ```
  Buka `http://localhost:3000`, lalu masuk dengan akun uji coba di bagian 2.

## 2. Akun Uji Coba

| Role | Email | Password | Yang bisa dilakukan |
| --- | --- | --- | --- |
| Pemilik kedai | `dimas@kedaimasdimas.id` | `password` | Login/logout, kelola bahan, catat pembelian dan pengolahan, kelola menu beserta resep, melihat modal/biaya tiap bahan, untung-rugi (Rp & %) per menu, dashboard ringkasan, ubah profil, nama kedai, tema, dan kata sandi, serta reset kata sandi |

## 3. Keputusan dan Asumsi

**Kenapa memilih kasus ini:**
Ketiga kasus sama-sama menuntut data yang aman dari duplikasi, tetapi A dan C berpusat pada stok yang berubah bersamaan—rawan oversell, pembayaran ganda, atau stok terakhir yang diperebutkan dua pembeli—sehingga butuh locking, transaksi ketat, dan pengujian konkurensi; Kasus C menambah tuntutan audit trail dan rekap bulanan yang harus konsisten. Kasus B lebih terkendali karena modal per gelas adalah nilai turunan dari pembelian dan pengolahan, bukan saldo yang diperebutkan, sehingga bebas race condition stok. Kerumitannya cukup pada ketepatan rumus (penyusutan bahan olahan, biaya per satuan, margin) dan pembaruan otomatis saat harga berubah, sementara idempotensi tetap bisa ditunjukkan. Dampaknya juga paling langsung terasa bagi Mas Dimas, dengan aturan hitung yang jelas dan mudah diuji.

| Hal yang kurang jelas | Keputusan saya | Alasannya |
| --- | --- | --- |
| Biaya bahan mana yang dipakai sebagai "terkini" | Pembelian/pengolahan dengan **tanggal transaksi terbaru**; bila tanggal sama, dipakai yang **tercatat terakhir** (`created_at`, lalu `id`) | Mengikuti istilah "pembelian terakhir" pada soal dan menjaga hasil deterministik |
| Koreksi pembelian/pengolahan | Hapus lalu catat ulang; tidak ada fitur edit transaksi | Menjaga integritas sumber biaya dan mencegah perubahan historis |
| Nominal desimal | Dihitung dengan `bcmath`, pembulatan hanya saat ditampilkan | Menghindari galat floating-point pada uang |

## 4. Yang Belum Selesai

Bagian yang belum selesai atau masih bermasalah:

1. **Batasan "satu kedai satu pemilik" belum dipisahkan per akun.** Tabel `ingredients`, `purchases`, `processings`, `menus`, dan `recipes` tidak memiliki kolom `user_id`/`shop_id`, sehingga saat ini satu akun melihat dan memakai seluruh data yang sama. Perlu menambahkan kepemilikan (mis. `user_id`/`shop_id`), global scope/query per pemilik, dan otorisasi pada setiap endpoint.
2. **Masalah lanjutan #1 — biaya rata-rata tertimbang belum diimplementasikan.** Tabel `costing_settings` (`method`, `recent_purchase_count`) sudah dibuat, tetapi belum ada model, service, controller, maupun UI. Perhitungan biaya masih selalu memakai pembelian terakhir di `IngredientCostService`.
3. **Masalah lanjutan #2 — penjualan harian belum diimplementasikan.** Tabel `sales` (beserta snapshot harga jual dan modal) sudah ada, tetapi belum ada model, controller, service, route, maupun tampilan; laporan total penjualan/modal/laba harian belum tersedia.
4. **Masalah lanjutan #3 — saran harga jual belum diimplementasikan.** Belum ada endpoint atau UI simulasi harga berdasarkan target margin, termasuk pembulatan harga.
5. **Reset kata sandi hanya lewat log.** Karena `MAIL_MAILER=log`, email reset tidak benar-benar terkirim; tautannya hanya dapat dilihat di `storage/logs/laravel.log`.
