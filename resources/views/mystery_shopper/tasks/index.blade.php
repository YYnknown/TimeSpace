<x-app-layout>
    <div class="max-w-6xl mx-auto px-6 py-12">
        <div class="flex items-center justify-between gap-4 mb-6">
            <h1 class="text-3xl md:text-4xl font-semibold ts-display">Тайный покупатель</h1>
            <a href="{{ route('dashboard') }}" class="ts-button-secondary">На главную</a>
        </div>

        @if (session('info'))
            <div class="mb-4 relative overflow-hidden rounded-2xl border border-[#ecdcc8] bg-white/80 px-5 py-4 shadow-sm backdrop-blur">
                <div class="absolute inset-y-0 left-0 w-1.5 bg-[color:var(--ts-accent-2)]/70"></div>
                <p class="pl-3 text-sm font-semibold text-[color:var(--ts-accent-2)]">{{ session('info') }}</p>
            </div>
        @endif

        <div class="ts-card p-0 overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full">
                    <thead class="bg-[#f2e8db] text-stone-700">
                        <tr>
                            <th class="px-4 py-3 text-left text-sm font-semibold">Задание</th>
                            <th class="px-4 py-3 text-left text-sm font-semibold">Комната</th>
                            <th class="px-4 py-3 text-left text-sm font-semibold">Статус</th>
                            <th class="px-4 py-3 text-left text-sm font-semibold">Бронирование</th>
                            <th class="px-4 py-3 text-left text-sm font-semibold">Действие</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-[#efe5d8]">
                        @forelse($tasks as $task)
                            <tr class="hover:bg-[#faf4ec] transition">
                                <td class="px-4 py-3 text-sm text-stone-700">
                                    <div class="font-semibold">{{ $task->title }}</div>
                                    @if($task->description)
                                        <div class="mt-1 text-xs text-stone-500 whitespace-pre-line break-words [overflow-wrap:anywhere]">{{ $task->description }}</div>
                                    @endif
                                </td>
                                <td class="px-4 py-3 text-sm text-stone-700">{{ $task->room?->name ?? '—' }}</td>
                                <td class="px-4 py-3 text-sm text-stone-700">{{ $task->statusLabel() }}</td>
                                <td class="px-4 py-3 text-sm text-stone-700">
                                    @if($task->order)
                                        #{{ $task->order->id }} ({{ $task->order->start_time }} — {{ $task->order->end_time }})
                                    @else
                                        —
                                    @endif
                                </td>
                                <td class="px-4 py-3 text-sm text-stone-700">
                                    @if($task->status === 'pending' && !$task->order_id)
                                        <a href="{{ route('mystery-shopper.tasks.link', $task) }}" class="ts-button-primary text-xs">Связать с бронированием</a>
                                    @elseif($task->status === 'booked' && $task->order && !$task->report)
                                        @if($task->order->uiStatus() === 'completed')
                                            <a href="{{ route('mystery-shopper.reports.create', $task) }}" class="ts-button-primary text-xs">Заполнить отчёт</a>
                                        @else
                                            <span class="text-xs text-stone-500">Отчёт после завершения</span>
                                        @endif
                                    @elseif($task->report)
                                        <span class="text-xs text-stone-500">Отчёт отправлен</span>
                                    @else
                                        <span class="text-xs text-stone-400">—</span>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="px-4 py-6 text-center text-stone-600">У вас пока нет заданий.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</x-app-layout>
