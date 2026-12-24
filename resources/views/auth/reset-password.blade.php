<x-layouts.auth title="Atur ulang kata sandi">
    <h1 class="text-2xl font-semibold">Buat kata sandi baru</h1>

    <form method="POST" action="{{ route('password.update') }}" class="mt-8 space-y-5" data-auth-form>
        @csrf
        <input type="hidden" name="token" value="{{ $token }}">
        <div>
            <label for="email" class="mb-1.5 block text-sm font-medium">Email</label>
            <input id="email" name="email" type="email" value="{{ old('email', $email) }}" autocomplete="email"
                class="w-full rounded-lg border border-white/15 bg-uturn-bg px-3.5 py-2.5 placeholder:text-white/35 focus:border-uturn-accent focus:outline-none focus:ring-2 focus:ring-uturn-accent/60">
            @error('email')<p role="alert" class="mt-1.5 text-sm text-red-300">{{ $message }}</p>@enderror
        </div>
        <div>
            <x-auth-input name="password" label="Kata sandi baru" type="password" autocomplete="new-password" placeholder="Minimal 15 karakter" />
            <button type="button" data-toggle-password="password" class="mt-1.5 text-sm text-uturn-accent hover:underline">Tampilkan kata sandi</button>
        </div>
        <x-auth-input name="password_confirmation" label="Konfirmasi kata sandi" type="password" autocomplete="new-password" placeholder="Ulangi kata sandi" />

        <button type="submit" data-submit-button
            class="w-full rounded-lg bg-uturn-accent px-4 py-2.5 font-semibold text-uturn-bg transition hover:brightness-110 focus:outline-none focus:ring-2 focus:ring-uturn-accent/60 disabled:opacity-60">
            Simpan Kata Sandi Baru
        </button>
    </form>
</x-layouts.auth>
