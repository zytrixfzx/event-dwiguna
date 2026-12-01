@extends('layouts.public')

@section('title', $page['title'].' — SMK TI DWIGUNA')

@section('content')
    <section class="school-breadcrumb border-b border-sky-100">
        <div class="mx-auto max-w-[1240px] px-4 py-10 sm:px-6 sm:py-12">
            <h1 class="school-page-title text-3xl font-extrabold leading-tight text-[#252a30] sm:text-4xl lg:text-5xl">{{ $page['title'] }}</h1>
            <p class="mt-3 text-sm text-stone-600"><a href="{{ route('home') }}" class="hover:text-dwiguna-dark">Beranda</a><span class="mx-2 text-dwiguna">»</span>{{ $page['title'] }}</p>
        </div>
    </section>

    <div class="mx-auto grid max-w-[1240px] gap-10 px-4 py-10 sm:px-6 sm:py-14 lg:grid-cols-[minmax(0,1fr)_280px] lg:gap-14">
        <article class="min-w-0">
            <p class="text-xs font-bold uppercase tracking-[0.18em] text-dwiguna-dark">{{ $page['eyebrow'] }}</p>
            <p class="mt-4 max-w-3xl text-[16px] leading-8 text-stone-600">{{ $page['intro'] }}</p>

            @switch($page['type'])
                @case('profile')
                    <div class="mt-8 grid gap-8 md:grid-cols-[.8fr_1.2fr] md:items-start">
                        <img src="{{ asset('images/school/'.$page['image']) }}" alt="Dokumentasi SMK TI Dwiguna" class="max-h-[440px] w-full bg-sky-50 object-contain">
                        <div class="space-y-5 text-[15px] leading-8 text-stone-600">
                            <p>SMK TI Dwiguna merupakan lembaga pendidikan swasta di bawah naungan Yayasan Perguruan Sukses Bersama yang dipimpin oleh Dr. Nurdin Budiyanto, M.Pd.</p>
                            <p>Kepala sekolah saat ini adalah Maman Fernandy, S.Kom, M.Pd. Sejak didirikan, SMK TI Dwiguna telah meluluskan lebih dari 5.500 lulusan.</p>
                            <p>Sebagai lembaga pendidikan vokasi tingkat menengah, sekolah memiliki empat kompetensi keahlian yang telah mendapatkan izin dari Dinas Pendidikan Provinsi Jawa Barat. Kurikulum yang digunakan adalah Kurikulum Merdeka.</p>
                            <a href="{{ route('school.pages.show', ['page' => 'sambutan-kepala-sekolah']) }}" class="inline-flex border-b border-dwiguna pb-1 text-sm font-semibold text-dwiguna-dark">Sambutan Kepala Sekolah</a>
                        </div>
                    </div>
                    <div class="mt-10 grid gap-4 border-y border-stone-200 py-6 sm:grid-cols-2">
                        <a href="{{ route('school.pages.show', ['page' => 'sejarah-singkat']) }}" class="border-l-4 border-dwiguna pl-4"><span class="block text-xs font-semibold uppercase tracking-wide text-stone-400">Sejarah</span><span class="mt-1 block font-semibold">Berdiri sejak 2005</span></a>
                        <a href="{{ route('school.pages.show', ['page' => 'akreditasi']) }}" class="border-l-4 border-dwiguna pl-4"><span class="block text-xs font-semibold uppercase tracking-wide text-stone-400">Akreditasi</span><span class="mt-1 block font-semibold">Terakreditasi A</span></a>
                    </div>
                    @break

                @case('history')
                    <div class="mt-8 space-y-0 border-y border-stone-200">
                        @foreach ([
                            ['year' => '2005', 'title' => 'Lahirnya SMK TI Dwiguna', 'text' => 'SMK Dwiguna didirikan melalui kesepakatan Kepala Sekolah Dr. Nurdin Budiyanto, M.Pd. dan Ketua Yayasan Islam Al-Ikhlas HM. Suffie Siddiq, MM. Pada awal berdiri, sekolah membuka program Rekayasa Perangkat Lunak (RPL) dan Teknik Mekanik Otomotif (TMO).'],
                            ['year' => '2007', 'title' => 'Menuju Keunggulan', 'text' => 'Sekolah melakukan studi banding ke beberapa SMK di bidang Teknologi Industri, menyelenggarakan sidang PKI pertama, dan memperoleh kelulusan 100% untuk angkatan pertama.'],
                            ['year' => '2008', 'title' => 'Tahun Prestasi', 'text' => 'SMK Dwiguna menyelenggarakan Ujian Nasional dan Uji Kompetensi Nasional untuk pertama kalinya. Akreditasi bernilai A diperoleh untuk jurusan RPL dan TMO.'],
                            ['year' => '2009', 'title' => 'Terus Berkembang', 'text' => 'Jurusan Administrasi Perkantoran (AP) dibuka untuk menjawab kebutuhan masyarakat.'],
                            ['year' => '2017–2019', 'title' => 'Pengembangan Kompetensi Otomotif', 'text' => 'Program TMO berkembang menjadi fokus kendaraan ringan. TKRO diluncurkan pada 2018, kemudian TBSM pada 2019. Sekolah juga membenahi sarana praktik dan bengkel.'],
                            ['year' => '2019–2024', 'title' => 'Melangkah Maju', 'text' => 'SMK Dwiguna berfokus memperkuat kerja sama industri, mengembangkan pembelajaran yang inovatif, meningkatkan kualitas GTK, dan membangun karakter siswa.'],
                        ] as $milestone)
                            <div class="grid gap-3 border-b border-stone-200 py-6 last:border-b-0 sm:grid-cols-[120px_1fr] sm:gap-7">
                                <span class="font-display text-2xl font-bold text-dwiguna-dark">{{ $milestone['year'] }}</span>
                                <div><h2 class="school-section-title text-xl font-bold text-charcoal">{{ $milestone['title'] }}</h2><p class="mt-2 text-[15px] leading-7 text-stone-600">{{ $milestone['text'] }}</p></div>
                            </div>
                        @endforeach
                    </div>
                    @break

                @case('vision')
                    <section class="mt-8 border-l-4 border-dwiguna bg-sky-50 px-6 py-7 sm:px-8">
                        <h2 class="school-section-title text-2xl font-bold text-charcoal">Visi</h2>
                        <p class="mt-3 text-lg leading-8 text-stone-700">“Simple dalam belajar, smart untuk prestasi, success untuk masa depan, teguh dalam imtaq, berbudi pekerti luhur dan berbudaya.”</p>
                    </section>
                    <section class="mt-9">
                        <h2 class="school-section-title text-2xl font-bold text-charcoal">Misi</h2>
                        <ol class="mt-4 space-y-3">
                            @foreach ([
                                'Menerapkan dan mengembangkan nilai-nilai budaya setempat dalam setiap aspek kehidupan warga sekolah.',
                                'Menciptakan lingkungan belajar yang kondusif.',
                                'Melakukan pengembangan kurikulum secara terus-menerus.',
                                'Menciptakan kompetensi pendidik dan tenaga kependidikan yang unggul dan profesional.',
                                'Menciptakan lingkungan sekolah yang bersih, sehat, asri dan nyaman dengan sistem manajemen lingkungan hijau.',
                                'Mewujudkan kreasi sebagai hasil inovasi pembelajaran.',
                                'Mewujudkan pelayanan konseling yang benar dan efektif.',
                                'Meningkatkan kualitas lulusan dalam bidang akademik maupun non-akademik dengan dilandasi iman dan taqwa.',
                            ] as $mission)
                                <li class="flex gap-3 border-b border-stone-100 py-3 text-[15px] leading-7 text-stone-600"><span class="font-bold text-dwiguna">{{ sprintf('%02d', $loop->iteration) }}</span><span>{{ $mission }}</span></li>
                            @endforeach
                        </ol>
                        <p class="mt-7 font-semibold text-charcoal">Moto: “Simple, Smart, Success dan Bertaqwa”</p>
                    </section>
                    @break

                @case('accreditation')
                    <div class="mt-8 max-w-3xl">
                        <div class="border-l-4 border-dwiguna bg-sky-50 p-6 sm:p-8">
                            <p class="text-sm font-semibold uppercase tracking-wide text-stone-500">SMK TI Dwiguna</p>
                            <p class="mt-2 text-3xl font-extrabold text-[#2366a8]">Terakreditasi A</p>
                        </div>
                        <a href="{{ asset('images/school/'.$page['image']) }}" target="_blank" rel="noopener noreferrer" class="mt-7 block overflow-hidden border border-stone-200 bg-white">
                            <img src="{{ asset('images/school/'.$page['image']) }}" alt="Sertifikat akreditasi SMKS Dwiguna" class="h-auto w-full object-contain">
                        </a>
                    </div>
                    @break

                @case('principal')
                    <div class="mt-8 grid gap-8 md:grid-cols-[280px_1fr] md:items-start">
                        <img src="{{ asset('images/school/'.$page['image']) }}" alt="Maman Fernandy, Kepala Sekolah SMK TI Dwiguna" class="mx-auto w-full max-w-[280px] object-contain">
                        <div class="border-l-4 border-dwiguna pl-6">
                            <p class="text-sm font-semibold uppercase tracking-wide text-dwiguna-dark">Kepala Sekolah</p>
                            <h2 class="school-section-title mt-2 text-2xl font-bold text-charcoal">{{ $page['intro'] }}</h2>
                            <div class="mt-5 space-y-4 text-[15px] leading-8 text-stone-600">
                                <p>Assalamu’alaikum Wr. Wb.</p>
                                <p>Dengan hadirnya website SMK TI Dwiguna Depok, kami berharap para pengunjung memperoleh informasi dan pengetahuan tentang sekolah. Website ini menjadi sarana untuk mempererat komunikasi dan membagikan perkembangan informasi sekolah.</p>
                                <p>Semoga website ini bermanfaat bagi kita semua. Kami akan terus berusaha memperbarui informasi sesuai perkembangan terkini dan menerima kritik serta saran yang membangun.</p>
                                <p>Wassalamu’alaikum Wr. Wb.</p>
                            </div>
                        </div>
                    </div>
                    @break

                @case('organization')
                    <div class="mt-8 border-y border-stone-200 py-7">
                        <h2 class="school-section-title text-2xl font-bold text-charcoal">Struktur Organisasi SMK TI Dwiguna</h2>
                        <p class="mt-3 max-w-3xl text-[15px] leading-8 text-stone-600">Informasi bagan struktur organisasi tidak tersedia dalam materi publik yang kami miliki. Untuk memperoleh susunan terbaru, silakan menghubungi sekolah.</p>
                        <a href="{{ route('school.contact') }}" class="mt-5 inline-flex bg-dwiguna px-5 py-3 text-sm font-semibold text-white transition hover:bg-dwiguna-dark">Hubungi Sekolah</a>
                    </div>
                    @break

                @case('program')
                    <div class="mt-8 grid gap-8 md:grid-cols-[.9fr_1.1fr] md:items-start">
                        <img src="{{ asset('images/school/'.$page['image']) }}" alt="Kompetensi {{ $page['code'] }} SMK TI Dwiguna" class="w-full bg-sky-50 object-contain">
                        <div>
                            <p class="text-4xl font-extrabold text-[#2366a8]">{{ $page['code'] }}</p>
                            <h2 class="school-section-title mt-3 text-2xl font-bold text-charcoal">Apa yang dipelajari?</h2>
                            <p class="mt-3 text-[15px] leading-7 text-stone-600">{{ $page['intro'] }}</p>
                            <ul class="mt-5 space-y-3">
                                @foreach ($page['subjects'] as $subject)
                                    <li class="flex gap-3 border-b border-stone-100 pb-3 text-sm text-stone-600"><span class="text-dwiguna">●</span><span>{{ $subject }}</span></li>
                                @endforeach
                            </ul>
                            <a href="https://ppdb.smkdwiguna.sch.id/" target="_blank" rel="noopener noreferrer" class="mt-7 inline-flex bg-dwiguna px-5 py-3 text-sm font-semibold text-white transition hover:bg-dwiguna-dark">Daftar PPDB Online</a>
                        </div>
                    </div>
                    <div class="mt-10 border-t border-stone-200 pt-7">
                        <h2 class="school-section-title text-xl font-bold text-charcoal">Kompetensi Keahlian Lainnya</h2>
                        <div class="mt-4 flex flex-wrap gap-3">
                            @foreach ([
                                ['slug' => 'manajemen-perkantoran-dan-layanan-bisnis', 'label' => 'MPLB'],
                                ['slug' => 'pengembangan-perangkat-lunak-dan-gim', 'label' => 'PPLG'],
                                ['slug' => 'teknik-kendaraan-ringan-otomotif', 'label' => 'TKRO'],
                                ['slug' => 'teknik-dan-bisnis-sepeda-motor', 'label' => 'TBSM'],
                            ] as $program)
                                <a href="{{ route('school.pages.show', ['page' => $program['slug']]) }}" class="border border-stone-300 px-4 py-2 text-sm font-semibold text-stone-700 transition hover:border-dwiguna hover:text-dwiguna-dark">{{ $program['label'] }}</a>
                            @endforeach
                        </div>
                    </div>
                    @break

                @case('gtk')
                    <div class="mt-8 grid gap-8 sm:grid-cols-[180px_1fr] sm:items-center">
                        <img src="{{ asset('images/school/teachers.png') }}" alt="" class="mx-auto w-36">
                        <div>
                            <p class="text-4xl font-extrabold text-[#2366a8]">27+</p>
                            <h2 class="school-section-title mt-2 text-xl font-bold text-charcoal">Guru Tersertifikasi</h2>
                            <p class="mt-3 text-[15px] leading-7 text-stone-600">Data nama dan profil GTK tidak ditampilkan pada halaman publik yang tersedia. Untuk informasi terbaru, silakan menghubungi sekolah.</p>
                            <a href="{{ route('school.contact') }}" class="mt-5 inline-flex border-b border-dwiguna pb-1 text-sm font-semibold text-dwiguna-dark">Hubungi Sekolah</a>
                        </div>
                    </div>
                    @break

                @case('articles')
                    <div class="mt-7 flex flex-wrap gap-2 border-y border-stone-200 py-4">
                        @foreach ([
                            ['label' => 'Semua Artikel', 'slug' => 'berita-terbaru'],
                            ['label' => 'Kegiatan Siswa', 'slug' => 'kegiatan-siswa'],
                            ['label' => 'Prestasi', 'slug' => 'prestasi-siswa'],
                            ['label' => 'Fasilitas', 'slug' => 'fasilitas-prasarana'],
                            ['label' => 'Kerja Sama Industri', 'slug' => 'kerjasama-industri'],
                            ['label' => 'Kurikulum', 'slug' => 'kurikulum-pembelajaran'],
                        ] as $filter)
                            <a href="{{ route('school.pages.show', ['page' => $filter['slug']]) }}" class="border border-stone-300 px-3 py-2 text-xs font-semibold text-stone-600 transition hover:border-dwiguna hover:text-dwiguna-dark">{{ $filter['label'] }}</a>
                        @endforeach
                    </div>
                    @if ($articles->isNotEmpty())
                        <div class="mt-7 space-y-7">
                            @foreach ($articles as $article)
                                <article class="grid gap-5 border-b border-stone-200 pb-7 sm:grid-cols-[220px_1fr]">
                                    @if ($article->thumbnailUrl())
                                        <a href="{{ route('articles.show', $article) }}" class="block aspect-[16/11] overflow-hidden bg-stone-100"><img src="{{ $article->thumbnailUrl() }}" alt="{{ $article->title }}" class="h-full w-full object-cover"></a>
                                    @endif
                                    <div>
                                        <p class="text-xs font-semibold uppercase tracking-wide text-dwiguna-dark">{{ $article->category?->name ?? 'Berita' }} @if ($article->published_at) · {{ $article->published_at->translatedFormat('d F Y') }} @endif</p>
                                        <h2 class="school-section-title mt-2 text-xl font-bold leading-snug text-charcoal"><a href="{{ route('articles.show', $article) }}" class="hover:text-dwiguna-dark">{{ $article->title }}</a></h2>
                                        <p class="mt-3 text-sm leading-7 text-stone-600">{{ $article->excerpt }}</p>
                                        <a href="{{ route('articles.show', $article) }}" class="mt-3 inline-flex text-sm font-semibold text-dwiguna-dark">Baca selengkapnya »</a>
                                    </div>
                                </article>
                            @endforeach
                        </div>
                        <div class="mt-8">{{ $articles->links() }}</div>
                    @else
                        <div class="mt-8 border-l-4 border-sky-300 bg-sky-50 px-5 py-4 text-sm leading-7 text-stone-600">
                            Belum ada publikasi pada kategori ini. Silakan kembali ke <a href="{{ route('school.pages.show', ['page' => 'berita-terbaru']) }}" class="font-semibold text-dwiguna-dark underline">artikel terbaru</a>.
                        </div>
                    @endif
                    @break

                @case('alumni')
                    <div class="mt-8 grid gap-6 md:grid-cols-2">
                        <section class="border-t-4 border-dwiguna bg-sky-50 p-6">
                            <h2 class="school-section-title text-xl font-bold text-charcoal">Data Alumni</h2>
                            <p class="mt-3 text-sm leading-7 text-stone-600">Akses layanan data alumni melalui portal alumni resmi SMK TI Dwiguna.</p>
                            <a href="https://alumni.smkdwiguna.sch.id/" target="_blank" rel="noopener noreferrer" class="mt-5 inline-flex bg-dwiguna px-4 py-3 text-sm font-semibold text-white transition hover:bg-dwiguna-dark">Buka Portal Alumni</a>
                        </section>
                        <section class="border-t-4 border-sky-400 bg-sky-50 p-6">
                            <h2 class="school-section-title text-xl font-bold text-charcoal">Input Data Alumni</h2>
                            <p class="mt-3 text-sm leading-7 text-stone-600">Perbarui informasi alumni melalui halaman input data pada portal resmi.</p>
                            <a href="https://alumni.smkdwiguna.sch.id/inputdata/" target="_blank" rel="noopener noreferrer" class="mt-5 inline-flex border border-stone-300 bg-white px-4 py-3 text-sm font-semibold text-charcoal transition hover:border-dwiguna">Input Data</a>
                        </section>
                    </div>
                    @break
            @endswitch
        </article>

        <aside class="space-y-7">
            <section class="border-t-4 border-dwiguna bg-[#f5f8fb] p-5">
                <h2 class="school-section-title text-lg font-bold text-charcoal">Navigasi Halaman</h2>
                <ul class="mt-3 divide-y divide-stone-200">
                    @foreach ([
                        ['label' => 'Profile Sekolah', 'slug' => 'profile-sekolah'],
                        ['label' => 'Sejarah Singkat', 'slug' => 'sejarah-singkat'],
                        ['label' => 'Visi dan Misi', 'slug' => 'visi-dan-misi'],
                        ['label' => 'Akreditasi', 'slug' => 'akreditasi'],
                        ['label' => 'GTK', 'slug' => 'gtk'],
                        ['label' => 'Berita Terbaru', 'slug' => 'berita-terbaru'],
                    ] as $item)
                        <li><a href="{{ route('school.pages.show', ['page' => $item['slug']]) }}" class="block py-3 text-sm text-stone-600 transition hover:pl-1 hover:text-dwiguna-dark">{{ $item['label'] }}</a></li>
                    @endforeach
                </ul>
            </section>

            <section class="border border-stone-200 p-5">
                <h2 class="school-section-title text-lg font-bold text-charcoal">Kompetensi Keahlian</h2>
                <ul class="mt-3 space-y-3">
                    @foreach ([
                        ['label' => 'MPLB', 'slug' => 'manajemen-perkantoran-dan-layanan-bisnis'],
                        ['label' => 'PPLG', 'slug' => 'pengembangan-perangkat-lunak-dan-gim'],
                        ['label' => 'TKRO', 'slug' => 'teknik-kendaraan-ringan-otomotif'],
                        ['label' => 'TBSM', 'slug' => 'teknik-dan-bisnis-sepeda-motor'],
                    ] as $program)
                        <li><a href="{{ route('school.pages.show', ['page' => $program['slug']]) }}" class="text-sm font-medium text-stone-600 transition hover:text-dwiguna-dark">{{ $program['label'] }}</a></li>
                    @endforeach
                </ul>
            </section>
        </aside>
    </div>
@endsection
