<x-app-layout>
    <div class="max-w-3xl mx-auto py-10">
        <div class="ts-card p-6 md:p-8">
            <h1 class="text-3xl font-semibold ts-display mb-6">Создать позицию меню</h1>

            @if ($errors->any())
                <div class="mb-4 rounded-xl border border-[#f0c49a] bg-[#fff4e6] px-4 py-3 text-[#7a4a1a]">
                    <ul class="space-y-1 list-none">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <form action="{{ route('menu.store') }}" method="POST" enctype="multipart/form-data" class="space-y-5">
                @csrf

                <label class="block">
                    <span class="block text-sm font-semibold text-stone-600">Название</span>
                    <input type="text" name="name" class="mt-2 w-full rounded-xl border border-[#e6d8c8] bg-white/80 px-3 py-2" required>
                </label>

                <label class="block">
                    <span class="block text-sm font-semibold text-stone-600">Описание</span>
                    <textarea name="description" class="mt-2 w-full rounded-xl border border-[#e6d8c8] bg-white/80 px-3 py-2" rows="4"></textarea>
                </label>

                <label class="block">
                    <span class="block text-sm font-semibold text-stone-600">Цена</span>
                    <input type="number" name="price" class="mt-2 w-full rounded-xl border border-[#e6d8c8] bg-white/80 px-3 py-2" required>
                </label>

                <label class="block">
                    <span class="block text-sm font-semibold text-stone-600">Количество</span>
                    <input type="number" name="stock" min="0" class="mt-2 w-full rounded-xl border border-[#e6d8c8] bg-white/80 px-3 py-2" required>
                    <p class="text-xs text-stone-500 mt-1">При 0 позиция будет недоступна.</p>
                </label>

                <label class="block">
                    <span class="block text-sm font-semibold text-stone-600">Категория</span>
                    <select name="category_id" class="mt-2 w-full rounded-xl border border-[#e6d8c8] bg-white/80 px-3 py-2">
                        @foreach($categories as $category)
                            <option value="{{ $category->id }}">{{ $category->name }}</option>
                        @endforeach
                    </select>
                </label>

                <x-image-picker name="image" label="Фото позиции" />

                <button class="ts-button-primary" type="submit">
                    Создать
                </button>
            </form>
        </div>
    </div>
</x-app-layout>
