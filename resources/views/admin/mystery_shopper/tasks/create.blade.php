<x-app-layout>
    <div class="max-w-4xl mx-auto px-6 py-12">
        <div class="flex items-center justify-between gap-4 mb-6">
            <h1 class="text-3xl md:text-4xl font-semibold ts-display">Создать задание</h1>
            <a href="{{ route('admin.mystery-shopper.tasks.index') }}" class="ts-button-secondary">Назад</a>
        </div>

        <div class="ts-card p-6 md:p-8">
            <form method="POST" action="{{ route('admin.mystery-shopper.tasks.store') }}" class="space-y-5">
                @csrf

                <label class="block">
                    <span class="block text-sm font-semibold text-stone-600">Пользователь</span>
                    <input
                        name="user"
                        value="{{ old('user') }}"
                        list="users-list"
                        class="mt-2 w-full rounded-xl border border-[#e6d8c8] bg-white/80 px-3 py-2"
                        placeholder="Начните вводить имя или email"
                        required
                    >
                    <datalist id="users-list">
                        @foreach($users as $user)
                            <option value="{{ $user->email }}">{{ $user->name }} ({{ $user->email }})</option>
                        @endforeach
                    </datalist>
                    <p class="mt-2 text-xs text-stone-500">Администраторы исключены из списка.</p>
                    @error('user') <p class="mt-2 text-sm text-red-600">{{ $message }}</p> @enderror
                </label>

                <label class="block">
                    <span class="block text-sm font-semibold text-stone-600">Комната (необязательно)</span>
                    <select name="room_id" class="mt-2 w-full rounded-xl border border-[#e6d8c8] bg-white/80 px-3 py-2">
                        <option value="">— любая —</option>
                        @foreach($rooms as $room)
                            <option value="{{ $room->room_id }}" @selected((string)old('room_id') === (string)$room->room_id)>
                                {{ $room->name }}
                            </option>
                        @endforeach
                    </select>
                    @error('room_id') <p class="mt-2 text-sm text-red-600">{{ $message }}</p> @enderror
                </label>

                <label class="block">
                    <span class="block text-sm font-semibold text-stone-600">Название</span>
                    <input name="title" value="{{ old('title') }}" class="mt-2 w-full rounded-xl border border-[#e6d8c8] bg-white/80 px-3 py-2" maxlength="255" required>
                    @error('title') <p class="mt-2 text-sm text-red-600">{{ $message }}</p> @enderror
                </label>

                <label class="block">
                    <span class="block text-sm font-semibold text-stone-600">Описание (необязательно)</span>
                    <textarea name="description" rows="5" class="mt-2 w-full rounded-xl border border-[#e6d8c8] bg-white/80 px-3 py-2">{{ old('description') }}</textarea>
                    @error('description') <p class="mt-2 text-sm text-red-600">{{ $message }}</p> @enderror
                </label>

                <div class="flex gap-3">
                    <button class="ts-button-primary" type="submit">Создать</button>
                    <a class="ts-button-secondary" href="{{ route('admin.mystery-shopper.tasks.index') }}">Отмена</a>
                </div>
            </form>
        </div>
    </div>
</x-app-layout>
