<x-app-layout>
    <div class="max-w-3xl mx-auto py-10">
        <div class="ts-card p-6 md:p-8">
            <h1 class="text-3xl font-semibold ts-display mb-6">Создать комнату</h1>

            @if ($errors->any())
                <div class="mb-4 rounded-xl border border-[#f0c49a] bg-[#fff4e6] px-4 py-3 text-[#7a4a1a]">
                    <ul class="space-y-1 list-none">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <form action="{{ route('rooms.store') }}" method="POST" enctype="multipart/form-data" class="space-y-5">
                @csrf

                <label class="block">
                    <span class="block text-sm font-semibold text-stone-600">Название</span>
                    <input type="text" name="name" value="{{ old('name') }}" class="mt-2 w-full rounded-xl border border-[#e6d8c8] bg-white/80 px-3 py-2" required>
                </label>

                <label class="block">
                    <span class="block text-sm font-semibold text-stone-600">Цена за минуту</span>
                    <input type="number" name="price_per_minute" value="{{ old('price_per_minute') }}" class="mt-2 w-full rounded-xl border border-[#e6d8c8] bg-white/80 px-3 py-2" required>
                </label>

                <label class="block">
                    <span class="block text-sm font-semibold text-stone-600">Тип бронирования</span>
                    <select name="booking_mode" id="booking-mode" class="mt-2 w-full rounded-xl border border-[#e6d8c8] bg-white/80 px-3 py-2" required>
                        <option value="room" {{ old('booking_mode', 'room') === 'room' ? 'selected' : '' }}>Бронируется вся комната</option>
                        <option value="table" {{ old('booking_mode') === 'table' ? 'selected' : '' }}>Бронируются столы</option>
                    </select>
                </label>

                <label class="block" id="tables-count-wrapper">
                    <span class="block text-sm font-semibold text-stone-600">Количество столов</span>
                    <input type="number" min="0" name="tables_count" id="tables-count" value="{{ old('tables_count', 0) }}" class="mt-2 w-full rounded-xl border border-[#e6d8c8] bg-white/80 px-3 py-2">
                </label>

                <label class="block">
                    <span class="block text-sm font-semibold text-stone-600">Максимум людей в комнате</span>
                    <input type="number" min="1" name="max_people" value="{{ old('max_people', 1) }}" class="mt-2 w-full rounded-xl border border-[#e6d8c8] bg-white/80 px-3 py-2" required>
                </label>

                <label class="block">
                    <span class="block text-sm font-semibold text-stone-600">Описание</span>
                    <textarea name="description" class="mt-2 w-full rounded-xl border border-[#e6d8c8] bg-white/80 px-3 py-2" rows="4">{{ old('description') }}</textarea>
                </label>

                <label class="flex items-center gap-2 text-sm font-semibold text-stone-600">
                    <input type="checkbox" name="is_active" {{ old('is_active', 'on') ? 'checked' : '' }} class="rounded border-[#e6d8c8] text-[color:var(--ts-accent)]">
                    Доступно
                </label>

                <x-image-picker name="preview_img" label="Фото комнаты" />

                <button class="ts-button-primary" type="submit">
                    Создать
                </button>
            </form>
        </div>
    </div>

    <script>
        const bookingModeSelect = document.getElementById('booking-mode');
        const tablesCountWrapper = document.getElementById('tables-count-wrapper');
        const tablesCountInput = document.getElementById('tables-count');

        function syncTablesMode() {
            const isTableMode = bookingModeSelect.value === 'table';
            tablesCountWrapper.classList.toggle('hidden', !isTableMode);
            if (!isTableMode) {
                tablesCountInput.value = 0;
            } else if (Number(tablesCountInput.value) < 1) {
                tablesCountInput.value = 1;
            }
        }

        bookingModeSelect.addEventListener('change', syncTablesMode);
        syncTablesMode();
    </script>
</x-app-layout>
