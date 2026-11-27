<x-app-layout>
    <div class="max-w-6xl mx-auto px-6 py-12">
        <div class="flex items-center justify-between gap-4 mb-6">
            <h1 class="text-3xl md:text-4xl font-semibold ts-display">Отзывы</h1>
            <a href="{{ route('dashboard') }}" class="ts-button-secondary">На главную</a>
        </div>

        <div class="ts-card p-5 md:p-6">
            <form method="GET" action="{{ route('admin.reviews.index') }}" class="flex flex-col md:flex-row gap-3 md:items-end">
                <label class="block flex-1">
                    <span class="block text-sm font-semibold text-stone-600">Комната</span>
                    <input name="room" value="{{ request('room') }}" class="mt-2 w-full rounded-xl border border-[#e6d8c8] bg-white/80 px-3 py-2" placeholder="Поиск по названию">
                </label>
                <label class="block flex-1">
                    <span class="block text-sm font-semibold text-stone-600">Пользователь</span>
                    <input name="user" value="{{ request('user') }}" class="mt-2 w-full rounded-xl border border-[#e6d8c8] bg-white/80 px-3 py-2" placeholder="Имя или email">
                </label>
                <label class="block w-full md:w-44">
                    <span class="block text-sm font-semibold text-stone-600">Оценка</span>
                    <select name="rating" class="mt-2 w-full rounded-xl border border-[#e6d8c8] bg-white/80 px-3 py-2">
                        <option value="">Любая</option>
                        @for($i=1;$i<=5;$i++)
                            <option value="{{ $i }}" @selected((string)request('rating') === (string)$i)>{{ $i }}</option>
                        @endfor
                    </select>
                </label>
                <button class="ts-button-secondary" type="submit">Фильтр</button>
            </form>
        </div>

        <div class="mt-6 space-y-4">
            @forelse($reviews as $review)
                <div class="ts-card p-6">
                    <div class="flex flex-wrap items-center justify-between gap-3">
                        <div>
                            <div class="font-semibold text-stone-800">{{ $review->room?->name ?? 'Комната' }}</div>
                            <div class="text-xs text-stone-500">
                                {{ $review->user?->name ?? 'Пользователь' }} ({{ $review->user?->email ?? '—' }}) • #{{ $review->order_id }} • {{ $review->created_at }}
                            </div>
                        </div>
                        <div class="text-sm font-semibold text-[color:var(--ts-accent-2)]">Оценка: {{ $review->rating }}/5</div>
                    </div>

                    @if($review->text)
                        <p class="mt-3 text-sm text-stone-700 whitespace-pre-line break-words [overflow-wrap:anywhere]">{{ $review->text }}</p>
                    @endif

                    @if($review->photos && $review->photos->count() > 0)
                        <div class="mt-4 grid grid-cols-2 sm:grid-cols-3 md:grid-cols-4 gap-3">
                            @foreach($review->photos as $photo)
                                <a href="{{ asset('storage/' . $photo->path) }}" data-ts-lightbox class="block overflow-hidden rounded-xl border border-[#efe5d8] bg-[#faf4ec]">
                                    <img src="{{ asset('storage/' . $photo->path) }}" alt="Фото" class="w-full h-32 object-cover">
                                </a>
                            @endforeach
                        </div>
                    @endif
                </div>
            @empty
                <div class="ts-card p-6 text-stone-600">Пока нет отзывов.</div>
            @endforelse
        </div>

        <div class="mt-4">
            {{ $reviews->links() }}
        </div>
    </div>
</x-app-layout>
