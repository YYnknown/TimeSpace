<x-app-layout>
    <div class="max-w-3xl mx-auto py-10">
        <div class="ts-card p-6 md:p-8">
            <h1 class="text-3xl font-semibold ts-display mb-6">Добавить игру</h1>

            <form action="{{ route('board-games.store') }}" method="POST" enctype="multipart/form-data" class="space-y-5">
                @csrf

                <label class="block">
                    <span class="block text-sm font-semibold text-stone-600">Название</span>
                    <input type="text" name="name" class="mt-2 w-full rounded-xl border border-[#e6d8c8] bg-white/80 px-3 py-2" required>
                </label>

                <label class="block">
                    <span class="block text-sm font-semibold text-stone-600">Платформа</span>
                    <select name="platform" class="mt-2 w-full rounded-xl border border-[#e6d8c8] bg-white/80 px-3 py-2" required>
                        <option value="arcade">Аркадные автоматы</option>
                        <option value="ps5">PlayStation 5</option>
                        <option value="switch">Nintendo Switch</option>
                    </select>
                </label>

                <label class="block">
                    <span class="block text-sm font-semibold text-stone-600">Тип игры</span>
                    <input type="text" name="game_type" class="mt-2 w-full rounded-xl border border-[#e6d8c8] bg-white/80 px-3 py-2" required>
                </label>

                <label class="block">
                    <span class="block text-sm font-semibold text-stone-600">Количество игроков</span>
                    <input type="text" name="players" class="mt-2 w-full rounded-xl border border-[#e6d8c8] bg-white/80 px-3 py-2" required>
                </label>

                <label class="block">
                    <span class="block text-sm font-semibold text-stone-600">Описание</span>
                    <textarea name="description" class="mt-2 w-full rounded-xl border border-[#e6d8c8] bg-white/80 px-3 py-2" rows="4" required></textarea>
                </label>

                <label class="flex items-center gap-2 text-sm font-semibold text-stone-600">
                    <input type="checkbox" name="is_active" checked class="rounded border-[#e6d8c8] text-[color:var(--ts-accent)]">
                    Доступно
                </label>

                <x-image-picker name="image" label="Фото игры" />

                <button class="ts-button-primary" type="submit">
                    Создать
                </button>
            </form>
        </div>
    </div>
</x-app-layout>
