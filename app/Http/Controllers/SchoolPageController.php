<?php

namespace App\Http\Controllers;

use App\Models\Article;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;

final class SchoolPageController extends Controller
{
    /**
     * @var array<string, array<string, mixed>>
     */
    private const PAGES = [
        'profile-sekolah' => [
            'title' => 'Profile Sekolah',
            'type' => 'profile',
            'eyebrow' => 'Tentang Kami',
            'intro' => 'SMK TI Dwiguna merupakan lembaga pendidikan vokasi di Kota Depok.',
            'image' => 'home-hero.jpg',
        ],
        'sejarah-singkat' => [
            'title' => 'Sejarah Singkat',
            'type' => 'history',
            'eyebrow' => 'Tentang Kami',
            'intro' => 'Perjalanan SMK TI Dwiguna sejak didirikan pada tahun 2005.',
        ],
        'visi-dan-misi' => [
            'title' => 'Visi dan Misi',
            'type' => 'vision',
            'eyebrow' => 'Tentang Kami',
            'intro' => 'Simple dalam belajar, smart untuk prestasi, success untuk masa depan.',
        ],
        'akreditasi' => [
            'title' => 'Akreditasi',
            'type' => 'accreditation',
            'eyebrow' => 'Tentang Kami',
            'intro' => 'SMK TI Dwiguna terakreditasi dengan nilai A.',
            'image' => 'accreditation.jpg',
        ],
        'sambutan-kepala-sekolah' => [
            'title' => 'Sambutan Kepala Sekolah',
            'type' => 'principal',
            'eyebrow' => 'Tentang Kami',
            'intro' => 'Maman Fernandy, S.Kom, M.Pd.',
            'image' => 'principal.png',
        ],
        'struktur-organisasi' => [
            'title' => 'Struktur Organisasi',
            'type' => 'organization',
            'eyebrow' => 'Tentang Kami',
            'intro' => 'Informasi mengenai struktur organisasi SMK TI Dwiguna.',
        ],
        'manajemen-perkantoran-dan-layanan-bisnis' => [
            'title' => 'Manajemen Perkantoran & Layanan Bisnis',
            'type' => 'program',
            'eyebrow' => 'Kompetensi Keahlian',
            'code' => 'MPLB',
            'image' => 'mplb.png',
            'intro' => 'Kompetensi keahlian yang mempelajari administrasi perkantoran dan layanan bisnis.',
            'subjects' => [
                'Administrasi perkantoran',
                'Pelayanan pelanggan',
                'Pengarsipan dokumen',
                'Surat-menyurat',
                'Teknologi perkantoran',
            ],
        ],
        'pengembangan-perangkat-lunak-dan-gim' => [
            'title' => 'Pengembangan Perangkat Lunak & Gim',
            'type' => 'program',
            'eyebrow' => 'Kompetensi Keahlian',
            'code' => 'PPLG',
            'image' => 'pplg.png',
            'intro' => 'Mempelajari pembuatan perangkat lunak dan gim, dari perancangan hingga pengujian.',
            'subjects' => [
                'Pemrograman dasar',
                'Pemrograman berorientasi objek',
                'Basis data',
                'Struktur data dan algoritma',
                'Pemrograman web dan mobile',
                'Sistem operasi dan jaringan komputer',
                'Pengembangan game',
            ],
        ],
        'teknik-kendaraan-ringan-otomotif' => [
            'title' => 'Teknik Kendaraan Ringan Otomotif',
            'type' => 'program',
            'eyebrow' => 'Kompetensi Keahlian',
            'code' => 'TKRO',
            'image' => 'tkro.png',
            'intro' => 'Pembelajaran teori dan praktik perawatan, perbaikan, dan diagnosis kendaraan ringan.',
            'subjects' => [
                'Teknologi dasar otomotif',
                'Pemeliharaan mesin kendaraan ringan',
                'Pemeliharaan chasis dan sistem pemindah tenaga',
                'Pemeliharaan kelistrikan kendaraan ringan',
                'Gambar teknik otomotif',
                'Produk kreatif dan kewirausahaan',
            ],
        ],
        'teknik-dan-bisnis-sepeda-motor' => [
            'title' => 'Teknik & Bisnis Sepeda Motor',
            'type' => 'program',
            'eyebrow' => 'Kompetensi Keahlian',
            'code' => 'TBSM',
            'image' => 'tbsm.png',
            'intro' => 'Kompetensi keahlian teknik otomotif yang berfokus pada sepeda motor dan bisnisnya.',
            'subjects' => [
                'Teknologi dasar otomotif',
                'Pemeliharaan mesin sepeda motor',
                'Pengelolaan bengkel sepeda motor',
                'Pemeliharaan chasis sepeda motor',
                'Pemeliharaan kelistrikan sepeda motor',
                'Produk kreatif dan kewirausahaan',
            ],
        ],
        'gtk' => [
            'title' => 'Guru dan Tenaga Kependidikan',
            'type' => 'gtk',
            'eyebrow' => 'GTK',
            'intro' => 'Guru dan tenaga kependidikan SMK TI Dwiguna mendampingi pembelajaran dan pengembangan kompetensi siswa.',
        ],
        'berita-terbaru' => [
            'title' => 'Artikel Terbaru',
            'type' => 'articles',
            'eyebrow' => 'Informasi',
            'category' => null,
            'intro' => 'Kabar dan artikel terbaru dari SMK TI Dwiguna.',
        ],
        'kegiatan-siswa' => [
            'title' => 'Kegiatan Siswa',
            'type' => 'articles',
            'eyebrow' => 'Informasi',
            'category' => 'kegiatan',
            'intro' => 'Berita dan dokumentasi kegiatan siswa SMK TI Dwiguna.',
        ],
        'prestasi-siswa' => [
            'title' => 'Prestasi Siswa',
            'type' => 'articles',
            'eyebrow' => 'Informasi',
            'category' => 'prestasi-dan-penghargaan',
            'intro' => 'Informasi prestasi dan penghargaan siswa SMK TI Dwiguna.',
        ],
        'fasilitas-prasarana' => [
            'title' => 'Fasilitas dan Prasarana',
            'type' => 'articles',
            'eyebrow' => 'Informasi',
            'category' => 'fasilitas-dan-prasarana',
            'intro' => 'Publikasi mengenai fasilitas dan prasarana sekolah.',
        ],
        'kerjasama-industri' => [
            'title' => 'Kerja Sama Industri',
            'type' => 'articles',
            'eyebrow' => 'Informasi',
            'category' => 'kerjasama-industri',
            'intro' => 'Informasi kerja sama sekolah dengan dunia industri.',
        ],
        'kurikulum-pembelajaran' => [
            'title' => 'Kurikulum dan Pembelajaran',
            'type' => 'articles',
            'eyebrow' => 'Informasi',
            'category' => 'kurikulum-dan-pembelajaran',
            'intro' => 'Informasi kurikulum dan proses pembelajaran di SMK TI Dwiguna.',
        ],
        'alumni' => [
            'title' => 'Alumni',
            'type' => 'alumni',
            'eyebrow' => 'Alumni',
            'intro' => 'Layanan data alumni tersedia melalui portal alumni SMK TI Dwiguna.',
        ],
    ];

    public function __invoke(string $page): View
    {
        abort_unless(isset(self::PAGES[$page]), 404);

        $pageData = self::PAGES[$page];
        $pageData['slug'] = $page;

        $articles = null;

        if ($pageData['type'] === 'articles') {
            $query = Article::query()
                ->published()
                ->where('slug', '!=', 'selamat-datang-di-dwiguna-eventhub')
                ->with('category')
                ->latest('published_at');

            if ($pageData['category'] !== null) {
                $query->whereHas(
                    'category',
                    fn (Builder $categoryQuery): Builder => $categoryQuery->where(
                        'slug',
                        $pageData['category'],
                    ),
                );
            }

            $articles = $query->paginate(9)->withQueryString();
        }

        return view('public.school-page', [
            'page' => $pageData,
            'articles' => $articles,
        ]);
    }
}
