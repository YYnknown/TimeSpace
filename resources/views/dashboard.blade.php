<x-app-layout>
    <section class="max-w-7xl mx-auto px-6 mt-10">
        @if(Auth::check() && Auth::user()->is_admin)
            <div class="mb-6 flex flex-wrap gap-3">
                <a href="{{ route('rooms.create') }}" class="ts-button-secondary">
                    Создать комнату
                </a>
                <a href="{{ route('menu.create') }}" class="ts-button-secondary">
                    Добавить позицию
                </a>
                <a href="{{ route('categories.create') }}" class="ts-button-secondary">
                    Создать категорию
                </a>
                <a href="{{ route('board-games.create') }}" class="ts-button-secondary">
                    Добавить игру
                </a>
                <a href="{{ route('admin.bookings') }}" class="ts-button-secondary">
                    Все бронирования
                </a>
                <a href="{{ route('promocodes.index') }}" class="ts-button-secondary">
                    Промокоды
                </a>
                <a href="{{ route('admin.mystery-shopper.tasks.index') }}" class="ts-button-secondary">
                    Тайный покупатель
                </a>
                <a href="{{ route('admin.reviews.index') }}" class="ts-button-secondary">
                    Отзывы
                </a>
            </div>
        @endif

        @auth
            @if(!Auth::user()->is_admin)
                <div class="mb-6 flex flex-wrap gap-3">
                    <a href="{{ route('orders.history') }}" class="ts-button-secondary">
                        История заказов
                    </a>
                    <a href="{{ route('reviews.my') }}" class="ts-button-secondary">
                        Мои отзывы
                    </a>
                    @php
                        $hasMysteryTasks = \App\Models\MysteryShopperTask::query()
                            ->where('user_id', Auth::id())
                            ->whereIn('status', ['pending', 'booked', 'completed'])
                            ->exists();
                    @endphp
                    @if($hasMysteryTasks)
                        <a href="{{ route('mystery-shopper.tasks.index') }}" class="ts-button-secondary">
                            Тайный покупатель
                        </a>
                    @endif
                </div>
            @endif
        @endauth

        <div class="ts-card p-8 md:p-10 relative overflow-hidden">
            <div class="absolute -top-24 right-0 h-48 w-48 rounded-full bg-[radial-gradient(circle_at_center,rgba(197,107,61,0.18),rgba(197,107,61,0))] blur-2xl"></div>
            <div class="absolute bottom-0 left-10 h-40 w-40 rounded-full bg-[radial-gradient(circle_at_center,rgba(47,111,115,0.18),rgba(47,111,115,0))] blur-2xl"></div>

            <p class="text-xs uppercase tracking-[0.35em] text-[color:var(--ts-accent-2)]">TimeSpace</p>
            <h1 class="mt-3 text-4xl md:text-5xl font-semibold ts-display">
                Умное бронирование без лишней суеты.
            </h1>
            <p class="mt-4 max-w-2xl text-base md:text-lg text-stone-600">
                Спокойный и премиальный подбор пространства с актуальной доступностью, услугами и быстрым оформлением.
            </p>
        </div>
    </section>

    <section class="mt-12">
        <div class="max-w-7xl mx-auto px-6 py-12">
            <div class="ts-card p-8 md:p-10">
                <p class="text-xs uppercase tracking-[0.35em] text-[color:var(--ts-accent-2)] text-center">TimeSpace</p>
                <h2 class="mt-3 text-3xl md:text-4xl font-semibold ts-display text-center">Что вас ждет у нас</h2>
                <p class="mt-3 text-center text-stone-600 max-w-2xl mx-auto">
                    Комфортное пространство для отдыха, настольных игр и вкусной кухни.
                </p>
                <div class="mt-10 grid gap-8 sm:grid-cols-2 lg:grid-cols-3 text-center">
                    <div class="space-y-4">
                        <div class="mx-auto w-20 h-20 flex items-center justify-center">
                            <img src="{{ asset('images/home/drink.png') }}" alt="Напитки" class="block w-20 h-20 object-contain">
                        </div>
                        <h3 class="text-2xl font-semibold ts-display">Напитки</h3>
                        <p class="text-sm leading-relaxed text-stone-600">
                            Приходите попробовать наш широкий выбор напитков, авторских лимонадов, коктейлей, кофе и чая.
                        </p>
                    </div>

                    <div class="space-y-4">
                        <div class="mx-auto w-20 h-20 flex items-center justify-center">
                            <img src="{{ asset('images/home/gamepad.png') }}" alt="Игры" class="block w-20 h-20 object-contain">
                        </div>
                        <h3 class="text-2xl font-semibold ts-display">Игры</h3>
                        <p class="text-sm leading-relaxed text-stone-600">
                            Играйте в наш широкий выбор игр: любимые классические настолки и захватывающие игровые сессии.
                        </p>
                    </div>

                    <div class="space-y-4">
                        <div class="mx-auto w-20 h-20 flex items-center justify-center">
                            <img src="{{ asset('images/home/burger.png') }}" alt="Закуски" class="block w-20 h-20 object-contain">
                        </div>
                        <h3 class="text-2xl font-semibold ts-display">Закуски</h3>
                        <p class="text-sm leading-relaxed text-stone-600">
                            Попробуйте наши блюда из меню. Кухня открыта каждый вечер до закрытия.
                        </p>
                    </div>
                </div>
            </div>
        </div>
    </section>

    @php
        $rooms = \App\Models\Room::all();
    @endphp

    <div class="max-w-7xl mx-auto px-6 py-12">
        <h3 class="text-2xl md:text-3xl font-semibold ts-display mb-6">Комнаты</h3>

        <div class="grid gap-8 grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 mb-16">
            @foreach ($rooms as $room)
                <div class="relative group ts-card overflow-hidden transition-shadow duration-300">
                    <div class="h-52 w-full bg-[#efe5d8] overflow-hidden">
                        <img src="{{ asset('storage/' . $room->preview_img) }}" class="w-full h-full object-cover transition-transform duration-500 group-hover:scale-105">
                    </div>

                    <div class="p-5">
                        <h3 class="text-2xl font-semibold ts-display mb-2">{{ $room->name }}</h3>
                        <p class="text-lg font-semibold text-[color:var(--ts-accent)] mb-3">
                            {{ $room->price_per_minute }} ₽ / мин
                        </p>

                        @if(!empty($room->description))
                            <p class="text-sm leading-relaxed text-stone-600 mb-3 line-clamp-3">
                                {{ $room->description }}
                            </p>
                        @endif

                        <p class="text-sm font-semibold {{ $room->is_active ? 'text-green-600' : 'text-red-600' }}">
                            {{ $room->is_active ? 'Доступно' : 'Недоступно' }}
                        </p>

                        <div class="flex items-center justify-between gap-3 mt-4">
                            <a href="{{ route('rooms.reviews.index', $room) }}" class="ts-button-secondary text-sm">
                                Отзывы
                            </a>
                            @auth
                                @if(!$room->is_active)
                                    <button class="px-4 py-2 rounded-full bg-[#cbb9a2] text-white text-sm cursor-not-allowed">
                                        Недоступно
                                    </button>
                                @elseif(!Auth::user()->is_admin)
                                    <a href="{{ route('booking.form', $room->room_id) }}" class="ts-button-primary text-sm">
                                        Забронировать
                                    </a>
                                @endif
                            @endauth

                            @guest
                                @if($room->is_active)
                                    <a href="{{ route('login') }}" class="ts-button-primary text-sm">
                                        Войдите, чтобы забронировать
                                    </a>
                                @else
                                    <button class="ts-button-secondary text-sm opacity-60 cursor-not-allowed" disabled>
                                        Недоступно
                                    </button>
                                @endif
                            @endguest
                        </div>

                        @if(Auth::check() && Auth::user()->is_admin)
                            <div class="absolute top-3 right-3 flex gap-2 opacity-0 group-hover:opacity-100 transition">
                                <a href="{{ route('rooms.edit', $room->room_id) }}" class="w-9 h-9 flex items-center justify-center rounded-full bg-[color:var(--ts-accent)] text-white shadow-sm hover:opacity-90 transition">
                                    ✏️
                                </a>

                                <form action="{{ route('rooms.destroy', $room->room_id) }}" method="POST" onsubmit="return confirm('Удалить комнату?')">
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
    </div>
</x-app-layout>
