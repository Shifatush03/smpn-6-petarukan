<?php

namespace Database\Seeders;

use App\Models\Article;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $admin = User::firstOrNew(['email' => config('portal.admin.email')]);

        if (! $admin->exists) {
            $password = config('portal.admin.password') ?: Str::password(20, symbols: false);

            $admin->forceFill([
                'name' => config('portal.admin.name'),
                'password' => $password,
                'role' => User::ROLE_ADMIN,
            ])->save();

            if (! config('portal.admin.password')) {
                $this->command?->warn("Admin dibuat: {$admin->email} | kata sandi sementara: {$password}");
            }
        }

        if (Article::count() === 0) {
            $article = Article::create([
                'category' => 'Kegiatan Siswa',
                'subbadge' => 'Outing Class & P5',
                'title' => 'Siswa SMP Negeri 6 Petarukan Ikuti Outing Class Studi Eksplorasi Edukatif dan Wawasan Dunia Kerja',
                'author' => 'Tim Jurnalistik & Humas SMPN 6 Petarukan',
                'date_label' => 'Rabu, 9 Desember 2026',
                'read_time' => '4 menit baca',
                'image' => '/Gambar/IMG_0009.JPG',
                'caption' => 'Siswa-siswi SMP Negeri 6 Petarukan menyimak pemaparan materi saat kegiatan Outing Class edukatif.',
                'tags' => ['Outing Class', 'Projek P5', 'SMPN 6 Petarukan', 'Pemalang'],
                'body_html' => '<p class="first-letter:text-4xl first-letter:font-heading first-letter:font-extrabold first-letter:text-slate-900 first-letter:mr-2 first-letter:float-left">PETARUKAN – Dalam rangka memperkuat implementasi Kurikulum Merdeka serta menumbuhkan wawasan belajar kontekstual di luar ruang kelas, SMP Negeri 6 Petarukan menyelenggarakan kegiatan Outing Class yang diikuti oleh peserta didik dengan pendampingan bapak dan ibu guru.</p><p>Melalui kegiatan ini, peserta didik memperoleh pengalaman langsung mengamati praktik kerja profesional, kedisiplinan, serta kerja sama tim sebagai bekal meraih cita-cita di masa depan.</p>',
                'is_draft' => false,
                'is_archived' => false,
            ]);

            $article->galleries()->createMany([
                [
                    'url' => '/Gambar/IMG_0009.JPG',
                    'caption' => 'Sesi pemaparan materi kepada siswa SMP Negeri 6 Petarukan.',
                    'sort_order' => 0,
                ],
                [
                    'url' => '/Gambar/DSC04281.JPG',
                    'caption' => 'Suasana kebersamaan siswa dalam kegiatan sekolah.',
                    'sort_order' => 1,
                ],
            ]);
        }
    }
}