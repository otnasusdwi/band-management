<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $title ?? 'uturn' }} — uturn</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-uturn-bg text-uturn-text antialiased">
    <div class="mx-auto grid min-h-screen max-w-6xl lg:grid-cols-2">
        <aside class="hidden flex-col justify-between p-12 lg:flex">
            <div>
                <p class="text-3xl font-bold tracking-tight">uturn</p>
                <p class="mt-1 text-sm text-white/60">Manajemen band</p>
            </div>
            <p class="max-w-sm text-sm leading-relaxed text-white/60">
                Satu manajemen untuk banyak band. Jadwal, personel, dan keuangan
                dalam satu tempat.
            </p>
        </aside>

        <main class="flex items-center justify-center px-4 py-10 sm:px-8">
            <div class="w-full max-w-md">
                <div class="mb-8 lg:hidden">
                    <p class="text-3xl font-bold tracking-tight">uturn</p>
                    <p class="mt-1 text-sm text-white/60">Manajemen band</p>
                </div>

                <div class="rounded-2xl bg-uturn-panel p-6 shadow-xl sm:p-8">
                    @if (session('status'))
                        <div role="status" class="mb-6 rounded-lg border border-uturn-accent/40 bg-uturn-accent/10 px-4 py-3 text-sm">
                            {{ session('status') }}
                        </div>
                    @endif

                    {{ $slot }}
                </div>
            </div>
        </main>
    </div>
</body>
</html>
