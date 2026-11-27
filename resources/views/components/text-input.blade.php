@props(['disabled' => false])

<input @disabled($disabled) {{ $attributes->merge(['class' => 'w-full rounded-xl border border-[#e6d8c8] bg-white/80 px-3 py-2 text-sm text-[color:var(--ts-ink)] shadow-sm focus:border-[color:var(--ts-accent)] focus:ring-[color:var(--ts-accent)]']) }}>
