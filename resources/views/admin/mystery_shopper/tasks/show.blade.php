<x-app-layout>
    <div class="max-w-5xl mx-auto px-6 py-12">
        <div class="flex items-center justify-between gap-4 mb-6">
            <div>
                <h1 class="text-3xl md:text-4xl font-semibold ts-display">Задание #{{ $task->id }}</h1>
                <p class="mt-1 text-sm text-stone-600">Статус: <span class="font-semibold">{{ $task->statusLabel() }}</span></p>
            </div>
            <div class="flex gap-3">
                <a href="{{ route('admin.mystery-shopper.tasks.index') }}" class="ts-button-secondary">Назад</a>
                @if(!in_array($task->status, ['completed','cancelled'], true))
                    <form method="POST" action="{{ route('admin.mystery-shopper.tasks.cancel', $task) }}">
                        @csrf
                        <button class="ts-button-secondary" type="submit">Отменить</button>
                    </form>
                @endif
                <form method="POST" action="{{ route('admin.mystery-shopper.tasks.destroy', $task) }}">
                    @csrf
                    @method('DELETE')
                    <button class="ts-button-secondary" type="submit">Удалить</button>
                </form>
            </div>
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

        <div class="grid gap-6 lg:grid-cols-2">
            <div class="ts-card p-6 min-w-0">
                <h2 class="text-xl font-semibold ts-display mb-4">Детали</h2>
                <dl class="space-y-3 text-sm text-stone-700 [&_dd]:break-words [&_dd]:[overflow-wrap:anywhere]">
                    <div>
                        <dt class="font-semibold text-stone-600">Пользователь</dt>
                        <dd>{{ $task->user?->name ?? '—' }} ({{ $task->user?->email ?? '—' }})</dd>
                    </div>
                    <div>
                        <dt class="font-semibold text-stone-600">Комната</dt>
                        <dd>{{ $task->room?->name ?? '—' }}</dd>
                    </div>
                    <div>
                        <dt class="font-semibold text-stone-600">Название</dt>
                        <dd class="font-semibold">{{ $task->title }}</dd>
                    </div>
                    <div>
                        <dt class="font-semibold text-stone-600">Описание</dt>
                        <dd class="whitespace-pre-line">{{ $task->description ?: '—' }}</dd>
                    </div>
                    <div>
                        <dt class="font-semibold text-stone-600">Бронирование</dt>
                        <dd>
                            @if($task->order)
                                #{{ $task->order->id }} — {{ $task->order->room?->name ?? '' }} ({{ $task->order->start_time }} — {{ $task->order->end_time }})
                            @else
                                —
                            @endif
                        </dd>
                    </div>
                </dl>
            </div>

            <div class="ts-card p-6 min-w-0">
                <h2 class="text-xl font-semibold ts-display mb-4">Отчёт</h2>
                @if(!$task->report)
                    <p class="text-sm text-stone-600">Отчёт ещё не отправлен.</p>
                @else
                    <dl class="space-y-3 text-sm text-stone-700">
                        <div>
                            <dt class="font-semibold text-stone-600">Оценка бронирования</dt>
                            <dd>{{ $task->report->booking_score }}/5</dd>
                        </div>
                        <div>
                            <dt class="font-semibold text-stone-600">Чистота</dt>
                            <dd>{{ $task->report->cleanliness_score }}/5</dd>
                        </div>
                        <div>
                            <dt class="font-semibold text-stone-600">Персонал</dt>
                            <dd>{{ $task->report->staff_score }}/5</dd>
                        </div>
                        <div>
                            <dt class="font-semibold text-stone-600">Соответствие описанию</dt>
                            <dd>{{ $task->report->room_match_score }}/5</dd>
                        </div>
                        <div>
                            <dt class="font-semibold text-stone-600">Меню/услуги</dt>
                            <dd>{{ $task->report->menu_score ? ($task->report->menu_score . '/5') : '—' }}</dd>
                        </div>
                        <div>
                            <dt class="font-semibold text-stone-600">Комментарий</dt>
                            <dd class="whitespace-pre-line break-words [overflow-wrap:anywhere]">{{ $task->report->comment ?: '—' }}</dd>
                        </div>
                        <div>
                            <dt class="font-semibold text-stone-600">Отправлено</dt>
                            <dd>{{ $task->report->created_at }}</dd>
                        </div>
                    </dl>
                @endif
            </div>
        </div>
    </div>
</x-app-layout>
