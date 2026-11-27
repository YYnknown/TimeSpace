<x-app-layout>
    <div class="max-w-6xl mx-auto px-6 py-12">
        <div class="flex items-center justify-between gap-4 mb-6">
            <h1 class="text-3xl md:text-4xl font-semibold ts-display">Тайный покупатель — задания</h1>
            <div class="flex gap-3">
                <a href="{{ route('admin.mystery-shopper.tasks.create') }}" class="ts-button-primary">Создать</a>
                <a href="{{ route('dashboard') }}" class="ts-button-secondary">На главную</a>
            </div>
        </div>

        @if (session('info'))
            <div class="mb-4 relative overflow-hidden rounded-2xl border border-[#ecdcc8] bg-white/80 px-5 py-4 shadow-sm backdrop-blur">
                <div class="absolute inset-y-0 left-0 w-1.5 bg-[color:var(--ts-accent-2)]/70"></div>
                <p class="pl-3 text-sm font-semibold text-[color:var(--ts-accent-2)]">{{ session('info') }}</p>
            </div>
        @endif

        <div class="ts-card p-5 md:p-6">
            <form method="GET" action="{{ route('admin.mystery-shopper.tasks.index') }}" class="flex flex-col md:flex-row gap-3 md:items-end">
                <label class="block flex-1">
                    <span class="block text-sm font-semibold text-stone-600">Поиск по пользователю</span>
                    <input type="text" name="user" value="{{ request('user') }}" class="mt-2 w-full rounded-xl border border-[#e6d8c8] bg-white/80 px-3 py-2" placeholder="Имя или email">
                </label>
                <label class="block w-full md:w-56">
                    <span class="block text-sm font-semibold text-stone-600">Статус</span>
                    <select name="status" class="mt-2 w-full rounded-xl border border-[#e6d8c8] bg-white/80 px-3 py-2">
                        <option value="">Все</option>
                        <option value="pending" @selected(request('status') === 'pending')>Ожидает бронирование</option>
                        <option value="booked" @selected(request('status') === 'booked')>Бронирование привязано</option>
                        <option value="completed" @selected(request('status') === 'completed')>Выполнено</option>
                        <option value="cancelled" @selected(request('status') === 'cancelled')>Отменено</option>
                    </select>
                </label>
                <button class="ts-button-secondary" type="submit">Фильтр</button>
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
                            <th class="px-4 py-3 text-left text-sm font-semibold">Бронирование</th>
                            <th class="px-4 py-3 text-left text-sm font-semibold">Статус</th>
                            <th class="px-4 py-3 text-left text-sm font-semibold">Создано</th>
                            <th class="px-4 py-3 text-left text-sm font-semibold">Действие</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-[#efe5d8]">
                        @forelse($tasks as $task)
                            <tr class="hover:bg-[#faf4ec] transition">
                                <td class="px-4 py-3 text-sm text-stone-700">{{ $task->id }}</td>
                                <td class="px-4 py-3 text-sm text-stone-700">
                                    <div class="font-semibold">{{ $task->user->name ?? '—' }}</div>
                                    <div class="text-xs text-stone-500">{{ $task->user->email ?? '' }}</div>
                                </td>
                                <td class="px-4 py-3 text-sm text-stone-700">{{ $task->room?->name ?? '—' }}</td>
                                <td class="px-4 py-3 text-sm text-stone-700">
                                    @if($task->order)
                                        #{{ $task->order->id }} ({{ $task->order->start_time }} — {{ $task->order->end_time }})
                                    @else
                                        —
                                    @endif
                                </td>
                                <td class="px-4 py-3 text-sm text-stone-700">{{ $task->statusLabel() }}</td>
                                <td class="px-4 py-3 text-sm text-stone-700">{{ $task->created_at }}</td>
                                <td class="px-4 py-3 text-sm text-stone-700">
                                    <div class="flex items-center gap-2">
                                        <a href="{{ route('admin.mystery-shopper.tasks.show', $task) }}" class="ts-button-secondary text-xs">Открыть</a>
                                        <form method="POST" action="{{ route('admin.mystery-shopper.tasks.destroy', $task) }}">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="ts-button-secondary text-xs">Удалить</button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="px-4 py-6 text-center text-stone-600">Пока нет заданий.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <div class="mt-4">
            {{ $tasks->links() }}
        </div>
    </div>
</x-app-layout>
