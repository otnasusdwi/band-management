<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Dasbor — uturn</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-uturn-bg text-uturn-text antialiased">
    <header class="border-b border-white/10">
        <div class="mx-auto flex max-w-6xl items-center justify-between px-4 py-4 sm:px-8">
            <div>
                <p class="text-xl font-bold tracking-tight">uturn</p>
                <p class="text-sm text-white/60">{{ $member->management->name }}</p>
            </div>
            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button type="submit" class="rounded-lg border border-white/15 px-4 py-2 text-sm hover:bg-white/5 focus:outline-none focus:ring-2 focus:ring-uturn-accent/60">
                    Keluar
                </button>
            </form>
        </div>
    </header>

    <main class="mx-auto max-w-6xl px-4 py-10 sm:px-8">
        <h1 class="text-2xl font-semibold">Halo, {{ auth()->user()->name }}</h1>
        <p class="mt-2 text-sm text-white/60">
            Anda masuk sebagai
            <span class="font-medium text-uturn-text">{{ match ($member->role->value) { 'manager' => 'Manajer', 'personnel' => 'Personel', 'finance' => 'Finance' } }}</span>
            di {{ $member->management->name }}.
        </p>

        <div class="mt-8 rounded-2xl bg-uturn-panel p-6">
            @if ($member->role->value === 'manager')
                <h2 class="font-semibold">Langkah berikutnya: tambah band</h2>
                <p class="mt-1 text-sm text-white/60">Ringkasan jadwal, pesanan, dan akun pengguna akan tampil di sini.</p>
                <div class="mt-4 flex flex-wrap gap-3">
                    <a href="{{ route('members.index') }}" class="rounded-lg bg-uturn-accent px-4 py-2.5 font-semibold text-uturn-bg hover:brightness-110">Tambah Band &amp; Undang Anggota</a>
                </div>
            @elseif ($member->role->value === 'personnel')
                <h2 class="font-semibold">Jadwal saya</h2>
                <p class="mt-1 text-sm text-white/60">Jadwal pribadi dari semua band yang Anda ikuti akan tampil di sini.</p>
            @else
                <h2 class="font-semibold">Keuangan</h2>
                <p class="mt-1 text-sm text-white/60">Tagihan jatuh tempo dan pembayaran akan tampil di sini.</p>
            @endif
        </div>
    </main>
</body>
</html>
