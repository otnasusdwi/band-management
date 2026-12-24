<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Anggota — uturn</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-uturn-bg text-uturn-text antialiased">
    <header class="border-b border-white/10">
        <div class="mx-auto flex max-w-6xl items-center justify-between px-4 py-4 sm:px-8">
            <div>
                <a href="{{ route('dashboard') }}" class="text-xl font-bold tracking-tight">uturn</a>
                <p class="text-sm text-white/60">{{ $management->name }}</p>
            </div>
            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button type="submit" class="rounded-lg border border-white/15 px-4 py-2 text-sm hover:bg-white/5 focus:outline-none focus:ring-2 focus:ring-uturn-accent/60">Keluar</button>
            </form>
        </div>
    </header>

    <main class="mx-auto max-w-6xl space-y-8 px-4 py-10 sm:px-8">
        <h1 class="text-2xl font-semibold">Anggota &amp; undangan</h1>

        @if (session('status'))
            <div role="status" class="rounded-lg border border-uturn-accent/40 bg-uturn-accent/10 px-4 py-3 text-sm">{{ session('status') }}</div>
        @endif
        @if ($errors->any())
            <div role="alert" class="rounded-lg border border-red-400/40 bg-red-400/10 px-4 py-3 text-sm">
                <ul class="list-inside list-disc">
                    @foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach
                </ul>
            </div>
        @endif

        <section class="rounded-2xl bg-uturn-panel p-6">
            <h2 class="font-semibold">Tambah band</h2>
            <form method="POST" action="{{ route('bands.store') }}" class="mt-4 flex flex-wrap gap-3">
                @csrf
                <input name="name" value="{{ old('name') }}" placeholder="Nama band"
                    class="min-w-56 flex-1 rounded-lg border border-white/15 bg-uturn-bg px-3.5 py-2.5 placeholder:text-white/35 focus:border-uturn-accent focus:outline-none focus:ring-2 focus:ring-uturn-accent/60">
                <button type="submit" class="rounded-lg bg-uturn-accent px-4 py-2.5 font-semibold text-uturn-bg hover:brightness-110 focus:outline-none focus:ring-2 focus:ring-uturn-accent/60">Tambah Band</button>
            </form>
            @if ($bands->isNotEmpty())
                <p class="mt-3 text-sm text-white/60">Band: {{ $bands->pluck('name')->join(', ') }}</p>
            @endif
        </section>

        <section class="rounded-2xl bg-uturn-panel p-6">
            <h2 class="font-semibold">Undang personel / finance</h2>
            <form method="POST" action="{{ route('invitations.store') }}" class="mt-4 space-y-5">
                @csrf
                <div class="grid gap-4 sm:grid-cols-2">
                    <div>
                        <label for="email" class="mb-1.5 block text-sm font-medium">Email</label>
                        <input id="email" name="email" type="email" value="{{ old('email') }}" placeholder="nama@contoh.id"
                            class="w-full rounded-lg border border-white/15 bg-uturn-bg px-3.5 py-2.5 placeholder:text-white/35 focus:border-uturn-accent focus:outline-none focus:ring-2 focus:ring-uturn-accent/60">
                    </div>
                    <div>
                        <label for="role" class="mb-1.5 block text-sm font-medium">Peran</label>
                        <select id="role" name="role" class="w-full rounded-lg border border-white/15 bg-uturn-bg px-3.5 py-2.5 focus:border-uturn-accent focus:outline-none focus:ring-2 focus:ring-uturn-accent/60">
                            <option value="personnel" @selected(old('role') === 'personnel')>Personel</option>
                            <option value="finance" @selected(old('role') === 'finance')>Finance</option>
                        </select>
                    </div>
                </div>

                <fieldset>
                    <legend class="text-sm font-medium">Band &amp; posisi (untuk personel)</legend>
                    @forelse ($bands as $band)
                        <div class="mt-3 flex flex-wrap items-center gap-3">
                            <label class="flex min-w-40 items-center gap-2 text-sm">
                                <input type="checkbox" name="bands[]" value="{{ $band->id }}"
                                    @checked(in_array($band->id, old('bands', [])))
                                    class="h-4 w-4 rounded border-white/30 bg-uturn-bg accent-[#ff8533]">
                                {{ $band->name }}
                            </label>
                            <input name="positions[{{ $band->id }}]" value="{{ old('positions.'.$band->id) }}" placeholder="Posisi, mis. Gitaris"
                                class="min-w-48 flex-1 rounded-lg border border-white/15 bg-uturn-bg px-3.5 py-2 placeholder:text-white/35 focus:border-uturn-accent focus:outline-none focus:ring-2 focus:ring-uturn-accent/60">
                        </div>
                    @empty
                        <p class="mt-2 text-sm text-white/60">Belum ada band. Tambahkan band dulu sebelum mengundang personel.</p>
                    @endforelse
                </fieldset>

                <button type="submit" class="rounded-lg bg-uturn-accent px-4 py-2.5 font-semibold text-uturn-bg hover:brightness-110 focus:outline-none focus:ring-2 focus:ring-uturn-accent/60">Kirim Undangan</button>
            </form>
        </section>

        @if ($pendingMembers->isNotEmpty())
            <section class="rounded-2xl bg-uturn-panel p-6">
                <h2 class="font-semibold">Menunggu persetujuan</h2>
                <ul class="mt-4 divide-y divide-white/10">
                    @foreach ($pendingMembers as $pending)
                        <li class="flex flex-wrap items-center justify-between gap-3 py-3">
                            <div>
                                <p class="font-medium">{{ $pending->user->name }}</p>
                                <p class="text-sm text-white/60">{{ $pending->user->email }} · {{ $pending->role->value === 'finance' ? 'Finance' : 'Personel' }}</p>
                            </div>
                            <div class="flex gap-2">
                                <form method="POST" action="{{ route('approvals.approve', $pending->id) }}">
                                    @csrf
                                    <button type="submit" class="rounded-lg bg-uturn-accent px-4 py-2 text-sm font-semibold text-uturn-bg hover:brightness-110">Setujui</button>
                                </form>
                                <form method="POST" action="{{ route('approvals.reject', $pending->id) }}">
                                    @csrf
                                    <button type="submit" class="rounded-lg border border-white/15 px-4 py-2 text-sm hover:bg-white/5">Tolak</button>
                                </form>
                            </div>
                        </li>
                    @endforeach
                </ul>
            </section>
        @endif

        @if ($invitations->isNotEmpty())
            <section class="rounded-2xl bg-uturn-panel p-6">
                <h2 class="font-semibold">Undangan terkirim</h2>
                <ul class="mt-4 divide-y divide-white/10">
                    @foreach ($invitations as $invitation)
                        <li class="flex flex-wrap items-center justify-between gap-3 py-3">
                            <div>
                                <p class="font-medium">{{ $invitation->email }}</p>
                                <p class="text-sm text-white/60">
                                    {{ $invitation->role->value === 'finance' ? 'Finance' : 'Personel' }}
                                    @foreach ($invitation->invitationBands as $row)
                                        · {{ $row->band->name }} ({{ $row->position }})
                                    @endforeach
                                    · berlaku sampai {{ $invitation->expires_at->format('d M Y H:i') }}
                                </p>
                            </div>
                            <div class="flex gap-2">
                                <form method="POST" action="{{ route('invitations.resend', $invitation->id) }}">
                                    @csrf
                                    <button type="submit" class="rounded-lg border border-white/15 px-4 py-2 text-sm hover:bg-white/5">Kirim Ulang</button>
                                </form>
                                <form method="POST" action="{{ route('invitations.revoke', $invitation->id) }}">
                                    @csrf
                                    <button type="submit" class="rounded-lg border border-white/15 px-4 py-2 text-sm hover:bg-white/5">Cabut</button>
                                </form>
                            </div>
                        </li>
                    @endforeach
                </ul>
            </section>
        @endif

        <section class="rounded-2xl bg-uturn-panel p-6">
            <h2 class="font-semibold">Anggota</h2>
            <ul class="mt-4 divide-y divide-white/10">
                @foreach ($members as $row)
                    <li class="flex flex-wrap items-center justify-between gap-3 py-3">
                        <div>
                        <p class="font-medium">{{ $row->user->name }}</p>
                        <p class="text-sm text-white/60">
                            {{ $row->user->email }} ·
                            {{ match ($row->role->value) { 'manager' => 'Manajer', 'personnel' => 'Personel', 'finance' => 'Finance' } }} ·
                            {{ match ($row->status->value) { 'active' => 'Aktif', 'rejected' => 'Ditolak', 'deactivated' => 'Dinonaktifkan', default => $row->status->value } }}
                            @foreach ($row->bandMembers as $assignment)
                                · {{ $assignment->band->name }} ({{ $assignment->position }})
                            @endforeach
                        </p>
                        </div>
                        @if ($row->user_id !== auth()->id())
                            @if ($row->status->value === 'active')
                                <form method="POST" action="{{ route('members.deactivate', $row->id) }}">
                                    @csrf
                                    <button type="submit" class="rounded-lg border border-white/15 px-4 py-2 text-sm hover:bg-white/5">Nonaktifkan</button>
                                </form>
                            @elseif ($row->status->value === 'deactivated')
                                <form method="POST" action="{{ route('members.reactivate', $row->id) }}">
                                    @csrf
                                    <button type="submit" class="rounded-lg border border-white/15 px-4 py-2 text-sm hover:bg-white/5">Aktifkan Kembali</button>
                                </form>
                            @endif
                        @endif
                    </li>
                @endforeach
            </ul>
        </section>
    </main>
</body>
</html>
