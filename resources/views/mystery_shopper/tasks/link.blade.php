<x-app-layout>
    <div class="max-w-4xl mx-auto px-6 py-12">
        <div class="flex items-center justify-between gap-4 mb-6">
            <div>
                <h1 class="text-3xl md:text-4xl font-semibold ts-display">Связать с бронированием</h1>
                <p class="mt-1 text-sm text-stone-600">{{ $task->title }}</p>
            </div>
            <a href="{{ route('mystery-shopper.tasks.index') }}" class="ts-button-secondary">Назад</a>
        </div>

        <div class="ts-card p-6 md:p-8">
            <form method="POST" action="{{ route('mystery-shopper.tasks.link.store', $task) }}" class="space-y-5">
                @csrf

                <label class="block">
                    <span class="block text-sm font-semibold text-stone-600">Выберите ваше бронирование</span>
                    <select name="order_id" class="mt-2 w-full rounded-xl border border-[#e6d8c8] bg-white/80 px-3 py-2" required>
                        <option value="">— выберите —</option>
                        @foreach($orders as $order)
                            <option value="{{ $order->id }}" @selected((string)old('order_id') === (string)$order->id)>
                                #{{ $order->id }} — {{ $order->room?->name ?? '' }} ({{ $order->start_time }} — {{ $order->end_time }})
                            </option>
                        @endforeach
                    </select>
                    @error('order_id') <p class="mt-2 text-sm text-red-600">{{ $message }}</p> @enderror
                </label>

                @if($task->room_id)
                    <p class="text-sm text-stone-600">
                        Ограничение: можно выбрать только бронирование комнаты <span class="font-semibold">{{ $task->room?->name ?? '' }}</span>.
                    </p>
                @endif

                @if($orders->count() < 1)
                    <p class="text-sm text-stone-600">Подходящих бронирований не найдено.</p>
                @endif

                <div class="flex gap-3">
                    <button class="ts-button-primary" type="submit" @disabled($orders->count() < 1)>Связать</button>
                    <a class="ts-button-secondary" href="{{ route('mystery-shopper.tasks.index') }}">Отмена</a>
                </div>
            </form>
        </div>
    </div>
</x-app-layout>

