<x-app-layout>
    <div class="max-w-7xl mx-auto px-6 py-12">
        <h1 class="text-3xl md:text-4xl font-semibold ts-display mb-4">Игры</h1>

        <div class="ts-card p-6 md:p-8 flex flex-col md:flex-row md:items-center md:justify-between gap-5">
            <div>
                <p class="text-xs uppercase tracking-[0.35em] text-[color:var(--ts-accent-2)]">TimeSpace</p>
                <h2 class="mt-2 text-xl md:text-2xl font-semibold ts-display">Мы есть в Telegram</h2>
                <p class="mt-2 text-sm text-stone-600 max-w-2xl">
                    Там можно найти друзей и компанию для игр, а также следить за анонсами, турнирами и акциями.
                </p>
            </div>

            <div class="flex flex-wrap items-center gap-3">
                <a href="https://t.me/TimeSpaceGamers"
                   target="_blank"
                   rel="noopener noreferrer"
                   class="ts-button-primary">
                    <span class="inline-flex items-center gap-2">
                        <svg aria-hidden="true" viewBox="0 0 24 24" class="w-5 h-5" fill="currentColor">
                            <path d="M22.4 2.3a1.7 1.7 0 0 0-1.8-.3L2.6 9.1c-.9.4-.9 1.6 0 2l4.6 1.7 1.8 5.8c.2.8 1.2 1.1 1.8.5l2.5-2.5 4.8 3.6c.7.5 1.7.1 1.9-.8l3.6-16.6c.1-.7-.2-1.3-.7-1.5Zm-3.4 4.2-8.9 8.3a.8.8 0 0 0-.2.8l.8 2.9-1.4-4.6 10.9-6.7c.6-.4.2-1.3-.5-1Z"/>
                        </svg>
                        Открыть канал
                    </span>
                </a>
            </div>
        </div>

        @php
            $groups = [
                'arcade' => 'Аркадные автоматы',
                'ps5' => 'PlayStation 5',
                'switch' => 'Nintendo Switch',
            ];
        @endphp

        @foreach ($groups as $key => $label)
            @php
                $items = $boardGames->where('platform', $key);
            @endphp

            <div class="mt-12 text-center">
                <h2 class="text-2xl md:text-3xl font-semibold ts-display">{{ $label }}</h2>
            </div>

            <div class="mt-8 grid gap-8 grid-cols-1 sm:grid-cols-2 lg:grid-cols-4">
                @forelse ($items as $game)
                    <div class="relative group ts-card overflow-hidden transition-shadow duration-300">
                        <div class="h-48 w-full bg-[#efe5d8] overflow-hidden">
                            @if($game->image_path)
                                <img src="{{ asset($game->image_path) }}" class="h-full w-full object-cover transition-transform duration-500 group-hover:scale-105">
                            @endif
                        </div>

                        <div class="p-5">
                            <div class="flex items-start justify-between gap-3">
                                <h3 class="text-xl font-semibold ts-display">{{ $game->name }}</h3>
                                @if(!$game->is_active)
                                    <span class="text-xs font-semibold text-red-600">Недоступно</span>
                                @endif
                            </div>

                            <div class="mt-3 text-sm text-stone-700">
                                <div class="font-semibold">Тип игры: <span class="font-normal">{{ $game->game_type }}</span></div>
                                <div class="mt-2 font-semibold">Описание:</div>
                                <div class="text-sm text-stone-600 break-words">{{ $game->description }}</div>
                                <div class="mt-2 font-semibold">Количество игроков: <span class="font-normal">{{ $game->players }}</span></div>
                            </div>
                        </div>

                        @if(Auth::check() && Auth::user()->is_admin)
                            <div class="absolute top-3 right-3 flex gap-2 opacity-0 group-hover:opacity-100 transition">
                                <a href="{{ route('board-games.edit', $game->id) }}"
                                   class="w-9 h-9 flex items-center justify-center rounded-full bg-[color:var(--ts-accent)] text-white shadow-sm hover:opacity-90 transition">
                                    ✏️
                                </a>
                                <form action="{{ route('board-games.destroy', $game->id) }}" method="POST"
                                      onsubmit="return confirm('Удалить игру?')">
                                    @csrf
                                    @method('DELETE')
                                    <button class="w-9 h-9 flex items-center justify-center rounded-full bg-[#b64a3c] text-white shadow-sm hover:opacity-90 transition">
                                        🗑️
                                    </button>
                                </form>
                            </div>
                        @endif
                    </div>
                @empty
                    <p class="text-stone-600">Пока нет игр в этой категории.</p>
                @endforelse
            </div>
        @endforeach
    </div>
</x-app-layout>
