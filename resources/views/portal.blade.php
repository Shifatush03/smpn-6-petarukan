<!DOCTYPE html>
<html lang="id" class="scroll-smooth">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
@php
        $siteName = 'SMP Negeri 6 Petarukan';
        $seoTitle = $article ? $article->title.' - '.$siteName : 'Portal Berita & Profil Sekolah - '.$siteName;
        $seoDescription = $article
            ? \Illuminate\Support\Str::limit(trim(html_entity_decode(strip_tags($article->body_html))), 160)
            : 'Portal Berita Resmi, Informasi Kegiatan, Prestasi Siswa, dan Profil SMP Negeri 6 Petarukan, Kabupaten Pemalang, Jawa Tengah.';
        $seoUrl = $article ? url('/berita/'.$article->slug) : url('/');
        $seoImage = $article
            ? (preg_match('#^https?://#', $article->image) ? $article->image : url($article->image))
            : url('/Gambar/DSC04281.JPG');
    @endphp
    <title>{{ $seoTitle }}</title>
    <meta name="description" content="{{ $seoDescription }}">
    <link rel="canonical" href="{{ $seoUrl }}">
    <link rel="alternate" type="application/rss+xml" title="Berita {{ $siteName }}" href="{{ url('/rss.xml') }}">
    <meta property="og:site_name" content="{{ $siteName }}">
    <meta property="og:locale" content="id_ID">
    <meta property="og:type" content="{{ $article ? 'article' : 'website' }}">
    <meta property="og:title" content="{{ $seoTitle }}">
    <meta property="og:description" content="{{ $seoDescription }}">
    <meta property="og:url" content="{{ $seoUrl }}">
    <meta property="og:image" content="{{ $seoImage }}">
    <meta name="twitter:card" content="summary_large_image">
    <meta name="twitter:title" content="{{ $seoTitle }}">
    <meta name="twitter:description" content="{{ $seoDescription }}">
    <meta name="twitter:image" content="{{ $seoImage }}">
    @if ($article)
        <meta property="article:published_time" content="{{ $article->created_at->toIso8601String() }}">
        <meta property="article:section" content="{{ $article->category }}">
        <script type="application/ld+json">{!! json_encode([
            '@context' => 'https://schema.org',
            '@type' => 'NewsArticle',
            'headline' => $article->title,
            'image' => [$seoImage],
            'datePublished' => $article->created_at->toIso8601String(),
            'dateModified' => $article->updated_at->toIso8601String(),
            'author' => ['@type' => 'Organization', 'name' => $article->author],
            'publisher' => ['@type' => 'Organization', 'name' => $siteName],
            'mainEntityOfPage' => $seoUrl,
        ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) !!}</script>
    @endif

    <!-- Google Fonts: Plus Jakarta Sans & Inter -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Plus+Jakarta+Sans:wght@600;700;800&display=swap" rel="stylesheet">

    <!-- Font Awesome 6 -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css" integrity="sha512-DTOQO9RWCH3ppGqcWaEA1BIZOC6xxalwEsw9c2QQeAIftl+Vegovlnee1c9QX4TctnWMn13TZye+giMm8e2LwA==" crossorigin="anonymous" referrerpolicy="no-referrer">

    <!-- Tailwind CSS CDN -->
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    fontFamily: {
                        sans: ['Inter', 'sans-serif'],
                        heading: ['Plus Jakarta Sans', 'sans-serif'],
                    },
                    colors: {
                        brand: {
                            navy: '#3D568F',
                            navyDark: '#2E4372',
                            blueSoft: '#96B2DF',
                            blueLight: '#E7EFFB',
                            cream: '#FDFDF5',
                            lime: '#D9EB79',
                            goldLight: '#F3F8D3',
                        }
                    }
                }
            }
        }
    </script>

    <style>
        body {
            background-color: #FDFDF5;
            color: #1e293b;
        }
        ::-webkit-scrollbar {
            width: 8px;
        }
        ::-webkit-scrollbar-track {
            background: #FDFDF5;
        }
        ::-webkit-scrollbar-thumb {
            background: #96B2DF;
            border-radius: 9999px;
        }
        ::-webkit-scrollbar-thumb:hover {
            background: #3D568F;
        }
        .line-clamp-2 {
            display: -webkit-box;
            -webkit-line-clamp: 2;
            -webkit-box-orient: vertical;
            overflow: hidden;
        }
        .line-clamp-3 {
            display: -webkit-box;
            -webkit-line-clamp: 3;
            -webkit-box-orient: vertical;
            overflow: hidden;
        }
        .dropdown-menu {
            opacity: 0;
            visibility: hidden;
            transform: translateY(8px);
            transition: all 0.2s ease;
        }
        .group:hover .dropdown-menu {
            opacity: 1;
            visibility: visible;
            transform: translateY(0);
        }
    </style>
</head>
<body class="antialiased selection:bg-brand-lime selection:text-slate-900">

    <!-- Toast Notification -->
    <div id="toast-container" class="fixed bottom-5 right-5 z-50 flex flex-col gap-2 pointer-events-none"></div>

    <!-- Lightbox Modal -->
    <div id="lightbox-modal" class="fixed inset-0 z-50 hidden bg-stone-950/90 backdrop-blur-sm flex items-center justify-center p-4" onclick="closeLightbox()">
        <div class="relative max-w-4xl w-full bg-stone-900 rounded-2xl overflow-hidden shadow-2xl border border-stone-700" onclick="event.stopPropagation()">
            <button type="button" onclick="closeLightbox()" class="absolute top-3 right-3 w-10 h-10 rounded-full bg-stone-900/80 text-white hover:bg-brand-lime hover:text-slate-900 flex items-center justify-center transition z-20" aria-label="Tutup pratinjau">
                <i class="fa-solid fa-xmark text-lg"></i>
            </button>
            <button type="button" onclick="prevLightboxPhoto()" class="absolute left-3 top-1/2 -translate-y-1/2 w-10 h-10 rounded-full bg-stone-900/80 text-white hover:bg-brand-lime hover:text-slate-900 flex items-center justify-center transition z-20" aria-label="Foto sebelumnya">
                <i class="fa-solid fa-chevron-left"></i>
            </button>
            <button type="button" onclick="nextLightboxPhoto()" class="absolute right-3 top-1/2 -translate-y-1/2 w-10 h-10 rounded-full bg-stone-900/80 text-white hover:bg-brand-lime hover:text-slate-900 flex items-center justify-center transition z-20" aria-label="Foto berikutnya">
                <i class="fa-solid fa-chevron-right"></i>
            </button>
            <img id="lightbox-img" src="" alt="Pratinjau Dokumentasi SMPN 6 Petarukan" class="w-full max-h-[75vh] object-contain bg-black">
            <div class="p-4 sm:p-5 bg-stone-900 text-stone-200 flex items-center justify-between gap-4 border-t border-stone-800">
                <div>
                    <span id="lightbox-album-badge" class="inline-block text-[10px] font-bold uppercase tracking-wider px-2 py-0.5 rounded bg-brand-lime text-slate-900 mb-1">Dokumentasi</span>
                    <p id="lightbox-caption" class="text-sm sm:text-base font-medium leading-relaxed"></p>
                </div>
                <span id="lightbox-counter" class="text-xs font-bold text-stone-300 shrink-0 px-2.5 py-1 rounded-lg bg-stone-800">1 / 1</span>
            </div>
        </div>
    </div>

    <!-- Modal Informasi Sekolah -->
    <div id="info-modal" class="fixed inset-0 z-50 hidden bg-stone-950/65 backdrop-blur-xs flex items-center justify-center p-4 overflow-y-auto" onclick="closeInfoModal()">
        <div class="bg-brand-cream w-full max-w-3xl rounded-2xl shadow-2xl border border-brand-blueSoft/70 overflow-hidden my-8" onclick="event.stopPropagation()">
            <div class="bg-gradient-to-r from-brand-navyDark via-brand-navy to-[#4E6BA8] px-6 py-5 text-white flex items-center justify-between">
                <div class="flex items-center gap-3">
                    <div id="info-modal-icon-wrap" class="w-10 h-10 rounded-xl bg-brand-lime text-slate-900 flex items-center justify-center shadow-sm overflow-hidden">
                        <i id="info-modal-icon" class="fa-solid fa-school text-lg"></i>
                    </div>
                    <div>
                        <span class="text-[11px] uppercase tracking-wider font-bold text-brand-lime">SMP Negeri 6 Petarukan</span>
                        <h3 id="info-modal-title" class="font-heading font-extrabold text-xl text-white">Profil Sekolah</h3>
                    </div>
                </div>
                <button type="button" onclick="closeInfoModal()" class="w-9 h-9 rounded-xl bg-white/15 hover:bg-brand-lime hover:text-slate-900 text-white flex items-center justify-center transition" aria-label="Tutup Modal">
                    <i class="fa-solid fa-xmark text-lg"></i>
                </button>
            </div>
            <div id="info-modal-content" class="p-6 sm:p-8 max-h-[75vh] overflow-y-auto space-y-5 text-slate-700 leading-relaxed bg-brand-cream"></div>
            <div class="px-6 py-4 bg-white border-t border-brand-blueSoft/40 flex justify-end">
                <button type="button" onclick="closeInfoModal()" class="px-5 py-2 rounded-xl bg-brand-navy hover:bg-brand-navyDark text-white text-sm font-semibold transition">
                    Tutup Informasi
                </button>
            </div>
        </div>
    </div>

    <!-- Modal Login Admin (Terhubung ke Backend Laravel) -->
    <div id="admin-login-modal" class="fixed inset-0 z-50 hidden bg-stone-950/65 backdrop-blur-xs flex items-center justify-center p-4" onclick="closeAdminLoginModal()">
        <div class="bg-brand-cream w-full max-w-md rounded-2xl shadow-2xl border border-brand-blueSoft/70 overflow-hidden" onclick="event.stopPropagation()">
            <div class="bg-gradient-to-r from-brand-navyDark via-brand-navy to-[#4E6BA8] px-6 py-4 text-white flex items-center justify-between">
                <div class="flex items-center gap-2.5">
                    <div class="w-9 h-9 rounded-xl bg-brand-lime text-slate-900 flex items-center justify-center">
                        <i class="fa-solid fa-shield-halved"></i>
                    </div>
                    <div>
                        <span class="text-[10px] uppercase tracking-wider font-bold text-brand-lime block">Akses Pengelola</span>
                        <h3 class="font-heading font-extrabold text-base text-white">Masuk Mode Admin</h3>
                    </div>
                </div>
                <button type="button" onclick="closeAdminLoginModal()" class="w-8 h-8 rounded-lg bg-white/15 hover:bg-brand-lime hover:text-slate-900 text-white flex items-center justify-center transition">
                    <i class="fa-solid fa-xmark"></i>
                </button>
            </div>
            <form onsubmit="handleAdminLoginSubmit(event)" class="p-6 space-y-4 text-sm">
                <p class="text-slate-600 text-xs leading-relaxed">
                    Masuk menggunakan akun pengelola SMP Negeri 6 Petarukan untuk mengelola publikasi berita, draf, arsip, galeri, serta moderasi komentar.
                </p>

                <div>
                    <label for="admin-email-input" class="block font-bold text-slate-800 mb-1">Email *</label>
                    <input id="admin-email-input" type="email" required autocomplete="username" placeholder="Masukkan email admin" class="w-full px-3.5 py-2.5 rounded-xl bg-white border border-brand-blueSoft text-slate-800 focus:outline-none focus:ring-2 focus:ring-brand-navy">
                </div>
                <div>
                    <label for="admin-password-input" class="block font-bold text-slate-800 mb-1">Kata Sandi *</label>
                    <input id="admin-password-input" type="password" required placeholder="Masukkan kata sandi admin" class="w-full px-3.5 py-2.5 rounded-xl bg-white border border-brand-blueSoft text-slate-800 focus:outline-none focus:ring-2 focus:ring-brand-navy">
                </div>
                <div class="flex justify-end gap-2 pt-1">
                    <button type="button" onclick="closeAdminLoginModal()" class="px-4 py-2 rounded-xl bg-white hover:bg-brand-blueLight border border-brand-blueSoft text-slate-700 font-semibold transition">
                        Batal
                    </button>
                    <button id="admin-login-submit-btn" type="submit" class="px-5 py-2 rounded-xl bg-brand-navy hover:bg-brand-navyDark text-white font-bold transition">
                        Masuk Admin
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- Modal Tambah Foto Galeri (Admin) -->
    <div id="gallery-upload-modal" class="fixed inset-0 z-50 hidden bg-stone-950/65 backdrop-blur-xs flex items-center justify-center p-4" onclick="closeGalleryUploadModal()">
        <div class="bg-brand-cream w-full max-w-md rounded-2xl shadow-2xl border border-brand-blueSoft/70 overflow-hidden" onclick="event.stopPropagation()">
            <div class="bg-gradient-to-r from-brand-navyDark via-brand-navy to-[#4E6BA8] px-6 py-4 text-white flex items-center justify-between">
                <div class="flex items-center gap-2.5">
                    <div class="w-9 h-9 rounded-xl bg-brand-lime text-slate-900 flex items-center justify-center">
                        <i class="fa-solid fa-images"></i>
                    </div>
                    <div>
                        <span class="text-[10px] uppercase tracking-wider font-bold text-brand-lime block">Mode Admin</span>
                        <h3 class="font-heading font-extrabold text-base text-white">Tambah Foto Galeri</h3>
                    </div>
                </div>
                <button type="button" onclick="closeGalleryUploadModal()" class="w-8 h-8 rounded-lg bg-white/15 hover:bg-brand-lime hover:text-slate-900 text-white flex items-center justify-center transition">
                    <i class="fa-solid fa-xmark"></i>
                </button>
            </div>
            <form onsubmit="handleGalleryUploadSubmit(event)" class="p-6 space-y-4 text-sm">
                <div>
                    <label for="gallery-album-input" class="block font-bold text-slate-800 mb-1">Nama Album *</label>
                    <input id="gallery-album-input" list="gallery-album-datalist" type="text" required maxlength="100" placeholder="Contoh: Upacara Bendera" class="w-full px-3.5 py-2.5 rounded-xl bg-white border border-brand-blueSoft text-slate-800 focus:outline-none focus:ring-2 focus:ring-brand-navy">
                    <datalist id="gallery-album-datalist"></datalist>
                    <p class="text-[11px] text-slate-500 mt-1">Pilih album yang sudah ada atau ketik nama album baru.</p>
                </div>
                <div>
                    <label for="gallery-caption-input" class="block font-bold text-slate-800 mb-1">Keterangan Foto</label>
                    <input id="gallery-caption-input" type="text" maxlength="255" placeholder="Opsional, dipakai untuk semua foto yang diunggah" class="w-full px-3.5 py-2.5 rounded-xl bg-white border border-brand-blueSoft text-slate-800 focus:outline-none focus:ring-2 focus:ring-brand-navy">
                </div>
                <div>
                    <label for="gallery-files-input" class="block font-bold text-slate-800 mb-1">Foto *</label>
                    <input id="gallery-files-input" type="file" multiple required accept=".jpg,.jpeg,.png,.webp" onchange="handleGalleryFilesChange(event)" class="w-full px-3 py-2 rounded-xl bg-white border border-brand-blueSoft text-xs text-slate-700">
                    <p id="gallery-files-info" class="text-[11px] text-slate-500 mt-1">JPG, PNG, atau WEBP. Maksimal 20 foto, masing-masing 2,5 MB.</p>
                </div>
                <div class="flex justify-end gap-2 pt-1">
                    <button type="button" onclick="closeGalleryUploadModal()" class="px-4 py-2 rounded-xl bg-white hover:bg-brand-blueLight border border-brand-blueSoft text-slate-700 font-semibold transition">
                        Batal
                    </button>
                    <button id="gallery-upload-submit-btn" type="submit" class="px-5 py-2 rounded-xl bg-brand-navy hover:bg-brand-navyDark text-white font-bold transition">
                        Unggah Foto
                    </button>
                </div>
            </form>
        </div>
    </div>

    <div id="password-modal" class="fixed inset-0 z-50 hidden bg-stone-950/65 backdrop-blur-xs flex items-center justify-center p-4" onclick="closePasswordModal()">
        <div class="bg-brand-cream w-full max-w-md rounded-2xl shadow-2xl border border-brand-blueSoft/70 overflow-hidden" onclick="event.stopPropagation()">
            <div class="bg-gradient-to-r from-brand-navyDark via-brand-navy to-[#4E6BA8] px-6 py-4 text-white flex items-center justify-between">
                <div class="flex items-center gap-2.5">
                    <div class="w-9 h-9 rounded-xl bg-brand-lime text-slate-900 flex items-center justify-center"><i class="fa-solid fa-key"></i></div>
                    <div>
                        <span class="text-[10px] uppercase tracking-wider font-bold text-brand-lime block">Mode Admin</span>
                        <h3 class="font-heading font-extrabold text-base text-white">Ganti Kata Sandi</h3>
                    </div>
                </div>
                <button type="button" onclick="closePasswordModal()" class="w-8 h-8 rounded-lg bg-white/15 hover:bg-brand-lime hover:text-slate-900 text-white flex items-center justify-center transition" aria-label="Tutup"><i class="fa-solid fa-xmark"></i></button>
            </div>
            <form onsubmit="handlePasswordSubmit(event)" class="p-6 space-y-4 text-sm">
                <div><label for="pw-current" class="block font-bold text-slate-800 mb-1">Kata Sandi Saat Ini *</label><input id="pw-current" type="password" required autocomplete="current-password" class="w-full px-3.5 py-2.5 rounded-xl bg-white border border-brand-blueSoft text-slate-800 focus:outline-none focus:ring-2 focus:ring-brand-navy"></div>
                <div><label for="pw-new" class="block font-bold text-slate-800 mb-1">Kata Sandi Baru *</label><input id="pw-new" type="password" required minlength="10" autocomplete="new-password" class="w-full px-3.5 py-2.5 rounded-xl bg-white border border-brand-blueSoft text-slate-800 focus:outline-none focus:ring-2 focus:ring-brand-navy"><p class="text-[11px] text-slate-500 mt-1">Minimal 10 karakter, mengandung huruf dan angka.</p></div>
                <div><label for="pw-confirm" class="block font-bold text-slate-800 mb-1">Ulangi Kata Sandi Baru *</label><input id="pw-confirm" type="password" required minlength="10" autocomplete="new-password" class="w-full px-3.5 py-2.5 rounded-xl bg-white border border-brand-blueSoft text-slate-800 focus:outline-none focus:ring-2 focus:ring-brand-navy"></div>
                <div class="flex justify-end gap-2 pt-1">
                    <button type="button" onclick="closePasswordModal()" class="px-4 py-2 rounded-xl bg-white hover:bg-brand-blueLight border border-brand-blueSoft text-slate-700 font-semibold transition">Batal</button>
                    <button id="pw-submit-btn" type="submit" class="px-5 py-2 rounded-xl bg-brand-navy hover:bg-brand-navyDark text-white font-bold transition">Simpan Kata Sandi</button>
                </div>
            </form>
        </div>
    </div>

    <div id="users-modal" class="fixed inset-0 z-50 hidden bg-stone-950/65 backdrop-blur-xs flex items-center justify-center p-4" onclick="closeUsersModal()">
        <div class="bg-brand-cream w-full max-w-2xl rounded-2xl shadow-2xl border border-brand-blueSoft/70 overflow-hidden" onclick="event.stopPropagation()">
            <div class="bg-gradient-to-r from-brand-navyDark via-brand-navy to-[#4E6BA8] px-6 py-4 text-white flex items-center justify-between">
                <div class="flex items-center gap-2.5">
                    <div class="w-9 h-9 rounded-xl bg-brand-lime text-slate-900 flex items-center justify-center"><i class="fa-solid fa-users-gear"></i></div>
                    <div>
                        <span class="text-[10px] uppercase tracking-wider font-bold text-brand-lime block">Mode Admin</span>
                        <h3 class="font-heading font-extrabold text-base text-white">Kelola Akun Admin</h3>
                    </div>
                </div>
                <button type="button" onclick="closeUsersModal()" class="w-8 h-8 rounded-lg bg-white/15 hover:bg-brand-lime hover:text-slate-900 text-white flex items-center justify-center transition" aria-label="Tutup"><i class="fa-solid fa-xmark"></i></button>
            </div>
            <div class="p-6 space-y-5 text-sm max-h-[75vh] overflow-y-auto">
                <div id="users-list" class="space-y-2"></div>
                <form id="user-form" onsubmit="handleUserFormSubmit(event)" class="space-y-3 border-t border-brand-blueSoft/50 pt-4">
                    <h4 id="user-form-title" class="font-heading font-bold text-slate-900">Tambah Akun Baru</h4>
                    <div class="grid sm:grid-cols-2 gap-3">
                        <div><label for="user-name-input" class="block font-bold text-slate-800 mb-1">Nama *</label><input id="user-name-input" type="text" required maxlength="100" class="w-full px-3.5 py-2.5 rounded-xl bg-white border border-brand-blueSoft text-slate-800 focus:outline-none focus:ring-2 focus:ring-brand-navy"></div>
                        <div><label for="user-email-input" class="block font-bold text-slate-800 mb-1">Email *</label><input id="user-email-input" type="email" required maxlength="255" autocomplete="off" class="w-full px-3.5 py-2.5 rounded-xl bg-white border border-brand-blueSoft text-slate-800 focus:outline-none focus:ring-2 focus:ring-brand-navy"></div>
                        <div><label for="user-role-select" class="block font-bold text-slate-800 mb-1">Peran *</label>
                            <select id="user-role-select" class="w-full px-3.5 py-2.5 rounded-xl bg-white border border-brand-blueSoft text-slate-800 focus:outline-none focus:ring-2 focus:ring-brand-navy">
                                <option value="editor">Editor (berita, galeri, komentar)</option>
                                <option value="admin">Admin (semua, termasuk akun &amp; backup)</option>
                            </select></div>
                        <div><label for="user-password-input" class="block font-bold text-slate-800 mb-1">Kata Sandi <span id="user-password-hint">*</span></label><input id="user-password-input" type="password" minlength="10" autocomplete="new-password" class="w-full px-3.5 py-2.5 rounded-xl bg-white border border-brand-blueSoft text-slate-800 focus:outline-none focus:ring-2 focus:ring-brand-navy"></div>
                    </div>
                    <p class="text-[11px] text-slate-500">Kata sandi minimal 10 karakter, mengandung huruf dan angka. Saat mengubah akun, kosongkan kata sandi bila tidak ingin diganti.</p>
                    <div class="flex justify-end gap-2">
                        <button id="user-form-cancel" type="button" onclick="resetUserForm()" class="hidden px-4 py-2 rounded-xl bg-white hover:bg-brand-blueLight border border-brand-blueSoft text-slate-700 font-semibold transition">Batal Ubah</button>
                        <button id="user-form-submit" type="submit" class="px-5 py-2 rounded-xl bg-brand-navy hover:bg-brand-navyDark text-white font-bold transition">Tambah Akun</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <div id="activity-modal" class="fixed inset-0 z-50 hidden bg-stone-950/65 backdrop-blur-xs flex items-center justify-center p-4" onclick="closeActivityModal()">
        <div class="bg-brand-cream w-full max-w-2xl rounded-2xl shadow-2xl border border-brand-blueSoft/70 overflow-hidden" onclick="event.stopPropagation()">
            <div class="bg-gradient-to-r from-brand-navyDark via-brand-navy to-[#4E6BA8] px-6 py-4 text-white flex items-center justify-between">
                <div class="flex items-center gap-2.5">
                    <div class="w-9 h-9 rounded-xl bg-brand-lime text-slate-900 flex items-center justify-center"><i class="fa-solid fa-clock-rotate-left"></i></div>
                    <div>
                        <span class="text-[10px] uppercase tracking-wider font-bold text-brand-lime block">Mode Admin</span>
                        <h3 class="font-heading font-extrabold text-base text-white">Log Aktivitas Admin</h3>
                    </div>
                </div>
                <button type="button" onclick="closeActivityModal()" class="w-8 h-8 rounded-lg bg-white/15 hover:bg-brand-lime hover:text-slate-900 text-white flex items-center justify-center transition" aria-label="Tutup"><i class="fa-solid fa-xmark"></i></button>
            </div>
            <div class="p-6 text-sm max-h-[75vh] overflow-y-auto">
                <p class="text-[11px] text-slate-500 mb-3">100 aktivitas terakhir. Catatan lebih dari 6 bulan dihapus otomatis.</p>
                <div id="activity-list" class="space-y-1.5"></div>
            </div>
        </div>
    </div>

    <!-- Modal Konfirmasi -->
    <div id="confirm-action-modal" class="fixed inset-0 z-50 hidden bg-stone-950/65 backdrop-blur-xs flex items-center justify-center p-4" onclick="closeConfirmActionModal()">
        <div class="bg-brand-cream w-full max-w-md rounded-2xl shadow-2xl border border-brand-blueSoft/70 overflow-hidden" onclick="event.stopPropagation()">
            <div class="bg-gradient-to-r from-brand-navyDark via-brand-navy to-[#4E6BA8] px-6 py-4 text-white flex items-center justify-between">
                <div class="flex items-center gap-2.5">
                    <div id="confirm-modal-icon-wrap" class="w-9 h-9 rounded-xl bg-brand-lime text-slate-900 flex items-center justify-center">
                        <i id="confirm-modal-icon" class="fa-solid fa-box-archive"></i>
                    </div>
                    <h3 id="confirm-modal-title" class="font-heading font-extrabold text-base text-white">Konfirmasi Tindakan</h3>
                </div>
                <button type="button" onclick="closeConfirmActionModal()" class="w-8 h-8 rounded-lg bg-white/15 hover:bg-brand-lime hover:text-slate-900 text-white flex items-center justify-center transition">
                    <i class="fa-solid fa-xmark"></i>
                </button>
            </div>
            <div class="p-6 space-y-4 text-sm">
                <p id="confirm-modal-desc" class="text-slate-700 leading-relaxed"></p>
                <div id="confirm-modal-article-title" class="p-3 rounded-xl bg-white border border-brand-blueSoft/60 text-xs font-bold text-slate-900 line-clamp-2"></div>
                <div class="flex justify-end gap-2 pt-1">
                    <button type="button" onclick="closeConfirmActionModal()" class="px-4 py-2 rounded-xl bg-white hover:bg-brand-blueLight border border-brand-blueSoft text-slate-700 font-semibold transition">
                        Batal
                    </button>
                    <button id="confirm-modal-submit-btn" type="button" onclick="executeConfirmedAction()" class="px-4 py-2 rounded-xl bg-brand-navy hover:bg-brand-navyDark text-white font-bold transition">
                        Lanjutkan
                    </button>
                </div>
            </div>
        </div>
    </div>

    <!-- 1. TOP BAR -->
    <div class="bg-brand-navyDark text-slate-100 text-xs border-b border-brand-navy">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-2 flex flex-col sm:flex-row items-center justify-between gap-2">
            <div class="flex flex-wrap items-center justify-center sm:justify-start gap-x-4 gap-y-1">
                <span class="flex items-center gap-1.5 font-medium text-brand-lime">
                    <i class="fa-solid fa-school"></i>
                    <span>NPSN: 20324256 • Akreditasi A</span>
                </span>
                <span class="hidden md:inline text-brand-blueSoft/50">|</span>
                <a href="tel:+62284327890" class="flex items-center gap-1.5 hover:text-brand-lime transition">
                    <i class="fa-solid fa-phone text-brand-blueSoft"></i>
                    <span>(0284) 327890</span>
                </a>
                <span class="hidden sm:inline text-brand-blueSoft/50">|</span>
                <a href="mailto:info@smpn6petarukan.sch.id" class="flex items-center gap-1.5 hover:text-brand-lime transition">
                    <i class="fa-solid fa-envelope text-brand-blueSoft"></i>
                    <span>info@smpn6petarukan.sch.id</span>
                </a>
            </div>
            <div class="flex items-center gap-3">
                <span class="text-brand-blueLight/80 hidden lg:inline">Widodaren, Kec. Petarukan, Kab. Pemalang</span>
                <div class="flex items-center gap-2.5 text-slate-200">
                    <a href="https://www.instagram.com/smpnegeri6petarukan?dmpr=MWZva3p6Y2x5NGlldA==" target="_blank" rel="noopener noreferrer" aria-label="Instagram SMPN 6 Petarukan" class="hover:text-brand-lime transition"><i class="fa-brands fa-instagram"></i></a>
                    <a href="https://www.youtube.com" target="_blank" rel="noopener noreferrer" aria-label="YouTube SMPN 6 Petarukan" class="hover:text-brand-lime transition"><i class="fa-brands fa-youtube"></i></a>
                    <a href="https://www.facebook.com" target="_blank" rel="noopener noreferrer" aria-label="Facebook SMPN 6 Petarukan" class="hover:text-brand-lime transition"><i class="fa-brands fa-facebook-f"></i></a>
                </div>
            </div>
        </div>
    </div>

    <!-- 2. HEADER & STICKY NAVBAR -->
    <header class="sticky top-0 z-40 bg-brand-cream/95 backdrop-blur-md border-b border-brand-blueSoft/50 shadow-xs">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="flex items-center justify-between h-20">
                <!-- Logo & Identitas Sekolah -->
                <a href="#beranda-hero" class="flex items-center gap-3.5 group">
                    <div class="w-12 h-12 rounded-xl bg-white flex items-center justify-center shadow-sm border border-brand-blueSoft/60 p-1 group-hover:scale-105 transition-transform shrink-0">
                        <img src="{{ asset('logo smpn6.jpeg') }}"
                             onerror="this.onerror=null;this.src='https://placehold.co/96x96/3D568F/FDFDF5?text=SMPN+6';"
                             alt="Logo SMP Negeri 6 Petarukan"
                             class="w-full h-full object-contain">
                    </div>
                    <div>
                        <span class="block font-heading font-extrabold text-base sm:text-lg tracking-tight text-slate-900 leading-none">
                            SMP NEGERI 6 PETARUKAN
                        </span>
                        <span class="block text-[11px] sm:text-xs font-semibold text-slate-600 tracking-wide mt-1">
                            Kabupaten Pemalang • Unggul, Berkarakter &amp; Berwawasan Lingkungan
                        </span>
                    </div>
                </a>

                <!-- Navigasi Desktop -->
                <nav id="main-nav" class="hidden lg:flex items-center gap-1 text-sm font-semibold text-slate-700">
                    <a href="#beranda-hero" data-nav-target="beranda-hero" class="nav-item-link px-3 py-2 rounded-lg text-slate-700 hover:text-slate-900 hover:bg-brand-blueLight/70 transition">Beranda</a>

                    <div class="relative group" data-nav-group="profil">
                        <button type="button" onclick="openInfoModal('visimisi')" class="nav-item-link px-3 py-2 rounded-lg hover:text-slate-900 hover:bg-brand-blueLight/70 transition flex items-center gap-1.5">
                            <span>Profil</span>
                            <i class="fa-solid fa-chevron-down text-[10px]"></i>
                        </button>
                        <div class="dropdown-menu absolute left-0 top-full pt-2 w-60 z-30">
                            <div class="bg-white rounded-xl shadow-xl border border-brand-blueSoft/60 py-2 text-xs font-medium text-slate-700">
                                <button type="button" onclick="openInfoModal('visimisi')" class="w-full text-left px-4 py-2.5 hover:bg-brand-blueLight hover:text-slate-900 flex items-center gap-2.5"><i class="fa-solid fa-bullseye text-slate-500 w-4"></i> Visi, Misi &amp; Tujuan</button>
                                <button type="button" onclick="openInfoModal('sambutan')" class="w-full text-left px-4 py-2.5 hover:bg-brand-blueLight hover:text-slate-900 flex items-center gap-2.5"><i class="fa-solid fa-user-tie text-slate-500 w-4"></i> Sambutan Kepala Sekolah</button>
                                <button type="button" onclick="openInfoModal('struktur')" class="w-full text-left px-4 py-2.5 hover:bg-brand-blueLight hover:text-slate-900 flex items-center gap-2.5"><i class="fa-solid fa-sitemap text-slate-500 w-4"></i> Struktur Organisasi &amp; Guru</button>
                                <button type="button" onclick="openInfoModal('sarpras')" class="w-full text-left px-4 py-2.5 hover:bg-brand-blueLight hover:text-slate-900 flex items-center gap-2.5"><i class="fa-solid fa-building text-slate-500 w-4"></i> Sarana &amp; Prasarana</button>
                            </div>
                        </div>
                    </div>

                    <div class="relative group" data-nav-group="berita">
                        <a href="#artikel-konten" data-nav-target="artikel-konten" class="nav-item-link px-3 py-2 rounded-lg text-slate-700 hover:text-slate-900 hover:bg-brand-blueLight/70 transition flex items-center gap-1.5">
                            <span>Berita</span>
                            <i class="fa-solid fa-chevron-down text-[10px]"></i>
                        </a>
                        <div class="dropdown-menu absolute left-0 top-full pt-2 w-60 z-30">
                            <div id="nav-berita-dropdown" class="bg-white rounded-xl shadow-xl border border-brand-blueSoft/60 py-2 text-xs font-medium text-slate-700">
                                <span class="block px-4 py-2 text-slate-400">Memuat berita...</span>
                            </div>
                        </div>
                    </div>

                    <div class="relative group" data-nav-group="kesiswaan">
                        <button type="button" onclick="openInfoModal('ekskul')" class="nav-item-link px-3 py-2 rounded-lg hover:text-slate-900 hover:bg-brand-blueLight/70 transition flex items-center gap-1.5">
                            <span>Kesiswaan</span>
                            <i class="fa-solid fa-chevron-down text-[10px]"></i>
                        </button>
                        <div class="dropdown-menu absolute left-0 top-full pt-2 w-60 z-30">
                            <div class="bg-white rounded-xl shadow-xl border border-brand-blueSoft/60 py-2 text-xs font-medium text-slate-700">
                                <button type="button" onclick="openInfoModal('ekskul')" class="w-full text-left px-4 py-2.5 hover:bg-brand-blueLight hover:text-slate-900 flex items-center gap-2.5"><i class="fa-solid fa-medal text-slate-500 w-4"></i> Ekstrakurikuler Sekolah</button>
                                <button type="button" onclick="openInfoModal('prestasi')" class="w-full text-left px-4 py-2.5 hover:bg-brand-blueLight hover:text-slate-900 flex items-center gap-2.5"><i class="fa-solid fa-trophy text-slate-500 w-4"></i> Prestasi Kejuaraan</button>
                                <button type="button" onclick="openInfoModal('agenda')" class="w-full text-left px-4 py-2.5 hover:bg-brand-blueLight hover:text-slate-900 flex items-center gap-2.5"><i class="fa-solid fa-calendar-check text-slate-500 w-4"></i> Agenda &amp; Kegiatan Mendatang</button>
                                <button type="button" onclick="openInfoModal('kurikulum')" class="w-full text-left px-4 py-2.5 hover:bg-brand-blueLight hover:text-slate-900 flex items-center gap-2.5"><i class="fa-solid fa-book-open text-slate-500 w-4"></i> Kurikulum Merdeka &amp; P5</button>
                                <button type="button" onclick="openInfoModal('jadwal')" class="w-full text-left px-4 py-2.5 hover:bg-brand-blueLight hover:text-slate-900 flex items-center gap-2.5"><i class="fa-regular fa-calendar-days text-slate-500 w-4"></i> Jadwal KBM &amp; Akademik</button>
                            </div>
                        </div>
                    </div>

                    <a href="#galeri-mini" data-nav-target="galeri-mini" class="nav-item-link px-3 py-2 rounded-lg text-slate-700 hover:text-slate-900 hover:bg-brand-blueLight/70 transition">Galeri</a>
                    <a href="#footer" data-nav-target="footer" class="nav-item-link px-3 py-2 rounded-lg text-slate-700 hover:text-slate-900 hover:bg-brand-blueLight/70 transition">Kontak</a>
                </nav>

                <!-- Tombol Aksi Header -->
                <div class="flex items-center gap-2.5">
                    <button type="button" onclick="toggleHeaderSearch()" class="w-10 h-10 rounded-xl bg-brand-blueLight hover:bg-brand-blueSoft/50 text-slate-700 flex items-center justify-center transition" aria-label="Cari berita">
                        <i class="fa-solid fa-magnifying-glass text-sm"></i>
                    </button>
                    <button type="button" onclick="openInfoModal('spmb')" class="hidden sm:inline-flex items-center gap-2 px-4 py-2.5 rounded-xl bg-brand-lime hover:bg-brand-blueSoft text-slate-900 text-xs font-extrabold shadow-xs transition">
                        <i class="fa-solid fa-user-plus"></i>
                        <span>Info SPMB</span>
                    </button>
                    <button type="button" onclick="toggleMobileMenu()" class="lg:hidden w-10 h-10 rounded-xl bg-brand-navy text-white flex items-center justify-center" aria-label="Buka menu">
                        <i class="fa-solid fa-bars"></i>
                    </button>
                </div>
            </div>

            <!-- Form Pencarian Cepat Header -->
            <div id="header-search-modal" class="hidden pb-4">
                <form onsubmit="handleSearchSubmit(event, 'modal-search-input')" class="relative">
                    <input id="modal-search-input" type="text" placeholder="Cari berita kegiatan, prestasi, pengumuman SPMB..." class="w-full pl-11 pr-28 py-3 rounded-xl bg-white border border-brand-blueSoft text-sm text-slate-800 focus:outline-none focus:ring-2 focus:ring-brand-navy">
                    <i class="fa-solid fa-magnifying-glass text-slate-400 absolute left-4 top-1/2 -translate-y-1/2"></i>
                    <button type="submit" class="absolute right-2 top-1/2 -translate-y-1/2 px-4 py-1.5 rounded-lg bg-brand-navy hover:bg-brand-navyDark text-white text-xs font-semibold transition">
                        Cari Berita
                    </button>
                </form>
            </div>
        </div>

        <!-- Mobile Menu -->
        <div id="mobile-menu" class="hidden lg:hidden bg-white border-t border-brand-blueSoft/50 px-4 pt-3 pb-5 space-y-2 text-sm font-medium text-slate-700 shadow-lg">
            <a href="#beranda-hero" onclick="toggleMobileMenu()" class="block px-3 py-2 rounded-lg bg-brand-blueLight text-slate-900 font-bold">Beranda</a>
            <button type="button" onclick="openInfoModal('visimisi'); toggleMobileMenu()" class="w-full text-left block px-3 py-2 rounded-lg hover:bg-brand-blueLight">Profil &amp; Visi Misi</button>
            <button type="button" onclick="openInfoModal('ekskul'); toggleMobileMenu()" class="w-full text-left block px-3 py-2 rounded-lg hover:bg-brand-blueLight">Ekstrakurikuler</button>
            <button type="button" onclick="openInfoModal('prestasi'); toggleMobileMenu()" class="w-full text-left block px-3 py-2 rounded-lg hover:bg-brand-blueLight">Prestasi Kejuaraan</button>
            <button type="button" onclick="openInfoModal('agenda'); toggleMobileMenu()" class="w-full text-left block px-3 py-2 rounded-lg hover:bg-brand-blueLight">Agenda &amp; Kegiatan</button>
            <a href="#galeri-mini" onclick="toggleMobileMenu()" class="block px-3 py-2 rounded-lg hover:bg-brand-blueLight">Galeri Kegiatan</a>
            <a href="#footer" onclick="toggleMobileMenu()" class="block px-3 py-2 rounded-lg hover:bg-brand-blueLight">Kontak &amp; Lokasi</a>
            <button type="button" onclick="openInfoModal('spmb'); toggleMobileMenu()" class="w-full mt-2 px-4 py-2.5 rounded-xl bg-brand-lime text-slate-900 font-bold text-center">Info SPMB 2026/2027</button>
        </div>
    </header>

    <!-- 3. BANNER HERO BERANDA -->
    <section id="beranda-hero" class="relative w-full h-[380px] sm:h-[460px] lg:h-[520px] overflow-hidden bg-brand-navyDark select-none">
        <img id="hero-bg-img"
             src="{{ asset('Gambar/IMG_0009.JPG') }}"
             onerror="this.onerror=null;this.src='https://placehold.co/1600x700/3D568F/FDFDF5?text=SMP+Negeri+6+Petarukan';"
             alt="Suasana Siswa SMP Negeri 6 Petarukan"
             class="w-full h-full object-cover object-center transition-all duration-700">
        
        <div class="absolute inset-0 bg-gradient-to-r from-stone-950/75 via-stone-950/45 to-stone-950/20"></div>

        <button type="button" onclick="prevHeroSlide()" aria-label="Slide Sebelumnya"
                class="absolute left-3 sm:left-6 top-1/2 -translate-y-1/2 w-10 h-10 sm:w-11 sm:h-11 rounded-full bg-white/15 hover:bg-brand-lime text-white hover:text-slate-900 backdrop-blur-xs flex items-center justify-center transition z-20">
            <i class="fa-solid fa-chevron-left text-base"></i>
        </button>

        <button type="button" onclick="nextHeroSlide()" aria-label="Slide Berikutnya"
                class="absolute right-3 sm:right-6 top-1/2 -translate-y-1/2 w-10 h-10 sm:w-11 sm:h-11 rounded-full bg-white/15 hover:bg-brand-lime text-white hover:text-slate-900 backdrop-blur-xs flex items-center justify-center transition z-20">
            <i class="fa-solid fa-chevron-right text-base"></i>
        </button>

        <div class="absolute inset-0 max-w-7xl mx-auto px-14 sm:px-20 flex flex-col justify-center z-10">
            <div class="max-w-2xl">
                <h1 id="hero-title" class="font-heading font-extrabold text-2xl sm:text-4xl lg:text-5xl text-white leading-tight tracking-tight drop-shadow">
                    Dari Sekolah Menuju Masa Depan Gemilang
                </h1>
                <p id="hero-subtitle" class="mt-3 sm:mt-4 text-xs sm:text-base text-slate-100/95 leading-relaxed max-w-xl drop-shadow-xs">
                    Dididik dengan disiplin, dibekali karakter Profil Pelajar Pancasila, dan diarahkan meraih prestasi nyata. SMP Negeri 6 Petarukan, tempat siswa bertumbuh menjadi insan siap masa depan.
                </p>
                <div class="mt-6 sm:mt-7">
                    <button id="hero-cta-btn" type="button" onclick="openInfoModal('spmb')"
                            class="px-6 py-2.5 sm:px-7 sm:py-3 rounded-lg bg-brand-navy hover:bg-brand-navyDark text-white font-bold text-xs sm:text-sm shadow-lg transition">
                        Pendaftaran
                    </button>
                </div>
            </div>
        </div>

        <div id="hero-dots" class="absolute bottom-5 left-1/2 -translate-x-1/2 flex items-center gap-2 z-20">
            <button type="button" onclick="goToHeroSlide(0)" aria-label="Slide 1" class="w-3 h-3 rounded-full bg-brand-lime transition"></button>
            <button type="button" onclick="goToHeroSlide(1)" aria-label="Slide 2" class="w-3 h-3 rounded-full bg-white/55 hover:bg-white transition"></button>
            <button type="button" onclick="goToHeroSlide(2)" aria-label="Slide 3" class="w-3 h-3 rounded-full bg-white/55 hover:bg-white transition"></button>
            <button type="button" onclick="goToHeroSlide(3)" aria-label="Slide 4" class="w-3 h-3 rounded-full bg-white/55 hover:bg-white transition"></button>
            <button type="button" onclick="goToHeroSlide(4)" aria-label="Slide 5" class="w-3 h-3 rounded-full bg-white/55 hover:bg-white transition"></button>
        </div>
    </section>

    <!-- 4. KONTEN UTAMA -->
    <main class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8 lg:py-12">

        <!-- Banner Hasil Pencarian -->
        <div id="search-results-banner" class="hidden mb-8 bg-white rounded-2xl border border-brand-blueSoft p-6 shadow-sm">
            <div class="flex items-center justify-between gap-4 border-b border-brand-blueSoft/40 pb-4 mb-4">
                <div>
                    <span class="text-xs font-bold uppercase tracking-wider text-slate-600">Hasil Pencarian Berita</span>
                    <h2 class="font-heading font-bold text-lg text-slate-900">Menampilkan hasil untuk: "<span id="search-query-display" class="text-slate-700"></span>"</h2>
                </div>
                <button type="button" onclick="clearSearch()" class="px-3.5 py-1.5 rounded-lg bg-brand-blueLight hover:bg-brand-blueSoft/50 text-slate-800 text-xs font-semibold transition">
                    Tutup Pencarian
                </button>
            </div>
            <div id="search-results-list" class="grid grid-cols-1 md:grid-cols-2 gap-4"></div>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-12 gap-8 lg:gap-10 items-start">

            <!-- KOLOM KIRI: ARTIKEL UTAMA -->
            <div id="artikel-konten" class="lg:col-span-8 space-y-8">
                
                <nav aria-label="Breadcrumb" class="flex flex-wrap items-center gap-2 text-xs font-medium text-slate-500">
                    <a href="#beranda-hero" class="hover:text-slate-800 transition flex items-center gap-1">
                        <i class="fa-solid fa-house text-[11px]"></i>
                        <span>Beranda</span>
                    </a>
                    <i class="fa-solid fa-chevron-right text-[9px] text-slate-400"></i>
                    <a href="#artikel-konten" id="breadcrumb-category" class="hover:text-slate-800 transition">Kegiatan Siswa</a>
                    <i class="fa-solid fa-chevron-right text-[9px] text-slate-400"></i>
                    <span id="breadcrumb-title" class="text-slate-700 font-semibold line-clamp-1 max-w-xs sm:max-w-md">
                        Memuat berita...
                    </span>
                </nav>

                <article class="bg-white rounded-2xl sm:rounded-3xl shadow-sm border border-brand-blueSoft/60 overflow-hidden">
                    <div class="p-6 sm:p-8 lg:p-10">
                        <div class="flex flex-wrap items-center justify-between gap-2 mb-4">
                            <div class="flex flex-wrap items-center gap-2">
                                <span id="article-category" class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-brand-navy text-white text-xs font-bold tracking-wide uppercase">
                                    <i class="fa-solid fa-newspaper text-[10px] text-brand-lime"></i>
                                    <span>Kegiatan Siswa</span>
                                </span>
                                <span id="article-subbadge" class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-brand-lime text-slate-900 text-xs font-bold">
                                    Informasi Sekolah
                                </span>
                                <span id="article-draft-badge" class="hidden items-center gap-1.5 px-3 py-1 rounded-full bg-sky-100 text-sky-900 border border-sky-300 text-xs font-bold">
                                    <i class="fa-solid fa-file-pen text-[10px]"></i>
                                    <span>Draft (Belum Publik)</span>
                                </span>
                                <span id="article-archive-badge" class="hidden items-center gap-1.5 px-3 py-1 rounded-full bg-amber-100 text-amber-900 border border-amber-300 text-xs font-bold">
                                    <i class="fa-solid fa-box-archive text-[10px]"></i>
                                    <span>Diarsipkan</span>
                                </span>
                            </div>
                            <div id="article-admin-actions" class="hidden flex-wrap items-center gap-1.5"></div>
                        </div>

                        <h1 id="article-title" class="font-heading font-extrabold text-2xl sm:text-3xl lg:text-[34px] text-slate-900 leading-tight tracking-tight mb-5">
                            Memuat Berita SMP Negeri 6 Petarukan...
                        </h1>

                        <div class="flex flex-wrap items-center justify-between gap-4 py-4 border-y border-brand-blueSoft/40 text-xs sm:text-sm text-slate-600 mb-6">
                            <div class="flex flex-wrap items-center gap-x-5 gap-y-2">
                                <div class="flex items-center gap-2">
                                    <div class="w-8 h-8 rounded-full bg-brand-blueLight text-slate-800 flex items-center justify-center font-bold text-xs">
                                        <i class="fa-solid fa-pen-nib"></i>
                                    </div>
                                    <div>
                                        <span class="block text-[11px] text-slate-400">Penulis</span>
                                        <strong id="article-author" class="font-semibold text-slate-800">Tim Jurnalistik &amp; Humas SMPN 6 Petarukan</strong>
                                    </div>
                                </div>
                                <div class="flex items-center gap-2">
                                    <i class="fa-regular fa-calendar text-slate-500"></i>
                                    <span id="article-date">-</span>
                                </div>
                            </div>
                            <span id="article-readtime" class="px-2.5 py-1 rounded-md bg-brand-cream border border-brand-blueSoft/50 text-slate-600 text-xs font-medium">
                                3 menit baca
                            </span>
                        </div>

                        <figure class="mb-8">
                            <div class="relative rounded-2xl overflow-hidden bg-brand-cream border border-brand-blueSoft/60 group cursor-pointer" onclick="openLightbox(document.getElementById('article-image').src, document.getElementById('article-caption').innerText, 'Foto Utama Berita')">
                                <img id="article-image" 
                                     src="https://placehold.co/1200x675/3D568F/FFFFFF?text=SMP+Negeri+6+Petarukan" 
                                     onerror="this.onerror=null;this.src='https://placehold.co/1200x675/3D568F/FFFFFF?text=SMP+Negeri+6+Petarukan';"
                                     alt="Dokumentasi Kegiatan SMP Negeri 6 Petarukan" 
                                     class="w-full h-[260px] sm:h-[400px] lg:h-[440px] object-cover group-hover:scale-[1.02] transition-transform duration-500">
                                <div class="absolute bottom-3 right-3 px-3 py-1.5 rounded-lg bg-stone-950/75 text-white text-xs font-medium backdrop-blur-xs flex items-center gap-1.5 opacity-90 group-hover:opacity-100 transition">
                                    <i class="fa-solid fa-expand text-brand-lime"></i>
                                    <span>Perbesar Foto</span>
                                </div>
                            </div>
                            <figcaption id="article-caption" class="mt-3 text-xs sm:text-sm text-slate-500 italic flex items-start gap-2">
                                <i class="fa-solid fa-camera text-slate-500 mt-0.5"></i>
                                <span>Dokumentasi resmi SMP Negeri 6 Petarukan.</span>
                            </figcaption>
                        </figure>

                        <div id="article-body" class="space-y-5 text-slate-700 text-[15px] sm:text-base leading-[1.82]"></div>

                        <!-- Galeri Dokumentasi Kegiatan -->
                        <div id="galeri-mini" class="mt-10 pt-8 border-t border-brand-blueSoft/40">
                            <div class="flex flex-wrap items-center justify-between gap-2 mb-3">
                                <h3 class="font-heading font-bold text-lg text-slate-900 flex items-center gap-2">
                                    <i class="fa-solid fa-images text-slate-500"></i>
                                    <span>Galeri Dokumentasi Kegiatan</span>
                                </h3>
                                <div class="flex items-center gap-2">
                                    <button id="gallery-admin-add-btn" type="button" onclick="openGalleryUploadModal()" class="hidden px-2.5 py-1 rounded-lg bg-brand-lime hover:bg-brand-blueSoft text-slate-900 text-xs font-extrabold transition items-center gap-1.5">
                                        <i class="fa-solid fa-circle-plus text-[11px]"></i>
                                        <span>Tambah Foto Galeri</span>
                                    </button>
                                    <button id="gallery-layout-toggle" type="button" onclick="toggleGalleryLayoutMode()" class="px-2.5 py-1 rounded-lg bg-brand-blueLight hover:bg-brand-blueSoft text-slate-900 text-xs font-bold transition flex items-center gap-1.5">
                                        <i class="fa-solid fa-sliders text-[11px]"></i>
                                        <span id="gallery-layout-label">Mode Geser</span>
                                    </button>
                                </div>
                            </div>
                            <div id="gallery-album-filters" class="flex flex-wrap items-center gap-1.5 mb-3"></div>
                            <p class="text-[11px] text-slate-500 mb-3">Klik foto untuk memperbesar dan melihat keterangan lengkap dokumentasi.</p>
                            <div id="article-gallery-grid" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3.5"></div>
                        </div>

                        <!-- Topik & Bagikan -->
                        <div class="mt-8 pt-6 border-t border-brand-blueSoft/40 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                            <div class="flex flex-wrap items-center gap-2">
                                <span class="text-xs font-bold text-slate-700 mr-1"><i class="fa-solid fa-tags text-slate-500 mr-1"></i> Topik:</span>
                                <div id="article-tags" class="flex flex-wrap gap-1.5"></div>
                            </div>

                            <div class="flex items-center gap-2">
                                <span class="text-xs font-bold text-slate-700 mr-1">Bagikan:</span>
                                <button type="button" onclick="shareArticle('whatsapp')" aria-label="Bagikan ke WhatsApp" class="w-9 h-9 rounded-xl bg-brand-blueLight hover:bg-brand-lime text-slate-700 hover:text-slate-900 flex items-center justify-center transition">
                                    <i class="fa-brands fa-whatsapp text-base"></i>
                                </button>
                                <button type="button" onclick="shareArticle('facebook')" aria-label="Bagikan ke Facebook" class="w-9 h-9 rounded-xl bg-brand-blueLight hover:bg-brand-navy text-slate-700 hover:text-white flex items-center justify-center transition">
                                    <i class="fa-brands fa-facebook-f text-sm"></i>
                                </button>
                                <button type="button" onclick="shareArticle('twitter')" aria-label="Bagikan ke X" class="w-9 h-9 rounded-xl bg-brand-blueLight hover:bg-slate-800 text-slate-700 hover:text-white flex items-center justify-center transition">
                                    <i class="fa-brands fa-x-twitter text-sm"></i>
                                </button>
                                <button type="button" onclick="copyArticleLink()" aria-label="Salin Tautan" class="px-3 h-9 rounded-xl bg-brand-cream hover:bg-brand-blueLight text-slate-700 border border-brand-blueSoft/70 text-xs font-semibold flex items-center gap-1.5 transition">
                                    <i class="fa-solid fa-link"></i>
                                    <span>Salin Link</span>
                                </button>
                            </div>
                        </div>
                    </div>
                </article>

                <!-- Kotak Komentar -->
                <section class="bg-white rounded-2xl sm:rounded-3xl shadow-sm border border-brand-blueSoft/60 p-6 sm:p-8">
                    <div class="flex items-center justify-between mb-6">
                        <h3 class="font-heading font-bold text-xl text-slate-900 flex items-center gap-2.5">
                            <i class="fa-regular fa-comments text-slate-500"></i>
                            <span>Tanggapan &amp; Komentar Pembaca</span>
                        </h3>
                        <span class="px-3 py-1 rounded-full bg-brand-blueLight text-slate-800 text-xs font-bold">
                            <span id="comment-count">0</span> Komentar
                        </span>
                    </div>

                    <div id="comments-list" class="space-y-4 mb-8"></div>

                    <form onsubmit="handleAddComment(event)" class="pt-6 border-t border-brand-blueSoft/40 space-y-4">
                        <h4 class="font-heading font-bold text-base text-slate-900">Tulis Tanggapan Anda</h4>
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                            <div>
                                <label for="comment-name" class="block text-xs font-semibold text-slate-700 mb-1.5">Nama Lengkap *</label>
                                <input id="comment-name" type="text" required maxlength="80" placeholder="Contoh: Budi Santoso" class="w-full px-3.5 py-2.5 rounded-xl bg-brand-cream border border-brand-blueSoft/80 text-sm text-slate-800 focus:bg-white focus:outline-none focus:ring-2 focus:ring-brand-navy">
                            </div>
                            <div>
                                <label for="comment-role" class="block text-xs font-semibold text-slate-700 mb-1.5">Status / Keterangan</label>
                                <select id="comment-role" class="w-full px-3.5 py-2.5 rounded-xl bg-brand-cream border border-brand-blueSoft/80 text-sm text-slate-800 focus:bg-white focus:outline-none focus:ring-2 focus:ring-brand-navy">
                                    <option value="Orang Tua / Wali Murid">Orang Tua / Wali Murid</option>
                                    <option value="Siswa SMPN 6 Petarukan">Siswa SMPN 6 Petarukan</option>
                                    <option value="Alumni SMPN 6 Petarukan">Alumni SMPN 6 Petarukan</option>
                                    <option value="Guru / Tenaga Kependidikan">Guru / Tenaga Kependidikan</option>
                                    <option value="Masyarakat Umum">Masyarakat Umum</option>
                                </select>
                            </div>
                        </div>
                        <div>
                            <label for="comment-text" class="block text-xs font-semibold text-slate-700 mb-1.5">Isi Komentar (minimal 10 karakter) *</label>
                            <textarea id="comment-text" rows="3" required minlength="10" maxlength="600" placeholder="Sampaikan apresiasi, saran, atau tanggapan positif untuk SMP Negeri 6 Petarukan..." class="w-full px-3.5 py-2.5 rounded-xl bg-brand-cream border border-brand-blueSoft/80 text-sm text-slate-800 focus:bg-white focus:outline-none focus:ring-2 focus:ring-brand-navy"></textarea>
                        </div>
                        <button id="comment-submit-btn" type="submit" class="px-6 py-2.5 rounded-xl bg-brand-navy hover:bg-brand-navyDark text-white text-sm font-bold shadow-sm transition inline-flex items-center gap-2">
                            <i class="fa-solid fa-paper-plane text-xs text-brand-lime"></i>
                            <span>Kirim Komentar</span>
                        </button>
                    </form>
                </section>
            </div>

            <!-- KOLOM KANAN: SIDEBAR -->
            <aside class="lg:col-span-4 space-y-7 lg:sticky lg:top-24">
                
                <div class="bg-white rounded-2xl shadow-sm border border-brand-blueSoft/60 p-5">
                    <h3 class="font-heading font-bold text-sm uppercase tracking-wider text-slate-800 mb-3 flex items-center gap-2">
                        <i class="fa-solid fa-magnifying-glass text-slate-500"></i>
                        <span>Pencarian Berita</span>
                    </h3>
                    <form onsubmit="handleSearchSubmit(event, 'sidebar-search-input')" class="relative">
                        <input id="sidebar-search-input" type="text" placeholder="Ketik kata kunci berita..." class="w-full pl-4 pr-11 py-2.5 rounded-xl bg-brand-cream border border-brand-blueSoft/80 text-sm text-slate-800 focus:bg-white focus:outline-none focus:ring-2 focus:ring-brand-navy">
                        <button type="submit" aria-label="Cari" class="absolute right-1.5 top-1/2 -translate-y-1/2 w-8 h-8 rounded-lg bg-brand-navy hover:bg-brand-navyDark text-white flex items-center justify-center transition">
                            <i class="fa-solid fa-arrow-right text-xs"></i>
                        </button>
                    </form>
                </div>

                <div class="bg-white rounded-2xl shadow-sm border border-brand-blueSoft/60 p-5">
                    <div class="flex items-center justify-between gap-2 mb-3">
                        <h3 id="sidebar-news-heading" class="font-heading font-bold text-sm uppercase tracking-wider text-slate-800 flex items-center gap-2">
                            <span class="w-2 h-2 rounded-full bg-brand-lime ring-2 ring-brand-navy"></span>
                            <span>Berita Terbaru</span>
                        </h3>
                        <div id="admin-sidebar-controls" class="hidden items-center gap-1.5">
                            <button type="button" onclick="openBeritaModal()" class="px-2.5 py-1 rounded-lg bg-brand-lime hover:bg-brand-blueSoft text-slate-900 text-[11px] font-extrabold transition flex items-center gap-1 shadow-2xs">
                                <i class="fa-solid fa-plus text-[10px]"></i>
                                <span>Berita</span>
                            </button>
                            <button type="button" onclick="fetchArticlesFromApi(true)" title="Segarkan dari server" class="px-2 py-1 rounded-lg bg-brand-cream hover:bg-brand-blueLight text-slate-600 border border-brand-blueSoft/60 text-[10px] font-semibold transition">
                                Segarkan
                            </button>
                        </div>
                    </div>
                    <div id="admin-status-tabs" class="hidden items-center gap-1.5 mb-3 text-[11px] font-bold flex-wrap">
                        <button id="tab-status-published" type="button" onclick="setAdminListTab('published')" class="px-2.5 py-1 rounded-lg bg-brand-navy text-white transition">
                            Terbit (<span id="admin-published-count">0</span>)
                        </button>
                        <button id="tab-status-draft" type="button" onclick="setAdminListTab('draft')" class="px-2.5 py-1 rounded-lg bg-brand-cream hover:bg-brand-blueLight text-slate-700 border border-brand-blueSoft/60 transition">
                            Draf (<span id="admin-draft-count">0</span>)
                        </button>
                        <button id="tab-status-archived" type="button" onclick="setAdminListTab('archived')" class="px-2.5 py-1 rounded-lg bg-brand-cream hover:bg-brand-blueLight text-slate-700 border border-brand-blueSoft/60 transition">
                            Arsip (<span id="admin-archived-count">0</span>)
                        </button>
                    </div>
                    <div id="admin-tools-bar" class="hidden items-center gap-1.5 mb-3 text-[11px] font-bold flex-wrap">
                        <button type="button" onclick="openPasswordModal()" class="px-2.5 py-1 rounded-lg bg-brand-cream hover:bg-brand-blueLight text-slate-700 border border-brand-blueSoft/60 transition inline-flex items-center gap-1.5"><i class="fa-solid fa-key text-[10px]"></i><span>Kata Sandi</span></button>
                        <button type="button" data-admin-role-only onclick="openUsersModal()" class="px-2.5 py-1 rounded-lg bg-brand-cream hover:bg-brand-blueLight text-slate-700 border border-brand-blueSoft/60 transition hidden inline-flex items-center gap-1.5"><i class="fa-solid fa-users-gear text-[10px]"></i><span>Akun</span></button>
                        <button type="button" data-admin-role-only onclick="openActivityModal()" class="px-2.5 py-1 rounded-lg bg-brand-cream hover:bg-brand-blueLight text-slate-700 border border-brand-blueSoft/60 transition hidden inline-flex items-center gap-1.5"><i class="fa-solid fa-clock-rotate-left text-[10px]"></i><span>Log</span></button>
                        <button id="admin-backup-btn" type="button" data-admin-role-only onclick="downloadBackup()" class="px-2.5 py-1 rounded-lg bg-brand-cream hover:bg-brand-blueLight text-slate-700 border border-brand-blueSoft/60 transition hidden inline-flex items-center gap-1.5"><i class="fa-solid fa-download text-[10px]"></i><span>Backup</span></button>
                    </div>
                    <div id="latest-news-list" class="space-y-4">
                        <div class="p-4 rounded-xl bg-brand-cream border border-brand-blueSoft/50 text-xs text-slate-500 text-center">Memuat berita dari server...</div>
                    </div>
                    <div id="load-more-news-wrap" class="hidden mt-4"></div>
                </div>

                <div class="bg-white rounded-2xl shadow-sm border border-brand-blueSoft/60 p-5">
                    <div class="flex items-center justify-between mb-3.5">
                        <h3 class="font-heading font-bold text-sm uppercase tracking-wider text-slate-800 flex items-center gap-2">
                            <i class="fa-solid fa-layer-group text-slate-500"></i>
                            <span>Kategori Informasi</span>
                        </h3>
                        <button id="reset-category-btn" type="button" onclick="selectCategoryAccordion(null)" class="hidden text-[11px] font-bold text-slate-600 hover:text-slate-900 underline">
                            Tutup
                        </button>
                    </div>
                    <ul id="category-accordion-list" class="space-y-2 text-sm">
                        <li>
                            <button type="button" data-cat="Semua" onclick="selectCategoryAccordion('Semua')" class="cat-menu-btn w-full flex items-center justify-between px-3.5 py-2.5 rounded-xl bg-brand-cream hover:bg-brand-blueLight text-slate-700 hover:text-slate-900 font-medium transition">
                                <span class="flex items-center gap-2"><i class="fa-solid fa-chevron-right text-[10px] text-slate-500 transition-transform duration-200"></i> Semua Berita</span>
                                <span id="cat-count-all" class="px-2 py-0.5 rounded-md bg-white border border-brand-blueSoft/50 text-xs font-bold text-slate-700">0</span>
                            </button>
                            <div data-cat-panel="Semua" class="hidden mt-2 pl-2 space-y-2"></div>
                        </li>
                        <li>
                            <button type="button" data-cat="Kegiatan Siswa" onclick="selectCategoryAccordion('Kegiatan Siswa')" class="cat-menu-btn w-full flex items-center justify-between px-3.5 py-2.5 rounded-xl bg-brand-cream hover:bg-brand-blueLight text-slate-700 hover:text-slate-900 font-medium transition">
                                <span class="flex items-center gap-2"><i class="fa-solid fa-chevron-right text-[10px] text-slate-500 transition-transform duration-200"></i> Kegiatan &amp; Outing Class</span>
                                <span id="cat-count-kegiatan" class="px-2 py-0.5 rounded-md bg-white border border-brand-blueSoft/50 text-xs font-bold text-slate-700">0</span>
                            </button>
                            <div data-cat-panel="Kegiatan Siswa" class="hidden mt-2 pl-2 space-y-2"></div>
                        </li>
                        <li>
                            <button type="button" data-cat="Prestasi" onclick="selectCategoryAccordion('Prestasi')" class="cat-menu-btn w-full flex items-center justify-between px-3.5 py-2.5 rounded-xl bg-brand-cream hover:bg-brand-blueLight text-slate-700 hover:text-slate-900 font-medium transition">
                                <span class="flex items-center gap-2"><i class="fa-solid fa-chevron-right text-[10px] text-slate-500 transition-transform duration-200"></i> Prestasi &amp; Kejuaraan</span>
                                <span id="cat-count-prestasi" class="px-2 py-0.5 rounded-md bg-white border border-brand-blueSoft/50 text-xs font-bold text-slate-700">0</span>
                            </button>
                            <div data-cat-panel="Prestasi" class="hidden mt-2 pl-2 space-y-2"></div>
                        </li>
                        <li>
                            <button type="button" data-cat="Kurikulum" onclick="selectCategoryAccordion('Kurikulum')" class="cat-menu-btn w-full flex items-center justify-between px-3.5 py-2.5 rounded-xl bg-brand-cream hover:bg-brand-blueLight text-slate-700 hover:text-slate-900 font-medium transition">
                                <span class="flex items-center gap-2"><i class="fa-solid fa-chevron-right text-[10px] text-slate-500 transition-transform duration-200"></i> Kurikulum &amp; Projek P5</span>
                                <span id="cat-count-kurikulum" class="px-2 py-0.5 rounded-md bg-white border border-brand-blueSoft/50 text-xs font-bold text-slate-700">0</span>
                            </button>
                            <div data-cat-panel="Kurikulum" class="hidden mt-2 pl-2 space-y-2"></div>
                        </li>
                        <li>
                            <button type="button" data-cat="Pengumuman" onclick="selectCategoryAccordion('Pengumuman')" class="cat-menu-btn w-full flex items-center justify-between px-3.5 py-2.5 rounded-xl bg-brand-cream hover:bg-brand-blueLight text-slate-700 hover:text-slate-900 font-medium transition">
                                <span class="flex items-center gap-2"><i class="fa-solid fa-chevron-right text-[10px] text-slate-500 transition-transform duration-200"></i> Pengumuman &amp; SPMB</span>
                                <span id="cat-count-pengumuman" class="px-2 py-0.5 rounded-md bg-white border border-brand-blueSoft/50 text-xs font-bold text-slate-700">0</span>
                            </button>
                            <div data-cat-panel="Pengumuman" class="hidden mt-2 pl-2 space-y-2"></div>
                        </li>
                    </ul>
                </div>

                <div class="bg-white rounded-2xl shadow-sm border border-brand-blueSoft/60 p-5">
                    <h3 class="font-heading font-bold text-sm uppercase tracking-wider text-slate-800 mb-3.5 flex items-center gap-2">
                        <i class="fa-solid fa-circle-info text-slate-500"></i>
                        <span>Identitas Singkat Sekolah</span>
                    </h3>
                    <div class="grid grid-cols-2 gap-2.5 text-xs">
                        <div class="p-3 rounded-xl bg-brand-cream border border-brand-blueSoft/50">
                            <span class="text-slate-500 block mb-0.5">NPSN</span>
                            <strong class="text-slate-900 font-bold text-sm">20324256</strong>
                        </div>
                        <div class="p-3 rounded-xl bg-brand-goldLight border border-brand-lime">
                            <span class="text-slate-600 block mb-0.5">Akreditasi</span>
                            <strong class="text-slate-900 font-bold text-sm">A (Unggul)</strong>
                        </div>
                        <div class="p-3 rounded-xl bg-brand-cream border border-brand-blueSoft/50">
                            <span class="text-slate-500 block mb-0.5">Status</span>
                            <strong class="text-slate-900 font-bold text-sm">Negeri</strong>
                        </div>
                        <div class="p-3 rounded-xl bg-brand-blueLight border border-brand-blueSoft">
                            <span class="text-slate-600 block mb-0.5">Kurikulum</span>
                            <strong class="text-slate-900 font-bold text-sm">Merdeka</strong>
                        </div>
                    </div>
                    <button type="button" onclick="openInfoModal('visimisi')" class="mt-4 w-full py-2.5 px-4 rounded-xl bg-brand-blueLight hover:bg-brand-blueSoft text-slate-800 font-semibold text-xs transition flex items-center justify-center gap-2">
                        <i class="fa-solid fa-building-columns text-slate-600"></i>
                        <span>Lihat Profil Lengkap Sekolah</span>
                    </button>
                </div>

                <div id="banner-ppdb" class="rounded-2xl bg-gradient-to-br from-brand-navyDark via-brand-navy to-[#5673B3] text-white p-6 shadow-md relative overflow-hidden">
                    <div class="absolute -right-6 -bottom-6 w-32 h-32 rounded-full bg-brand-lime/25 blur-xl"></div>
                    <span class="inline-block px-2.5 py-1 rounded-md bg-brand-lime text-slate-900 text-[11px] font-extrabold uppercase tracking-wider mb-3">
                        SPMB / PPDB 2026/2027
                    </span>
                    <h3 class="font-heading font-extrabold text-xl leading-snug mb-2 text-white">
                        Penerimaan Murid Baru SMPN 6 Petarukan
                    </h3>
                    <p class="text-xs text-slate-100/95 leading-relaxed mb-5">
                        Bergabunglah bersama keluarga besar SMP Negeri 6 Petarukan! Tersedia Jalur Domisili, Afirmasi, Prestasi Akademik/Non-Akademik, dan Mutasi Orang Tua.
                    </p>
                    <div class="space-y-2">
                        <button type="button" onclick="openSpmbAnnouncement()" class="w-full py-2.5 px-4 rounded-xl bg-brand-lime hover:bg-brand-blueSoft text-slate-900 font-bold text-xs transition flex items-center justify-center gap-2 shadow">
                            <span>Baca Pengumuman SPMB</span>
                            <i class="fa-solid fa-arrow-right"></i>
                        </button>
                        <button type="button" onclick="openInfoModal('spmb')" class="w-full py-2 px-4 rounded-xl bg-white/15 hover:bg-white/25 text-white font-semibold text-xs transition">
                            Alur &amp; Syarat Pendaftaran
                        </button>
                    </div>
                </div>

            </aside>
        </div>
    </main>

    <!-- Modal Form Tambah / Edit Berita -->
    <div id="berita-input-modal" class="fixed inset-0 z-50 hidden bg-stone-950/65 backdrop-blur-xs flex items-center justify-center p-4 overflow-y-auto" onclick="closeBeritaModal()">
        <div class="bg-brand-cream w-full max-w-2xl rounded-2xl shadow-2xl border border-brand-blueSoft/70 overflow-hidden my-8" onclick="event.stopPropagation()">
            <div class="bg-gradient-to-r from-brand-navyDark via-brand-navy to-[#4E6BA8] px-6 py-5 text-white flex items-center justify-between">
                <div class="flex items-center gap-3">
                    <div class="w-10 h-10 rounded-xl bg-brand-lime text-slate-900 flex items-center justify-center shadow-sm">
                        <i id="berita-modal-icon" class="fa-solid fa-newspaper text-lg"></i>
                    </div>
                    <div>
                        <span class="text-[11px] uppercase tracking-wider font-bold text-brand-lime">Panel Admin Publikasi</span>
                        <h3 id="berita-modal-title" class="font-heading font-extrabold text-xl text-white">Tambah Berita Baru SMPN 6 Petarukan</h3>
                    </div>
                </div>
                <button type="button" onclick="closeBeritaModal()" class="w-9 h-9 rounded-xl bg-white/15 hover:bg-brand-lime hover:text-slate-900 text-white flex items-center justify-center transition" aria-label="Tutup Form Berita">
                    <i class="fa-solid fa-xmark text-lg"></i>
                </button>
            </div>

            <form onsubmit="handleSaveBeritaSubmit(event)" class="p-6 sm:p-7 space-y-4 text-sm bg-brand-cream max-h-[80vh] overflow-y-auto">
                <div>
                    <label for="new-berita-title" class="block font-bold text-slate-800 mb-1">Judul Berita *</label>
                    <input id="new-berita-title" type="text" required placeholder="Contoh: Kegiatan Class Meeting SMPN 6 Petarukan..." class="w-full px-3.5 py-2.5 rounded-xl bg-white border border-brand-blueSoft text-slate-800 focus:outline-none focus:ring-2 focus:ring-brand-navy">
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-4 gap-3.5">
                    <div>
                        <label for="new-berita-category" class="block font-bold text-slate-800 mb-1">Kategori *</label>
                        <select id="new-berita-category" required class="w-full px-3 py-2.5 rounded-xl bg-white border border-brand-blueSoft text-slate-800 focus:outline-none focus:ring-2 focus:ring-brand-navy">
                            <option value="Kegiatan Siswa">Kegiatan Siswa</option>
                            <option value="Prestasi">Prestasi</option>
                            <option value="Kurikulum">Kurikulum &amp; P5</option>
                            <option value="Pengumuman">Pengumuman</option>
                        </select>
                    </div>
                    <div>
                        <label for="new-berita-status" class="block font-bold text-slate-800 mb-1">Status *</label>
                        <select id="new-berita-status" class="w-full px-3 py-2.5 rounded-xl bg-white border border-brand-blueSoft text-slate-800 focus:outline-none focus:ring-2 focus:ring-brand-navy">
                            <option value="published">Terbit (Publik)</option>
                            <option value="draft">Simpan sebagai Draft</option>
                        </select>
                    </div>
                    <div>
                        <label for="new-berita-subbadge" class="block font-bold text-slate-800 mb-1">Sub-Label</label>
                        <input id="new-berita-subbadge" type="text" placeholder="Contoh: Ekstrakurikuler" class="w-full px-3.5 py-2.5 rounded-xl bg-white border border-brand-blueSoft text-slate-800 focus:outline-none focus:ring-2 focus:ring-brand-navy">
                    </div>
                    <div>
                        <label for="new-berita-date" class="block font-bold text-slate-800 mb-1">Tanggal *</label>
                        <input id="new-berita-date" type="text" required value="Kamis, 10 Desember 2026" class="w-full px-3.5 py-2.5 rounded-xl bg-white border border-brand-blueSoft text-slate-800 focus:outline-none focus:ring-2 focus:ring-brand-navy">
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5">
                    <div>
                        <label for="new-berita-author" class="block font-bold text-slate-800 mb-1">Penulis *</label>
                        <input id="new-berita-author" type="text" required value="Tim Jurnalistik &amp; Humas SMPN 6 Petarukan" class="w-full px-3.5 py-2.5 rounded-xl bg-white border border-brand-blueSoft text-slate-800 focus:outline-none focus:ring-2 focus:ring-brand-navy">
                    </div>
                    <div>
                        <label for="new-berita-tags" class="block font-bold text-slate-800 mb-1">Topik / Tags (pisahkan koma)</label>
                        <input id="new-berita-tags" type="text" placeholder="SMPN 6 Petarukan, Kegiatan Sekolah" class="w-full px-3.5 py-2.5 rounded-xl bg-white border border-brand-blueSoft text-slate-800 focus:outline-none focus:ring-2 focus:ring-brand-navy">
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5">
                    <div>
                        <label for="new-berita-image" class="block font-bold text-slate-800 mb-1">Unggah Foto ke Server (JPG/PNG/WEBP, maks 2,5 MB/file)</label>
                        <input id="new-berita-image" type="file" multiple accept=".jpg,.jpeg,.png,.webp" onchange="handleDraftGalleryFilesChange(event)" class="w-full px-3 py-2 rounded-xl bg-white border border-brand-blueSoft text-xs text-slate-700">
                    </div>
                    <div>
                        <label for="new-berita-caption" class="block font-bold text-slate-800 mb-1">Keterangan Foto Utama (Caption)</label>
                        <input id="new-berita-caption" type="text" placeholder="Deskripsi singkat foto dokumentasi" class="w-full px-3.5 py-2.5 rounded-xl bg-white border border-brand-blueSoft text-slate-800 focus:outline-none focus:ring-2 focus:ring-brand-navy">
                    </div>
                </div>

                <div class="p-3.5 rounded-xl bg-white border border-brand-blueSoft/60">
                    <div class="flex items-center justify-between mb-2">
                        <span class="text-xs font-bold text-slate-800">Daftar Foto Galeri Berita (<span id="form-gallery-count">0</span>)</span>
                        <span class="text-[11px] text-slate-500">Foto pertama otomatis jadi foto utama</span>
                    </div>
                    <div id="form-gallery-preview-list" class="grid grid-cols-2 sm:grid-cols-4 gap-2.5"></div>
                </div>

                <div>
                    <label for="new-berita-body" class="block font-bold text-slate-800 mb-1">Isi Berita *</label>
                    <textarea id="new-berita-body" rows="5" required placeholder="Tulis isi berita di sini. Pisahkan paragraf dengan Enter..." class="w-full px-3.5 py-2.5 rounded-xl bg-white border border-brand-blueSoft text-slate-800 focus:outline-none focus:ring-2 focus:ring-brand-navy"></textarea>
                </div>

                <div class="pt-2 flex justify-end gap-2.5 border-t border-brand-blueSoft/40">
                    <button type="button" onclick="closeBeritaModal()" class="px-4 py-2.5 rounded-xl bg-white hover:bg-brand-blueLight border border-brand-blueSoft text-slate-800 font-semibold transition">
                        Batal
                    </button>
                    <button id="berita-submit-btn" type="submit" class="px-5 py-2.5 rounded-xl bg-brand-navy hover:bg-brand-navyDark text-white font-bold shadow-sm transition flex items-center gap-2">
                        <i class="fa-solid fa-floppy-disk text-xs text-brand-lime"></i>
                        <span id="berita-submit-label">Upload</span>
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- 5. FOOTER -->
    <footer id="footer" class="bg-brand-navyDark text-slate-300 mt-10 mb-0 border-t-4 border-brand-lime">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-12 lg:py-16">
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-12 gap-8 lg:gap-10">
                
                <div class="lg:col-span-4 space-y-4">
                    <div class="flex items-center gap-3">
                        <div class="w-12 h-12 rounded-xl bg-white flex items-center justify-center border border-brand-lime p-1 shrink-0">
                            <img src="{{ asset('logo smpn6.jpeg') }}"
                                 onerror="this.onerror=null;this.src='https://placehold.co/96x96/FDFDF5/1E293B?text=SMPN+6';"
                                 alt="Logo SMP Negeri 6 Petarukan"
                                 class="w-full h-full object-contain">
                        </div>
                        <div>
                            <h4 class="font-heading font-extrabold text-lg text-white">SMP NEGERI 6 PETARUKAN</h4>
                            <p class="text-xs text-brand-lime font-medium">Kabupaten Pemalang, Jawa Tengah</p>
                        </div>
                    </div>
                    <p class="text-sm text-slate-300 leading-relaxed">
                        Lembaga pendidikan menengah pertama negeri di Kecamatan Petarukan yang berkomitmen mewujudkan peserta didik unggul dalam prestasi, berkarakter Profil Pelajar Pancasila, dan berwawasan lingkungan (Adiwiyata).
                    </p>
                    <div class="flex items-center gap-3 pt-2">
                        <a href="https://www.instagram.com/smpnegeri6petarukan?dmpr=MWZva3p6Y2x5NGlldA==" target="_blank" rel="noopener noreferrer" aria-label="Instagram" class="w-9 h-9 rounded-xl bg-white/10 hover:bg-brand-lime hover:text-slate-900 text-white flex items-center justify-center transition">
                            <i class="fa-brands fa-instagram"></i>
                        </a>
                        <a href="https://www.youtube.com" target="_blank" rel="noopener noreferrer" aria-label="YouTube" class="w-9 h-9 rounded-xl bg-white/10 hover:bg-brand-lime hover:text-slate-900 text-white flex items-center justify-center transition">
                            <i class="fa-brands fa-youtube"></i>
                        </a>
                        <a href="https://www.facebook.com" target="_blank" rel="noopener noreferrer" aria-label="Facebook" class="w-9 h-9 rounded-xl bg-white/10 hover:bg-brand-lime hover:text-slate-900 text-white flex items-center justify-center transition">
                            <i class="fa-brands fa-facebook-f"></i>
                        </a>
                        <a href="https://www.tiktok.com" target="_blank" rel="noopener noreferrer" aria-label="TikTok" class="w-9 h-9 rounded-xl bg-white/10 hover:bg-brand-lime hover:text-slate-900 text-white flex items-center justify-center transition">
                            <i class="fa-brands fa-tiktok"></i>
                        </a>
                    </div>
                </div>

                <div class="lg:col-span-3 space-y-3">
                    <h4 class="font-heading font-bold text-white text-sm uppercase tracking-wider">Tautan Pendidikan</h4>
                    <ul class="space-y-2.5 text-sm text-slate-300">
                        <li><a href="https://www.kemendikdasmen.go.id" target="_blank" rel="noopener noreferrer" class="hover:text-brand-lime transition flex items-center gap-2"><i class="fa-solid fa-up-right-from-square text-[10px] text-brand-blueSoft"></i> Kemendikdasmen RI</a></li>
                        <li><a href="https://dindikpora.pemalangkab.go.id/" target="_blank" rel="noopener noreferrer" class="hover:text-brand-lime transition flex items-center gap-2"><i class="fa-solid fa-up-right-from-square text-[10px] text-brand-blueSoft"></i> Dindikpora Kab. Pemalang</a></li>
                        <li><a href="https://guru.kemendikdasmen.go.id/home" target="_blank" rel="noopener noreferrer" class="hover:text-brand-lime transition flex items-center gap-2"><i class="fa-solid fa-up-right-from-square text-[10px] text-brand-blueSoft"></i> Ruang GTK &amp; Kurikulum</a></li>
                        <li><a href="https://nisn.data.kemdikbud.go.id" target="_blank" rel="noopener noreferrer" class="hover:text-brand-lime transition flex items-center gap-2"><i class="fa-solid fa-up-right-from-square text-[10px] text-brand-blueSoft"></i> Cek Data NISN Siswa</a></li>
                        <li><a href="https://referensi.data.kemdikbud.go.id/npsn/20324256" target="_blank" rel="noopener noreferrer" class="hover:text-brand-lime transition flex items-center gap-2"><i class="fa-solid fa-up-right-from-square text-[10px] text-brand-blueSoft"></i> Profil NPSN 20324256</a></li>
                        <li><a href="https://dindikpora.pemalangkab.go.id/" target="_blank" rel="noopener noreferrer" class="hover:text-brand-lime transition flex items-center gap-2"><i class="fa-solid fa-up-right-from-square text-[10px] text-brand-lime"></i> Portal SPMB Kab. Pemalang</a></li>
                    </ul>
                </div>

                <div class="lg:col-span-2 space-y-3">
                    <h4 class="font-heading font-bold text-white text-sm uppercase tracking-wider">Menu Portal</h4>
                    <ul class="space-y-2.5 text-sm text-slate-300">
                        <li><a href="#beranda-hero" class="hover:text-brand-lime transition">Beranda</a></li>
                        <li><button type="button" onclick="openInfoModal('visimisi')" class="hover:text-brand-lime transition text-left">Visi &amp; Misi</button></li>
                        <li><button type="button" onclick="openInfoModal('ekskul')" class="hover:text-brand-lime transition text-left">Ekstrakurikuler</button></li>
                        <li><a href="#galeri-mini" class="hover:text-brand-lime transition">Galeri Foto</a></li>
                        <li><button type="button" onclick="openInfoModal('spmb')" class="hover:text-brand-lime transition text-left">Info SPMB</button></li>
                    </ul>
                </div>

                <div class="lg:col-span-3 space-y-3">
                    <h4 class="font-heading font-bold text-white text-sm uppercase tracking-wider">Alamat &amp; Kontak</h4>
                    <ul class="space-y-3 text-sm text-slate-300">
                        <li>
                            <a href="https://maps.google.com/?q=SMP+Negeri+6+Petarukan+Widodaren+Pemalang" target="_blank" rel="noopener noreferrer" class="flex items-start gap-2.5 hover:text-brand-lime transition">
                                <i class="fa-solid fa-location-dot text-brand-lime mt-1"></i>
                                <span>Widodaren, Kec. Petarukan, Kabupaten Pemalang, Jawa Tengah 52362</span>
                            </a>
                        </li>
                        <li>
                            <a href="tel:+62284327890" class="flex items-center gap-2.5 hover:text-brand-lime transition">
                                <i class="fa-solid fa-phone text-brand-lime"></i>
                                <span>(0284) 327890</span>
                            </a>
                        </li>
                        <li>
                            <a href="mailto:info@smpn6petarukan.sch.id" class="flex items-center gap-2.5 hover:text-brand-lime transition">
                                <i class="fa-solid fa-envelope text-brand-lime"></i>
                                <span>info@smpn6petarukan.sch.id</span>
                            </a>
                        </li>
                    </ul>
                    <div class="pt-1">
                        <a href="https://maps.google.com/?q=SMP+Negeri+6+Petarukan+Widodaren+Pemalang" target="_blank" rel="noopener noreferrer" 
                           class="block rounded-xl overflow-hidden border border-brand-blueSoft/40 hover:border-brand-lime transition relative group bg-white/10 p-3">
                            <div class="flex items-center justify-between">
                                <div class="flex items-center gap-2.5">
                                    <div class="w-8 h-8 rounded-lg bg-brand-blueSoft/25 text-brand-lime flex items-center justify-center">
                                        <i class="fa-solid fa-map-location-dot"></i>
                                    </div>
                                    <div>
                                        <p class="text-xs font-bold text-white group-hover:text-brand-lime transition">Peta Lokasi SMPN 6 Petarukan</p>
                                        <p class="text-[11px] text-slate-300">Widodaren, Kec. Petarukan, Kab. Pemalang</p>
                                    </div>
                                </div>
                                <i class="fa-solid fa-arrow-up-right-from-square text-xs text-slate-300 group-hover:text-brand-lime"></i>
                            </div>
                        </a>
                    </div>
                </div>
            </div>

            <div class="mt-12 pt-6 border-t border-white/15 flex flex-col sm:flex-row items-center justify-between gap-4 text-xs text-slate-400">
                <p>&copy; 2026 SMP Negeri 6 Petarukan, Kabupaten Pemalang. Hak Cipta Dilindungi Undang-Undang.</p>
                <div class="flex items-center gap-3">
                    <span>Dikelola oleh <span class="text-slate-200 font-medium">Tim Jurnalistik, Humas &amp; IT SMPN 6 Petarukan</span></span>
                    <button id="admin-toggle-btn" type="button" onclick="handleAdminToggleClick()" class="px-2.5 py-1 rounded-md bg-white/10 hover:bg-brand-lime hover:text-slate-900 text-slate-200 font-semibold transition">
                        Mode Admin
                    </button>
                </div>
            </div>
        </div>
    </footer>

    <!-- JAVASCRIPT TERINTEGRASI API LARAVEL -->
    <script>
        const API_BASE = '/api';
        const CSRF_TOKEN = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
        const INITIAL_ARTICLE_SLUG = {{ \Illuminate\Support\Js::from($article?->slug) }};

        async function apiRequest(endpoint, options = {}) {
            const headers = {
                'Accept': 'application/json',
                'X-CSRF-TOKEN': CSRF_TOKEN,
                ...(options.headers || {})
            };

            const isFormData = options.body instanceof FormData;
            if (!isFormData && options.body && !headers['Content-Type']) {
                headers['Content-Type'] = 'application/json';
            }

            const response = await fetch(`${API_BASE}${endpoint}`, {
                credentials: 'same-origin',
                ...options,
                headers
            });

            const contentType = response.headers.get('content-type') || '';
            const payload = contentType.includes('application/json')
                ? await response.json()
                : { message: await response.text() };

            if (response.status === 419) {
                showToast('Sesi halaman kedaluwarsa. Halaman dimuat ulang...');
                setTimeout(() => window.location.reload(), 1500);
            } else if (response.status === 401 && isAdminMode && !endpoint.startsWith('/admin/login')) {
                isAdminMode = false;
                currentUser = null;
                applyAdminModeUI();
                showToast('Sesi login berakhir. Silakan masuk lagi.');
            }

            if (!response.ok) {
                const firstError = payload.errors
                    ? Object.values(payload.errors).flat()[0]
                    : null;
                throw new Error(firstError || payload.message || `Gagal memproses permintaan (${response.status})`);
            }

            return payload;
        }

        function syncBodyScrollLock() {
            const modalIds = [
                'lightbox-modal',
                'info-modal',
                'admin-login-modal',
                'gallery-upload-modal',
                'password-modal',
                'users-modal',
                'activity-modal',
                'berita-input-modal',
                'header-search-modal',
                'confirm-action-modal'
            ];
            const anyOpen = modalIds.some(id => {
                const el = document.getElementById(id);
                return el && !el.classList.contains('hidden');
            });
            document.body.style.overflowY = anyOpen ? 'hidden' : 'auto';
        }

        let hoveredNavElement = null;

        function setNavElementHighlight(el, active) {
            if (!el) return;
            el.classList.toggle('bg-brand-blueLight/80', active);
            el.classList.toggle('text-slate-900', active);
        }

        function getCurrentScrollSectionId() {
            const sections = ['beranda-hero', 'artikel-konten', 'galeri-mini', 'footer'];
            const offset = 150;
            let activeId = 'beranda-hero';

            sections.forEach(id => {
                const sec = document.getElementById(id);
                if (!sec) return;
                const rect = sec.getBoundingClientRect();
                if (rect.top <= offset) {
                    activeId = id;
                }
            });
            return activeId;
        }

        function refreshNavActiveHighlight() {
            const allLinks = document.querySelectorAll('#main-nav .nav-item-link');
            allLinks.forEach(el => setNavElementHighlight(el, false));

            if (hoveredNavElement) {
                setNavElementHighlight(hoveredNavElement, true);
                return;
            }

            const currentSec = getCurrentScrollSectionId();
            const matchedLink = document.querySelector(`#main-nav .nav-item-link[data-nav-target="${currentSec}"]`);
            if (matchedLink) {
                setNavElementHighlight(matchedLink, true);
            }
        }

        function initDynamicNavHighlight() {
            const nav = document.getElementById('main-nav');
            if (!nav) return;

            nav.querySelectorAll('[data-nav-group]').forEach(group => {
                const trigger = group.querySelector('.nav-item-link');
                if (!trigger) return;
                group.addEventListener('mouseenter', () => {
                    hoveredNavElement = trigger;
                    refreshNavActiveHighlight();
                });
                group.addEventListener('mouseleave', () => {
                    if (hoveredNavElement === trigger) hoveredNavElement = null;
                    refreshNavActiveHighlight();
                });
            });

            nav.querySelectorAll('.nav-item-link[data-nav-target]').forEach(link => {
                link.addEventListener('mouseenter', () => {
                    hoveredNavElement = link;
                    refreshNavActiveHighlight();
                });
                link.addEventListener('mouseleave', () => {
                    if (hoveredNavElement === link) hoveredNavElement = null;
                    refreshNavActiveHighlight();
                });
            });

            window.addEventListener('scroll', refreshNavActiveHighlight, { passive: true });
            refreshNavActiveHighlight();
        }

        function jumpToArticleSource(indexOrId) {
            const pubList = getPublishedArticles();
            const target = articlesData.find(a => a.id === indexOrId) || pubList[indexOrId] || pubList[0];
            if (!target) return;
            loadArticle(target.id);
            const articleEl = document.getElementById('artikel-konten');
            if (articleEl) {
                const headerOffset = 96;
                const targetY = articleEl.getBoundingClientRect().top + window.scrollY - headerOffset;
                window.scrollTo({
                    top: Math.max(0, targetY),
                    behavior: 'smooth'
                });
            }
        }

        function openSpmbAnnouncement() {
            const pubList = getPublishedArticles();
            const spmbArt = pubList.find(a => a.category === 'Pengumuman' || a.title.toLowerCase().includes('spmb'));
            if (spmbArt) {
                jumpToArticleSource(spmbArt.id);
            } else {
                openInfoModal('spmb');
            }
        }

        const heroSlidesData = [
            {
                title: "Dari Sekolah Menuju Masa Depan Gemilang",
                subtitle: "Dididik dengan disiplin, dibekali karakter Profil Pelajar Pancasila, dan diarahkan meraih prestasi nyata. SMP Negeri 6 Petarukan, tempat siswa bertumbuh menjadi insan siap masa depan.",
                ctaText: "Pendaftaran",
                image: "/Gambar/IMG_0009.JPG",
                action: () => openInfoModal('spmb')
            },
            {
                title: "Semarak Kegiatan &amp; Lomba Siswa di Lapangan",
                subtitle: "Membangun kekompakan, sportivitas, dan kreativitas warga sekolah melalui beragam kegiatan kesiswaan dan jurnalistik di SMP Negeri 6 Petarukan.",
                ctaText: "Lihat Kegiatan",
                image: "/Gambar/DSC04281.JPG",
                action: () => jumpToArticleSource(0)
            },
            {
                title: "Eksplorasi Karier &amp; Praktik Baik Pendidikan",
                subtitle: "Membuka wawasan peserta didik melalui program Outing Class dan Projek Penguatan Profil Pelajar Pancasila (P5) yang kontekstual dan inspiratif.",
                ctaText: "Baca Berita Utama",
                image: "/Gambar/IMG_0009.JPG",
                action: () => jumpToArticleSource(1)
            },
            {
                title: "Sekolah Adiwiyata Berwawasan Lingkungan",
                subtitle: "Menciptakan ekosistem belajar yang asri, bersih, ramah anak, dan menumbuhkan kepedulian generasi muda terhadap kelestarian lingkungan Pemalang.",
                ctaText: "Profil Sekolah",
                image: "/Gambar/IMG_0003.JPG",
                action: () => openInfoModal('visimisi')
            },
            {
                title: "Keluarga Besar Guru &amp; Tenaga Kependidikan",
                subtitle: "Bersama membimbing, meneladani, dan menginspirasi peserta didik SMP Negeri 6 Petarukan meraih prestasi dan karakter unggul.",
                ctaText: "Struktur Sekolah",
                image: "/Gambar/WhatsApp Image 2026-12-09 at 11.12.50.jpeg",
                action: () => openInfoModal('struktur')
            }
        ];

        let currentHeroSlide = 0;
        let heroAutoSlideTimer = null;

        function renderHeroSlide(index) {
            const slide = heroSlidesData[index];
            if (!slide) return;
            currentHeroSlide = index;

            const heroImg = document.getElementById('hero-bg-img');
            heroImg.onerror = function () {
                this.onerror = null;
                this.src = 'https://placehold.co/1600x700/3D568F/FDFDF5?text=SMP+Negeri+6+Petarukan';
            };
            heroImg.src = slide.image;

            document.getElementById('hero-title').innerHTML = slide.title;
            document.getElementById('hero-subtitle').innerHTML = slide.subtitle;
            const ctaBtn = document.getElementById('hero-cta-btn');
            ctaBtn.innerText = slide.ctaText;
            ctaBtn.onclick = slide.action;

            const dotsContainer = document.getElementById('hero-dots');
            if (dotsContainer) {
                const dots = dotsContainer.querySelectorAll('button');
                dots.forEach((dot, idx) => {
                    dot.className = idx === index
                        ? 'w-3 h-3 rounded-full bg-brand-lime transition scale-110'
                        : 'w-3 h-3 rounded-full bg-white/55 hover:bg-white/85 transition';
                });
            }
        }

        function nextHeroSlide() {
            renderHeroSlide((currentHeroSlide + 1) % heroSlidesData.length);
            resetHeroAutoSlide();
        }

        function prevHeroSlide() {
            renderHeroSlide((currentHeroSlide - 1 + heroSlidesData.length) % heroSlidesData.length);
            resetHeroAutoSlide();
        }

        function goToHeroSlide(index) {
            renderHeroSlide(index);
            resetHeroAutoSlide();
        }

        function resetHeroAutoSlide() {
            if (heroAutoSlideTimer) clearInterval(heroAutoSlideTimer);
            heroAutoSlideTimer = setInterval(() => {
                renderHeroSlide((currentHeroSlide + 1) % heroSlidesData.length);
            }, 6000);
        }

        let isAdminMode = false;
        let adminListTab = 'published';
        let pendingConfirmAction = null;
        let articlesData = [];
        const commentsByArticle = {};
        let currentArticleId = null;
        let currentArticleSlug = null;
        let currentUser = null;
        let articleListOffset = 0;
        let articleMeta = { total: 0, has_more: false, counts: null };
        let extraArticles = [];
        let initialSlugHandled = false;
        let urlSyncEnabled = false;
        const ARTICLE_PAGE_SIZE = 30;
        let activeAccordionCategory = null;

        function getPublishedArticles() {
            return articlesData.filter(a => !a.isArchived && !a.isDraft);
        }

        function getDraftArticles() {
            return articlesData.filter(a => !a.isArchived && Boolean(a.isDraft));
        }

        function getArchivedArticles() {
            return articlesData.filter(a => Boolean(a.isArchived));
        }

        function canPublicViewArticle(article) {
            return Boolean(article && !article.isArchived && !article.isDraft);
        }

        function renderNavBeritaDropdown() {
            const dropdown = document.getElementById('nav-berita-dropdown');
            if (!dropdown) return;
            const pub = getPublishedArticles().slice(0, 5);
            if (pub.length === 0) {
                dropdown.innerHTML = `<span class="block px-4 py-2 text-slate-400">Belum ada berita terbit</span>`;
                return;
            }
            dropdown.innerHTML = pub.map(item => `
                <button type="button" onclick="jumpToArticleSource(${item.id})" class="w-full text-left px-4 py-2.5 hover:bg-brand-blueLight hover:text-slate-900 line-clamp-1">
                    ${escapeHtml(item.subbadge || item.title)}
                </button>
            `).join('');
        }

        function normalizeArticle(item) {
            return {
                id: Number(item.id),
                slug: item.slug || '',
                isDraft: Boolean(item.isDraft ?? item.is_draft),
                isArchived: Boolean(item.isArchived ?? item.is_archived),
                category: item.category || 'Kegiatan Siswa',
                subbadge: item.subbadge || item.category || 'Informasi',
                title: item.title || '',
                author: item.author || 'Tim Jurnalistik & Humas SMPN 6 Petarukan',
                date: item.date || item.date_label || '',
                readTime: item.readTime || item.read_time || '3 menit baca',
                image: item.image || '/Gambar/DSC04281.JPG',
                thumb: item.thumb || item.image || '/Gambar/DSC04281.JPG',
                caption: item.caption || item.title || '',
                tags: Array.isArray(item.tags) ? item.tags : [],
                commentCount: Number(item.commentCount || 0),
                gallery: Array.isArray(item.gallery) ? item.gallery : [],
                bodyHtml: '',
                detailLoaded: false,
                detailPromise: null
            };
        }

        function mapComment(c) {
            return {
                id: String(c.id),
                initials: c.initials || (c.name || 'SM').split(/\s+/).map(n => n[0] || '').join('').substring(0, 2).toUpperCase() || 'SM',
                name: c.name || 'Pengunjung',
                role: c.role || 'Masyarakat Umum',
                time: c.time || c.created_at || '',
                text: c.text || ''
            };
        }

        function findArticle(id) {
            return articlesData.find(a => a.id === id) || extraArticles.find(a => a.id === id) || null;
        }

        function applyArticleDetail(article, detail) {
            article.bodyHtml = detail.bodyHtml || '';
            if (Array.isArray(detail.gallery)) article.gallery = detail.gallery;
            commentsByArticle[article.id] = (Array.isArray(detail.comments) ? detail.comments : []).map(mapComment);
            article.commentCount = commentsByArticle[article.id].length;
            article.detailLoaded = true;
        }

        async function fetchArticleBySlug(slug) {
            try {
                const detail = await apiRequest(`/articles/${encodeURIComponent(slug)}`, { method: 'GET' });
                const article = normalizeArticle(detail);
                applyArticleDetail(article, detail);
                return article;
            } catch (err) {
                return null;
            }
        }

        function ensureArticleDetail(article) {
            if (article.detailLoaded) return Promise.resolve();
            if (!article.detailPromise) {
                article.detailPromise = (async () => {
                    try {
                        const detail = await apiRequest(`/articles/${encodeURIComponent(article.slug)}`, { method: 'GET' });
                        applyArticleDetail(article, detail);
                        if (currentArticleId === article.id) {
                            renderArticleBody(article);
                            renderCommentsSection();
                        }
                    } catch (err) {
                        showToast(err.message || 'Gagal memuat isi berita.');
                    } finally {
                        article.detailPromise = null;
                    }
                })();
            }
            return article.detailPromise;
        }

        function renderArticleBody(article) {
            document.getElementById('article-body').innerHTML = article.detailLoaded
                ? article.bodyHtml
                : `<p class="text-slate-400">Memuat isi berita...</p>`;
        }

        function syncArticleUrl(article) {
            if (!urlSyncEnabled) return;
            const hasPublicUrl = Boolean(article.slug) && !article.isDraft && !article.isArchived;
            const target = hasPublicUrl ? `/berita/${article.slug}` : '/';
            if (window.location.pathname !== target) {
                history.replaceState(null, '', target);
            }
            document.title = `${article.title} - SMP Negeri 6 Petarukan`;
        }

        function renderLoadMoreButton() {
            const wrap = document.getElementById('load-more-news-wrap');
            if (!wrap) return;
            const show = Boolean(articleMeta.has_more);
            wrap.classList.toggle('hidden', !show);
            wrap.innerHTML = show
                ? `<button id="load-more-news-btn" type="button" onclick="loadMoreArticles()" class="w-full px-3 py-2 rounded-xl bg-brand-cream hover:bg-brand-blueLight border border-brand-blueSoft/60 text-xs font-bold text-slate-700 transition">Muat berita lainnya</button>`
                : '';
        }

        async function loadMoreArticles() {
            const btn = document.getElementById('load-more-news-btn');
            if (btn) {
                btn.disabled = true;
                btn.innerText = 'Memuat...';
            }
            try {
                const response = await apiRequest(`/articles?limit=${ARTICLE_PAGE_SIZE}&offset=${articleListOffset}`, { method: 'GET' });
                const list = Array.isArray(response) ? response : (response.data || []);
                articleMeta = response.meta || articleMeta;
                list.forEach(item => {
                    if (!articlesData.some(a => a.id === Number(item.id))) {
                        articlesData.push(normalizeArticle(item));
                    }
                });
                articleListOffset += list.length;
                renderNavBeritaDropdown();
                renderLatestNewsSidebar();
                renderGallerySection();
            } catch (err) {
                showToast(err.message || 'Gagal memuat berita lainnya.');
                renderLoadMoreButton();
            }
        }

        async function fetchArticlesFromApi(showFeedback = false) {
            try {
                const limit = Math.min(100, Math.max(ARTICLE_PAGE_SIZE, articleListOffset));
                const response = await apiRequest(`/articles?limit=${limit}&offset=0`, { method: 'GET' });
                const list = Array.isArray(response) ? response : (response.data || []);

                articleMeta = response.meta || { total: list.length, has_more: false, counts: null };
                articlesData = list.map(normalizeArticle);
                articleListOffset = articlesData.length;
                extraArticles = [];
                Object.keys(commentsByArticle).forEach(k => delete commentsByArticle[k]);

                renderNavBeritaDropdown();

                if (!initialSlugHandled) {
                    initialSlugHandled = true;
                    if (INITIAL_ARTICLE_SLUG) {
                        const initial = articlesData.find(a => a.slug === INITIAL_ARTICLE_SLUG)
                            || await fetchArticleBySlug(INITIAL_ARTICLE_SLUG);
                        if (initial) {
                            if (!articlesData.some(a => a.id === initial.id)) extraArticles.push(initial);
                            currentArticleId = initial.id;
                        }
                    }
                }

                let activeArticle = findArticle(currentArticleId);
                if (!activeArticle && currentArticleId !== null && currentArticleSlug) {
                    const kept = await fetchArticleBySlug(currentArticleSlug);
                    if (kept) {
                        extraArticles.push(kept);
                        activeArticle = kept;
                    }
                }

                const activeExists = Boolean(activeArticle && (isAdminMode || canPublicViewArticle(activeArticle)));
                if (!activeExists) {
                    const firstVisible = getPublishedArticles()[0] || (isAdminMode ? articlesData[0] : null);
                    currentArticleId = firstVisible ? firstVisible.id : null;
                }

                if (currentArticleId !== null) {
                    loadArticle(currentArticleId);
                } else {
                    renderEmptyArticleState();
                }

                if (showFeedback) {
                    showToast('Data berita berhasil disinkronkan dengan server.');
                }
            } catch (err) {
                showToast(err.message || 'Gagal memuat berita dari server Laravel.');
                document.getElementById('latest-news-list').innerHTML = `
                    <div class="p-4 rounded-xl bg-rose-50 border border-rose-200 text-xs text-rose-700 text-center">
                        Gagal terhubung ke API server. Pastikan endpoint <code>/api/articles</code> aktif.
                    </div>
                `;
            }
        }

        function renderEmptyArticleState() {
            document.getElementById('breadcrumb-title').innerText = 'Belum Ada Berita';
            document.getElementById('article-title').innerText = 'Belum Ada Berita Diterbitkan';
            document.getElementById('article-body').innerHTML = `<p class="text-slate-600">Belum ada artikel berita yang tersedia saat ini. Admin sekolah dapat masuk melalui tombol <strong>Mode Admin</strong> di bagian bawah halaman untuk menerbitkan berita baru.</p>`;
            renderLatestNewsSidebar();
            renderGallerySection();
            renderArticleAdminActions();
            renderCommentsSection();
        }

        async function checkAdminSession() {
            try {
                const res = await apiRequest('/admin/me', { method: 'GET' });
                isAdminMode = Boolean(res && res.authenticated);
                currentUser = isAdminMode ? (res.user || null) : null;
            } catch (err) {
                isAdminMode = false;
                currentUser = null;
            }
            applyAdminModeUI();
        }

        function setAdminListTab(tabName) {
            if (['published', 'draft', 'archived'].includes(tabName)) {
                adminListTab = tabName;
            } else {
                adminListTab = 'published';
            }

            const pubBtn = document.getElementById('tab-status-published');
            const draftBtn = document.getElementById('tab-status-draft');
            const archBtn = document.getElementById('tab-status-archived');
            const headingEl = document.getElementById('sidebar-news-heading');

            const activeCls = 'px-2.5 py-1 rounded-lg bg-brand-navy text-white transition';
            const idleCls = 'px-2.5 py-1 rounded-lg bg-brand-cream hover:bg-brand-blueLight text-slate-700 border border-brand-blueSoft/60 transition';

            if (pubBtn) pubBtn.className = adminListTab === 'published' ? activeCls : idleCls;
            if (draftBtn) draftBtn.className = adminListTab === 'draft' ? activeCls : idleCls;
            if (archBtn) archBtn.className = adminListTab === 'archived' ? activeCls : idleCls;

            if (headingEl) {
                if (isAdminMode && adminListTab === 'draft') {
                    headingEl.innerHTML = `<span class="w-2 h-2 rounded-full bg-brand-lime ring-2 ring-brand-navy"></span><span>Draf Berita</span>`;
                } else if (isAdminMode && adminListTab === 'archived') {
                    headingEl.innerHTML = `<span class="w-2 h-2 rounded-full bg-brand-lime ring-2 ring-brand-navy"></span><span>Arsip Berita</span>`;
                } else {
                    headingEl.innerHTML = `<span class="w-2 h-2 rounded-full bg-brand-lime ring-2 ring-brand-navy"></span><span>Berita Terbaru</span>`;
                }
            }
            renderLatestNewsSidebar();
        }

        function applyAdminModeUI() {
            const sidebarControls = document.getElementById('admin-sidebar-controls');
            const statusTabs = document.getElementById('admin-status-tabs');
            const toggleBtn = document.getElementById('admin-toggle-btn');

            if (!isAdminMode) {
                adminListTab = 'published';
            }

            if (sidebarControls) {
                sidebarControls.classList.toggle('hidden', !isAdminMode);
                sidebarControls.classList.toggle('flex', isAdminMode);
            }
            if (statusTabs) {
                statusTabs.classList.toggle('hidden', !isAdminMode);
                statusTabs.classList.toggle('flex', isAdminMode);
            }
            if (toggleBtn) {
                if (isAdminMode) {
                    toggleBtn.innerText = 'Keluar Admin';
                    toggleBtn.className = 'px-2.5 py-1 rounded-md bg-brand-lime text-slate-900 font-bold transition';
                } else {
                    toggleBtn.innerText = 'Mode Admin';
                    toggleBtn.className = 'px-2.5 py-1 rounded-md bg-white/10 hover:bg-brand-lime hover:text-slate-900 text-slate-200 font-semibold transition';
                }
            }

            const toolsBar = document.getElementById('admin-tools-bar');
            if (toolsBar) {
                toolsBar.classList.toggle('hidden', !isAdminMode);
                toolsBar.classList.toggle('flex', isAdminMode);
            }
            document.querySelectorAll('[data-admin-role-only]').forEach(el => {
                el.classList.toggle('hidden', !isAdminRole());
            });

            const galleryAddBtn = document.getElementById('gallery-admin-add-btn');
            if (galleryAddBtn) {
                galleryAddBtn.classList.toggle('hidden', !isAdminMode);
                galleryAddBtn.classList.toggle('flex', isAdminMode);
            }

            setAdminListTab(adminListTab);
            renderArticleAdminActions();
            renderCommentsSection();
            renderGallerySection();
        }

        async function handleAdminToggleClick() {
            if (isAdminMode) {
                try {
                    await apiRequest('/admin/logout', { method: 'POST' });
                } catch (err) {}
                isAdminMode = false;
                currentUser = null;
                closeBeritaModal();
                closeGalleryUploadModal();
                closeAdminDialogs();
                closeConfirmActionModal();
                applyAdminModeUI();
                await fetchArticlesFromApi(false);
                showToast('Berhasil keluar dari Mode Admin.');
                return;
            }
            document.getElementById('admin-login-modal').classList.remove('hidden');
            syncBodyScrollLock();
            setTimeout(() => {
                const emailEl = document.getElementById('admin-email-input');
                if (emailEl) emailEl.focus();
            }, 80);
        }

        function closeAdminLoginModal() {
            document.getElementById('admin-login-modal').classList.add('hidden');
            syncBodyScrollLock();
        }

        async function handleAdminLoginSubmit(event) {
            event.preventDefault();
            const emailInput = document.getElementById('admin-email-input');
            const passwordInput = document.getElementById('admin-password-input');
            const submitBtn = document.getElementById('admin-login-submit-btn');

            const email = emailInput ? emailInput.value.trim() : '';
            const password = passwordInput ? passwordInput.value : '';
            if (!email || !password) return;

            submitBtn.disabled = true;
            submitBtn.innerText = 'Memverifikasi...';

            try {
                const loginResult = await apiRequest('/admin/login', {
                    method: 'POST',
                    body: JSON.stringify({ email, password })
                });
                isAdminMode = true;
                currentUser = loginResult.user || null;
                passwordInput.value = '';
                closeAdminLoginModal();
                applyAdminModeUI();
                await fetchArticlesFromApi(false);
                showToast('Mode Admin aktif.');
            } catch (err) {
                showToast(err.message || 'Email atau kata sandi admin salah.');
            } finally {
                submitBtn.disabled = false;
                submitBtn.innerText = 'Masuk Admin';
            }
        }

        function renderArticleAdminActions() {
            const container = document.getElementById('article-admin-actions');
            const draftBadge = document.getElementById('article-draft-badge');
            const archiveBadge = document.getElementById('article-archive-badge');
            const article = articlesData.find(a => a.id === currentArticleId);

            if (draftBadge) {
                const showDraft = Boolean(article && !article.isArchived && article.isDraft);
                draftBadge.classList.toggle('hidden', !showDraft);
                draftBadge.classList.toggle('inline-flex', showDraft);
            }
            if (archiveBadge) {
                const showArch = Boolean(article && article.isArchived);
                archiveBadge.classList.toggle('hidden', !showArch);
                archiveBadge.classList.toggle('inline-flex', showArch);
            }

            if (!container) return;
            if (!isAdminMode || !article) {
                container.classList.add('hidden');
                container.classList.remove('flex');
                container.innerHTML = '';
                return;
            }

            container.classList.remove('hidden');
            container.classList.add('flex');

            const editBtn = `
                <button type="button" onclick="openBeritaModal(${article.id})" class="px-2.5 py-1 rounded-lg bg-brand-blueLight hover:bg-brand-blueSoft text-slate-900 text-xs font-bold transition flex items-center gap-1">
                    <i class="fa-solid fa-pen-to-square text-[11px]"></i>
                    <span>Edit</span>
                </button>
            `;

            if (article.isArchived) {
                container.innerHTML = `
                    ${editBtn}
                    <button type="button" onclick="requestRestoreArticle(${article.id})" class="px-2.5 py-1 rounded-lg bg-brand-lime hover:bg-brand-blueSoft text-slate-900 text-xs font-bold transition flex items-center gap-1">
                        <i class="fa-solid fa-rotate-left text-[11px]"></i>
                        <span>Pulihkan</span>
                    </button>
                    <button type="button" onclick="requestPermanentDeleteArticle(${article.id})" class="px-2.5 py-1 rounded-lg bg-rose-50 hover:bg-rose-600 text-rose-700 hover:text-white border border-rose-200 text-xs font-bold transition flex items-center gap-1">
                        <i class="fa-solid fa-trash text-[11px]"></i>
                        <span>Hapus</span>
                    </button>
                `;
            } else if (article.isDraft) {
                container.innerHTML = `
                    ${editBtn}
                    <button type="button" onclick="publishDraftArticle(${article.id})" class="px-2.5 py-1 rounded-lg bg-brand-lime hover:bg-brand-blueSoft text-slate-900 text-xs font-bold transition flex items-center gap-1">
                        <i class="fa-solid fa-upload text-[11px]"></i>
                        <span>Terbitkan</span>
                    </button>
                    <button type="button" onclick="requestArchiveArticle(${article.id})" class="px-2.5 py-1 rounded-lg bg-amber-50 hover:bg-amber-500 text-amber-900 hover:text-white border border-amber-300 text-xs font-bold transition flex items-center gap-1">
                        <i class="fa-solid fa-box-archive text-[11px]"></i>
                        <span>Arsipkan</span>
                    </button>
                `;
            } else {
                container.innerHTML = `
                    ${editBtn}
                    <button type="button" onclick="requestArchiveArticle(${article.id})" class="px-2.5 py-1 rounded-lg bg-amber-50 hover:bg-amber-500 text-amber-900 hover:text-white border border-amber-300 text-xs font-bold transition flex items-center gap-1">
                        <i class="fa-solid fa-box-archive text-[11px]"></i>
                        <span>Arsipkan</span>
                    </button>
                    <button type="button" onclick="requestPermanentDeleteArticle(${article.id})" class="px-2.5 py-1 rounded-lg bg-rose-50 hover:bg-rose-600 text-rose-700 hover:text-white border border-rose-200 text-xs font-bold transition flex items-center gap-1">
                        <i class="fa-solid fa-trash text-[11px]"></i>
                        <span>Hapus</span>
                    </button>
                `;
            }
        }

        function openConfirmActionModal({ title, desc, itemLabel, submitLabel, dangerStyle, onConfirm }) {
            document.getElementById('confirm-modal-title').innerText = title;
            document.getElementById('confirm-modal-desc').innerText = desc;
            document.getElementById('confirm-modal-article-title').innerText = itemLabel || '';

            const submitBtn = document.getElementById('confirm-modal-submit-btn');
            submitBtn.innerText = submitLabel || 'Lanjutkan';
            submitBtn.className = dangerStyle
                ? 'px-4 py-2 rounded-xl bg-rose-600 hover:bg-rose-700 text-white font-bold transition'
                : 'px-4 py-2 rounded-xl bg-brand-navy hover:bg-brand-navyDark text-white font-bold transition';

            const iconWrap = document.getElementById('confirm-modal-icon-wrap');
            const iconEl = document.getElementById('confirm-modal-icon');
            if (dangerStyle) {
                iconWrap.className = 'w-9 h-9 rounded-xl bg-rose-500 text-white flex items-center justify-center';
                iconEl.className = 'fa-solid fa-triangle-exclamation';
            } else {
                iconWrap.className = 'w-9 h-9 rounded-xl bg-brand-lime text-slate-900 flex items-center justify-center';
                iconEl.className = 'fa-solid fa-box-archive';
            }

            pendingConfirmAction = { onConfirm };
            document.getElementById('confirm-action-modal').classList.remove('hidden');
            syncBodyScrollLock();
        }

        function closeConfirmActionModal() {
            pendingConfirmAction = null;
            document.getElementById('confirm-action-modal').classList.add('hidden');
            syncBodyScrollLock();
        }

        async function executeConfirmedAction() {
            if (!pendingConfirmAction || typeof pendingConfirmAction.onConfirm !== 'function') {
                closeConfirmActionModal();
                return;
            }
            const fn = pendingConfirmAction.onConfirm;
            closeConfirmActionModal();
            await fn();
        }

        async function publishDraftArticle(id) {
            if (!isAdminMode) {
                showToast('Akses ditolak. Silakan masuk Mode Admin.');
                return;
            }
            try {
                await apiRequest(`/articles/${id}/status`, {
                    method: 'PATCH',
                    body: JSON.stringify({ is_draft: false, is_archived: false })
                });
                adminListTab = 'published';
                currentArticleId = id;
                await fetchArticlesFromApi(false);
                showToast('Berita draf berhasil diterbitkan ke publik.');
            } catch (err) {
                showToast(err.message || 'Gagal menerbitkan berita.');
            }
        }

        function requestArchiveArticle(id) {
            if (!isAdminMode) {
                showToast('Akses ditolak. Silakan masuk Mode Admin.');
                return;
            }
            const target = articlesData.find(a => a.id === id);
            if (!target) return;

            openConfirmActionModal({
                title: 'Arsipkan Berita',
                desc: 'Berita akan disembunyikan dari daftar publik, kategori, dan pencarian, namun tetap tersimpan di database Arsip Admin.',
                itemLabel: target.title,
                submitLabel: 'Ya, Arsipkan',
                dangerStyle: false,
                onConfirm: async () => {
                    try {
                        await apiRequest(`/articles/${id}/status`, {
                            method: 'PATCH',
                            body: JSON.stringify({ is_archived: true })
                        });
                        await fetchArticlesFromApi(false);
                        showToast('Berita dipindahkan ke Arsip.');
                    } catch (err) {
                        showToast(err.message || 'Gagal mengarsipkan berita.');
                    }
                }
            });
        }

        function requestRestoreArticle(id) {
            if (!isAdminMode) {
                showToast('Akses ditolak. Silakan masuk Mode Admin.');
                return;
            }
            const target = articlesData.find(a => a.id === id);
            if (!target) return;

            openConfirmActionModal({
                title: 'Pulihkan Berita',
                desc: 'Berita akan dikembalikan dari arsip dan langsung diterbitkan ke halaman publik.',
                itemLabel: target.title,
                submitLabel: 'Pulihkan Berita',
                dangerStyle: false,
                onConfirm: async () => {
                    try {
                        await apiRequest(`/articles/${id}/status`, {
                            method: 'PATCH',
                            body: JSON.stringify({ is_archived: false, is_draft: false })
                        });
                        adminListTab = 'published';
                        currentArticleId = id;
                        await fetchArticlesFromApi(false);
                        showToast('Berita berhasil dipulihkan dan tampil di publik.');
                    } catch (err) {
                        showToast(err.message || 'Gagal memulihkan berita.');
                    }
                }
            });
        }

        function requestPermanentDeleteArticle(id) {
            if (!isAdminMode) {
                showToast('Akses ditolak. Silakan masuk Mode Admin.');
                return;
            }
            const target = articlesData.find(a => a.id === id);
            if (!target) return;

            openConfirmActionModal({
                title: 'Hapus Permanen Berita',
                desc: 'Berita beserta galeri dan komentarnya akan dihapus secara permanen dari database MySQL.',
                itemLabel: target.title,
                submitLabel: 'Hapus Permanen',
                dangerStyle: true,
                onConfirm: async () => {
                    try {
                        await apiRequest(`/articles/${id}`, { method: 'DELETE' });
                        await fetchArticlesFromApi(false);
                        showToast('Berita berhasil dihapus dari database.');
                    } catch (err) {
                        showToast(err.message || 'Gagal menghapus berita.');
                    }
                }
            });
        }

        function renderCommentsSection() {
            const listEl = document.getElementById('comments-list');
            const countEl = document.getElementById('comment-count');
            if (!listEl || !countEl) return;

            const activeArticle = findArticle(currentArticleId);
            if (activeArticle && !activeArticle.detailLoaded) {
                countEl.innerText = activeArticle.commentCount || 0;
                listEl.innerHTML = `<div class="p-4 rounded-xl bg-brand-cream border border-brand-blueSoft/50 text-xs text-slate-500 text-center">Memuat komentar...</div>`;
                return;
            }

            const list = Array.isArray(commentsByArticle[currentArticleId]) ? commentsByArticle[currentArticleId] : [];
            countEl.innerText = list.length;

            if (list.length === 0) {
                listEl.innerHTML = `<div class="p-4 rounded-xl bg-brand-cream border border-brand-blueSoft/50 text-xs text-slate-500 text-center">Belum ada komentar pada berita ini. Jadilah yang pertama memberikan tanggapan.</div>`;
                return;
            }

            listEl.innerHTML = list.map(c => `
                <div class="p-4 rounded-xl bg-brand-cream border border-brand-blueSoft/60">
                    <div class="flex items-center justify-between gap-2 mb-2">
                        <div class="flex items-center gap-2.5 min-w-0">
                            <div class="w-8 h-8 rounded-full bg-brand-navy text-white font-bold text-xs flex items-center justify-center shrink-0">${escapeHtml(c.initials || 'SM')}</div>
                            <div class="min-w-0">
                                <h4 class="text-sm font-bold text-slate-900 truncate">${escapeHtml(c.name)}</h4>
                                <span class="text-[11px] text-slate-500 block truncate">${escapeHtml(c.role)}</span>
                            </div>
                        </div>
                        <div class="flex items-center gap-2 shrink-0">
                            <span class="text-xs text-slate-400">${escapeHtml(c.time)}</span>
                            ${isAdminMode ? `
                                <button type="button" onclick="requestDeleteComment('${escapeHtml(c.id)}')" class="px-2 py-0.5 rounded bg-rose-100 hover:bg-rose-600 text-rose-800 hover:text-white text-[10px] font-bold transition" title="Hapus Komentar">
                                    Hapus
                                </button>
                            ` : ''}
                        </div>
                    </div>
                    <p class="text-sm text-slate-700 leading-relaxed pl-10 break-words">
                        ${escapeHtml(c.text)}
                    </p>
                </div>
            `).join('');
        }

        function requestDeleteComment(commentId) {
            if (!isAdminMode) {
                showToast('Akses ditolak. Silakan masuk Mode Admin.');
                return;
            }
            const list = Array.isArray(commentsByArticle[currentArticleId]) ? commentsByArticle[currentArticleId] : [];
            const target = list.find(item => item.id === commentId);
            if (!target) return;

            openConfirmActionModal({
                title: 'Hapus Komentar',
                desc: 'Komentar ini akan dihapus secara permanen dari database.',
                itemLabel: `${target.name}: "${target.text.slice(0, 80)}${target.text.length > 80 ? '...' : ''}"`,
                submitLabel: 'Hapus Komentar',
                dangerStyle: true,
                onConfirm: async () => {
                    try {
                        await apiRequest(`/comments/${commentId}`, { method: 'DELETE' });
                        commentsByArticle[currentArticleId] = list.filter(item => item.id !== commentId);
                        renderCommentsSection();
                        showToast('Komentar berhasil dihapus.');
                    } catch (err) {
                        showToast(err.message || 'Gagal menghapus komentar.');
                    }
                }
            });
        }

        async function handleAddComment(event) {
            event.preventDefault();
            if (currentArticleId === null || currentArticleId === undefined) return;

            const nameInput = document.getElementById('comment-name');
            const roleSelect = document.getElementById('comment-role');
            const textInput = document.getElementById('comment-text');
            const submitBtn = document.getElementById('comment-submit-btn');

            const name = nameInput.value.trim();
            const role = roleSelect.value;
            const text = textInput.value.trim();

            if (!name || text.length < 10) {
                showToast('Nama wajib diisi dan komentar minimal 10 karakter.');
                return;
            }

            submitBtn.disabled = true;

            try {
                const created = await apiRequest(`/articles/${currentArticleId}/comments`, {
                    method: 'POST',
                    body: JSON.stringify({ name, role, text })
                });

                if (!Array.isArray(commentsByArticle[currentArticleId])) {
                    commentsByArticle[currentArticleId] = [];
                }

                const initials = name.split(/\s+/).map(n => n[0] || '').join('').substring(0, 2).toUpperCase() || 'SM';
                commentsByArticle[currentArticleId].push({
                    id: String(created.id),
                    initials,
                    name: created.name || name,
                    role: created.role || role,
                    time: created.time || created.created_at || 'Baru saja',
                    text: created.text || text
                });

                renderCommentsSection();
                nameInput.value = '';
                textInput.value = '';
                showToast('Terima kasih! Komentar Anda telah disimpan.');
            } catch (err) {
                showToast(err.message || 'Gagal mengirim komentar.');
            } finally {
                submitBtn.disabled = false;
            }
        }

        let galleryLayoutMode = 'grid';
        let selectedGalleryAlbum = 'current';
        let lightboxItems = [];
        let lightboxIndex = 0;

        let standaloneGallery = [];

        function getStandaloneAlbums() {
            return [...new Set(standaloneGallery.map(g => g.album))];
        }

        function toStandalonePhoto(g) {
            return {
                galleryId: g.id,
                url: g.url,
                thumb: g.thumb || g.url,
                caption: g.caption,
                album: `${g.album} • Galeri Sekolah`
            };
        }

        async function fetchGalleryFromApi() {
            try {
                const list = await apiRequest('/gallery', { method: 'GET' });
                standaloneGallery = Array.isArray(list)
                    ? list.map(g => ({
                        id: Number(g.id),
                        album: String(g.album || ''),
                        caption: String(g.caption || g.album || ''),
                        url: String(g.url || ''),
                        thumb: String(g.thumb || g.url || '')
                    }))
                    : [];
            } catch (err) {
                standaloneGallery = [];
            }
            renderGallerySection();
        }

        function getAlbumOptions() {
            const visibleArticles = getPublishedArticles();
            const currentArt = [findArticle(currentArticleId)].find(a => a && (canPublicViewArticle(a) || isAdminMode)) || visibleArticles[0];
            const options = [
                { key: 'current', label: `Kegiatan Ini (${currentArt ? currentArt.subbadge : 'Aktif'})` },
                { key: 'all', label: 'Semua Kegiatan' }
            ];
            visibleArticles.forEach(art => {
                options.push({ key: String(art.id), label: art.subbadge || art.category });
            });
            getStandaloneAlbums().forEach((album, index) => {
                options.push({ key: `g:${index}`, label: album });
            });
            return options;
        }

        function getActiveGalleryPhotos() {
            const visibleArticles = getPublishedArticles();
            if (selectedGalleryAlbum === 'all') {
                const list = [];
                visibleArticles.forEach(art => {
                    (art.gallery || []).forEach(g => {
                        list.push({
                            url: g.url,
                            thumb: g.thumb || g.url,
                            caption: g.caption,
                            album: `${art.subbadge || art.category} • ${art.date}`
                        });
                    });
                });
                standaloneGallery.forEach(g => list.push(toStandalonePhoto(g)));
                return list;
            }
            if (selectedGalleryAlbum.startsWith('g:')) {
                const albumName = getStandaloneAlbums()[Number(selectedGalleryAlbum.slice(2))];
                return standaloneGallery.filter(g => g.album === albumName).map(toStandalonePhoto);
            }
            const targetId = selectedGalleryAlbum === 'current'
                ? currentArticleId
                : Number(selectedGalleryAlbum);
            const art = [findArticle(targetId)].find(a => a && (canPublicViewArticle(a) || isAdminMode)) || visibleArticles[0];
            if (!art) return [];
            return (art.gallery || []).map(g => ({
                url: g.url,
                thumb: g.thumb || g.url,
                caption: g.caption,
                album: `${art.subbadge || art.category} • ${art.date}`
            }));
        }

        function renderGallerySection() {
            const filterContainer = document.getElementById('gallery-album-filters');
            const gridEl = document.getElementById('article-gallery-grid');
            const labelEl = document.getElementById('gallery-layout-label');
            if (!filterContainer || !gridEl) return;

            if (selectedGalleryAlbum.startsWith('g:') && Number(selectedGalleryAlbum.slice(2)) >= getStandaloneAlbums().length) {
                selectedGalleryAlbum = 'current';
            }

            const albums = getAlbumOptions();
            filterContainer.innerHTML = albums.map(alb => {
                const active = selectedGalleryAlbum === alb.key;
                return `
                    <button type="button" onclick="selectGalleryAlbum('${alb.key}')"
                            class="px-2.5 py-1 rounded-lg text-[11px] font-semibold transition border ${active
                                ? 'bg-brand-navy text-white border-brand-navy'
                                : 'bg-brand-cream hover:bg-brand-blueLight text-slate-700 border-brand-blueSoft/60'}">
                        ${escapeHtml(alb.label)}
                    </button>
                `;
            }).join('');

            if (labelEl) {
                labelEl.innerText = galleryLayoutMode === 'grid' ? 'Mode Geser' : 'Mode Grid';
            }

            if (galleryLayoutMode === 'strip') {
                gridEl.className = 'flex gap-3.5 overflow-x-auto pb-2 snap-x snap-mandatory';
            } else {
                gridEl.className = 'grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3.5';
            }

            const photos = getActiveGalleryPhotos();
            lightboxItems = photos;

            if (photos.length === 0) {
                gridEl.innerHTML = `<p class="text-xs text-slate-500 py-4">Belum ada foto dokumentasi pada album ini.</p>`;
                return;
            }

            gridEl.innerHTML = photos.map((photo, idx) => {
                const cardClasses = galleryLayoutMode === 'strip'
                    ? 'group rounded-xl overflow-hidden cursor-pointer border border-brand-blueSoft/60 bg-brand-cream shrink-0 w-60 sm:w-64 snap-start flex flex-col'
                    : 'group rounded-xl overflow-hidden cursor-pointer border border-brand-blueSoft/60 bg-brand-cream flex flex-col';

                return `
                    <div onclick="openLightboxAt(${idx})" class="${cardClasses}">
                        <div class="relative aspect-[4/3] w-full overflow-hidden bg-stone-900">
                            <img src="${escapeHtml(photo.thumb || photo.url)}"
                                 onerror="this.onerror=null;this.src='https://placehold.co/600x450/292524/FFFFFF?text=Dokumentasi';"
                                 alt="${escapeHtml(photo.caption)}"
                                 class="w-full h-full object-cover opacity-100">
                            <span class="absolute top-2 left-2 px-2 py-0.5 rounded bg-stone-950/75 text-brand-lime text-[10px] font-bold">
                                ${escapeHtml((photo.album || '').split('•')[0].trim())}
                            </span>
                            <div class="absolute inset-0 bg-stone-950/0 group-hover:bg-stone-950/40 transition flex items-center justify-center">
                                <i class="fa-solid fa-magnifying-glass-plus text-white opacity-0 group-hover:opacity-100 transition text-lg"></i>
                            </div>
                            ${isAdminMode && photo.galleryId ? `
                                <button type="button" onclick="event.stopPropagation(); requestDeleteGalleryPhoto(${Number(photo.galleryId)})" class="absolute top-2 right-2 w-7 h-7 rounded-lg bg-rose-600 hover:bg-rose-700 text-white flex items-center justify-center text-xs transition" title="Hapus Foto Galeri" aria-label="Hapus foto galeri">
                                    <i class="fa-solid fa-trash"></i>
                                </button>
                            ` : ''}
                        </div>
                        <div class="p-2.5 bg-white border-t border-brand-blueSoft/30 flex-1">
                            <p class="text-[11px] text-slate-700 leading-snug line-clamp-2 font-medium">${escapeHtml(photo.caption)}</p>
                        </div>
                    </div>
                `;
            }).join('');
        }

        function isAdminRole() {
            return isAdminMode && currentUser && currentUser.role === 'admin';
        }

        function closeAdminDialogs() {
            closePasswordModal();
            closeUsersModal();
            closeActivityModal();
        }

        function openPasswordModal() {
            if (!isAdminMode) return;
            ['pw-current', 'pw-new', 'pw-confirm'].forEach(id => { document.getElementById(id).value = ''; });
            document.getElementById('password-modal').classList.remove('hidden');
            syncBodyScrollLock();
            setTimeout(() => document.getElementById('pw-current').focus(), 80);
        }

        function closePasswordModal() {
            const modal = document.getElementById('password-modal');
            if (!modal) return;
            modal.classList.add('hidden');
            syncBodyScrollLock();
        }

        async function handlePasswordSubmit(event) {
            event.preventDefault();
            const current = document.getElementById('pw-current').value;
            const next = document.getElementById('pw-new').value;
            const confirm = document.getElementById('pw-confirm').value;

            if (next !== confirm) {
                showToast('Konfirmasi kata sandi baru tidak sama.');
                return;
            }

            const btn = document.getElementById('pw-submit-btn');
            btn.disabled = true;
            try {
                await apiRequest('/admin/password', {
                    method: 'PUT',
                    body: JSON.stringify({ current_password: current, password: next, password_confirmation: confirm })
                });
                closePasswordModal();
                showToast('Kata sandi berhasil diganti.');
            } catch (err) {
                showToast(err.message || 'Gagal mengganti kata sandi.');
            } finally {
                btn.disabled = false;
            }
        }

        let managedUsers = [];
        let editingUserId = null;

        async function openUsersModal() {
            if (!isAdminRole()) return;
            document.getElementById('users-modal').classList.remove('hidden');
            syncBodyScrollLock();
            resetUserForm();
            await loadUsers();
        }

        function closeUsersModal() {
            const modal = document.getElementById('users-modal');
            if (!modal) return;
            modal.classList.add('hidden');
            syncBodyScrollLock();
        }

        async function loadUsers() {
            try {
                managedUsers = await apiRequest('/admin/users', { method: 'GET' });
                renderUsers();
            } catch (err) {
                showToast(err.message || 'Gagal memuat daftar akun.');
            }
        }

        function renderUsers() {
            const listEl = document.getElementById('users-list');
            listEl.innerHTML = managedUsers.map(user => {
                const isSelf = currentUser && Number(user.id) === Number(currentUser.id);
                return `
                    <div class="flex flex-wrap items-center justify-between gap-2 p-3 rounded-xl bg-white border border-brand-blueSoft/60">
                        <div class="min-w-0">
                            <p class="font-bold text-slate-900 truncate">${escapeHtml(user.name)}${isSelf ? ' <span class="text-[10px] font-bold text-slate-500">(Anda)</span>' : ''}</p>
                            <p class="text-xs text-slate-500 truncate">${escapeHtml(user.email)}</p>
                        </div>
                        <div class="flex items-center gap-1.5">
                            <span class="text-[10px] font-bold px-2 py-0.5 rounded ${user.role === 'admin' ? 'bg-brand-lime text-slate-900' : 'bg-sky-100 text-sky-900'}">${user.role === 'admin' ? 'Admin' : 'Editor'}</span>
                            <button type="button" onclick="editUser(${Number(user.id)})" class="px-2 py-0.5 rounded bg-brand-blueLight hover:bg-brand-blueSoft text-slate-900 text-[10px] font-bold transition">Ubah</button>
                            ${isSelf ? '' : `<button type="button" onclick="requestDeleteUser(${Number(user.id)})" class="px-2 py-0.5 rounded bg-rose-100 hover:bg-rose-600 text-rose-800 hover:text-white text-[10px] font-bold transition">Hapus</button>`}
                        </div>
                    </div>
                `;
            }).join('');
        }

        function resetUserForm() {
            editingUserId = null;
            document.getElementById('user-form').reset();
            document.getElementById('user-form-title').innerText = 'Tambah Akun Baru';
            document.getElementById('user-form-submit').innerText = 'Tambah Akun';
            document.getElementById('user-form-cancel').classList.add('hidden');
            document.getElementById('user-password-input').required = true;
            document.getElementById('user-password-hint').innerText = '*';
        }

        function editUser(userId) {
            const user = managedUsers.find(u => Number(u.id) === Number(userId));
            if (!user) return;
            editingUserId = user.id;
            document.getElementById('user-name-input').value = user.name;
            document.getElementById('user-email-input').value = user.email;
            document.getElementById('user-role-select').value = user.role;
            document.getElementById('user-password-input').value = '';
            document.getElementById('user-password-input').required = false;
            document.getElementById('user-password-hint').innerText = '(opsional)';
            document.getElementById('user-form-title').innerText = `Ubah Akun: ${user.name}`;
            document.getElementById('user-form-submit').innerText = 'Simpan Perubahan';
            document.getElementById('user-form-cancel').classList.remove('hidden');
        }

        async function handleUserFormSubmit(event) {
            event.preventDefault();
            const payload = {
                name: document.getElementById('user-name-input').value.trim(),
                email: document.getElementById('user-email-input').value.trim(),
                role: document.getElementById('user-role-select').value
            };
            const password = document.getElementById('user-password-input').value;
            if (password) payload.password = password;

            const editing = editingUserId !== null;
            const btn = document.getElementById('user-form-submit');
            btn.disabled = true;
            try {
                await apiRequest(editing ? `/admin/users/${editingUserId}` : '/admin/users', {
                    method: editing ? 'PUT' : 'POST',
                    body: JSON.stringify(payload)
                });
                showToast(editing ? 'Akun berhasil diperbarui.' : 'Akun baru berhasil dibuat.');
                resetUserForm();
                await loadUsers();
                await checkAdminSession();
                if (!isAdminRole()) closeUsersModal();
            } catch (err) {
                showToast(err.message || 'Gagal menyimpan akun.');
            } finally {
                btn.disabled = false;
            }
        }

        function requestDeleteUser(userId) {
            const user = managedUsers.find(u => Number(u.id) === Number(userId));
            if (!user) return;

            openConfirmActionModal({
                title: 'Hapus Akun',
                desc: 'Akun ini akan dihapus permanen dan langsung dikeluarkan dari semua sesi login.',
                itemLabel: `${user.name} (${user.email})`,
                submitLabel: 'Hapus Akun',
                dangerStyle: true,
                onConfirm: async () => {
                    try {
                        await apiRequest(`/admin/users/${user.id}`, { method: 'DELETE' });
                        showToast('Akun berhasil dihapus.');
                        await loadUsers();
                    } catch (err) {
                        showToast(err.message || 'Gagal menghapus akun.');
                    }
                }
            });
        }

        async function openActivityModal() {
            if (!isAdminRole()) return;
            const listEl = document.getElementById('activity-list');
            listEl.innerHTML = `<p class="text-xs text-slate-500">Memuat log aktivitas...</p>`;
            document.getElementById('activity-modal').classList.remove('hidden');
            syncBodyScrollLock();

            try {
                const logs = await apiRequest('/admin/activity-logs?limit=100', { method: 'GET' });
                if (!Array.isArray(logs) || logs.length === 0) {
                    listEl.innerHTML = `<p class="text-xs text-slate-500">Belum ada aktivitas tercatat.</p>`;
                    return;
                }
                listEl.innerHTML = logs.map(log => {
                    const failed = log.action === 'login_failed';
                    const when = new Date(log.created_at).toLocaleString('id-ID', { dateStyle: 'medium', timeStyle: 'short' });
                    return `
                        <div class="p-2.5 rounded-lg bg-white border ${failed ? 'border-rose-200' : 'border-brand-blueSoft/50'} text-xs">
                            <div class="flex flex-wrap items-center justify-between gap-1 text-[11px] text-slate-500">
                                <span>${escapeHtml(when)}</span>
                                <span>${escapeHtml(log.ip_address || '')}</span>
                            </div>
                            <p class="text-slate-800 mt-0.5"><strong>${escapeHtml(log.user_name || 'Tidak dikenal')}</strong>: ${escapeHtml(log.description)}</p>
                        </div>
                    `;
                }).join('');
            } catch (err) {
                listEl.innerHTML = `<p class="text-xs text-rose-700">${escapeHtml(err.message || 'Gagal memuat log aktivitas.')}</p>`;
            }
        }

        function closeActivityModal() {
            const modal = document.getElementById('activity-modal');
            if (!modal) return;
            modal.classList.add('hidden');
            syncBodyScrollLock();
        }

        async function downloadBackup() {
            if (!isAdminRole()) return;
            const btn = document.getElementById('admin-backup-btn');
            btn.disabled = true;
            showToast('Menyiapkan backup, mohon tunggu...');
            try {
                const response = await fetch(`${API_BASE}/admin/backup`, {
                    credentials: 'same-origin',
                    headers: { 'Accept': 'application/zip, application/json' }
                });
                if (!response.ok) {
                    const payload = await response.json().catch(() => ({}));
                    throw new Error(payload.message || `Gagal membuat backup (${response.status})`);
                }
                const blob = await response.blob();
                const disposition = response.headers.get('Content-Disposition') || '';
                const fileName = (disposition.match(/filename="?([^";]+)"?/) || [])[1] || 'backup-portal.zip';
                const link = document.createElement('a');
                link.href = URL.createObjectURL(blob);
                link.download = fileName;
                document.body.appendChild(link);
                link.click();
                link.remove();
                setTimeout(() => URL.revokeObjectURL(link.href), 1000);
                showToast('Backup berhasil diunduh. Simpan di tempat yang aman.');
            } catch (err) {
                showToast(err.message || 'Gagal membuat backup.');
            } finally {
                btn.disabled = false;
            }
        }

        function openGalleryUploadModal() {
            if (!isAdminMode) {
                showToast('Akses ditolak. Silakan masuk Mode Admin.');
                return;
            }
            document.getElementById('gallery-album-datalist').innerHTML = getStandaloneAlbums()
                .map(album => `<option value="${escapeHtml(album)}"></option>`).join('');
            document.getElementById('gallery-album-input').value = '';
            document.getElementById('gallery-caption-input').value = '';
            document.getElementById('gallery-files-input').value = '';
            document.getElementById('gallery-files-info').innerText = 'JPG, PNG, atau WEBP. Maksimal 20 foto, masing-masing 2,5 MB.';
            document.getElementById('gallery-upload-modal').classList.remove('hidden');
            syncBodyScrollLock();
            setTimeout(() => document.getElementById('gallery-album-input').focus(), 80);
        }

        function closeGalleryUploadModal() {
            const modal = document.getElementById('gallery-upload-modal');
            if (!modal) return;
            modal.classList.add('hidden');
            syncBodyScrollLock();
        }

        function getValidGalleryFiles(fileList) {
            const files = Array.from(fileList || []);
            const valid = [];
            const rejected = [];
            files.forEach(file => {
                const validType = ALLOWED_IMAGE_TYPES.includes(file.type) || /\.(jpe?g|png|webp)$/i.test(file.name);
                if (validType && file.size <= MAX_IMAGE_BYTES) {
                    valid.push(file);
                } else {
                    rejected.push(`${file.name} (${validType ? 'ukuran > 2,5 MB' : 'format tidak didukung'})`);
                }
            });
            return { valid, rejected };
        }

        function handleGalleryFilesChange(event) {
            const { valid, rejected } = getValidGalleryFiles(event.target.files);
            const info = document.getElementById('gallery-files-info');
            let text = `${valid.length} foto siap diunggah.`;
            if (valid.length > 20) text = 'Maksimal 20 foto sekali unggah.';
            if (rejected.length > 0) text += ` Dilewati: ${rejected.join(', ')}.`;
            info.innerText = text;
        }

        async function handleGalleryUploadSubmit(event) {
            event.preventDefault();
            if (!isAdminMode) {
                showToast('Akses ditolak. Silakan masuk Mode Admin.');
                return;
            }

            const album = document.getElementById('gallery-album-input').value.trim();
            const caption = document.getElementById('gallery-caption-input').value.trim();
            const { valid, rejected } = getValidGalleryFiles(document.getElementById('gallery-files-input').files);

            if (!album) {
                showToast('Nama album wajib diisi.');
                return;
            }
            if (valid.length === 0) {
                showToast(rejected.length > 0 ? `File dilewati: ${rejected.join(', ')}` : 'Pilih minimal satu foto.');
                return;
            }
            if (valid.length > 20) {
                showToast('Maksimal 20 foto sekali unggah.');
                return;
            }

            const formData = new FormData();
            formData.append('album', album);
            formData.append('caption', caption);
            valid.forEach(file => formData.append('photos[]', file));

            const submitBtn = document.getElementById('gallery-upload-submit-btn');
            submitBtn.disabled = true;
            submitBtn.innerText = 'Mengunggah...';

            try {
                await apiRequest('/gallery', { method: 'POST', body: formData });
                await fetchGalleryFromApi();
                const albumIndex = getStandaloneAlbums().indexOf(album);
                if (albumIndex >= 0) selectedGalleryAlbum = `g:${albumIndex}`;
                renderGallerySection();
                closeGalleryUploadModal();
                showToast(rejected.length > 0
                    ? `${valid.length} foto diunggah. Dilewati: ${rejected.join(', ')}`
                    : `${valid.length} foto berhasil ditambahkan ke galeri.`);
            } catch (err) {
                showToast(err.message || 'Gagal mengunggah foto galeri.');
            } finally {
                submitBtn.disabled = false;
                submitBtn.innerText = 'Unggah Foto';
            }
        }

        function requestDeleteGalleryPhoto(photoId) {
            if (!isAdminMode) {
                showToast('Akses ditolak. Silakan masuk Mode Admin.');
                return;
            }
            const target = standaloneGallery.find(g => g.id === photoId);
            if (!target) return;

            openConfirmActionModal({
                title: 'Hapus Foto Galeri',
                desc: 'Foto ini akan dihapus secara permanen dari galeri dan penyimpanan server.',
                itemLabel: `${target.album}: ${target.caption}`,
                submitLabel: 'Hapus Foto',
                dangerStyle: true,
                onConfirm: async () => {
                    try {
                        await apiRequest(`/gallery/${photoId}`, { method: 'DELETE' });
                        await fetchGalleryFromApi();
                        showToast('Foto galeri berhasil dihapus.');
                    } catch (err) {
                        showToast(err.message || 'Gagal menghapus foto galeri.');
                    }
                }
            });
        }

        function toggleGalleryLayoutMode() {
            galleryLayoutMode = galleryLayoutMode === 'grid' ? 'strip' : 'grid';
            renderGallerySection();
        }

        function selectGalleryAlbum(albumKey) {
            selectedGalleryAlbum = albumKey;
            renderGallerySection();
        }

        const MAX_IMAGE_BYTES = 2.5 * 1024 * 1024;
        const ALLOWED_IMAGE_TYPES = ['image/jpeg', 'image/png', 'image/webp'];
        let editingArticleId = null;
        let formDraftGallery = [];

        function renderFormGalleryPreview() {
            const listEl = document.getElementById('form-gallery-preview-list');
            const countEl = document.getElementById('form-gallery-count');
            if (!listEl || !countEl) return;

            countEl.innerText = formDraftGallery.length;
            if (formDraftGallery.length === 0) {
                listEl.innerHTML = `<p class="col-span-full text-xs text-slate-500 py-2">Belum ada foto dalam galeri form ini. Pilih foto dari perangkat untuk diunggah ke server.</p>`;
                return;
            }

            listEl.innerHTML = formDraftGallery.map((item, idx) => `
                <div class="rounded-xl border ${idx === 0 ? 'border-brand-navy ring-1 ring-brand-navy' : 'border-brand-blueSoft/60'} bg-brand-cream overflow-hidden flex flex-col">
                    <div class="relative aspect-[4/3] bg-stone-900">
                        <img src="${item.previewUrl}" onerror="this.onerror=null;this.src='https://placehold.co/300x220/292524/FFFFFF?text=Foto';"
                             alt="${escapeHtml(item.caption)}" class="w-full h-full object-cover">
                        ${idx === 0 ? `<span class="absolute top-1.5 left-1.5 px-1.5 py-0.5 rounded bg-brand-lime text-slate-900 text-[9px] font-extrabold">UTAMA</span>` : ''}
                    </div>
                    <div class="p-1.5 flex items-center justify-between gap-1 bg-white">
                        ${idx > 0
                            ? `<button type="button" onclick="promoteFormGalleryPhoto(${idx})" class="px-1.5 py-0.5 rounded bg-brand-blueLight hover:bg-brand-blueSoft text-slate-900 text-[10px] font-bold transition">Jadikan Utama</button>`
                            : `<span class="text-[10px] font-semibold text-slate-500 px-1">Foto Utama</span>`
                        }
                        <button type="button" onclick="removeFormGalleryPhoto(${idx})" class="px-1.5 py-0.5 rounded bg-rose-100 hover:bg-rose-600 text-rose-800 hover:text-white text-[10px] font-bold transition" title="Hapus Foto">
                            <i class="fa-solid fa-xmark"></i>
                        </button>
                    </div>
                </div>
            `).join('');
        }

        function promoteFormGalleryPhoto(idx) {
            if (idx <= 0 || idx >= formDraftGallery.length) return;
            const [chosen] = formDraftGallery.splice(idx, 1);
            formDraftGallery.unshift(chosen);
            renderFormGalleryPreview();
        }

        function removeFormGalleryPhoto(idx) {
            if (idx < 0 || idx >= formDraftGallery.length) return;
            const removed = formDraftGallery.splice(idx, 1)[0];
            if (removed && removed.objectUrl) {
                URL.revokeObjectURL(removed.objectUrl);
            }
            renderFormGalleryPreview();
        }

        function handleDraftGalleryFilesChange(event) {
            const fileInput = event.target;
            const files = fileInput && fileInput.files ? Array.from(fileInput.files) : [];
            if (files.length === 0) return;

            const captionDefault = document.getElementById('new-berita-caption').value.trim() || 'Dokumentasi kegiatan SMPN 6 Petarukan';
            const rejectedNames = [];

            files.forEach(file => {
                const validType = ALLOWED_IMAGE_TYPES.includes(file.type) || /\.(jpe?g|png|webp)$/i.test(file.name);
                const validSize = file.size <= MAX_IMAGE_BYTES;
                if (validType && validSize) {
                    const objUrl = URL.createObjectURL(file);
                    formDraftGallery.push({
                        file,
                        objectUrl: objUrl,
                        previewUrl: objUrl,
                        existingUrl: null,
                        caption: `${captionDefault} (${file.name})`
                    });
                } else {
                    const reason = !validType ? 'format tidak didukung' : 'ukuran > 2,5 MB';
                    rejectedNames.push(`${file.name} (${reason})`);
                }
            });

            if (rejectedNames.length > 0) {
                showToast(`File dilewati: ${rejectedNames.join(', ')}`);
            }

            renderFormGalleryPreview();
            fileInput.value = '';
        }

        function htmlToPlainParagraphs(htmlStr) {
            const temp = document.createElement('div');
            temp.innerHTML = htmlStr || '';
            const blocks = Array.from(temp.querySelectorAll('p, h2, blockquote'));
            if (blocks.length === 0) {
                return (temp.innerText || '').trim();
            }
            return blocks.map(el => (el.innerText || '').trim()).filter(Boolean).join('\n\n');
        }

        async function openBeritaModal(articleIdToEdit = null) {
            if (!isAdminMode) {
                showToast('Akses ditolak. Silakan masuk ke Mode Admin terlebih dahulu.');
                handleAdminToggleClick();
                return;
            }

            const fileInput = document.getElementById('new-berita-image');
            if (fileInput) fileInput.value = '';

            if (articleIdToEdit !== null && articleIdToEdit !== undefined) {
                const target = articlesData.find(a => a.id === articleIdToEdit);
                if (!target) return;

                if (!target.detailLoaded) {
                    await ensureArticleDetail(target);
                    if (!target.detailLoaded) return;
                }

                editingArticleId = target.id;
                document.getElementById('berita-modal-title').innerText = 'Edit Berita SMPN 6 Petarukan';
                document.getElementById('berita-submit-label').innerText = 'Simpan Perubahan';

                document.getElementById('new-berita-title').value = target.title;
                document.getElementById('new-berita-category').value = target.category;
                document.getElementById('new-berita-status').value = target.isDraft ? 'draft' : 'published';
                document.getElementById('new-berita-subbadge').value = target.subbadge || '';
                document.getElementById('new-berita-date').value = target.date;
                document.getElementById('new-berita-author').value = target.author;
                document.getElementById('new-berita-tags').value = (target.tags || []).join(', ');
                document.getElementById('new-berita-caption').value = target.caption || '';
                document.getElementById('new-berita-body').value = htmlToPlainParagraphs(target.bodyHtml);

                formDraftGallery = Array.isArray(target.gallery) && target.gallery.length > 0
                    ? target.gallery.map(g => ({
                        file: null,
                        objectUrl: null,
                        previewUrl: g.url,
                        existingUrl: g.url,
                        caption: g.caption || target.title
                    }))
                    : [{
                        file: null,
                        objectUrl: null,
                        previewUrl: target.image,
                        existingUrl: target.image,
                        caption: target.caption || target.title
                    }];
            } else {
                editingArticleId = null;
                document.getElementById('berita-modal-title').innerText = 'Tambah Berita Baru SMPN 6 Petarukan';
                document.getElementById('berita-submit-label').innerText = 'Upload';

                document.getElementById('new-berita-title').value = '';
                document.getElementById('new-berita-category').value = 'Kegiatan Siswa';
                document.getElementById('new-berita-status').value = 'published';
                document.getElementById('new-berita-subbadge').value = '';
                document.getElementById('new-berita-date').value = 'Kamis, 10 Desember 2026';
                document.getElementById('new-berita-author').value = 'Tim Jurnalistik & Humas SMPN 6 Petarukan';
                document.getElementById('new-berita-tags').value = '';
                document.getElementById('new-berita-caption').value = '';
                document.getElementById('new-berita-body').value = '';
                formDraftGallery = [];
            }

            renderFormGalleryPreview();
            document.getElementById('berita-input-modal').classList.remove('hidden');
            syncBodyScrollLock();
            setTimeout(() => {
                const el = document.getElementById('new-berita-title');
                if (el) el.focus();
            }, 80);
        }

        function closeBeritaModal() {
            formDraftGallery.forEach(item => {
                if (item.objectUrl) URL.revokeObjectURL(item.objectUrl);
            });
            formDraftGallery = [];
            editingArticleId = null;
            document.getElementById('berita-input-modal').classList.add('hidden');
            syncBodyScrollLock();
        }

        async function handleSaveBeritaSubmit(event) {
            event.preventDefault();
            if (!isAdminMode) {
                showToast('Akses ditolak. Silakan masuk Mode Admin.');
                return;
            }

            const title = document.getElementById('new-berita-title').value.trim();
            const category = document.getElementById('new-berita-category').value;
            const isDraft = document.getElementById('new-berita-status').value === 'draft';
            const subbadge = document.getElementById('new-berita-subbadge').value.trim() || category;
            const dateLabel = document.getElementById('new-berita-date').value.trim();
            const author = document.getElementById('new-berita-author').value.trim();
            const tagsRaw = document.getElementById('new-berita-tags').value.trim();
            const caption = document.getElementById('new-berita-caption').value.trim() || `Dokumentasi kegiatan: ${title}`;
            const rawBody = document.getElementById('new-berita-body').value.trim();

            const paragraphs = rawBody
                .split(/\n\s*\n|\n/)
                .map(p => p.trim())
                .filter(Boolean);

            const bodyHtml = paragraphs.map((p, idx) => {
                if (p.startsWith('<')) return p;
                if (idx === 0) {
                    return `<p class="first-letter:text-4xl first-letter:font-heading first-letter:font-extrabold first-letter:text-slate-900 first-letter:mr-2 first-letter:float-left">${escapeHtml(p)}</p>`;
                }
                return `<p>${escapeHtml(p)}</p>`;
            }).join('');

            const tags = tagsRaw
                ? tagsRaw.split(',').map(t => t.trim()).filter(Boolean)
                : ['SMPN 6 Petarukan', category, 'Pemalang'];

            const formData = new FormData();
            formData.append('title', title);
            formData.append('category', category);
            formData.append('subbadge', subbadge);
            formData.append('author', author);
            formData.append('date_label', dateLabel);
            formData.append('caption', caption);
            formData.append('body_html', bodyHtml);
            formData.append('is_draft', isDraft ? '1' : '0');

            tags.forEach(tag => formData.append('tags[]', tag));

            formDraftGallery.forEach((item, idx) => {
                if (item.file) {
                    formData.append(`photos[${idx}]`, item.file);
                } else if (item.existingUrl) {
                    formData.append(`existing_photos[${idx}]`, item.existingUrl);
                }
                formData.append(`photo_captions[${idx}]`, item.caption || caption);
            });

            const submitBtn = document.getElementById('berita-submit-btn');
            const submitLabel = document.getElementById('berita-submit-label');
            const prevLabelText = submitLabel.innerText;
            submitBtn.disabled = true;
            submitLabel.innerText = 'Menyimpan...';

            try {
                let savedArticle;
                if (editingArticleId !== null && editingArticleId !== undefined) {
                    savedArticle = await apiRequest(`/articles/${editingArticleId}`, {
                        method: 'POST',
                        body: formData
                    });
                } else {
                    savedArticle = await apiRequest('/articles', {
                        method: 'POST',
                        body: formData
                    });
                }

                const targetId = Number(savedArticle.id || editingArticleId);
                closeBeritaModal();
                adminListTab = isDraft ? 'draft' : 'published';
                if (targetId) currentArticleId = targetId;
                await fetchArticlesFromApi(false);
                showToast(isDraft ? 'Berita disimpan sebagai Draft.' : 'Berita berhasil disimpan ke database!');
            } catch (err) {
                showToast(err.message || 'Gagal menyimpan berita ke server.');
            } finally {
                submitBtn.disabled = false;
                submitLabel.innerText = prevLabelText;
            }
        }

        const schoolInfoModals = {
            visimisi: {
                title: "Visi, Misi & Tujuan SMP Negeri 6 Petarukan",
                icon: "fa-solid fa-bullseye",
                html: `
                    <div class="p-5 rounded-2xl bg-brand-blueLight border border-brand-blueSoft">
                        <h4 class="font-heading font-extrabold text-slate-900 text-base uppercase tracking-wider mb-2">Visi</h4>
                        <p class="text-slate-900 font-semibold italic text-base sm:text-lg">
                            "TERWUJUDNYA SISWA YANG BERPRESTASI, BERKARAKTER, INKLUSIF DAN PEDULI TERHADAP LINGKUNGAN"
                        </p>
                    </div>
                    <div>
                        <h4 class="font-heading font-bold text-slate-900 text-base mb-3">Misi</h4>
                        <ul class="space-y-2.5 text-sm text-slate-700">
                            <li class="flex items-start gap-2.5"><i class="fa-solid fa-circle-check text-slate-600 mt-1"></i><span>Menyelenggarakan pembelajaran yang berkualitas untuk meningkatkan prestasi akademik dan non-akademik murid</span></li>
                            <li class="flex items-start gap-2.5"><i class="fa-solid fa-circle-check text-slate-600 mt-1"></i><span>Mengembangkan Pendidikan karakter melalui kegiatan intrakurikuler dan ekstrakurikuler</span></li>
                            <li class="flex items-start gap-2.5"><i class="fa-solid fa-circle-check text-slate-600 mt-1"></i><span>Mewujudkan lingkungan sekolah yang inklusif bagi semua murid</span></li>
                            <li class="flex items-start gap-2.5"><i class="fa-solid fa-circle-check text-slate-600 mt-1"></i><span>Menanamkan kepedulian terhadap lingkungan melalui program berbasis lingkungan hidup</span></li>
                            <li class="flex items-start gap-2.5"><i class="fa-solid fa-circle-check text-slate-600 mt-1"></i><span>Meningkatkan peran serta orang tua dan Masyarakat dalam Pendidikan</span></li>
                        </ul>
                    </div>
                    <div class="p-4 rounded-2xl bg-brand-goldLight border border-brand-lime">
                        <h4 class="font-heading font-bold text-slate-900 text-base mb-3">Tujuan</h4>
                        <ul class="space-y-2.5 text-sm text-slate-700">
                            <li class="flex items-start gap-2.5"><span class="w-5 h-5 rounded-full bg-brand-navy text-white text-xs font-bold flex items-center justify-center shrink-0 mt-0.5">1</span><span><strong>Meningkatkan prestasi akademik dan non-akademik peserta didik</strong> melalui pembelajaran yang berkualitas, inovatif, dan berorientasi pada pengembangan potensi murid, sehingga dalam kurun waktu empat tahun ke depan 100% murid mencapai KKTP dan sekolah mampu melahirkan murid berprestasi di tingkat kabupaten/kota.</span></li>
                            <li class="flex items-start gap-2.5"><span class="w-5 h-5 rounded-full bg-brand-navy text-white text-xs font-bold flex items-center justify-center shrink-0 mt-0.5">2</span><span><strong>Menumbuhkan karakter positif peserta didik</strong> yang mencerminkan nilai-nilai disiplin, tanggung jawab, kejujuran, kerja sama, dan kepedulian sosial melalui kegiatan intrakurikuler dan ekstrakurikuler, dengan target minimal 90% murid menunjukkan perilaku positif berdasarkan hasil evaluasi karakter tiap tahun.</span></li>
                            <li class="flex items-start gap-2.5"><span class="w-5 h-5 rounded-full bg-brand-navy text-white text-xs font-bold flex items-center justify-center shrink-0 mt-0.5">3</span><span><strong>Mewujudkan lingkungan sekolah yang inklusif dan ramah bagi semua peserta didik,</strong> dengan memberikan layanan pembelajaran yang adil dan setara bagi seluruh murid, termasuk yang memiliki kebutuhan khusus, serta memastikan seluruh tenaga pendidik memiliki kompetensi dasar pendidikan inklusif.</span></li>
                            <li class="flex items-start gap-2.5"><span class="w-5 h-5 rounded-full bg-brand-navy text-white text-xs font-bold flex items-center justify-center shrink-0 mt-0.5">4</span><span><strong>Meningkatkan kepedulian warga sekolah terhadap pelestarian lingkungan hidup</strong> melalui program penghijauan, pengelolaan sampah, dan efisiensi energi, hingga sekolah memperoleh predikat Adiwiyata tingkat kota/kabupaten.</span></li>
                            <li class="flex items-start gap-2.5"><span class="w-5 h-5 rounded-full bg-brand-navy text-white text-xs font-bold flex items-center justify-center shrink-0 mt-0.5">5</span><span><strong>Menguatkan kemitraan antara sekolah, orang tua, dan masyarakat</strong> melalui program parenting, forum komunikasi, dan kolaborasi kegiatan sekolah, sehingga minimal 70% orang tua aktif berpartisipasi dalam kegiatan sekolah dan mendukung peningkatan mutu pendidikan secara berkelanjutan.</span></li>
                        </ul>
                    </div>
                `
            },
            sambutan: {
                title: "Sambutan Kepala SMP Negeri 6 Petarukan",
                icon: "fa-solid fa-user-tie",
                html: `
                    <div class="flex flex-col sm:flex-row gap-5 items-start">
                        <div class="w-24 h-24 rounded-2xl bg-brand-navy overflow-hidden shrink-0 shadow">
                            <img src="/Gambar/setengah_badan.jpg.jpeg" alt="Kepala SMP Negeri 6 Petarukan" class="w-full h-full object-cover object-top">
                        </div>
                        <div class="space-y-3 text-sm text-slate-700 leading-relaxed">
                            <p class="font-semibold text-slate-900">Assalamu’alaikum Warahmatullahi Wabarakatuh, Salam Sejahtera bagi kita semua.</p>
                            <p>Puji syukur ke hadirat Allah SWT atas segala limpahan rahmat-Nya sehingga Portal Berita dan Informasi Resmi <strong>SMP Negeri 6 Petarukan</strong> hadir sebagai jembatan komunikasi antara sekolah, peserta didik, orang tua/wali murid, alumni, dan masyarakat luas.</p>
                            <p>Di era transformasi digital pendidikan, keterbukaan informasi dan dokumentasi prestasi siswa menjadi bagian penting untuk memacu semangat belajar seluruh warga sekolah. Kami berkomitmen terus menghadirkan layanan pendidikan terbaik bagi putra-putri Kabupaten Pemalang.</p>
                            <p class="font-bold text-slate-900 pt-1">Kepala SMP Negeri 6 Petarukan, Kab. Pemalang</p>
                        </div>
                    </div>
                `
            },
            struktur: {
                title: "Struktur Organisasi & Tenaga Pendidik",
                icon: "fa-solid fa-sitemap",
                html: `
                    <p class="text-sm text-slate-600 mb-4">SMP Negeri 6 Petarukan didukung oleh jajaran pimpinan, guru bersertifikat pendidik, serta tenaga kependidikan yang profesional:</p>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 text-sm">
                        <div class="p-3.5 rounded-xl bg-white border border-brand-blueSoft/60">
                            <span class="text-xs text-slate-500 font-bold uppercase">Pimpinan Sekolah</span>
                            <p class="font-bold text-slate-900 mt-0.5">Kepala SMP Negeri 6 Petarukan</p>
                        </div>
                        <div class="p-3.5 rounded-xl bg-white border border-brand-blueSoft/60">
                            <span class="text-xs text-slate-500 font-bold uppercase">Mitra Sekolah</span>
                            <p class="font-bold text-slate-900 mt-0.5">Komite SMP Negeri 6 Petarukan</p>
                        </div>
                        <div class="p-3.5 rounded-xl bg-white border border-brand-blueSoft/60">
                            <span class="text-xs text-slate-500 font-semibold">Urusan Akademik</span>
                            <p class="font-bold text-slate-800 mt-0.5">Waka Bidang Kurikulum</p>
                        </div>
                        <div class="p-3.5 rounded-xl bg-white border border-brand-blueSoft/60">
                            <span class="text-xs text-slate-500 font-semibold">Pembinaan Karakter</span>
                            <p class="font-bold text-slate-800 mt-0.5">Waka Bidang Kesiswaan</p>
                        </div>
                        <div class="p-3.5 rounded-xl bg-white border border-brand-blueSoft/60">
                            <span class="text-xs text-slate-500 font-semibold">Fasilitas &amp; Lingkungan</span>
                            <p class="font-bold text-slate-800 mt-0.5">Waka Bidang Sarana Prasarana</p>
                        </div>
                        <div class="p-3.5 rounded-xl bg-white border border-brand-blueSoft/60">
                            <span class="text-xs text-slate-500 font-semibold">Kemitraan &amp; Publikasi</span>
                            <p class="font-bold text-slate-800 mt-0.5">Waka Bidang Humas &amp; Tata Usaha</p>
                        </div>
                    </div>
                `
            },
            sarpras: {
                title: "Sarana & Prasarana SMPN 6 Petarukan",
                icon: "fa-solid fa-building",
                html: `
                    <p class="text-sm text-slate-600 mb-3">Fasilitas penunjang pembelajaran modern dan lingkungan belajar yang nyaman di SMP Negeri 6 Petarukan:</p>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 text-sm">
                        <div class="p-3.5 rounded-xl bg-brand-blueLight border border-brand-blueSoft flex items-center gap-3 text-slate-800">
                            <i class="fa-solid fa-chalkboard-user text-slate-600 text-lg"></i>
                            <span><strong>24 Ruang Kelas</strong> representatif &amp; berventilasi baik</span>
                        </div>
                        <div class="p-3.5 rounded-xl bg-brand-blueLight border border-brand-blueSoft flex items-center gap-3 text-slate-800">
                            <i class="fa-solid fa-desktop text-slate-600 text-lg"></i>
                            <span><strong>2 Laboratorium Komputer / TIK</strong> &amp; akses internet</span>
                        </div>
                        <div class="p-3.5 rounded-xl bg-brand-blueLight border border-brand-blueSoft flex items-center gap-3 text-slate-800">
                            <i class="fa-solid fa-flask text-slate-600 text-lg"></i>
                            <span><strong>Laboratorium IPA</strong> lengkap untuk praktikum sains</span>
                        </div>
                        <div class="p-3.5 rounded-xl bg-brand-blueLight border border-brand-blueSoft flex items-center gap-3 text-slate-800">
                            <i class="fa-solid fa-book text-slate-600 text-lg"></i>
                            <span><strong>Perpustakaan Sekolah</strong> &amp; pojok baca digital</span>
                        </div>
                        <div class="p-3.5 rounded-xl bg-brand-blueLight border border-brand-blueSoft flex items-center gap-3 text-slate-800">
                            <i class="fa-solid fa-mosque text-slate-600 text-lg"></i>
                            <span><strong>Mushola Sekolah</strong> untuk pembiasaan ibadah</span>
                        </div>
                        <div class="p-3.5 rounded-xl bg-brand-blueLight border border-brand-blueSoft flex items-center gap-3 text-slate-800">
                            <i class="fa-solid fa-futbol text-slate-600 text-lg"></i>
                            <span><strong>Lapangan Olahraga</strong> (Basket, Voli, Futsal) &amp; UKS</span>
                        </div>
                    </div>
                `
            },
            prestasi: {
                title: "Prestasi Kejuaraan SMP Negeri 6 Petarukan",
                icon: "fa-solid fa-trophy",
                html: `
                    <p class="text-sm text-slate-600 mb-3">Rekapitulasi capaian kejuaraan peserta didik dan kontingen SMP Negeri 6 Petarukan di berbagai bidang:</p>
                    <div class="space-y-3 text-sm">
                        <div class="p-4 rounded-xl bg-brand-goldLight border border-brand-lime flex items-start justify-between gap-3">
                            <div>
                                <span class="text-[11px] font-bold uppercase text-slate-700">Kepramukaan • 2026</span>
                                <h4 class="font-bold text-slate-900 mt-0.5">Juara Umum Jambore Ranting Kec. Petarukan</h4>
                                <p class="text-xs text-slate-700 mt-1">Regu Penggalang Putra &amp; Putri • Kwarran Petarukan</p>
                            </div>
                            <span class="px-2.5 py-1 rounded-lg bg-brand-navy text-white text-xs font-bold shrink-0">Juara Umum</span>
                        </div>
                        <div class="p-4 rounded-xl bg-white border border-brand-blueSoft/60 flex items-start justify-between gap-3">
                            <div>
                                <span class="text-[11px] font-bold uppercase text-slate-500">Sains &amp; Akademik • 2026</span>
                                <h4 class="font-bold text-slate-900 mt-0.5">Finalis &amp; Medali Olimpiade Sains Nasional (OSN) Tingkat Kabupaten</h4>
                                <p class="text-xs text-slate-600 mt-1">Bidang IPA &amp; Matematika • Kab. Pemalang</p>
                            </div>
                            <span class="px-2.5 py-1 rounded-lg bg-brand-blueLight text-slate-900 text-xs font-bold shrink-0">Kabupaten</span>
                        </div>
                        <div class="p-4 rounded-xl bg-white border border-brand-blueSoft/60 flex items-start justify-between gap-3">
                            <div>
                                <span class="text-[11px] font-bold uppercase text-slate-500">Seni &amp; Budaya • 2025/2026</span>
                                <h4 class="font-bold text-slate-900 mt-0.5">Juara Harapan / Penyaji Unggulan FLS2N &amp; MAPSI</h4>
                                <p class="text-xs text-slate-600 mt-1">Seni Tari, Kreativitas Musik &amp; Keterampilan Siswa</p>
                            </div>
                            <span class="px-2.5 py-1 rounded-lg bg-brand-blueLight text-slate-900 text-xs font-bold shrink-0">Prestasi</span>
                        </div>
                        <div class="p-4 rounded-xl bg-white border border-brand-blueSoft/60 flex items-start justify-between gap-3">
                            <div>
                                <span class="text-[11px] font-bold uppercase text-slate-500">Olahraga • 2026</span>
                                <h4 class="font-bold text-slate-900 mt-0.5">Juara 1 &amp; 2 Cabang Beregu POPDA / O2SN Tingkat Kecamatan</h4>
                                <p class="text-xs text-slate-600 mt-1">Bola Voli, Futsal &amp; Atletik Pelajar</p>
                            </div>
                            <span class="px-2.5 py-1 rounded-lg bg-brand-blueLight text-slate-900 text-xs font-bold shrink-0">Kecamatan</span>
                        </div>
                    </div>
                `
            },
            agenda: {
                title: "Agenda & Kegiatan Mendatang Sekolah",
                icon: "fa-solid fa-calendar-check",
                html: `
                    <p class="text-sm text-slate-600 mb-3">Jadwal kegiatan akademik, kesiswaan, dan layanan informasi di SMP Negeri 6 Petarukan:</p>
                    <div class="space-y-3 text-sm">
                        <div class="p-4 rounded-xl bg-white border border-brand-blueSoft/60">
                            <div class="flex items-center justify-between gap-2 mb-1">
                                <span class="font-bold text-slate-900">Penilaian &amp; Evaluasi Akhir Semester Ganjil</span>
                                <span class="text-[11px] font-bold px-2 py-0.5 rounded bg-brand-blueLight text-slate-900">Desember 2026</span>
                            </div>
                            <p class="text-xs text-slate-600">Pelaksanaan asesmen sumatif akhir semester seluruh kelas VII, VIII, dan IX sesuai jadwal akademik.</p>
                        </div>
                        <div class="p-4 rounded-xl bg-white border border-brand-blueSoft/60">
                            <div class="flex items-center justify-between gap-2 mb-1">
                                <span class="font-bold text-slate-900">Class Meeting, Pentas Kreasi &amp; Pembagian Rapor</span>
                                <span class="text-[11px] font-bold px-2 py-0.5 rounded bg-brand-lime text-slate-900">Akhir Semester</span>
                            </div>
                            <p class="text-xs text-slate-600">Rangkaian lomba antarkelas, gelar kreativitas siswa, dan penyerahan rapor hasil belajar peserta didik.</p>
                        </div>
                        <div class="p-4 rounded-xl bg-brand-goldLight border border-brand-lime">
                            <div class="flex items-center justify-between gap-2 mb-1">
                                <span class="font-bold text-slate-900">Persiapan &amp; Posko Informasi SPMB 2026/2027</span>
                                <span class="text-[11px] font-bold px-2 py-0.5 rounded bg-brand-navy text-white">2026/2027</span>
                            </div>
                            <p class="text-xs text-slate-700">Layanan informasi jalur pendaftaran dan persyaratan calon murid baru di sekretariat sekolah (08.00 – 13.00 WIB).</p>
                        </div>
                    </div>
                `
            },
            kurikulum: {
                title: "Kurikulum Merdeka & Projek P5",
                icon: "fa-solid fa-book-open",
                html: `
                    <p class="text-sm text-slate-700 leading-relaxed">
                        <strong>SMP Negeri 6 Petarukan</strong> menerapkan <strong>Kurikulum Merdeka</strong> yang berpusat pada peserta didik (<em>student-centered learning</em>), menekankan penguatan kompetensi literasi, numerasi, serta pembentukan karakter melalui <strong>Projek Penguatan Profil Pelajar Pancasila (P5)</strong>.
                    </p>
                    <div class="p-4 rounded-xl bg-brand-goldLight border border-brand-lime text-sm space-y-2">
                        <p class="font-bold text-slate-900">Tema Projek P5 Unggulan SMPN 6 Petarukan:</p>
                        <ul class="list-disc pl-5 text-slate-700 space-y-1">
                            <li><strong>Kearifan Lokal:</strong> Mengenal budaya, kesenian, dan potensi ekonomi kreatif Kabupaten Pemalang.</li>
                            <li><strong>Gaya Hidup Berkelanjutan:</strong> Pengelolaan sampah, penghijauan kampus, dan pembiasaan peduli lingkungan.</li>
                            <li><strong>Bangunlah Jiwa dan Raganya:</strong> Kampanye anti-perundungan (<em>anti-bullying</em>) dan kesehatan remaja.</li>
                        </ul>
                    </div>
                `
            },
            ekskul: {
                title: "Ekstrakurikuler SMP Negeri 6 Petarukan",
                icon: "fa-solid fa-medal",
                html: `
                    <p class="text-sm text-slate-600 mb-3">Wadah pengembangan bakat, minat, kepemimpinan, dan prestasi non-akademik siswa SMPN 6 Petarukan:</p>
                    <div class="grid grid-cols-2 sm:grid-cols-3 gap-2.5 text-xs sm:text-sm font-medium text-slate-800">
                        <div class="p-3 rounded-xl bg-white border border-brand-blueSoft/60"><i class="fa-solid fa-campground text-slate-500 mr-1.5"></i> Pramuka (Wajib)</div>
                        <div class="p-3 rounded-xl bg-white border border-brand-blueSoft/60"><i class="fa-solid fa-flag text-slate-500 mr-1.5"></i> Paskibra</div>
                        <div class="p-3 rounded-xl bg-white border border-brand-blueSoft/60"><i class="fa-solid fa-kit-medical text-slate-500 mr-1.5"></i> PMR Madya</div>
                        <div class="p-3 rounded-xl bg-white border border-brand-blueSoft/60"><i class="fa-solid fa-futbol text-slate-500 mr-1.5"></i> Futsal &amp; Sepak Bola</div>
                        <div class="p-3 rounded-xl bg-white border border-brand-blueSoft/60"><i class="fa-solid fa-volleyball text-slate-500 mr-1.5"></i> Bola Voli</div>
                        <div class="p-3 rounded-xl bg-white border border-brand-blueSoft/60"><i class="fa-solid fa-music text-slate-500 mr-1.5"></i> Seni Tari &amp; Paduan Suara</div>
                        <div class="p-3 rounded-xl bg-white border border-brand-blueSoft/60"><i class="fa-solid fa-newspaper text-slate-500 mr-1.5"></i> Jurnalistik &amp; Mading</div>
                        <div class="p-3 rounded-xl bg-white border border-brand-blueSoft/60"><i class="fa-solid fa-atom text-slate-500 mr-1.5"></i> Klub OSN (IPA/IPS/MTK)</div>
                        <div class="p-3 rounded-xl bg-white border border-brand-blueSoft/60"><i class="fa-solid fa-book-quran text-slate-500 mr-1.5"></i> Rebana &amp; BTQ</div>
                    </div>
                `
            },
            jadwal: {
                title: "Jadwal KBM & Kalender Akademik",
                icon: "fa-regular fa-calendar-days",
                html: `
                    <div class="space-y-3 text-sm">
                        <div class="p-4 rounded-xl bg-white border border-brand-blueSoft/60">
                            <h4 class="font-bold text-slate-900 mb-2">Jam Kegiatan Belajar Mengajar (KBM):</h4>
                            <ul class="space-y-1.5 text-slate-700">
                                <li><strong>Senin:</strong> 07.00 – 14.00 WIB (Diawali Upacara Bendera &amp; Pembinaan Karakter)</li>
                                <li><strong>Selasa – Kamis:</strong> 07.00 – 14.00 WIB (Diawali Literasi Pagi / Tadarus 15 menit)</li>
                                <li><strong>Jumat:</strong> 07.00 – 11.30 WIB (Jumat Sehat / Jumat Bersih, dilanjutkan Ekstrakurikuler Sore)</li>
                                <li><strong>Sabtu:</strong> 07.00 – 12.30 WIB (Kokurikuler P5 &amp; Pengembangan Diri)</li>
                            </ul>
                        </div>
                    </div>
                `
            },
            spmb: {
                title: "Informasi SPMB / PPDB SMPN 6 Petarukan 2026/2027",
                icon: "fa-solid fa-id-card",
                html: `
                    <div class="p-4 rounded-xl bg-brand-goldLight border border-brand-lime text-sm text-slate-900 mb-4">
                        <strong>Gratis Biaya Pendaftaran!</strong> Seluruh proses Sistem Penerimaan Murid Baru (SPMB) SMP Negeri 6 Petarukan mengikuti ketentuan resmi Dindikpora Kabupaten Pemalang.
                    </div>
                    <h4 class="font-heading font-bold text-slate-900 text-sm uppercase mb-2">Persyaratan Umum Calon Murid Baru:</h4>
                    <ul class="space-y-2 text-sm text-slate-700 mb-4">
                        <li class="flex items-start gap-2"><i class="fa-solid fa-check text-slate-600 mt-1"></i><span>Telah lulus dan memiliki Ijazah / Surat Keterangan Lulus (SKL) SD/MI sederajat.</span></li>
                        <li class="flex items-start gap-2"><i class="fa-solid fa-check text-slate-600 mt-1"></i><span>Berusia paling tinggi 15 (lima belas) tahun pada tanggal 1 Juli tahun berjalan.</span></li>
                        <li class="flex items-start gap-2"><i class="fa-solid fa-check text-slate-600 mt-1"></i><span>Fotokopi Akta Kelahiran dan Kartu Keluarga (KK) yang diterbitkan minimal 1 tahun sebelum pendaftaran.</span></li>
                        <li class="flex items-start gap-2"><i class="fa-solid fa-check text-slate-600 mt-1"></i><span>Dokumen pendukung jalur khusus (KIP/PKH/DTKS untuk Afirmasi, atau Piagam Kejuaraan untuk Prestasi).</span></li>
                    </ul>
                    <div class="p-4 rounded-xl bg-brand-blueLight border border-brand-blueSoft text-xs text-slate-700">
                        <strong>Layanan Helpdesk SPMB SMPN 6 Petarukan:</strong><br>
                        Silakan datang langsung ke Ruang Sekretariat SPMB SMPN 6 Petarukan (Widodaren, Kec. Petarukan, Kabupaten Pemalang, Jawa Tengah 52362) pada hari kerja pukul 08.00 – 13.00 WIB atau hubungi telepon sekolah <strong>(0284) 327890</strong>.
                    </div>
                `
            }
        };

        function updateCategoryCounts() {
            const publishedArticles = getPublishedArticles();
            const draftArticles = getDraftArticles();
            const archivedArticles = getArchivedArticles();
            const counts = {
                all: publishedArticles.length,
                kegiatan: publishedArticles.filter(a => a.category === 'Kegiatan Siswa').length,
                prestasi: publishedArticles.filter(a => a.category === 'Prestasi').length,
                kurikulum: publishedArticles.filter(a => a.category === 'Kurikulum').length,
                pengumuman: publishedArticles.filter(a => a.category === 'Pengumuman').length
            };
            const serverCounts = articleMeta.counts;
            if (serverCounts) {
                const byCategory = serverCounts.categories || {};
                counts.all = serverCounts.published ?? counts.all;
                counts.kegiatan = byCategory['Kegiatan Siswa'] || 0;
                counts.prestasi = byCategory['Prestasi'] || 0;
                counts.kurikulum = byCategory['Kurikulum'] || 0;
                counts.pengumuman = byCategory['Pengumuman'] || 0;
            }
            const setText = (id, val) => {
                const el = document.getElementById(id);
                if (el) el.innerText = val;
            };
            setText('cat-count-all', counts.all);
            setText('cat-count-kegiatan', counts.kegiatan);
            setText('cat-count-prestasi', counts.prestasi);
            setText('cat-count-kurikulum', counts.kurikulum);
            setText('cat-count-pengumuman', counts.pengumuman);
            setText('admin-published-count', serverCounts?.published ?? publishedArticles.length);
            setText('admin-draft-count', serverCounts?.draft ?? draftArticles.length);
            setText('admin-archived-count', serverCounts?.archived ?? archivedArticles.length);
        }

        function refreshOpenCategoryPanel() {
            if (!activeAccordionCategory) return;
            const currentCat = activeAccordionCategory;
            activeAccordionCategory = null;
            selectCategoryAccordion(currentCat);
        }

        function selectCategoryAccordion(categoryName) {
            if (!categoryName || activeAccordionCategory === categoryName) {
                activeAccordionCategory = null;
            } else {
                activeAccordionCategory = categoryName;
            }

            const publishedArticles = getPublishedArticles();

            document.querySelectorAll('[data-cat-panel]').forEach(panel => {
                const cat = panel.getAttribute('data-cat-panel');
                const btn = document.querySelector(`.cat-menu-btn[data-cat="${cat}"]`);
                const chevron = btn ? btn.querySelector('.fa-chevron-right') : null;
                const isOpen = activeAccordionCategory === cat;

                if (btn) {
                    btn.classList.toggle('bg-brand-blueLight', isOpen);
                    btn.classList.toggle('text-slate-900', isOpen);
                    btn.classList.toggle('font-bold', isOpen);
                    btn.classList.toggle('ring-1', isOpen);
                    btn.classList.toggle('ring-brand-navy/30', isOpen);
                }
                if (chevron) {
                    chevron.classList.toggle('rotate-90', isOpen);
                }

                if (isOpen) {
                    const matched = cat === 'Semua'
                        ? publishedArticles
                        : publishedArticles.filter(a => a.category === cat);

                    if (matched.length === 0) {
                        panel.innerHTML = `<div class="px-3 py-2 rounded-lg bg-brand-cream text-xs text-slate-500 border border-brand-blueSoft/40">Belum ada berita terbit pada kategori ini.</div>`;
                    } else {
                        panel.innerHTML = matched.map(item => `
                            <button type="button" onclick="loadArticle(${item.id}); document.getElementById('artikel-konten').scrollIntoView({ behavior: 'smooth', block: 'start' });"
                                    class="w-full text-left p-2.5 rounded-xl bg-brand-cream hover:bg-brand-goldLight border border-brand-blueSoft/50 transition flex items-center gap-2.5">
                                <img src="${escapeHtml(item.thumb || item.image)}" onerror="this.onerror=null;this.src='https://placehold.co/120x120/292524/FFFFFF?text=SMPN+6';"
                                     alt="${escapeHtml(item.title)}" class="w-11 h-11 rounded-lg object-cover shrink-0">
                                <div class="min-w-0 flex-1">
                                    <p class="text-xs font-bold text-slate-900 line-clamp-2 leading-snug">${escapeHtml(item.title)}</p>
                                    <span class="text-[10px] text-slate-500">${escapeHtml(item.date)}</span>
                                </div>
                            </button>
                        `).join('');
                    }
                    panel.classList.remove('hidden');
                } else {
                    panel.innerHTML = '';
                    panel.classList.add('hidden');
                }
            });

            const resetBtn = document.getElementById('reset-category-btn');
            if (resetBtn) {
                resetBtn.classList.toggle('hidden', !activeAccordionCategory);
            }
        }

        function renderLatestNewsSidebar() {
            updateCategoryCounts();
            refreshOpenCategoryPanel();
            renderLoadMoreButton();

            const headingEl = document.getElementById('sidebar-news-heading');
            if (headingEl) {
                if (isAdminMode && adminListTab === 'draft') {
                    headingEl.innerHTML = `<span class="w-2 h-2 rounded-full bg-brand-lime ring-2 ring-brand-navy"></span><span>Draf Berita</span>`;
                } else if (isAdminMode && adminListTab === 'archived') {
                    headingEl.innerHTML = `<span class="w-2 h-2 rounded-full bg-brand-lime ring-2 ring-brand-navy"></span><span>Arsip Berita</span>`;
                } else {
                    headingEl.innerHTML = `<span class="w-2 h-2 rounded-full bg-brand-lime ring-2 ring-brand-navy"></span><span>Berita Terbaru</span>`;
                }
            }

            const container = document.getElementById('latest-news-list');
            let listToShow = getPublishedArticles();
            if (isAdminMode) {
                if (adminListTab === 'draft') {
                    listToShow = getDraftArticles();
                } else if (adminListTab === 'archived') {
                    listToShow = getArchivedArticles();
                }
            }

            if (listToShow.length === 0) {
                const emptyMsg = isAdminMode && adminListTab === 'draft'
                    ? 'Belum ada berita berstatus Draft.'
                    : (isAdminMode && adminListTab === 'archived'
                        ? 'Belum ada berita yang diarsipkan.'
                        : 'Belum ada berita terbit.');
                container.innerHTML = `<div class="p-4 rounded-xl bg-brand-cream border border-brand-blueSoft/50 text-xs text-slate-500 text-center">${emptyMsg}</div>`;
                return;
            }

            container.innerHTML = listToShow.map(article => {
                const isActive = article.id === currentArticleId;
                let statusPill = '';
                if (article.isArchived) {
                    statusPill = `<span class="text-[10px] font-bold px-1.5 py-0.5 rounded bg-amber-100 text-amber-900">Arsip</span>`;
                } else if (article.isDraft) {
                    statusPill = `<span class="text-[10px] font-bold px-1.5 py-0.5 rounded bg-sky-100 text-sky-900">Draf</span>`;
                }

                let adminActionButtons = '';
                if (isAdminMode) {
                    const editMini = `<button type="button" onclick="openBeritaModal(${article.id})" class="px-2 py-0.5 rounded bg-brand-blueLight hover:bg-brand-blueSoft text-slate-900 text-[10px] font-bold transition">Edit</button>`;
                    if (article.isArchived) {
                        adminActionButtons = `
                            <div class="mt-2 flex flex-wrap items-center gap-1.5" onclick="event.stopPropagation()">
                                ${editMini}
                                <button type="button" onclick="requestRestoreArticle(${article.id})" class="px-2 py-0.5 rounded bg-brand-lime hover:bg-brand-blueSoft text-slate-900 text-[10px] font-bold transition">Pulihkan</button>
                                <button type="button" onclick="requestPermanentDeleteArticle(${article.id})" class="px-2 py-0.5 rounded bg-rose-100 hover:bg-rose-600 text-rose-800 hover:text-white text-[10px] font-bold transition">Hapus</button>
                            </div>
                        `;
                    } else if (article.isDraft) {
                        adminActionButtons = `
                            <div class="mt-2 flex flex-wrap items-center gap-1.5" onclick="event.stopPropagation()">
                                ${editMini}
                                <button type="button" onclick="publishDraftArticle(${article.id})" class="px-2 py-0.5 rounded bg-brand-lime hover:bg-brand-blueSoft text-slate-900 text-[10px] font-bold transition">Terbitkan</button>
                                <button type="button" onclick="requestArchiveArticle(${article.id})" class="px-2 py-0.5 rounded bg-amber-100 hover:bg-amber-500 text-amber-900 hover:text-white text-[10px] font-bold transition">Arsipkan</button>
                            </div>
                        `;
                    } else {
                        adminActionButtons = `
                            <div class="mt-2 flex flex-wrap items-center gap-1.5" onclick="event.stopPropagation()">
                                ${editMini}
                                <button type="button" onclick="requestArchiveArticle(${article.id})" class="px-2 py-0.5 rounded bg-amber-100 hover:bg-amber-500 text-amber-900 hover:text-white text-[10px] font-bold transition">Arsipkan</button>
                                <button type="button" onclick="requestPermanentDeleteArticle(${article.id})" class="px-2 py-0.5 rounded bg-rose-100 hover:bg-rose-600 text-rose-800 hover:text-white text-[10px] font-bold transition">Hapus</button>
                            </div>
                        `;
                    }
                }

                return `
                    <article onclick="loadArticle(${article.id})" 
                             class="group cursor-pointer flex gap-3.5 p-2.5 rounded-xl transition ${isActive ? 'bg-brand-blueLight border border-brand-blueSoft' : 'hover:bg-brand-cream border border-transparent'}">
                        <div class="w-20 h-20 rounded-xl overflow-hidden shrink-0 bg-brand-cream border border-brand-blueSoft/60">
                            <img src="${escapeHtml(article.thumb || article.image)}" 
                                 onerror="this.onerror=null;this.src='https://placehold.co/200x200/292524/FFFFFF?text=SMPN+6';"
                                 alt="${escapeHtml(article.title)}" 
                                 class="w-full h-full object-cover">
                        </div>
                        <div class="flex-1 min-w-0">
                            <div class="flex items-center gap-1.5 mb-0.5 flex-wrap">
                                <span class="inline-block text-[10px] font-bold uppercase tracking-wider ${isActive ? 'text-slate-900 bg-brand-lime px-1.5 py-0.5 rounded' : 'text-slate-600'}">
                                    ${escapeHtml(article.category)}
                                </span>
                                ${statusPill}
                            </div>
                            <h4 class="font-heading font-bold text-xs sm:text-sm text-slate-900 group-hover:text-slate-700 transition line-clamp-2 leading-snug">
                                ${escapeHtml(article.title)}
                            </h4>
                            <div class="mt-1.5 flex items-center flex-wrap gap-x-2 gap-y-0.5 text-[11px] text-slate-400">
                                <span class="inline-flex items-center gap-1"><i class="fa-regular fa-calendar"></i><span>${escapeHtml(article.date)}</span></span>
                            </div>
                            ${adminActionButtons}
                        </div>
                    </article>
                `;
            }).join('');
        }

        function loadArticle(id) {
            const article = findArticle(id);
            if (!article) return;

            currentArticleId = id;
            currentArticleSlug = article.slug;
            if (selectedGalleryAlbum !== 'all') {
                selectedGalleryAlbum = 'current';
            }

            document.getElementById('breadcrumb-category').innerText = article.category;
            document.getElementById('breadcrumb-title').innerText = article.title;
            document.getElementById('article-category').innerHTML = `<i class="fa-solid fa-newspaper text-[10px] text-brand-lime"></i><span>${escapeHtml(article.category)}</span>`;
            document.getElementById('article-subbadge').innerText = article.subbadge;
            document.getElementById('article-title').innerText = article.title;
            document.getElementById('article-author').innerText = article.author;
            document.getElementById('article-date').innerText = article.date;
            document.getElementById('article-readtime').innerText = article.readTime;

            document.getElementById('article-image').src = article.image;
            document.getElementById('article-caption').innerHTML = `<i class="fa-solid fa-camera text-slate-500 mt-0.5"></i><span>${escapeHtml(article.caption)}</span>`;
            renderArticleBody(article);

            renderArticleAdminActions();
            renderGallerySection();
            renderCommentsSection();
            syncArticleUrl(article);
            ensureArticleDetail(article);

            const tagsContainer = document.getElementById('article-tags');
            tagsContainer.innerHTML = article.tags.map(tag => `
                <button type="button" data-tag="${escapeHtml(tag)}" onclick="quickSearch(this.dataset.tag)" class="px-3 py-1 rounded-lg bg-white hover:bg-brand-navy hover:text-white text-slate-700 text-xs font-medium border border-brand-blueSoft/70 transition">#${escapeHtml(tag.replace(/\s+/g, ''))}</button>
            `).join('');

            renderLatestNewsSidebar();
            refreshNavActiveHighlight();
        }

        function handleSearchSubmit(event, inputId) {
            event.preventDefault();
            const query = document.getElementById(inputId).value.trim();
            if (!query) {
                showToast('Masukkan kata kunci pencarian terlebih dahulu.');
                return;
            }
            const modal = document.getElementById('header-search-modal');
            if (!modal.classList.contains('hidden')) {
                modal.classList.add('hidden');
                syncBodyScrollLock();
            }
            executeSearch(query);
        }

        function quickSearch(keyword) {
            const modal = document.getElementById('header-search-modal');
            if (!modal.classList.contains('hidden')) {
                modal.classList.add('hidden');
                syncBodyScrollLock();
            }
            document.getElementById('sidebar-search-input').value = keyword;
            executeSearch(keyword);
        }

        async function executeSearch(query) {
            let results = [];
            try {
                const response = await apiRequest(`/articles/search?q=${encodeURIComponent(query)}`, { method: 'GET' });
                results = (response.data || []).map(item => {
                    const known = findArticle(Number(item.id));
                    if (known) return known;
                    const fresh = normalizeArticle(item);
                    extraArticles.push(fresh);
                    return fresh;
                });
            } catch (err) {
                showToast(err.message || 'Pencarian gagal. Coba lagi.');
                return;
            }

            const banner = document.getElementById('search-results-banner');
            const listEl = document.getElementById('search-results-list');
            document.getElementById('search-query-display').innerText = query;

            if (results.length === 0) {
                listEl.innerHTML = `
                    <div class="col-span-full py-6 text-center text-slate-500 text-sm">
                        <i class="fa-regular fa-folder-open text-2xl text-slate-300 mb-2 block"></i>
                        Tidak ditemukan berita yang cocok dengan kata kunci "<strong>${escapeHtml(query)}</strong>".
                    </div>
                `;
            } else {
                listEl.innerHTML = results.map(item => `
                    <div onclick="loadArticle(${item.id}); clearSearch();" class="cursor-pointer p-3.5 rounded-xl bg-brand-cream hover:bg-brand-blueLight border border-brand-blueSoft/60 hover:border-brand-navy transition flex gap-3.5 items-center">
                        <img src="${escapeHtml(item.thumb || item.image)}" alt="${escapeHtml(item.title)}" class="w-16 h-16 rounded-lg object-cover shrink-0">
                        <div>
                            <span class="text-[10px] font-bold uppercase text-slate-600">${escapeHtml(item.category)}</span>
                            <h4 class="font-heading font-bold text-sm text-slate-900 line-clamp-2">${escapeHtml(item.title)}</h4>
                            <span class="text-[11px] text-slate-400">${escapeHtml(item.date)}</span>
                        </div>
                    </div>
                `).join('');
            }

            banner.classList.remove('hidden');
        }

        function clearSearch() {
            document.getElementById('search-results-banner').classList.add('hidden');
        }

        function openInfoModal(sectionKey) {
            const data = schoolInfoModals[sectionKey];
            if (!data) return;
            document.getElementById('info-modal-title').innerText = data.title;
            document.getElementById('info-modal-icon-wrap').innerHTML = data.iconImage
                ? `<img id="info-modal-icon" src="${escapeHtml(data.iconImage)}" alt="" class="w-full h-full object-cover object-top">`
                : `<i id="info-modal-icon" class="${escapeHtml(data.icon)} text-lg"></i>`;
            document.getElementById('info-modal-content').innerHTML = data.html;
            document.getElementById('info-modal').classList.remove('hidden');
            syncBodyScrollLock();
        }

        function closeInfoModal() {
            document.getElementById('info-modal').classList.add('hidden');
            syncBodyScrollLock();
        }

        function toggleMobileMenu() {
            document.getElementById('mobile-menu').classList.toggle('hidden');
        }

        function toggleHeaderSearch() {
            const modal = document.getElementById('header-search-modal');
            modal.classList.toggle('hidden');
            syncBodyScrollLock();
            if (!modal.classList.contains('hidden')) {
                setTimeout(() => document.getElementById('modal-search-input').focus(), 100);
            }
        }

        function updateLightboxView() {
            if (!lightboxItems || lightboxItems.length === 0) return;
            const current = lightboxItems[lightboxIndex] || lightboxItems[0];
            document.getElementById('lightbox-img').src = current.url;
            document.getElementById('lightbox-caption').innerText = current.caption || '';
            const badgeEl = document.getElementById('lightbox-album-badge');
            if (badgeEl) {
                badgeEl.innerText = current.album || 'Dokumentasi SMPN 6 Petarukan';
            }
            const counterEl = document.getElementById('lightbox-counter');
            if (counterEl) {
                counterEl.innerText = `${lightboxIndex + 1} / ${lightboxItems.length}`;
            }
        }

        function openLightboxAt(idx) {
            if (!lightboxItems || lightboxItems.length === 0) return;
            lightboxIndex = Math.max(0, Math.min(idx, lightboxItems.length - 1));
            updateLightboxView();
            document.getElementById('lightbox-modal').classList.remove('hidden');
            syncBodyScrollLock();
        }

        function openLightbox(imgSrc, captionText, albumText) {
            lightboxItems = [{
                url: imgSrc,
                caption: captionText,
                album: albumText || 'Dokumentasi SMPN 6 Petarukan'
            }];
            lightboxIndex = 0;
            updateLightboxView();
            document.getElementById('lightbox-modal').classList.remove('hidden');
            syncBodyScrollLock();
        }

        function nextLightboxPhoto() {
            if (!lightboxItems || lightboxItems.length <= 1) return;
            lightboxIndex = (lightboxIndex + 1) % lightboxItems.length;
            updateLightboxView();
        }

        function prevLightboxPhoto() {
            if (!lightboxItems || lightboxItems.length <= 1) return;
            lightboxIndex = (lightboxIndex - 1 + lightboxItems.length) % lightboxItems.length;
            updateLightboxView();
        }

        function closeLightbox() {
            document.getElementById('lightbox-modal').classList.add('hidden');
            syncBodyScrollLock();
        }

        function copyArticleLink() {
            const dummyInput = document.createElement('input');
            const titleSlug = document.getElementById('article-title').innerText
                .toLowerCase()
                .replace(/[^a-z0-9]+/g, '-')
                .replace(/(^-|-$)/g, '');
            dummyInput.value = `${window.location.origin}/?berita=${currentArticleId}-${titleSlug}`;
            document.body.appendChild(dummyInput);
            dummyInput.select();
            try {
                document.execCommand('copy');
                showToast('Tautan berita SMPN 6 Petarukan berhasil disalin!');
            } catch (err) {
                showToast('Gagal menyalin tautan.');
            }
            document.body.removeChild(dummyInput);
        }

        function shareArticle(platform) {
            const title = encodeURIComponent(document.getElementById('article-title').innerText + ' - SMP Negeri 6 Petarukan');
            const current = findArticle(currentArticleId);
            const shareLink = current && current.slug && !current.isDraft && !current.isArchived
                ? `${window.location.origin}/berita/${current.slug}`
                : window.location.origin;
            const url = encodeURIComponent(shareLink);
            let shareUrl = '';

            if (platform === 'whatsapp') {
                shareUrl = `https://api.whatsapp.com/send?text=${title}%20${url}`;
            } else if (platform === 'facebook') {
                shareUrl = `https://www.facebook.com/sharer/sharer.php?u=${url}`;
            } else if (platform === 'twitter') {
                shareUrl = `https://twitter.com/intent/tweet?text=${title}&url=${url}`;
            }

            if (shareUrl) {
                window.open(shareUrl, '_blank', 'noopener,noreferrer');
            }
        }

        function escapeHtml(str) {
            return String(str ?? '').replace(/[&<>"']/g, ch => ({
                '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;'
            }[ch]));
        }

        function showToast(message) {
            const container = document.getElementById('toast-container');
            const toast = document.createElement('div');
            toast.className = 'pointer-events-auto bg-stone-900 text-white text-xs sm:text-sm font-medium px-4 py-3 rounded-xl shadow-xl border border-stone-700 flex items-center gap-2.5 transform transition-all duration-300 translate-y-2 opacity-0';
            toast.innerHTML = `<i class="fa-solid fa-circle-check text-brand-lime text-base"></i><span>${escapeHtml(message)}</span>`;
            
            container.appendChild(toast);
            requestAnimationFrame(() => {
                toast.classList.remove('translate-y-2', 'opacity-0');
            });

            setTimeout(() => {
                toast.classList.add('translate-y-2', 'opacity-0');
                setTimeout(() => toast.remove(), 300);
            }, 3200);
        }

        document.addEventListener('keydown', (e) => {
            const lightboxOpen = !document.getElementById('lightbox-modal').classList.contains('hidden');
            if (lightboxOpen) {
                if (e.key === 'ArrowRight') {
                    nextLightboxPhoto();
                    return;
                }
                if (e.key === 'ArrowLeft') {
                    prevLightboxPhoto();
                    return;
                }
            }
            if (e.key === 'Escape') {
                closeLightbox();
                closeInfoModal();
                closeBeritaModal();
                closeAdminLoginModal();
                closeGalleryUploadModal();
                closeAdminDialogs();
                closeConfirmActionModal();
                document.getElementById('header-search-modal').classList.add('hidden');
                syncBodyScrollLock();
            }
        });

        window.addEventListener('DOMContentLoaded', async () => {
            document.body.style.overflowY = 'auto';
            initDynamicNavHighlight();
            renderHeroSlide(0);
            resetHeroAutoSlide();

            await checkAdminSession();
            await fetchArticlesFromApi(false);
            await fetchGalleryFromApi();
            urlSyncEnabled = true;

            if (INITIAL_ARTICLE_SLUG && currentArticleId !== null) {
                document.getElementById('artikel-konten')?.scrollIntoView({ behavior: 'smooth', block: 'start' });
            }
        });
    </script>
</body>
</html>