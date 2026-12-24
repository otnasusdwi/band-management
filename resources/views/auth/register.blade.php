<x-layouts.auth title="Buat manajemen baru">
    <h1 class="text-2xl font-semibold">Buat manajemen baru</h1>
    <p class="mt-2 text-sm text-white/60">
        Sudah diundang sebagai personel atau finance? Buka tautan di email undangan.
    </p>

    <form method="POST" action="{{ route('register.store') }}" class="mt-8 space-y-5" data-auth-form>
        @csrf
        <x-auth-input name="management_name" label="Nama manajemen" autocomplete="organization" placeholder="mis. Manajemen Senja" />
        <x-auth-input name="name" label="Nama lengkap manajer" autocomplete="name" placeholder="Nama lengkap Anda" />
        <x-auth-input name="email" label="Email" type="email" autocomplete="email" placeholder="nama@contoh.id" />
        <div>
            <x-auth-input name="password" label="Kata sandi" type="password" autocomplete="new-password" placeholder="Minimal 15 karakter" />
            <button type="button" data-toggle-password="password" class="mt-1.5 text-sm text-uturn-accent hover:underline">Tampilkan kata sandi</button>
        </div>
        <x-auth-input name="password_confirmation" label="Konfirmasi kata sandi" type="password" autocomplete="new-password" placeholder="Ulangi kata sandi" />

        <button type="submit" data-submit-button
            class="w-full rounded-lg bg-uturn-accent px-4 py-2.5 font-semibold text-uturn-bg transition hover:brightness-110 focus:outline-none focus:ring-2 focus:ring-uturn-accent/60 disabled:opacity-60">
            Buat Manajemen
        </button>
    </form>

    <p class="mt-6 text-center text-sm text-white/60">
        Sudah punya manajemen?
        <a href="{{ route('login') }}" class="font-medium text-uturn-accent hover:underline">Kembali ke login</a>
    </p>
</x-layouts.auth>
