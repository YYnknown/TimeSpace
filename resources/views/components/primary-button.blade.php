<button {{ $attributes->merge(['type' => 'submit', 'class' => 'inline-flex items-center justify-center rounded-full px-5 py-2.5 text-xs font-semibold uppercase tracking-widest text-white transition focus:outline-none focus:ring-2 focus:ring-[color:var(--ts-accent)] focus:ring-offset-2']) }}
    style="background: linear-gradient(135deg, #c56b3d, #e2985f); box-shadow: 0 10px 22px rgba(197, 107, 61, 0.3);">
    {{ $slot }}
</button>
