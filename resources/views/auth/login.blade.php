<x-layouts.auth title="Masuk">
    <h1 class="text-2xl font-semibold">Masuk ke uturn</h1>

    <form method="POST" action="{{ route('login.store') }}" class="mt-8 space-y-5" data-auth-form>
        @csrf
        <x-auth-input name="email" label="Email" type="email" autocomplete="email" placeholder="nama@contoh.id" />
        <div>
            <x-auth-input name="password" label="Kata sandi" type="password" autocomplete="current-password" placeholder="Masukkan kata sandi" />
            <div class="mt-1.5 flex items-center justify-between">
                <button type="button" data-toggle-password="password" class="text-sm text-uturn-accent hover:underline">Tampilkan</button>
                <a href="{{ route('password.request') }}" class="text-sm text-uturn-accent hover:underline">Lupa kata sandi?</a>
            </div>
        </div>

        <button type="submit" data-submit-button data-loading-text="Memeriksa…"
            class="w-full rounded-lg bg-uturn-accent px-4 py-2.5 font-semibold text-uturn-bg transition hover:brightness-110 focus:outline-none focus:ring-2 focus:ring-uturn-accent/60 disabled:opacity-60">
            Masuk
        </button>
    </form>

    <p class="mt-6 text-center text-sm text-white/60">
        Belum punya manajemen?
        <a href="{{ route('register') }}" class="font-medium text-uturn-accent hover:underline">Daftar</a>
    </p>
</x-layouts.auth>
