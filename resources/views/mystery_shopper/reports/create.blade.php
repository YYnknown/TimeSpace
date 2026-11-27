<x-app-layout>
    <div class="max-w-4xl mx-auto px-6 py-12">
        <div class="flex items-center justify-between gap-4 mb-6">
            <div>
                <h1 class="text-3xl md:text-4xl font-semibold ts-display">Отчёт тайного покупателя</h1>
                <p class="mt-1 text-sm text-stone-600">{{ $task->title }}</p>
            </div>
            <a href="{{ route('mystery-shopper.tasks.index') }}" class="ts-button-secondary">Назад</a>
        </div>

        <div class="ts-card p-6 md:p-8">
            <form method="POST" action="{{ route('mystery-shopper.reports.store', $task) }}" class="space-y-5">
                @csrf

                @php
                    $fields = [
                        'booking_score' => 'Удобство бронирования',
                        'cleanliness_score' => 'Чистота помещения',
                        'staff_score' => 'Работа персонала',
                        'room_match_score' => 'Соответствие описанию на сайте',
                        'menu_score' => 'Меню/доп. услуги (необязательно)',
                    ];
                @endphp

                @foreach($fields as $name => $label)
                    <label class="block">
                        <span class="block text-sm font-semibold text-stone-600">{{ $label }}</span>
                        <select name="{{ $name }}" class="mt-2 w-full rounded-xl border border-[#e6d8c8] bg-white/80 px-3 py-2" {{ $name !== 'menu_score' ? 'required' : '' }}>
                            <option value="">— выберите —</option>
                            @for($i=1;$i<=5;$i++)
                                <option value="{{ $i }}" @selected((string)old($name) === (string)$i)>{{ $i }}</option>
                            @endfor
                        </select>
                        @error($name) <p class="mt-2 text-sm text-red-600">{{ $message }}</p> @enderror
                    </label>
                @endforeach

                <label class="block">
                    <span class="block text-sm font-semibold text-stone-600">Комментарий (необязательно)</span>
                    <textarea name="comment" rows="6" class="mt-2 w-full rounded-xl border border-[#e6d8c8] bg-white/80 px-3 py-2" maxlength="5000">{{ old('comment') }}</textarea>
                    @error('comment') <p class="mt-2 text-sm text-red-600">{{ $message }}</p> @enderror
                </label>

                <div class="flex gap-3">
                    <button class="ts-button-primary" type="submit">Отправить отчёт</button>
                    <a class="ts-button-secondary" href="{{ route('mystery-shopper.tasks.index') }}">Отмена</a>
                </div>
            </form>
        </div>
    </div>
</x-app-layout>
