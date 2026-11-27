@props(['messages'])

@if ($messages)
    <ul {{ $attributes->merge(['class' => 'rounded-xl border border-[#f0c49a] bg-[#fff4e6] px-4 py-3 text-sm text-[#7a4a1a] space-y-1 list-none']) }}>
        @foreach ((array) $messages as $message)
            <li>{{ $message }}</li>
        @endforeach
    </ul>
@endif
