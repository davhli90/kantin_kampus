# KantinKampus — Progress Log

Project: KantinKampus (Laravel 13, Livewire 4, Flux 2, Pest 5)
Local DB: SQLite (`database/database.sqlite`); MySQL configured in `config/database.php` for production.

## Fase 1 — Audit keseluruhan project
- Architecture: Fortify auth (registration → `mahasiswa`; password reset), roles via `users.role` (mahasiswa/vendor/admin), `role:vendor`/`role:mahasiswa`/`role:admin` middleware (`App\Http\Middleware\EnsureUserHasRole`)
- Routes: `/` welcome, `/dashboard` (role redirect), `mahasiswa/dashboard`, `vendor/dashboard`, `admin/dashboard` (static views), settings pages
- Existing Livewire: Volt SFC pages in `resources/views/pages/` (settings: profile/appearance/security/delete forms), catalog page + product detail (Volt)
- Tables: users, password_reset_tokens, sessions, categories, products
- Tests: 42 baseline passing

## Fase 2 — Database & relations
Migrations:
- 2026_11_21_111028_create_categories_table
- 2026_11_21_111035_create_products_table
- 2026_11_21_121306_create_carts_table
- 2026_11_21_121328_create_orders_table
- 2026_11_21_121329_create_order_items_table
- 2026_11_21_121330_create_cart_items_table
- 2026_11_21_121331_create_stock_movements_table
- 2026_11_21_121332_create_notifications_table
- 2026_11_21_121333_add_preparing_time_to_products_table
- 2026_11_21_121334_add_deleted_at_to_products_table
- 2026_11_21_121336_create_payments_table

Models: Cart, CartItem, Order, OrderItem, Payment, StockMovement, Notification
- User += carts()/cartItems()/orders()/sellerOrders()/payments()/products()/notifications()
- Product += SoftDeletes, preparing_time (cast int), stockMovements(), stockStatusLabel()
- Category += products()

Enums: OrderStatus (pending/paid/confirmed/preparing/ready/completed/cancelled, label, labelColor, vendorCanCancel), PaymentStatus (pending/paid/failed), StockMovementType (in/out/adjust), NotificationType (order_confirmed/order_started/order_ready/order_completed/order_cancelled, label), UserRole += values()

Known framework bug found: this Laravel 13.17.x `decimal:N,N` model cast is broken on read (`HasAttributes::asDecimal` passes `'10,2'` string to `BigDecimal::toScale(int)`). Workaround: no decimal cast on Product; price stored in `decimal(10,2)` and formatted via `number_format((float) $price, 2, ',', '.')`.

## Fase 3 — Auth & Access + Student Dashboard + Cart & Checkout & Orders
- Routes: `mahasiswa/dashboard` (Livewire `pages::mahasiswa.dashboard`), `mahasiswa/cart`, `mahasiswa/checkout`, `mahasiswa/orders`, `mahasiswa/orders/{order}`
- Dashboards converted from static views to Volt pages; static `dashboards/{mahasiswa,vendor,admin}.blade.php` deleted:
  - `pages::mahasiswa.dashboard`: real stats (active/completed orders, cart items), recent orders with queue number + estimate + status, notifications section (bell list + `wire:poll` + mark read), catalog/cart/orders quick links
  - `pages::vendor.dashboard`: real stats (products, out of stock, incoming/processing/ready, sales today, total sales), incoming orders list with Confirm/Start/Processing/Ready/Complete/Cancel buttons + estimate, product summary, stock-adjust form + last stock movements
  - `pages::admin.dashboard`: real stats (mahasiswa/vendor counts, orders, total sales), user management (create mahasiswa, toggle status), category management, sales-by-product, sales-by-day, status distribution
- Pages are single-root Livewire pages (no `x-layouts::app` — Livewire 4 debug root detection in tests requires exactly one body child)
- Bugs found & fixed:
  - Livewire 4 "MultipleRootElements" — `x-layouts::app` layouts have multiple body children
  - Livewire 4 stores action ValidationExceptions into the component error bag (keyed by validator field, e.g. `name`, not property `formName`)
  - Gate: `CategoryPolicy` missing (class-string args trigger policy lookup for the arg class)
  - Actions authorize the explicit `$user` param → switched to `AuthorizesRequests::authorizeForUser($user, ...)`
  - `UpdateQuantityAction`: `wasChanged()` false after `save()` — capture stock delta before save
  - `CreateOrderAction`: `CartAccessGuard` returns null → `abort(422)` when cart missing (previously ModelNotFoundException)
  - `PayOrderAction`: forgot to set `orders.payment_id`
  - Volt views: only public props are view variables; use public `Collection $notifications` + `refreshNotifications()` + `wire:poll`
  - `User::status` — DB default `'active'` not reflected on freshly created model instances; `isActive()` = `status !== 'disabled'`
  - `EnsureUserHasRole` now also blocks inactive accounts (403)
  - Icon names: `trash-2`→`trash` (Flux), `inbox-tray`→`inbox` (Flux), `Product::stock_movements()`→`stockMovements()`
  - Admin page: `Illuminate\Support\Facades\Str` doesn't exist → `Illuminate\Support\Str`; email lowercased before unique validation
  - Admin `createUser`: unique email check must compare lowercased values (SQLite BINARY collation)

## Fase 4 — Vendor Product CRUD (vendor products)
- `pages::vendor.products` (`resources/views/pages/vendor/⚡products.blade.php`): product table (name/category/price/stock+status/preparing time/actions) + create/edit Flux modals + stock-adjust-free CRUD + image upload (public disk) + inline category creation
- `app/Actions/Products/`: CreateProductAction, UpdateProductAction (records stock delta as StockMovement), DeleteProductAction (soft), CreateCategoryAction, UpdateCategoryAction, DeleteCategoryAction (422 if products exist)
- `app/Policies/ProductPolicy` += createCategory/updateCategory/deleteCategory (Vendor or Admin)
- `Product::validationRules()` — authoritative backend validation; ownership checks (vendor_id === user.id)
- Tests: `tests/Feature/VendorProductsTest.php` (14)

## Fase 5 — Queue numbers + estimates (livewire flow)
- `CreateOrderAction`: per-seller orders (group cart items by `product.vendor_id`), stock re-check inside transaction with `Product::lockForUpdate()` (no overselling), `OrderItem.price` = product price snapshot, unique `(seller_id, queue_number)` with retry loop, rate limit 10/10min, empty cart → 422
- `Order::totalAmount()` (sum of snapshots), `estimateTotalMinutes()`, `sellerOrdersAhead()`, `estimateReadyAt()` (own + queued-ahead pending/confirmed orders), `queue_number` format `A001, A002, ...`
- Notifications created by Confirm/Start/Ready/Complete/Cancel actions (student notified: order_confirmed/order_started/order_ready/order_completed/order_cancelled)
- Tests: `tests/Feature/OrderFlowTest.php` (10, incl. full E2E flow + queue sequence + double-pay/checkout + overselling + cancel-restores-stock + estimates + dashboard notification)

## Fase 6 — Cart actions
- `AddToCartAction` (additive — existing + new, merge via unique `(cart_id, product_id)`), `UpdateQuantityAction` (exact quantity, bounded by stock), `RemoveItemAction`, `CartAccessGuard`
- Tests: `tests/Feature/CartActionsTest.php` (6: per-user cart, merge, out-of-stock, quantity update, remove, cart page)

## Fase 7 — Security
- `EnsureUserHasRole` += inactive account block
- Tests: `tests/Feature/SecurityTest.php` (11: cross-role 403, disabled accounts, cross-seller cancel, price snapshot immutability, admin user management, duplicate email)

## Fase 11 — Penyempurnaan UI/UX & seluruh fitur (2026-11-21)
- Navigasi role-aware menggantikan sidebar starter-kit: mahasiswa (9 menu), vendor (11 menu), admin (9 menu); semua route nyata, tidak ada link palsu
- 17 halaman Volt baru: mahasiswa (kategori, notifikasi), vendor (tambah produk, stok, pesanan masuk, antrean, siap diambil, riwayat penjualan, laporan, profil kantin), admin (pengguna, penjual, kantin, produk, kategori, transaksi, laporan)
- Desain sistem: token brand/saffron, animasi (fade-up, pop, shimmer, float), utility `kk-*`, komponen `x-ui.*`, skeleton/empty state, toast, micro-interaction, `prefers-reduced-motion`
- Sidebar + topbar shell baru dengan active indicator, badge keranjang/notifikasi Livewire, dropdown & mobile toggle; auth split-layout modern
- Produk: `cost_price`, `min_stock`, `status` ditambahkan; upload gambar divalidasi (JPG/JPEG/PNG/WEBP ≤2 MB) via `UploadProductImageAction`, preview/replace/delete, `storage_url()` helper diperbaiki (sebelumnya undefined)
- Stok: `AdjustStockAction` memakai transaksi + `lockForUpdate`, alasan wajib, amount bukan nol, stok tidak negatif, actor (`user_id`) tercatat di `stock_movements`
- Dashboard vendor/admin: statistik aktual + grafik CSS 7/14 hari, tabel produk & pesanan terbaru
- Checkout diberi label jelas sebagai pembayaran simulasi (manual), bukan gateway
- `php artisan storage:link` dijalankan; fallback image `public/images/product-placeholder.svg`

### Bug yang ditemukan & diperbaiki
- `storage_url()` dipanggil 4 view tetapi tidak pernah didefinisikan → helper baru di `app/helpers.php` (autoload files)
- Duplikat migrasi cost_price/min_stock/user_id → migrasi status dibuat idempoten dengan `Schema::hasColumn()` guard
- `max(1, ...[])` pada laporan vendor → TypeError saat collection kosong; diganti `max(1, (int) collect(...)->max() ?? 0)`
- `UploadProductImageAction::storeAs()` dapat mengembalikan `false` → ditangani dengan exception
- Foto lama tidak dihapus saat diganti → `DeleteProductImageAction` dengan guard pemakaian

## Current status (saved 2026-11-21)
- `php artisan test`: **137/137 passed**, 365 assertions (93 baseline + 44 baru)
- `vendor/bin/pint`: passed; `vendor/bin/pint --test`: passed (`pint --parallel` gagal di sandbox Windows: `proc_open(): Access is denied`)
- `vendor/bin/phpstan analyse --memory-limit=1G`: 0 error
- `npm run build`: success (`public/build/manifest.json` + assets)
- Detail lengkap: `IMPLEMENTATION_REPORT.md`

## How to continue
- Re-run: `php artisan test`, `vendor/bin/pint --test`, `vendor/bin/phpstan analyse --memory-limit=1G`, `npm run build`
- E2E checklist (student): register → login → kategori → katalog → add to cart → qty ± → checkout → nomor antrean → bayar (simulasi) → status; vendor: dashboard → tambah produk + upload → stok ± → konfirmasi → mulai → siap → selesai; admin: users → products → transaksi → laporan
- Known limitations: pembayaran masih simulasi manual; laporan belum ada export CSV/PDF; notifikasi hanya untuk status pesanan
