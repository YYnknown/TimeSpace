<x-app-layout>
    <div class="max-w-6xl mx-auto px-6 py-12">
        <div class="flex items-center justify-between gap-4 mb-6">
            <h1 class="text-3xl md:text-4xl font-semibold ts-display">Все бронирования</h1>
            <a href="{{ route('dashboard') }}" class="ts-button-secondary">На главную</a>
        </div>

        <div class="ts-card p-5 md:p-6">
            <form method="GET" action="{{ route('admin.bookings') }}" class="flex flex-col sm:flex-row gap-3 sm:items-end">
                <label class="block flex-1">
                    <span class="block text-sm font-semibold text-stone-600">Поиск по имени</span>
                    <input
                        type="text"
                        name="search"
                        value="{{ request('search') }}"
                        placeholder="Введите имя пользователя"
                        class="mt-2 w-full rounded-xl border border-[#e6d8c8] bg-white/80 px-3 py-2"
                    >
                </label>

                <button class="ts-button-primary" type="submit">Найти</button>
            </form>
        </div>

        <div class="mt-6 ts-card p-0 overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full">
                    <thead class="bg-[#f2e8db] text-stone-700">
                    <tr>
                        <th class="px-4 py-3 text-left text-sm font-semibold">ID</th>
                        <th class="px-4 py-3 text-left text-sm font-semibold">Пользователь</th>
                        <th class="px-4 py-3 text-left text-sm font-semibold">Комната</th>
                        <th class="px-4 py-3 text-left text-sm font-semibold">Начало</th>
                        <th class="px-4 py-3 text-left text-sm font-semibold">Конец</th>
                        <th class="px-4 py-3 text-left text-sm font-semibold">Людей</th>
                        <th class="px-4 py-3 text-left text-sm font-semibold">Формат</th>
                        <th class="px-4 py-3 text-left text-sm font-semibold">Статус</th>
                        <th class="px-4 py-3 text-left text-sm font-semibold">Цена</th>
                    </tr>
                    </thead>

                    <tbody class="divide-y divide-[#efe5d8]">
                    @forelse($bookings as $booking)
                        <tr class="hover:bg-[#faf4ec] transition">
                            <td class="px-4 py-3 text-sm text-stone-700">{{ $booking->id }}</td>
                            <td class="px-4 py-3 text-sm text-stone-700">{{ $booking->user->name }}</td>
                            <td class="px-4 py-3 text-sm text-stone-700">{{ $booking->room->name }}</td>
                            <td class="px-4 py-3 text-sm text-stone-700">{{ $booking->start_time }}</td>
                            <td class="px-4 py-3 text-sm text-stone-700">{{ $booking->end_time }}</td>
                            <td class="px-4 py-3 text-sm text-stone-700">{{ $booking->people_count }}</td>
                            <td class="px-4 py-3 text-sm text-stone-700">
                                @if(($booking->booking_mode ?? 'room') === 'table')
                                    @php
                                        $tables = is_array($booking->table_numbers ?? null) ? $booking->table_numbers : [];
                                    @endphp
                                    @if(count($tables) > 0)
                                        Столы: №{{ implode(', №', $tables) }}
                                    @else
                                        Столы: {{ $booking->tables_count ?? 1 }}
                                    @endif
                                @else
                                    Вся комната
                                @endif
                            </td>
                            <td class="px-4 py-3">
                                @php $uiStatus = $booking->uiStatus(); @endphp
                                @if($uiStatus === 'cancelled')
                                    <span class="inline-flex items-center rounded-full bg-red-100 px-3 py-1 text-xs font-semibold text-red-700">
                                        Отменено
                                    </span>
                                @elseif($uiStatus === 'in_progress')
                                    <span class="inline-flex items-center rounded-full bg-amber-100 px-3 py-1 text-xs font-semibold text-amber-800">
                                        Идёт
                                    </span>
                                @elseif($uiStatus === 'completed')
                                    <span class="inline-flex items-center rounded-full bg-stone-200 px-3 py-1 text-xs font-semibold text-stone-700">
                                        Завершено
                                    </span>
                                @else
                                    <span class="inline-flex items-center rounded-full bg-emerald-100 px-3 py-1 text-xs font-semibold text-emerald-700">
                                        Предстоит
                                    </span>
                                @endif
                            </td>
                            <td class="px-4 py-3 text-sm font-semibold text-[color:var(--ts-accent-2)]">
                                {{ $booking->total_price }} ₽
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="9" class="px-4 py-6 text-center text-stone-600">Бронирований пока нет.</td>
                        </tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <div class="mt-4">
            {{ $bookings->links() }}
        </div>
    </div>
</x-app-layout>
