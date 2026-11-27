<x-app-layout>
    <div class="max-w-6xl mx-auto px-6 py-12">
        <div class="flex items-center justify-between gap-4 mb-6">
            <div>
                <h1 class="text-3xl md:text-4xl font-semibold ts-display">Отзывы — {{ $room->name }}</h1>
                <p class="mt-1 text-sm text-stone-600">Всего: {{ $reviews->total() }}</p>
            </div>
            <div class="flex gap-3">
                @auth
                    @if(!(Auth::user()->is_admin ?? false))
                        <a href="{{ route('rooms.reviews.create', $room) }}" class="ts-button-primary">Написать отзыв</a>
                    @endif
                @endauth
                <a href="{{ route('dashboard') }}" class="ts-button-secondary">На главную</a>
            </div>
        </div>

        <div class="space-y-4">
            @forelse($reviews as $review)
                <div class="ts-card p-6">
                    <div class="flex items-start justify-between gap-4">
                        <div>
                            <div class="font-semibold text-stone-800">{{ $review->user?->name ?? 'Пользователь' }}</div>
                            <div class="text-xs text-stone-500">{{ $review->created_at }}</div>
                        </div>
                        <div class="text-sm font-semibold text-[color:var(--ts-accent-2)]">
                            Оценка: {{ $review->rating }}/5
                        </div>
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
                <div class="ts-card p-6 text-stone-600">Пока нет отзывов. Будьте первым.</div>
            @endforelse
        </div>

        <div class="mt-4">
            {{ $reviews->links() }}
        </div>
    </div>
</x-app-layout>
