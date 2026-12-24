<x-layouts.auth title="Terima undangan">
    <h1 class="text-2xl font-semibold">Bergabung ke {{ $invitation->management->name }}</h1>
    <p class="mt-3 text-sm leading-relaxed text-white/70">
        Anda diundang sebagai
        <span class="font-medium text-uturn-text">{{ $invitation->role->value === 'finance' ? 'Finance' : 'Personel' }}</span>
        dengan email <span class="font-medium text-uturn-text">{{ $invitation->email }}</span>.
        @if ($invitation->invitationBands->isNotEmpty())
            Band terkait:
            {{ $invitation->invitationBands->map(fn ($row) => $row->band->name.' ('.$row->position.')')->join(', ') }}.
        @endif
    </p>
    <p class="mt-2 text-sm text-white/60">Setelah menerima, manajer akan meninjau permintaan Anda sebelum akun dapat masuk.</p>

    <form method="POST" action="{{ route('invitations.accept', $token) }}" class="mt-8 space-y-5" data-auth-form>
        @csrf
        <x-auth-input name="name" label="Nama lengkap" autocomplete="name" placeholder="Nama lengkap Anda" />
        <div>
            <x-auth-input name="password" label="Kata sandi" type="password" autocomplete="new-password" placeholder="Minimal 15 karakter" />
            <button type="button" data-toggle-password="password" class="mt-1.5 text-sm text-uturn-accent hover:underline">Tampilkan kata sandi</button>
        </div>
        <x-auth-input name="password_confirmation" label="Konfirmasi kata sandi" type="password" autocomplete="new-password" placeholder="Ulangi kata sandi" />

        <button type="submit" data-submit-button
            class="w-full rounded-lg bg-uturn-accent px-4 py-2.5 font-semibold text-uturn-bg transition hover:brightness-110 focus:outline-none focus:ring-2 focus:ring-uturn-accent/60 disabled:opacity-60">
            Terima Undangan
        </button>
    </form>
</x-layouts.auth>
