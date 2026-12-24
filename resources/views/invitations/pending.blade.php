<x-layouts.auth title="Menunggu persetujuan">
    <h1 class="text-2xl font-semibold">Menunggu persetujuan manajer</h1>
    <p class="mt-3 text-sm leading-relaxed text-white/70">
        Permintaan bergabung
        @if ($management) ke <span class="font-medium text-uturn-text">{{ $management }}</span>@endif
        sudah terkirim. Anda akan menerima email setelah manajer menyetujui atau menolaknya.
        Akun baru dapat masuk setelah disetujui.
    </p>
    <p class="mt-6 text-center text-sm text-white/60">
        <a href="{{ route('login') }}" class="font-medium text-uturn-accent hover:underline">Kembali ke login</a>
    </p>
</x-layouts.auth>
