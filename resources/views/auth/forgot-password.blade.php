<x-layouts.auth title="Lupa kata sandi">
    <h1 class="text-2xl font-semibold">Lupa kata sandi</h1>
    <p class="mt-3 text-sm leading-relaxed text-white/70">
        Masukkan email akun Anda. Jika terdaftar sebagai akun aktif,
        kami mengirim tautan untuk membuat kata sandi baru.
    </p>

    <form method="POST" action="{{ route('password.email') }}" class="mt-8 space-y-5" data-auth-form>
        @csrf
        <x-auth-input name="email" label="Email" type="email" autocomplete="email" placeholder="nama@contoh.id" />
        <button type="submit" data-submit-button
            class="w-full rounded-lg bg-uturn-accent px-4 py-2.5 font-semibold text-uturn-bg transition hover:brightness-110 focus:outline-none focus:ring-2 focus:ring-uturn-accent/60 disabled:opacity-60">
            Kirim Tautan
        </button>
    </form>

    <p class="mt-6 text-center text-sm text-white/60">
        <a href="{{ route('login') }}" class="font-medium text-uturn-accent hover:underline">Kembali ke login</a>
    </p>
</x-layouts.auth>
