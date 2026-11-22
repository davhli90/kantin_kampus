@php
    $title = 'Pesan Makanan Kantin Kampus Tanpa Antre';

    $features = [
        [
            'icon' => 'device-phone-mobile',
            'title' => 'Pesan dari mana saja',
            'description' => 'Buka katalog kantin dari ponsel, pilih menu favorit, dan checkout tanpa perlu datang lebih dulu.',
        ],
        [
            'icon' => 'clock',
            'title' => 'Bebas antre panjang',
            'description' => 'Pesanan diproses sesuai waktu yang kamu pilih. Datang saat makanan sudah siap diambil.',
        ],
        [
            'icon' => 'bell-alert',
            'title' => 'Status pesanan real-time',
            'description' => 'Pantau progres dari dikonfirmasi, disiapkan, sampai siap diambil langsung dari satu halaman.',
        ],
        [
            'icon' => 'credit-card',
            'title' => 'Pembayaran tercatat',
            'description' => 'Riwayat transaksi tersimpan rapi, sehingga kamu mudah mengecek kembali setiap pesanan.',
        ],
        [
            'icon' => 'building-storefront',
            'title' => 'Banyak tenant, satu aplikasi',
            'description' => 'Jelajahi seluruh kantin kampus tanpa berpindah aplikasi atau membuat akun berulang.',
        ],
        [
            'icon' => 'chart-bar',
            'title' => 'Dashboard untuk vendor',
            'description' => 'Vendor dapat mengelola menu, memantau pesanan masuk, dan melihat ringkasan penjualan.',
        ],
    ];

    $steps = [
        [
            'icon' => 'user-plus',
            'title' => 'Buat akun mahasiswa',
            'description' => 'Daftar gratis dengan email kampus, lalu masuk ke dashboard mahasiswa.',
        ],
        [
            'icon' => 'shopping-bag',
            'title' => 'Pilih menu dan checkout',
            'description' => 'Tambahkan makanan atau minuman dari tenant favoritmu ke keranjang dan konfirmasi pesanan.',
        ],
        [
            'icon' => 'check-badge',
            'title' => 'Ambil saat pesanan siap',
            'description' => 'Kamu akan melihat status pesanan berubah. Datang ke kantin dan ambil tanpa menunggu lama.',
        ],
    ];

    $menus = [
        [
            'emoji' => '🍜',
            'name' => 'Mie Ayam Bakso',
            'tenant' => 'Kantin Pusat',
            'price' => 'Rp 12.000',
            'tag' => 'Favorit',
            'tone' => 'from-amber-100 to-orange-50 dark:from-amber-400/15 dark:to-orange-400/5',
        ],
        [
            'emoji' => '🍗',
            'name' => 'Nasi Ayam Geprek',
            'tenant' => 'Kantin Teknik',
            'price' => 'Rp 15.000',
            'tag' => 'Pedas',
            'tone' => 'from-rose-100 to-amber-50 dark:from-rose-400/15 dark:to-amber-400/5',
        ],
        [
            'emoji' => '🧋',
            'name' => 'Es Teh Jumbo',
            'tenant' => 'Kedai Segar',
            'price' => 'Rp 5.000',
            'tag' => 'Segar',
            'tone' => 'from-emerald-100 to-teal-50 dark:from-emerald-400/15 dark:to-teal-400/5',
        ],
        [
            'emoji' => '🍌',
            'name' => 'Pisang Goreng Keju',
            'tenant' => 'Snack Corner',
            'price' => 'Rp 8.000',
            'tag' => 'Camilan',
            'tone' => 'from-yellow-100 to-lime-50 dark:from-yellow-400/15 dark:to-lime-400/5',
        ],
    ];

    $faqs = [
        [
            'question' => 'Apakah KantinKampus gratis untuk mahasiswa?',
            'answer' => 'Ya. Pendaftaran akun mahasiswa gratis dan bisa dilakukan dengan email kampus. Kamu hanya membayar makanan atau minuman yang dipesan.',
        ],
        [
            'question' => 'Bagaimana cara memesan makanan?',
            'answer' => 'Masuk ke akun mahasiswa, buka katalog kantin, pilih menu, lalu checkout. Setelah pesanan dikonfirmasi vendor, kamu bisa memantau statusnya sampai siap diambil.',
        ],
        [
            'question' => 'Apakah semua fitur sudah tersedia?',
            'answer' => 'KantinKampus dikembangkan secara bertahap. Pendaftaran akun dan dashboard tiap peran sudah aktif, sementara katalog, keranjang, dan pembayaran sedang disiapkan.',
        ],
        [
            'question' => 'Bagaimana cara mendaftarkan kantin saya?',
            'answer' => 'Akun vendor dibuat oleh admin kampus agar setiap tenant terverifikasi. Hubungi pengelola kantin kampus untuk mendapatkan akses dashboard vendor.',
        ],
    ];
@endphp

<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        @include('partials.head')
    </head>
    <body class="min-h-screen bg-cream-50 text-emerald-950 antialiased dark:bg-emerald-950 dark:text-emerald-50">
        <a href="#konten" class="sr-only rounded-full bg-emerald-600 px-4 py-2 text-sm font-semibold text-white focus:not-sr-only focus:absolute focus:left-4 focus:top-4 focus:z-[60]">
            Lewati ke konten
        </a>

        <header class="sticky top-0 z-50 border-b border-emerald-950/5 bg-cream-50/85 backdrop-blur-xl dark:border-white/10 dark:bg-emerald-950/85">
            <div class="mx-auto flex h-16 max-w-7xl items-center justify-between gap-4 px-4 sm:px-6 lg:px-8">
                <a href="{{ route('home') }}" class="rounded-xl focus-visible:outline-2 focus-visible:outline-offset-4 focus-visible:outline-emerald-600" aria-label="KantinKampus — beranda">
                    <x-landing.logo />
                </a>

                <nav class="hidden items-center gap-8 text-sm font-medium text-emerald-950/70 md:flex dark:text-emerald-100/70" aria-label="Navigasi utama">
                    <a href="#fitur" class="transition hover:text-emerald-700 dark:hover:text-emerald-300">Fitur</a>
                    <a href="#cara-kerja" class="transition hover:text-emerald-700 dark:hover:text-emerald-300">Cara kerja</a>
                    <a href="#menu" class="transition hover:text-emerald-700 dark:hover:text-emerald-300">Menu</a>
                    <a href="#vendor" class="transition hover:text-emerald-700 dark:hover:text-emerald-300">Untuk vendor</a>
                    <a href="#faq" class="transition hover:text-emerald-700 dark:hover:text-emerald-300">FAQ</a>
                </nav>

                <div class="flex items-center gap-2 sm:gap-3">
                    @auth
                        <x-landing.button :href="route('dashboard')" size="sm">
                            Dashboard
                            <flux:icon name="arrow-right" class="size-4" />
                        </x-landing.button>
                    @else
                        <a href="{{ route('login') }}" class="hidden text-sm font-semibold text-emerald-950/70 transition hover:text-emerald-700 sm:inline-flex dark:text-emerald-100/70 dark:hover:text-emerald-300">
                            Masuk
                        </a>
                        <x-landing.button :href="route('register')" size="sm">
                            Daftar gratis
                        </x-landing.button>
                    @endauth

                    <details class="relative md:hidden">
                        <summary class="flex size-10 cursor-pointer list-none items-center justify-center rounded-full border border-emerald-950/10 bg-white/70 text-emerald-950 transition hover:bg-white [&::-webkit-details-marker]:hidden dark:border-white/15 dark:bg-white/5 dark:text-emerald-50 dark:hover:bg-white/10" aria-label="Buka menu navigasi">
                            <flux:icon name="bars-3" class="size-5" />
                        </summary>

                        <div class="absolute end-0 z-50 mt-2 w-56 rounded-2xl border border-emerald-950/10 bg-white p-2 shadow-xl shadow-emerald-950/10 dark:border-white/10 dark:bg-emerald-900">
                            <nav class="flex flex-col text-sm font-medium" aria-label="Navigasi seluler">
                                <a href="#fitur" class="rounded-xl px-3 py-2.5 transition hover:bg-emerald-50 dark:hover:bg-white/10">Fitur</a>
                                <a href="#cara-kerja" class="rounded-xl px-3 py-2.5 transition hover:bg-emerald-50 dark:hover:bg-white/10">Cara kerja</a>
                                <a href="#menu" class="rounded-xl px-3 py-2.5 transition hover:bg-emerald-50 dark:hover:bg-white/10">Menu</a>
                                <a href="#vendor" class="rounded-xl px-3 py-2.5 transition hover:bg-emerald-50 dark:hover:bg-white/10">Untuk vendor</a>
                                <a href="#faq" class="rounded-xl px-3 py-2.5 transition hover:bg-emerald-50 dark:hover:bg-white/10">FAQ</a>

                                @guest
                                    <a href="{{ route('login') }}" class="mt-1 rounded-xl border-t border-emerald-950/10 px-3 py-2.5 transition hover:bg-emerald-50 dark:border-white/10 dark:hover:bg-white/10">Masuk</a>
                                @endguest
                            </nav>
                        </div>
                    </details>
                </div>
            </div>
        </header>

        <main id="konten">
            <!-- Hero -->
            <section class="relative overflow-hidden">
                <div class="pointer-events-none absolute -left-32 -top-32 size-96 rounded-full bg-emerald-200/50 blur-3xl dark:bg-emerald-500/10"></div>
                <div class="pointer-events-none absolute -right-24 top-40 size-80 rounded-full bg-teal-200/40 blur-3xl dark:bg-teal-500/10"></div>

                <div class="relative mx-auto grid max-w-7xl items-center gap-16 px-4 pb-20 pt-14 sm:px-6 lg:grid-cols-[1.05fr_0.95fr] lg:gap-12 lg:px-8 lg:pb-28 lg:pt-24">
                    <div class="max-w-xl">
                        <span class="inline-flex items-center gap-2 rounded-full border border-emerald-600/20 bg-white/70 px-3 py-1.5 text-xs font-semibold text-emerald-800 shadow-sm shadow-emerald-950/5 dark:border-emerald-400/20 dark:bg-emerald-400/10 dark:text-emerald-200">
                            <span class="flex size-2 rounded-full bg-emerald-500"></span>
                            Kantin kampus dalam satu aplikasi
                        </span>

                        <h1 class="mt-6 text-4xl font-semibold leading-[1.05] tracking-tight text-balance text-emerald-950 sm:text-5xl lg:text-6xl dark:text-white">
                            Pesan makanan kantin kampus <span class="text-emerald-600 dark:text-emerald-400">tanpa antre</span>.
                        </h1>

                        <p class="mt-6 max-w-lg text-lg leading-relaxed text-emerald-950/70 dark:text-emerald-100/70">
                            Temukan menu dari seluruh tenant kantin, pesan dari ponsel, dan ambil saat pesanan siap. Praktis untuk mahasiswa, menguntungkan untuk vendor.
                        </p>

                        <div class="mt-8 flex flex-col gap-3 sm:flex-row">
                            @auth
                                <x-landing.button :href="route('dashboard')" size="lg">
                                    Buka dashboard
                                    <flux:icon name="arrow-right" class="size-4" />
                                </x-landing.button>
                            @else
                                <x-landing.button :href="route('register')" size="lg">
                                    Daftar sebagai mahasiswa
                                    <flux:icon name="arrow-right" class="size-4" />
                                </x-landing.button>
                            @endauth

                            <x-landing.button href="#cara-kerja" variant="secondary" size="lg">
                                Lihat cara kerja
                            </x-landing.button>
                        </div>

                        <dl class="mt-12 grid max-w-lg grid-cols-2 gap-x-6 gap-y-6 border-t border-emerald-950/10 pt-8 sm:grid-cols-4 dark:border-white/10">
                            @foreach ([
                                ['3', 'Peran terhubung'],
                                ['1', 'Akun untuk semua'],
                                ['Real-time', 'Status pesanan'],
                                ['0', 'Antre saat ambil'],
                            ] as [$value, $label])
                                <div class="flex flex-col-reverse gap-1">
                                    <dt class="text-xs text-emerald-950/65 dark:text-emerald-100/65">{{ $label }}</dt>
                                    <dd class="text-xl font-semibold tracking-tight text-emerald-950 dark:text-white">{{ $value }}</dd>
                                </div>
                            @endforeach
                        </dl>
                    </div>

                    <!-- App preview -->
                    <div class="relative mx-auto w-full max-w-sm">
                        <div class="absolute -inset-6 -z-10 rounded-[3rem] bg-linear-to-br from-emerald-200/70 via-transparent to-teal-200/50 blur-2xl dark:from-emerald-500/20 dark:to-teal-500/10"></div>

                        <div class="relative rounded-[2.5rem] border border-emerald-950/10 bg-white p-2.5 shadow-2xl shadow-emerald-950/10 dark:border-white/10 dark:bg-emerald-900/70">
                            <div class="overflow-hidden rounded-[2rem] bg-cream-50 dark:bg-emerald-950">
                                <div class="bg-emerald-600 px-5 pb-10 pt-5 text-white dark:bg-emerald-700">
                                    <div class="flex items-center justify-between gap-4">
                                        <div class="flex items-center gap-2.5">
                                            <span class="flex size-9 items-center justify-center rounded-full bg-white/15 text-sm font-semibold">R</span>
                                            <div>
                                                <p class="text-[11px] text-emerald-100/80">Kantin Pusat</p>
                                                <p class="text-sm font-semibold">Halo, Rani</p>
                                            </div>
                                        </div>
                                        <span class="flex size-9 items-center justify-center rounded-full bg-white/15">
                                            <flux:icon name="bell-alert" class="size-4" />
                                        </span>
                                    </div>
                                </div>

                                <div class="-mt-6 space-y-3 px-4 pb-5">
                                    <div class="rounded-2xl border border-emerald-950/5 bg-white p-4 shadow-lg shadow-emerald-950/5 dark:border-white/10 dark:bg-emerald-900">
                                        <div class="flex items-start justify-between gap-3">
                                            <div>
                                                <p class="text-[10px] font-semibold uppercase tracking-wider text-emerald-600 dark:text-emerald-400">Pesanan #A-102</p>
                                                <p class="mt-1 text-sm font-semibold text-emerald-950 dark:text-white">Sedang disiapkan</p>
                                            </div>
                                            <span class="rounded-full bg-amber-100 px-2.5 py-1 text-[10px] font-semibold text-amber-800 dark:bg-amber-400/15 dark:text-amber-300">± 8 menit</span>
                                        </div>

                                        <div class="mt-4 flex items-center gap-1.5">
                                            <span class="h-1.5 flex-1 rounded-full bg-emerald-500"></span>
                                            <span class="h-1.5 flex-1 rounded-full bg-emerald-500"></span>
                                            <span class="h-1.5 flex-1 rounded-full bg-emerald-200 dark:bg-emerald-800"></span>
                                        </div>
                                        <div class="mt-2 flex justify-between text-[10px] font-medium text-emerald-950/50 dark:text-emerald-100/50">
                                            <span>Dikonfirmasi</span>
                                            <span>Disiapkan</span>
                                            <span>Siap</span>
                                        </div>
                                    </div>

                                    <div class="rounded-2xl border border-emerald-950/5 bg-white p-4 dark:border-white/10 dark:bg-emerald-900">
                                        <div class="flex items-center justify-between">
                                            <p class="text-xs font-semibold text-emerald-950 dark:text-white">Rincian pesanan</p>
                                            <p class="text-[10px] text-emerald-950/50 dark:text-emerald-100/50">2 item</p>
                                        </div>

                                        <div class="mt-3 space-y-2.5">
                                            @foreach ([
                                                ['emoji' => '🍜', 'name' => 'Mie Ayam Bakso', 'price' => 'Rp 12.000'],
                                                ['emoji' => '🍗', 'name' => 'Nasi Ayam Geprek', 'price' => 'Rp 15.000'],
                                            ] as $item)
                                                <div class="flex items-center gap-2.5">
                                                    <span class="flex size-8 shrink-0 items-center justify-center rounded-lg bg-cream-100 text-sm dark:bg-white/10" aria-hidden="true">{{ $item['emoji'] }}</span>
                                                    <span class="flex-1 text-xs font-medium text-emerald-950 dark:text-emerald-50">{{ $item['name'] }}</span>
                                                    <span class="text-xs font-semibold text-emerald-950/70 dark:text-emerald-100/70">{{ $item['price'] }}</span>
                                                </div>
                                            @endforeach
                                        </div>

                                        <div class="mt-4 flex items-center justify-between border-t border-dashed border-emerald-950/10 pt-3 dark:border-white/10">
                                            <span class="text-xs text-emerald-950/60 dark:text-emerald-100/60">Total</span>
                                            <span class="text-sm font-semibold text-emerald-950 dark:text-white">Rp 27.000</span>
                                        </div>
                                    </div>

                                    <div class="flex items-center gap-2 rounded-2xl bg-emerald-950 px-4 py-3 text-white dark:bg-emerald-500 dark:text-emerald-950">
                                        <flux:icon name="qr-code" class="size-4 shrink-0" />
                                        <span class="text-[11px] font-medium">Tunjukkan kode saat mengambil pesanan</span>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="absolute -left-4 -top-6 z-10 hidden items-center gap-2 rounded-2xl border border-emerald-950/5 bg-white px-3.5 py-2.5 shadow-xl shadow-emerald-950/10 motion-safe:animate-float sm:flex dark:border-white/10 dark:bg-emerald-900">
                            <span class="flex size-8 items-center justify-center rounded-full bg-emerald-100 text-emerald-700 dark:bg-emerald-400/15 dark:text-emerald-300">
                                <flux:icon name="check" class="size-4" />
                            </span>
                            <div>
                                <p class="text-[11px] font-semibold text-emerald-950 dark:text-white">Pesanan siap!</p>
                                <p class="text-[10px] text-emerald-950/50 dark:text-emerald-100/50">A-102 · Kantin Pusat</p>
                            </div>
                        </div>

                        <div class="absolute -bottom-6 -right-3 z-10 rounded-2xl border border-emerald-950/5 bg-white px-3.5 py-2.5 shadow-xl shadow-emerald-950/10 dark:border-white/10 dark:bg-emerald-900">
                            <p class="text-[10px] font-semibold uppercase tracking-wider text-emerald-600 dark:text-emerald-400">Pembayaran berhasil</p>
                            <p class="mt-1 text-sm font-semibold text-emerald-950 dark:text-white">QRIS · Rp 27.000</p>
                        </div>
                    </div>
                </div>
            </section>

            <!-- Capability strip -->
            <section class="border-y border-emerald-950/10 bg-white/60 dark:border-white/10 dark:bg-white/5">
                <div class="mx-auto grid max-w-7xl grid-cols-2 gap-8 px-4 py-10 sm:px-6 md:grid-cols-4 lg:px-8">
                    @foreach ([
                        ['icon' => 'user-group', 'title' => 'Mahasiswa', 'description' => 'Pesan lebih cepat'],
                        ['icon' => 'building-storefront', 'title' => 'Vendor', 'description' => 'Kelola pesanan'],
                        ['icon' => 'shield-check', 'title' => 'Admin kampus', 'description' => 'Awasi operasional'],
                        ['icon' => 'sparkles', 'title' => 'Satu platform', 'description' => 'Tanpa aplikasi tambahan'],
                    ] as $item)
                        <div class="flex items-start gap-3">
                            <span class="flex size-10 shrink-0 items-center justify-center rounded-xl bg-emerald-50 text-emerald-700 dark:bg-emerald-500/10 dark:text-emerald-300">
                                <flux:icon :name="$item['icon']" class="size-5" />
                            </span>
                            <div>
                                <p class="text-sm font-semibold text-emerald-950 dark:text-white">{{ $item['title'] }}</p>
                                <p class="mt-0.5 text-xs text-emerald-950/65 dark:text-emerald-100/65">{{ $item['description'] }}</p>
                            </div>
                        </div>
                    @endforeach
                </div>
            </section>

            <!-- Features -->
            <section id="fitur" class="scroll-mt-24">
                <div class="mx-auto max-w-7xl px-4 py-20 sm:px-6 lg:px-8 lg:py-28">
                    <div class="mx-auto max-w-2xl text-center">
                        <p class="text-xs font-semibold uppercase tracking-[0.2em] text-emerald-600 dark:text-emerald-400">Fitur</p>
                        <h2 class="mt-3 text-3xl font-semibold tracking-tight text-balance text-emerald-950 sm:text-4xl dark:text-white">
                            Semua kebutuhan kantin, dalam satu aplikasi.
                        </h2>
                        <p class="mt-4 text-base leading-relaxed text-emerald-950/70 dark:text-emerald-100/70">
                            Dirancang untuk mempercepat alur jual beli di kantin kampus, dari melihat menu sampai pesanan diterima.
                        </p>
                    </div>

                    <div class="mt-14 grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                        @foreach ($features as $feature)
                            <article class="group rounded-3xl border border-emerald-950/10 bg-white/70 p-6 shadow-sm shadow-emerald-950/5 transition duration-300 hover:-translate-y-1 hover:shadow-lg hover:shadow-emerald-950/10 dark:border-white/10 dark:bg-white/5">
                                <span class="flex size-11 items-center justify-center rounded-2xl bg-emerald-50 text-emerald-700 transition group-hover:bg-emerald-600 group-hover:text-white dark:bg-emerald-500/10 dark:text-emerald-300 dark:group-hover:bg-emerald-500 dark:group-hover:text-emerald-950">
                                    <flux:icon :name="$feature['icon']" class="size-5" />
                                </span>
                                <h3 class="mt-5 text-base font-semibold text-emerald-950 dark:text-white">{{ $feature['title'] }}</h3>
                                <p class="mt-2 text-sm leading-relaxed text-emerald-950/65 dark:text-emerald-100/65">{{ $feature['description'] }}</p>
                            </article>
                        @endforeach
                    </div>
                </div>
            </section>

            <!-- How it works -->
            <section id="cara-kerja" class="scroll-mt-24 border-y border-emerald-950/10 bg-white/60 dark:border-white/10 dark:bg-white/5">
                <div class="mx-auto max-w-7xl px-4 py-20 sm:px-6 lg:px-8 lg:py-28">
                    <div class="grid gap-12 lg:grid-cols-[0.9fr_1.1fr] lg:items-start">
                        <div class="max-w-lg">
                            <p class="text-xs font-semibold uppercase tracking-[0.2em] text-emerald-600 dark:text-emerald-400">Cara kerja</p>
                            <h2 class="mt-3 text-3xl font-semibold tracking-tight text-balance text-emerald-950 sm:text-4xl dark:text-white">
                                Dari pilih menu sampai siap diambil, hanya tiga langkah.
                            </h2>
                            <p class="mt-4 text-base leading-relaxed text-emerald-950/70 dark:text-emerald-100/70">
                                Tanpa perlu mengantre di depan tenant. Semua proses bisa kamu pantau dari ponsel.
                            </p>

                            <x-landing.button :href="route('register')" size="md" class="mt-8">
                                Mulai sekarang
                                <flux:icon name="arrow-right" class="size-4" />
                            </x-landing.button>
                        </div>

                        <ol class="space-y-3">
                            @foreach ($steps as $index => $step)
                                <li class="flex gap-4 rounded-3xl border border-emerald-950/10 bg-cream-50 p-5 dark:border-white/10 dark:bg-emerald-950">
                                    <span class="flex size-11 shrink-0 items-center justify-center rounded-2xl bg-emerald-600 text-white shadow-sm shadow-emerald-600/30 dark:bg-emerald-500 dark:text-emerald-950">
                                        <flux:icon :name="$step['icon']" class="size-5" />
                                    </span>
                                    <div class="pt-0.5">
                                        <p class="text-[11px] font-semibold uppercase tracking-wider text-emerald-600 dark:text-emerald-400">Langkah {{ $index + 1 }}</p>
                                        <h3 class="mt-1 text-base font-semibold text-emerald-950 dark:text-white">{{ $step['title'] }}</h3>
                                        <p class="mt-1.5 text-sm leading-relaxed text-emerald-950/65 dark:text-emerald-100/65">{{ $step['description'] }}</p>
                                    </div>
                                </li>
                            @endforeach
                        </ol>
                    </div>
                </div>
            </section>

            <!-- Menu preview -->
            <section id="menu" class="scroll-mt-24">
                <div class="mx-auto max-w-7xl px-4 py-20 sm:px-6 lg:px-8 lg:py-28">
                    <div class="flex flex-col gap-6 sm:flex-row sm:items-end sm:justify-between">
                        <div class="max-w-xl">
                            <p class="text-xs font-semibold uppercase tracking-[0.2em] text-emerald-600 dark:text-emerald-400">Pratinjau menu</p>
                            <h2 class="mt-3 text-3xl font-semibold tracking-tight text-balance text-emerald-950 sm:text-4xl dark:text-white">
                                Menu favorit yang sebentar lagi bisa kamu pesan.
                            </h2>
                        </div>
                        <p class="max-w-sm text-sm leading-relaxed text-emerald-950/65 dark:text-emerald-100/65">
                            Katalog lengkap dari setiap tenant akan hadir di dashboard mahasiswa. Berikut gambaran menunya.
                        </p>
                    </div>

                    <div class="mt-12 grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
                        @foreach ($menus as $menu)
                            <article class="group overflow-hidden rounded-3xl border border-emerald-950/10 bg-white/70 shadow-sm shadow-emerald-950/5 transition duration-300 hover:-translate-y-1 hover:shadow-lg hover:shadow-emerald-950/10 dark:border-white/10 dark:bg-white/5">
                                <div class="flex h-36 items-center justify-center bg-linear-to-br text-6xl {{ $menu['tone'] }}">
                                    <span class="transition duration-300 group-hover:scale-110" aria-hidden="true">{{ $menu['emoji'] }}</span>
                                </div>
                                <div class="p-5">
                                    <div class="flex items-center justify-between gap-3">
                                        <p class="text-xs font-medium text-emerald-700 dark:text-emerald-300">{{ $menu['tenant'] }}</p>
                                        <span class="rounded-full bg-emerald-50 px-2 py-0.5 text-[10px] font-semibold uppercase tracking-wide text-emerald-700 dark:bg-emerald-500/10 dark:text-emerald-300">{{ $menu['tag'] }}</span>
                                    </div>
                                    <h3 class="mt-2 text-base font-semibold text-emerald-950 dark:text-white">{{ $menu['name'] }}</h3>
                                    <div class="mt-4 flex items-center justify-between">
                                        <span class="text-sm font-semibold text-emerald-950 dark:text-white">{{ $menu['price'] }}</span>
                                        <span class="flex size-8 items-center justify-center rounded-full bg-emerald-600 text-white dark:bg-emerald-500 dark:text-emerald-950">
                                            <flux:icon name="plus" class="size-4" />
                                        </span>
                                    </div>
                                </div>
                            </article>
                        @endforeach
                    </div>
                </div>
            </section>

            <!-- Vendor CTA -->
            <section id="vendor" class="scroll-mt-24">
                <div class="mx-auto max-w-7xl px-4 pb-20 sm:px-6 lg:px-8 lg:pb-28">
                    <div class="relative overflow-hidden rounded-[2.5rem] bg-emerald-950 px-6 py-12 text-white sm:px-12 lg:px-16 lg:py-16">
                        <div class="pointer-events-none absolute -right-24 -top-24 size-72 rounded-full bg-emerald-400/20 blur-3xl"></div>
                        <div class="pointer-events-none absolute -bottom-32 left-1/4 size-64 rounded-full bg-teal-400/10 blur-3xl"></div>

                        <div class="relative grid gap-12 lg:grid-cols-[1.05fr_0.95fr] lg:items-center">
                            <div class="max-w-xl">
                                <span class="inline-flex items-center gap-2 rounded-full bg-white/10 px-3 py-1.5 text-xs font-semibold uppercase tracking-wider text-emerald-100">
                                    <flux:icon name="building-storefront" class="size-4" />
                                    Untuk vendor
                                </span>

                                <h2 class="mt-5 text-3xl font-semibold tracking-tight text-balance sm:text-4xl">
                                    Kelola kantinmu lebih rapi dan terukur.
                                </h2>
                                <p class="mt-4 text-base leading-relaxed text-emerald-100/70">
                                    Lihat pesanan masuk, atur ketersediaan menu, dan pantau ringkasan penjualan dari satu dashboard yang ringkas.
                                </p>

                                <ul class="mt-7 space-y-3">
                                    @foreach ([
                                        'Pesanan masuk terlihat langsung',
                                        'Kelola menu dan stok tenant',
                                        'Ringkasan penjualan harian',
                                    ] as $benefit)
                                        <li class="flex items-center gap-3 text-sm text-emerald-50/90">
                                            <span class="flex size-6 shrink-0 items-center justify-center rounded-full bg-emerald-400/20 text-emerald-300">
                                                <flux:icon name="check" class="size-3.5" />
                                            </span>
                                            {{ $benefit }}
                                        </li>
                                    @endforeach
                                </ul>

                                <div class="mt-8 flex flex-col gap-3 sm:flex-row sm:items-center">
                                    <x-landing.button :href="route('login')" variant="white" size="md">
                                        Masuk sebagai vendor
                                        <flux:icon name="arrow-right" class="size-4" />
                                    </x-landing.button>
                                    <p class="text-xs text-emerald-100/60">Akun vendor dikelola oleh admin kampus.</p>
                                </div>
                            </div>

                            <div class="rounded-3xl border border-white/10 bg-white/5 p-5 backdrop-blur-sm">
                                <div class="flex items-center justify-between gap-3">
                                    <p class="text-sm font-semibold">Pesanan masuk</p>
                                    <span class="rounded-full bg-emerald-400/20 px-2.5 py-1 text-[11px] font-semibold text-emerald-200">3 baru</span>
                                </div>

                                <div class="mt-4 space-y-2.5">
                                    @foreach ([
                                        ['code' => '#A-102', 'name' => 'Nasi Ayam Geprek', 'meta' => '2 item · Rp 27.000', 'status' => 'Disiapkan'],
                                        ['code' => '#A-101', 'name' => 'Mie Ayam Bakso', 'meta' => '1 item · Rp 12.000', 'status' => 'Siap'],
                                        ['code' => '#A-100', 'name' => 'Es Teh Jumbo', 'meta' => '3 item · Rp 15.000', 'status' => 'Selesai'],
                                    ] as $order)
                                        <div class="flex items-center justify-between gap-3 rounded-2xl bg-white/5 px-4 py-3">
                                            <div class="min-w-0">
                                                <p class="text-[10px] font-semibold uppercase tracking-wider text-emerald-300">{{ $order['code'] }}</p>
                                                <p class="truncate text-sm font-medium text-white">{{ $order['name'] }}</p>
                                                <p class="text-[11px] text-emerald-100/50">{{ $order['meta'] }}</p>
                                            </div>
                                            <span class="shrink-0 rounded-full bg-emerald-400/15 px-2.5 py-1 text-[10px] font-semibold text-emerald-200">{{ $order['status'] }}</span>
                                        </div>
                                    @endforeach
                                </div>

                                <div class="mt-4 grid grid-cols-2 gap-3">
                                    <div class="rounded-2xl bg-emerald-400/10 p-4">
                                        <p class="text-[10px] font-medium uppercase tracking-wider text-emerald-200/70">Hari ini</p>
                                        <p class="mt-1 text-base font-semibold sm:text-lg">Rp 640.000</p>
                                    </div>
                                    <div class="rounded-2xl bg-emerald-400/10 p-4">
                                        <p class="text-[10px] font-medium uppercase tracking-wider text-emerald-200/70">Pesanan selesai</p>
                                        <p class="mt-1 text-base font-semibold sm:text-lg">48</p>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </section>

            <!-- FAQ -->
            <section id="faq" class="scroll-mt-24 border-t border-emerald-950/10 dark:border-white/10">
                <div class="mx-auto max-w-3xl px-4 py-20 sm:px-6 lg:px-8 lg:py-28">
                    <div class="text-center">
                        <p class="text-xs font-semibold uppercase tracking-[0.2em] text-emerald-600 dark:text-emerald-400">FAQ</p>
                        <h2 class="mt-3 text-3xl font-semibold tracking-tight text-balance text-emerald-950 sm:text-4xl dark:text-white">
                            Pertanyaan yang sering ditanyakan.
                        </h2>
                    </div>

                    <div class="mt-10 divide-y divide-emerald-950/10 overflow-hidden rounded-3xl border border-emerald-950/10 bg-white/70 dark:divide-white/10 dark:border-white/10 dark:bg-white/5">
                        @foreach ($faqs as $faq)
                            <details class="group p-6" @if ($loop->first) open @endif>
                                <summary class="flex cursor-pointer list-none items-center justify-between gap-4 text-left text-sm font-semibold text-emerald-950 [&::-webkit-details-marker]:hidden dark:text-white">
                                    {{ $faq['question'] }}
                                    <span class="flex size-7 shrink-0 items-center justify-center rounded-full bg-emerald-50 text-emerald-700 transition group-open:rotate-45 dark:bg-emerald-500/10 dark:text-emerald-300">
                                        <flux:icon name="plus" class="size-4" />
                                    </span>
                                </summary>
                                <p class="mt-3 max-w-2xl text-sm leading-relaxed text-emerald-950/65 dark:text-emerald-100/65">
                                    {{ $faq['answer'] }}
                                </p>
                            </details>
                        @endforeach
                    </div>
                </div>
            </section>

            <!-- Final CTA -->
            <section class="mx-auto max-w-7xl px-4 pb-20 sm:px-6 lg:px-8 lg:pb-28">
                <div class="relative overflow-hidden rounded-[2.5rem] bg-emerald-600 px-6 py-14 text-center text-white sm:px-12 lg:py-20">
                    <div class="pointer-events-none absolute -left-16 -top-16 size-56 rounded-full bg-white/10 blur-2xl"></div>
                    <div class="pointer-events-none absolute -bottom-20 -right-10 size-64 rounded-full bg-emerald-300/20 blur-3xl"></div>

                    <div class="relative mx-auto max-w-2xl">
                        <h2 class="text-3xl font-semibold tracking-tight text-balance sm:text-4xl">
                            Siap pesan tanpa antre?
                        </h2>
                        <p class="mt-4 text-base leading-relaxed text-emerald-50/85">
                            Buat akun mahasiswa sekarang. Gratis, cepat, dan bisa langsung dipakai saat katalog kantin dibuka.
                        </p>

                        <div class="mt-8 flex flex-col justify-center gap-3 sm:flex-row">
                            @auth
                                <x-landing.button :href="route('dashboard')" variant="white" size="lg">
                                    Buka dashboard
                                    <flux:icon name="arrow-right" class="size-4" />
                                </x-landing.button>
                            @else
                                <x-landing.button :href="route('register')" variant="white" size="lg">
                                    Daftar gratis
                                    <flux:icon name="arrow-right" class="size-4" />
                                </x-landing.button>
                                <x-landing.button :href="route('login')" variant="ghost" size="lg" class="text-white hover:bg-white/10">
                                    Sudah punya akun
                                </x-landing.button>
                            @endauth
                        </div>
                    </div>
                </div>
            </section>
        </main>

        <footer class="border-t border-emerald-950/10 bg-cream-100/70 dark:border-white/10 dark:bg-emerald-950">
            <div class="mx-auto grid max-w-7xl gap-10 px-4 py-12 sm:px-6 md:grid-cols-[1.6fr_1fr_1fr] lg:px-8">
                <div class="max-w-sm">
                    <x-landing.logo />
                    <p class="mt-4 text-sm leading-relaxed text-emerald-950/65 dark:text-emerald-100/65">
                        Platform kantin kampus yang menghubungkan mahasiswa, vendor, dan pengelola dalam satu alur pemesanan yang sederhana.
                    </p>
                </div>

                <div>
                    <p class="text-xs font-semibold uppercase tracking-wider text-emerald-950/60 dark:text-emerald-100/60">Produk</p>
                    <ul class="mt-4 space-y-2.5 text-sm text-emerald-950/70 dark:text-emerald-100/70">
                        <li><a href="#fitur" class="transition hover:text-emerald-700 dark:hover:text-emerald-300">Fitur</a></li>
                        <li><a href="#cara-kerja" class="transition hover:text-emerald-700 dark:hover:text-emerald-300">Cara kerja</a></li>
                        <li><a href="#menu" class="transition hover:text-emerald-700 dark:hover:text-emerald-300">Pratinjau menu</a></li>
                        <li><a href="#vendor" class="transition hover:text-emerald-700 dark:hover:text-emerald-300">Untuk vendor</a></li>
                    </ul>
                </div>

                <div>
                    <p class="text-xs font-semibold uppercase tracking-wider text-emerald-950/60 dark:text-emerald-100/60">Akun</p>
                    <ul class="mt-4 space-y-2.5 text-sm text-emerald-950/70 dark:text-emerald-100/70">
                        @auth
                            <li><a href="{{ route('dashboard') }}" class="transition hover:text-emerald-700 dark:hover:text-emerald-300">Dashboard</a></li>
                        @else
                            <li><a href="{{ route('login') }}" class="transition hover:text-emerald-700 dark:hover:text-emerald-300">Masuk</a></li>
                            <li><a href="{{ route('register') }}" class="transition hover:text-emerald-700 dark:hover:text-emerald-300">Daftar mahasiswa</a></li>
                        @endauth
                        <li><a href="#faq" class="transition hover:text-emerald-700 dark:hover:text-emerald-300">Bantuan</a></li>
                    </ul>
                </div>
            </div>

            <div class="border-t border-emerald-950/10 dark:border-white/10">
                <div class="mx-auto flex max-w-7xl flex-col gap-2 px-4 py-6 text-xs text-emerald-950/60 sm:flex-row sm:items-center sm:justify-between sm:px-6 lg:px-8 dark:text-emerald-100/60">
                    <p>&copy; {{ now()->year }} KantinKampus. Dibuat untuk komunitas kampus.</p>
                    <p>Pesan lebih cepat, ambil lebih tenang.</p>
                </div>
            </div>
        </footer>

        @fluxScripts
    </body>
</html>
