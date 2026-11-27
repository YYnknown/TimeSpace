<x-app-layout>
    <div class="max-w-6xl mx-auto py-10 px-6">
        <div class="flex items-center justify-between mb-6">
            <h1 class="text-3xl font-semibold ts-display">Промокоды</h1>
        </div>

        @if (session('success'))
            <div class="mb-4 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-emerald-700">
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

        <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
            <div class="lg:col-span-2">
                <div class="ts-card p-6">
                    <h2 class="text-xl font-semibold mb-4">Список промокодов</h2>

                    <div class="overflow-x-auto">
                        <table class="w-full border-collapse">
                            <thead>
                            <tr class="bg-gray-200">
                                <th class="border p-2 text-left">Код</th>
                                <th class="border p-2 text-left">Скидка</th>
                                <th class="border p-2 text-left">Лимит</th>
                                <th class="border p-2 text-left">Использовано</th>
                                <th class="border p-2 text-left">Осталось</th>
                            </tr>
                            </thead>
                            <tbody>
                            @forelse($promoCodes as $promo)
                                <tr class="border-b">
                                    <td class="border p-2 font-semibold">{{ $promo->code }}</td>
                                    <td class="border p-2">{{ $promo->discount_percent }}%</td>
                                    <td class="border p-2">{{ $promo->usage_limit }}</td>
                                    <td class="border p-2">{{ $promo->times_used }}</td>
                                    <td class="border p-2">{{ $promo->remaining_uses }}</td>
                                </tr>
                            @empty
                                <tr>
                                    <td class="border p-2" colspan="5">Промокоды пока не созданы.</td>
                                </tr>
                            @endforelse
                            </tbody>
                        </table>
                    </div>

                    <div class="mt-4">
                        {{ $promoCodes->links() }}
                    </div>
                </div>
            </div>

            <div>
                <div class="ts-card p-6">
                    <h2 class="text-xl font-semibold mb-4">Создать промокод</h2>

                    <form action="{{ route('promocodes.store') }}" method="POST" class="space-y-4">
                        @csrf

                        <label class="block">
                            <span class="block text-sm font-semibold text-stone-600">Название промокода</span>
                            <input type="text" name="code" value="{{ old('code') }}" class="mt-2 w-full rounded-xl border border-[#e6d8c8] bg-white/80 px-3 py-2" required>
                        </label>

                        <label class="block">
                            <span class="block text-sm font-semibold text-stone-600">Скидка (%)</span>
                            <input type="number" name="discount_percent" value="{{ old('discount_percent') }}" min="1" max="100" class="mt-2 w-full rounded-xl border border-[#e6d8c8] bg-white/80 px-3 py-2" required>
                        </label>

                        <label class="block">
                            <span class="block text-sm font-semibold text-stone-600">Лимит использований</span>
                            <input type="number" name="usage_limit" value="{{ old('usage_limit') }}" min="1" class="mt-2 w-full rounded-xl border border-[#e6d8c8] bg-white/80 px-3 py-2" required>
                        </label>

                        <button class="ts-button-primary" type="submit">Создать</button>
                    </form>
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
