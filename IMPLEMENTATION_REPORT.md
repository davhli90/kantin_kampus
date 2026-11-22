# Laporan Penyempurnaan KantinKampus

Tanggal: 21 November 2026
Stack: Laravel 13 · Livewire 4 · Flux 2 · Tailwind 4 · Vite+ · Pest 5 · PHP 8.5

## Ringkasan

Project yang sudah ada disempurnakan tanpa mengganti stack. Fokus pengerjaan:
navigasi lengkap per role, halaman-halaman yang sebelumnya belum ada, integrasi
produk/stok/transaksi dengan database, serta redesign UI/UX dengan micro-interaction.

Seluruh menu yang diminta kini mengarah ke halaman nyata dan memiliki logika backend.
Tidak ada link palsu dan tidak ada data dummy pada fitur produksi.

---

## 1. Backend & Database

### Migrasi baru / perubahan skema
- `2026_11_21_130000_enhance_products_and_stock_movements.php` — menambah `products.status`
  (`active`/`draft`) dengan guard idempoten.
- `2026_11_21_141444_add_cost_price_and_min_stock_to_products_table.php` — `cost_price`, `min_stock`.
- `2026_11_21_141445_add_user_id_to_stock_movements_table.php` — `user_id` sebagai actor perubahan stok.

### Model
- `app/Models/Product.php` — field baru (`cost_price`, `min_stock`, `status`),
  konstanta `STATUS_*` dan `IMAGE_EXTENSIONS`, validasi gambar (JPG/JPEG/PNG/WEBP, maks. 2 MB),
  `isLowStock()` yang memakai `min_stock`, dan `imageUrl()` dengan fallback.
- `app\Models\StockMovement.php` — relasi `user()` untuk actor perubahan stok.

### Actions
- `UploadProductImageAction` — validasi MIME/ukuran + penyimpanan ke disk `public`.
- `DeleteProductImageAction` — hapus file lama hanya bila tidak dipakai produk lain.
- `CreateProductAction` / `UpdateProductAction` — `DB::transaction`, `lockForUpdate`,
  nilai default field baru, pencatatan `user_id` pada stock movement, penghapusan foto lama.
- `DeleteProductAction` — membersihkan file foto saat produk dihapus.
- `AdjustStockAction` — `DB::transaction`, jumlah wajib integer bukan nol, alasan wajib,
  stok tidak boleh negatif, `user_id` tercatat.
- `ConfirmOrderAction` / `CancelOrderAction` — mencatat actor pada stock movement.

### Lainnya
- `app/helpers.php` (didaftarkan di `composer.json` → `autoload.files`) — helper
  `storage_url()` (sebelumnya dipakai view tetapi tidak pernah didefinisikan) dan `rupiah()`.
- `app/Livewire/CartBadge.php` + view — badge keranjang yang ikut ter-update pada request Livewire.
- `public/images/product-placeholder.svg` — fallback gambar produk.
- `php artisan storage:link` telah dijalankan (`public/storage` → `storage/app/public`).

---

## 2. Navigasi & Halaman

`routes/web.php` diperluas menjadi 34 route aplikasi. Sidebar (`layouts/app/sidebar.blade.php`)
kini sepenuhnya role-aware dengan group menu, active indicator, badge keranjang/notifikasi,
animasi, dropdown/responsive mobile, dan user menu.

### Mahasiswa
- Beranda, Menu Makanan, Kategori (baru), Keranjang, Pesanan Saya, Riwayat Pembelian,
  Notifikasi (baru), Profil, Logout.

### Penjual
- Dashboard, Kelola Produk, Tambah Produk (baru, dedicated page), Manajemen Stok (baru),
  Pesanan Masuk (baru), Antrean Pesanan (baru), Pesanan Siap Diambil (baru),
  Riwayat Penjualan (baru), Laporan Penjualan (baru), Profil Kantin (baru), Pengaturan.

### Admin
- Dashboard Admin, Manajemen Pengguna (baru), Manajemen Penjual (baru), Manajemen Kantin (baru),
  Manajemen Produk (baru), Kategori (baru), Semua Transaksi (baru), Laporan (baru),
  Pengaturan Sistem.

Total 17 halaman baru; seluruhnya diuji bisa diakses oleh role yang tepat dan ditolak (403) untuk role lain.

---

## 3. UI/UX

- `resources/css/app.css` — design token brand/saffron, animasi (`fade-up`, `pop`, `slide-in`,
  `shimmer`, `float`, `glow`), utility `kk-card`, `kk-btn-*`, `kk-chip`, `kk-skeleton`,
  zoom gambar produk, scrollbar, focus-visible, dan `prefers-reduced-motion`.
- Komponen baru: `x-ui.page-header`, `x-ui.status-badge`, `x-ui.empty-state`, `x-ui.skeleton`.
- `x-dashboard.hero` dan `x-dashboard.stat-card` didesain ulang (gradient, ikon, tone warna).
- Shell aplikasi dengan topbar sticky, backdrop blur, badge animasi, dan toast persisten.
- Halaman auth memakai split-layout modern (panel kiri bercerita, panel kanan kartu form).
- Katalog, keranjang, checkout, daftar pesanan, dan detail pesanan didesain ulang dengan
  food-ordering look; checkout diberi label jelas **pembayaran simulasi** (belum ada gateway).
- Semua tombol aksi memakai state hover/active/loading/disabled dan toast hasil operasi.

---

## 4. Pengujian

`tests/Feature/EnhancedFeaturesTest.php` (44 test) ditambahkan untuk:
- upload gambar berhasil / gagal (MIME & ukuran), replace foto menghapus file lama;
- field baru produk tersimpan;
- stok negatif, amount nol, alasan kosong ditolak;
- actor stock movement tercatat;
- checkout stok kurang, checkout ganda, overselling saat konfirmasi;
- akses lintas penjual dan tanpa hak ditolak;
- seluruh halaman baru terjangkau oleh role masing-masing dan 403 untuk role lain.

`tests/Feature/VendorProductsTest.php` disesuaikan dengan validasi alasan wajib.

### Hasil verifikasi
- `php artisan test` → **137/137 passed**, 365 assertions.
- `vendor/bin/pint --test` → passed (setelah `vendor/bin/pint`).
- Catatan environment: `composer ci:check` memakai `pint --parallel --test`, yang gagal di mesin ini
  dengan `proc_open(): CreateProcess failed: Access is denied` (keterbatasan sandbox Windows,
  bukan error kode). Jalankan `vendor/bin/pint --test` (non-parallel) sebagai gantinya.
- `vendor/bin/phpstan analyse --memory-limit=1G` → 0 error.
- `npm run build` → success (`public/build/manifest.json`).
- `php artisan storage:link` → success.
- Browser log: tidak ada entri (`storage/logs/browser.log` belum ada).

---

## 5. Konfigurasi yang diperlukan

1. Pastikan `.env` memiliki `APP_KEY` (`php artisan key:generate`).
2. Jalankan `php artisan migrate` agar kolom baru terpasang. Pada database lokal yang sudah
   menjalankan versi awal migrasi `130000`, dua migrasi lanjutan (`141444`, `141445`) telah
   ditandai sebagai *ran* karena kolomnya sudah ada; install fresh tidak memerlukan tindakan ini.
3. Jalankan `php artisan storage:link` agar foto produk dapat diakses publik.
4. Disk public: `config/filesystems.php` → `public` dengan `url` = `env('APP_URL').'/storage'`.
5. `npm run build` setelah perubahan CSS/Blade bila Vite manifest error.
6. Demo akun dari seeder: `mahasiswa@kantinkampus.test`, `vendor@kantinkampus.test`,
   `admin@kantinkampus.test` (password: `password`).

### Catatan perilaku
- Stok dipotong saat penjual **mengonfirmasi** pesanan (bukan saat checkout), dengan
  `lockForUpdate` + pengecekan ulang stok di dalam transaksi; pembatalan mengembalikan stok.
- Nomor antrean `A001, A002, ...` dibuat backend per penjual dengan unique constraint.
- Estimasi dihitung dari `preparing_time` produk dan antrean aktif penjual yang sama.
- Metode pembayaran yang tersedia (qris/transfer/cash) adalah **simulasi manual**, bukan gateway.

---

## 6. Daftar file yang diubah / dibuat

### Backend
- `composer.json`
- `app/helpers.php`
- `app/Livewire/CartBadge.php`
- `app/Models/Product.php`
- `app/Models/StockMovement.php`
- `app/Actions/Products/CreateProductAction.php`
- `app/Actions/Products/UpdateProductAction.php`
- `app/Actions/Products/DeleteProductAction.php`
- `app/Actions/Products/UploadProductImageAction.php`
- `app/Actions/Products/DeleteProductImageAction.php`
- `app/Actions/Stock/AdjustStockAction.php`
- `app/Actions/Orders/ConfirmOrderAction.php`
- `app/Actions/Orders/CancelOrderAction.php`
- `routes/web.php`
- `database/migrations/2026_11_21_130000_enhance_products_and_stock_movements.php`
- `database/migrations/2026_11_21_141444_add_cost_price_and_min_stock_to_products_table.php`
- `database/migrations/2026_11_21_141445_add_user_id_to_stock_movements_table.php`
- `public/images/product-placeholder.svg`

### Frontend
- `resources/css/app.css`
- `resources/views/layouts/app.blade.php`
- `resources/views/layouts/app/sidebar.blade.php`
- `resources/views/layouts/auth/simple.blade.php`
- `resources/views/components/dashboard/hero.blade.php`
- `resources/views/components/dashboard/stat-card.blade.php`
- `resources/views/components/ui/page-header.blade.php`
- `resources/views/components/ui/status-badge.blade.php`
- `resources/views/components/ui/empty-state.blade.php`
- `resources/views/components/ui/skeleton.blade.php`
- `resources/views/livewire/cart-badge.blade.php`
- `resources/views/pages/auth/{login,register,forgot-password,reset-password}.blade.php`
- `resources/views/pages/⚡catalog.blade.php`, `cart.blade.php`, `checkout.blade.php`
- `resources/views/pages/orders.blade.php`, `resources/views/pages/orders/⚡detail.blade.php`
- `resources/views/pages/⚡categories.blade.php` (baru), `resources/views/pages/⚡notifications.blade.php` (baru)
- `resources/views/pages/vendor/⚡dashboard.blade.php`, `⚡products.blade.php`
- `resources/views/pages/vendor/⚡product-create.blade.php` (baru), `⚡stock.blade.php` (baru),
  `⚡orders.blade.php` (baru), `⚡queue.blade.php` (baru), `⚡ready.blade.php` (baru),
  `⚡sales.blade.php` (baru), `⚡reports.blade.php` (baru), `⚡profile.blade.php` (baru)
- `resources/views/pages/admin/⚡dashboard.blade.php`
- `resources/views/pages/admin/⚡users.blade.php` (baru), `⚡sellers.blade.php` (baru),
  `⚡kantin.blade.php` (baru), `⚡products.blade.php` (baru), `⚡categories.blade.php` (baru),
  `⚡transactions.blade.php` (baru), `⚡reports.blade.php` (baru)

### Test & dokumentasi
- `tests/Feature/EnhancedFeaturesTest.php` (baru)
- `tests/Feature/VendorProductsTest.php`
- `PROJECT_PROGRESS.md`
- `AGENTS.md` (bagian Progres Project)
- `IMPLEMENTATION_REPORT.md` (file ini)
