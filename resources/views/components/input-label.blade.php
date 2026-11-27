@props(['value'])

<label {{ $attributes->merge(['class' => 'block text-sm font-semibold text-stone-600']) }}>
    {{ $value ?? $slot }}
</label>
