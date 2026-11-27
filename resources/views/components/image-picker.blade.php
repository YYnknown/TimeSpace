@props([
    'name',
    'label' => 'Изображение',
    'currentUrl' => null,
    'currentLabel' => 'Текущее изображение',
    'id' => null,
    'accept' => 'image/*',
    'required' => false,
])

@php
    $inputId = $id ?? ('img-input-' . $name . '-' . substr(md5($name . microtime(true)), 0, 8));
    $previewId = $inputId . '-preview';
@endphp

<div class="block">
    <span class="block text-sm font-semibold text-stone-600">
        {{ $currentUrl ? $currentLabel : $label }}
    </span>

    <img
        id="{{ $previewId }}"
        src="{{ $currentUrl ?? '' }}"
        alt=""
        class="{{ $currentUrl ? '' : 'hidden ' }}mt-2 w-56 h-36 rounded-xl object-cover border border-[#e6d8c8] bg-white/80"
    >

    <input
        id="{{ $inputId }}"
        type="file"
        name="{{ $name }}"
        accept="{{ $accept }}"
        class="hidden"
        @if($required) required @endif
    >

    <div class="mt-3 flex items-center gap-3">
        <label
            for="{{ $inputId }}"
            class="inline-flex cursor-pointer items-center rounded-xl border border-[#e6d8c8] bg-white/80 px-4 py-2 text-sm font-semibold text-[color:var(--ts-ink)] shadow-sm hover:border-[#d7c2a8] hover:bg-white transition"
        >
            Выбрать файл
        </label>
    </div>
</div>

<script>
    (function () {
        const input = document.getElementById(@json($inputId));
        const preview = document.getElementById(@json($previewId));
        if (!input || !preview) return;

        input.addEventListener('change', () => {
            const file = (input.files && input.files[0]) ? input.files[0] : null;
            if (!file) return;
            preview.src = URL.createObjectURL(file);
            preview.classList.remove('hidden');
        });
    })();
</script>

