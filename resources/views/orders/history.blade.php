<x-app-layout>
    <div class="max-w-6xl mx-auto px-6 py-12">
        <div class="flex items-center justify-between gap-4 mb-6">
            <h1 class="text-3xl md:text-4xl font-semibold ts-display">История заказов</h1>
            <a href="{{ route('dashboard') }}" class="ts-button-secondary">На главную</a>
        </div>

        @if (session('info'))
            <div class="mb-4 relative overflow-hidden rounded-2xl border border-[#ecdcc8] bg-white/80 px-5 py-4 shadow-sm backdrop-blur">
                <div class="absolute inset-y-0 left-0 w-1.5 bg-[color:var(--ts-accent-2)]/70"></div>
                <p class="pl-3 text-sm font-semibold text-[color:var(--ts-accent-2)]">{{ session('info') }}</p>
            </div>
        @endif

        @if ($errors->has('cancel'))
            <div class="mb-4 relative overflow-hidden rounded-2xl border border-[#ecdcc8] bg-white/80 px-5 py-4 shadow-sm backdrop-blur">
                <div class="absolute inset-y-0 left-0 w-1.5 bg-[color:var(--ts-accent)]/80"></div>
                <p class="pl-3 text-sm font-semibold text-[color:var(--ts-accent)]">{{ $errors->first('cancel') }}</p>
            </div>
        @endif

        <div class="ts-card p-0 overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full">
                    <thead class="bg-[#f2e8db] text-stone-700">
                        <tr>
                            <th class="px-4 py-3 text-left text-sm font-semibold">ID</th>
                            <th class="px-4 py-3 text-left text-sm font-semibold">Комната</th>
                            <th class="px-4 py-3 text-left text-sm font-semibold">Начало</th>
                            <th class="px-4 py-3 text-left text-sm font-semibold">Конец</th>
                            <th class="px-4 py-3 text-left text-sm font-semibold">Людей</th>
                            <th class="px-4 py-3 text-left text-sm font-semibold">Формат</th>
                            <th class="px-4 py-3 text-left text-sm font-semibold">Статус</th>
                            <th class="px-4 py-3 text-left text-sm font-semibold">Цена</th>
                            <th class="px-4 py-3 text-left text-sm font-semibold">Действие</th>
                        </tr>
                    </thead>

                    <tbody class="divide-y divide-[#efe5d8]">
                        @forelse($orders as $order)
                            <tr class="hover:bg-[#faf4ec] transition">
                                <td class="px-4 py-3 text-sm text-stone-700">{{ $order->id }}</td>
                                <td class="px-4 py-3 text-sm text-stone-700">{{ $order->room->name }}</td>
                                <td class="px-4 py-3 text-sm text-stone-700">{{ $order->start_time }}</td>
                                <td class="px-4 py-3 text-sm text-stone-700">{{ $order->end_time }}</td>
                                <td class="px-4 py-3 text-sm text-stone-700">{{ $order->people_count }}</td>
                                <td class="px-4 py-3 text-sm text-stone-700">
                                    @if(($order->booking_mode ?? 'room') === 'table')
                                        @php
                                            $tables = is_array($order->table_numbers ?? null) ? $order->table_numbers : [];
                                        @endphp
                                        @if(count($tables) > 0)
                                            Столы: №{{ implode(', №', $tables) }}
                                        @else
                                            Столы: {{ $order->tables_count ?? 1 }}
                                        @endif
                                    @else
                                        Вся комната
                                    @endif
                                </td>
                                <td class="px-4 py-3">
                                    @php $uiStatus = $order->uiStatus(); @endphp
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
                                    {{ $order->total_price }} ₽
                                </td>
                                <td class="px-4 py-3 text-sm text-stone-700">
                                    @if($order->canCancel())
                                        <form action="{{ route('orders.cancel', ['order_id' => $order->id]) }}" method="POST">
                                            @csrf
                                            <button type="submit" class="inline-flex items-center rounded-full bg-red-600 px-3 py-1 text-xs font-semibold text-white hover:bg-red-700 transition">
                                                Отменить
                                            </button>
                                        </form>
                                    @else
                                        <span class="text-stone-400">—</span>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="9" class="px-4 py-6 text-center text-stone-600">У вас пока нет заказов.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <div class="mt-4">
            {{ $orders->links('pagination.compact') }}
        </div>
    </div>
</x-app-layout>
