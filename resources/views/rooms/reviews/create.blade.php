<x-app-layout>
    <div class="max-w-4xl mx-auto px-6 py-12">
        <div class="flex items-center justify-between gap-4 mb-6">
            <div>
                <h1 class="text-3xl md:text-4xl font-semibold ts-display">Написать отзыв</h1>
                <p class="mt-1 text-sm text-stone-600">{{ $room->name }}</p>
            </div>
            <a href="{{ route('rooms.reviews.index', $room) }}" class="ts-button-secondary">Назад</a>
        </div>

        <div class="ts-card p-6 md:p-8">
            @if($eligibleOrders->count() < 1)
                <p class="text-sm text-stone-600">
                    Вы сможете оставить отзыв только после завершения бронирования этой комнаты.
                </p>
            @else
                <form method="POST" action="{{ route('rooms.reviews.store', $room) }}" enctype="multipart/form-data" class="space-y-5">
                    @csrf

                    <label class="block">
                        <span class="block text-sm font-semibold text-stone-600">Бронирование</span>
                        <select name="order_id" class="mt-2 w-full rounded-xl border border-[#e6d8c8] bg-white/80 px-3 py-2" required>
                            <option value="">— выберите —</option>
                            @foreach($eligibleOrders as $order)
                                <option value="{{ $order->id }}" @selected((string)old('order_id') === (string)$order->id)>
                                    #{{ $order->id }} ({{ $order->start_time }} — {{ $order->end_time }})
                                </option>
                            @endforeach
                        </select>
                        @error('order_id') <p class="mt-2 text-sm text-red-600">{{ $message }}</p> @enderror
                    </label>

                    <label class="block">
                        <span class="block text-sm font-semibold text-stone-600">Оценка</span>
                        <select name="rating" class="mt-2 w-full rounded-xl border border-[#e6d8c8] bg-white/80 px-3 py-2" required>
                            <option value="">— выберите —</option>
                            @for($i=1;$i<=5;$i++)
                                <option value="{{ $i }}" @selected((string)old('rating') === (string)$i)>{{ $i }}</option>
                            @endfor
                        </select>
                        @error('rating') <p class="mt-2 text-sm text-red-600">{{ $message }}</p> @enderror
                    </label>

                    <label class="block">
                        <span class="block text-sm font-semibold text-stone-600">Текст отзыва (необязательно)</span>
                        <textarea name="text" rows="6" maxlength="5000" class="mt-2 w-full rounded-xl border border-[#e6d8c8] bg-white/80 px-3 py-2">{{ old('text') }}</textarea>
                        @error('text') <p class="mt-2 text-sm text-red-600">{{ $message }}</p> @enderror
                    </label>

                    <label class="block">
                        <span class="block text-sm font-semibold text-stone-600">Фотографии (до 6 шт., необязательно)</span>
                        <input id="photos-input" type="file" name="photos[]" multiple accept="image/*" class="hidden">
                        <label for="photos-input" class="mt-2 inline-flex items-center gap-2 rounded-full border border-[#e6d8c8] bg-white/80 px-4 py-2 text-sm font-semibold text-[color:var(--ts-ink)] shadow-sm hover:border-[#d7c2a8] transition cursor-pointer">
                            Прикрепить фото
                        </label>
                        <p class="mt-2 text-xs text-stone-500" id="photos-hint">Файлы не выбраны</p>
                        <div id="photos-preview" class="mt-3 hidden flex flex-wrap gap-3"></div>
                        @error('photos') <p class="mt-2 text-sm text-red-600">{{ $message }}</p> @enderror
                        @error('photos.*') <p class="mt-2 text-sm text-red-600">{{ $message }}</p> @enderror
                    </label>

                    <div class="flex gap-3">
                        <button class="ts-button-primary" type="submit">Отправить</button>
                        <a class="ts-button-secondary" href="{{ route('rooms.reviews.index', $room) }}">Отмена</a>
                    </div>
                </form>
            @endif
        </div>
    </div>

    <script>
        (function () {
            const input = document.getElementById('photos-input');
            const hint = document.getElementById('photos-hint');
            const preview = document.getElementById('photos-preview');
            if (!input || !hint || !preview) return;
            input.addEventListener('change', () => {
                const count = (input.files && input.files.length) ? input.files.length : 0;
                hint.textContent = count > 0 ? ('Выбрано файлов: ' + count) : 'Файлы не выбраны';

                preview.innerHTML = '';
                if (!input.files || input.files.length < 1) {
                    preview.classList.add('hidden');
                    return;
                }

                Array.from(input.files).slice(0, 6).forEach((file) => {
                    const img = document.createElement('img');
                    img.src = URL.createObjectURL(file);
                    img.alt = '';
                    img.className = 'w-40 h-28 rounded-xl object-cover border border-[#e6d8c8] bg-white/80';
                    preview.appendChild(img);
                });
                preview.classList.remove('hidden');
            });
        })();
    </script>
</x-app-layout>
