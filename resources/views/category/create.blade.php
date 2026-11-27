<x-app-layout>
    <div class="max-w-3xl mx-auto py-10">
        <div class="ts-card p-6 md:p-8">
            <h1 class="text-3xl font-semibold ts-display mb-6">Создать категорию</h1>

            @if (session('success'))
                <div class="mb-4 rounded-xl border border-[#b7d3c2] bg-[#eef8f1] px-4 py-3 text-[#1e4d2b]">
                    {{ session('success') }}
                </div>
            @endif

            @if ($errors->any())
                <div class="mb-4 rounded-xl border border-[#f0c49a] bg-[#fff4e6] px-4 py-3 text-[#7a4a1a]">
                    <ul class="space-y-1 list-none">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <form action="{{ route('categories.store') }}" method="POST" class="space-y-5">
                @csrf

                <label class="block">
                    <span class="block text-sm font-semibold text-stone-600">Название категории</span>
                    <input type="text" name="name" class="mt-2 w-full rounded-xl border border-[#e6d8c8] bg-white/80 px-3 py-2" required>
                </label>

                <label class="block">
                    <span class="block text-sm font-semibold text-stone-600">Slug</span>
                    <input type="text" name="slug" class="mt-2 w-full rounded-xl border border-[#e6d8c8] bg-white/80 px-3 py-2" required>
                    <p class="mt-2 text-xs text-stone-500">Например: drinks, snacks, tea</p>
                </label>

                <button class="ts-button-primary" type="submit">
                    Создать категорию
                </button>
            </form>
        </div>

        <div class="ts-card p-6 md:p-8 mt-8">
            <h2 class="text-2xl font-semibold ts-display mb-4">Категории в меню</h2>

            <div class="overflow-x-auto rounded-xl border border-[#e6d8c8] bg-white/70">
                <table class="min-w-full text-sm">
                    <thead class="bg-white/80">
                        <tr class="text-left text-stone-600">
                            <th class="px-4 py-3 font-semibold">Название</th>
                            <th class="px-4 py-3 font-semibold">Slug</th>
                            <th class="px-4 py-3 font-semibold">Позиций</th>
                            <th class="px-4 py-3 font-semibold w-1"></th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-[#e6d8c8]">
                        @forelse (($categories ?? []) as $category)
                            <tr class="align-middle">
                                <td class="px-4 py-3 font-semibold text-stone-800">{{ $category->name }}</td>
                                <td class="px-4 py-3 text-stone-600">{{ $category->slug }}</td>
                                <td class="px-4 py-3 text-stone-600">{{ $category->items_count }}</td>
                                <td class="px-4 py-3">
                                    <form
                                        action="{{ route('categories.destroy', $category->id) }}"
                                        method="POST"
                                    >
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="px-3 py-1.5 rounded-lg bg-[#b64a3c] text-white text-xs font-semibold hover:opacity-90 transition">
                                            Удалить
                                        </button>
                                    </form>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td class="px-4 py-6 text-stone-600" colspan="4">Пока нет категорий.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</x-app-layout>
