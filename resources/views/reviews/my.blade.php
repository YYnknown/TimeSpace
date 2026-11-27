<x-app-layout>
    <div class="max-w-6xl mx-auto px-6 py-12">
        <div class="flex items-center justify-between gap-4 mb-6">
            <h1 class="text-3xl md:text-4xl font-semibold ts-display">Мои отзывы</h1>
            <a href="{{ route('dashboard') }}" class="ts-button-secondary">На главную</a>
        </div>

        <div class="space-y-4">
            @forelse($reviews as $review)
                <div class="ts-card p-6">
                    <div class="flex flex-wrap items-center justify-between gap-3">
                        <div>
                            <div class="font-semibold text-stone-800">{{ $review->room?->name ?? 'Комната' }}</div>
                            <div class="text-xs text-stone-500">#{{ $review->order_id }} • {{ $review->created_at }}</div>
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

                    <div class="mt-4">
                        <a href="{{ route('rooms.reviews.index', $review->room_id) }}" class="ts-button-secondary text-xs">Все отзывы комнаты</a>
                    </div>
                </div>
            @empty
                <div class="ts-card p-6 text-stone-600">У вас пока нет отзывов.</div>
            @endforelse
        </div>

        <div class="mt-4">
            {{ $reviews->links() }}
        </div>
    </div>
</x-app-layout>
