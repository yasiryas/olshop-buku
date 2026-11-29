<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Halaman Tidak Ditemukan | Wigati Buku</title>
    @vite(['resources/css/app.css'])
    <link rel="stylesheet" href="{{ asset('assets/fontawesome/css/all.min.css') }}">
</head>
<body class="font-sans text-gray-900 antialiased">
    <div class="min-h-screen flex flex-col items-center justify-center bg-gray-50 p-6">
        <div class="w-full max-w-md text-center">
            <div class="mx-auto mb-6 h-16 w-16 rounded-full bg-amber-100 flex items-center justify-center">
                <i class="fa-solid fa-circle-info text-2xl text-amber-600" aria-hidden="true"></i>
            </div>
            <h1 class="text-2xl font-bold mb-2">Halaman Tidak Ditemukan</h1>
            <p class="mb-6 text-gray-600">
                Artikel atau halaman yang Anda cari sudah dihapus atau tidak tersedia.
            </p>
            <div class="flex items-center justify-center gap-3">
                <a href="{{ route('front.index') }}"
                    class="px-4 py-2 rounded-full text-sm font-semibold bg-white border border-gray-300 text-gray-700 hover:bg-gray-100 transition">
                    Kembali ke Toko
                </a>
                @auth
                    <a href="{{ route('dashboard') }}"
                        class="px-4 py-2 rounded-full text-sm font-semibold bg-indigo-600 text-white hover:bg-indigo-700 transition">
                        Ke Dashboard
                    </a>
                @endauth
            </div>
        </div>
    </div>
</body>
</html>
