@props(['name', 'label', 'type' => 'text', 'autocomplete' => null, 'placeholder' => null])

<div>
    <label for="{{ $name }}" class="mb-1.5 block text-sm font-medium">{{ $label }}</label>
    <input
        id="{{ $name }}"
        name="{{ $name }}"
        type="{{ $type }}"
        value="{{ $type === 'password' ? '' : old($name) }}"
        @if ($autocomplete) autocomplete="{{ $autocomplete }}" @endif
        @if ($placeholder) placeholder="{{ $placeholder }}" @endif
        @error($name) aria-invalid="true" aria-describedby="{{ $name }}-error" @enderror
        class="w-full rounded-lg border border-white/15 bg-uturn-bg px-3.5 py-2.5 text-uturn-text placeholder:text-white/35 focus:border-uturn-accent focus:outline-none focus:ring-2 focus:ring-uturn-accent/60"
    >
    @error($name)
        <p id="{{ $name }}-error" role="alert" class="mt-1.5 text-sm text-red-300">{{ $message }}</p>
    @enderror
</div>
