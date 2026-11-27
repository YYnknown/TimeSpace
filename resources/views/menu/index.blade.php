<x-app-layout>
    <div class="max-w-7xl mx-auto px-6 py-12">
        <div class="flex items-center justify-between gap-4 mb-6">
            <h1 class="text-3xl md:text-4xl font-semibold ts-display">Меню</h1>
        </div>

        @forelse ($categories as $category)
            <div class="mb-10">
                <h2 class="text-2xl font-semibold ts-display mb-4">{{ $category->name }}</h2>

                @if($category->items->isEmpty())
                    <p class="text-stone-600">Пока нет позиций в этой категории.</p>
                @else
                    <div class="grid gap-8 grid-cols-1 sm:grid-cols-2 lg:grid-cols-3">
                        @foreach ($category->items as $item)
                            @php
                                $inStock = (int) ($item->stock ?? 0) > 0;
                            @endphp
                            <div class="relative group ts-card overflow-hidden transition-shadow duration-300">
                                <div class="h-44 w-full bg-[#efe5d8] overflow-hidden">
                                    @if($item->image_url)
                                        <img src="{{ asset('storage/' . $item->image_url) }}"
                                             class="w-full h-full object-cover transition-transform duration-500 group-hover:scale-105">
                                    @endif
                                </div>

                                <div class="p-5">
                                    <h3 class="text-xl font-semibold ts-display mb-2">{{ $item->name }}</h3>

                                    <p class="text-stone-600 text-sm mb-3">
                                        {{ $item->description }}
                                    </p>

                                    <p class="text-lg font-semibold text-[color:var(--ts-accent-2)] mb-2">
                                        {{ $item->price }} ₽
                                    </p>

                                    <div class="flex items-center justify-between gap-3">
                                        <p class="text-sm font-semibold {{ $inStock ? 'text-green-600' : 'text-red-600' }}">
                                            {{ $inStock ? 'Доступно' : 'Нет в наличии' }}
                                        </p>
                                        <p class="text-sm text-stone-600">
                                            Остаток: {{ (int) ($item->stock ?? 0) }}
                                        </p>
                                    </div>

                                    @if(Auth::check() && Auth::user()->is_admin)
                                        <div class="absolute top-3 right-3 flex gap-2 opacity-0 group-hover:opacity-100 transition">
                                            <a href="{{ route('menu.edit', $item->item_id) }}"
                                               class="w-9 h-9 flex items-center justify-center rounded-full bg-[color:var(--ts-accent)] text-white shadow-sm hover:opacity-90 transition">
                                                ✏️
                                            </a>

                                            <form action="{{ route('menu.destroy', $item->item_id) }}" method="POST"
                                                  onsubmit="return confirm('Удалить позицию меню?')">
                                                @csrf
                                                @method('DELETE')
                                                <button class="w-9 h-9 flex items-center justify-center rounded-full bg-[#b64a3c] text-white shadow-sm hover:opacity-90 transition">
                                                    🗑️
                                                </button>
                                            </form>
                                        </div>
                                    @endif
                                </div>
                            </div>
                        @endforeach
                    </div>
                @endif
            </div>
        @empty
            <p class="text-stone-600">Пока нет категорий меню.</p>
        @endforelse
    </div>
</x-app-layout>
