<x-app-layout>
    <section class="max-w-4xl mx-auto px-6 py-12">
        <div class="ts-card p-8 md:p-10 relative overflow-hidden">
            <div class="absolute -top-24 right-0 h-48 w-48 rounded-full bg-[radial-gradient(circle_at_center,rgba(47,111,115,0.16),rgba(47,111,115,0))] blur-2xl"></div>
            <div class="absolute -bottom-20 left-0 h-56 w-56 rounded-full bg-[radial-gradient(circle_at_center,rgba(197,107,61,0.14),rgba(197,107,61,0))] blur-2xl"></div>

            <div class="relative text-center">
                <p class="text-xs uppercase tracking-[0.35em] text-[color:var(--ts-accent-2)]">TimeSpace</p>
                <h1 class="mt-3 text-3xl md:text-4xl font-semibold ts-display text-emerald-600">Оплата прошла успешно!</h1>
                <p class="mt-3 text-stone-600">Ваше бронирование подтверждено.</p>
            </div>

            <div class="relative mt-8 max-w-xl mx-auto rounded-2xl border border-[#eadfce] bg-white/80 p-5 md:p-6">
                <div class="grid gap-4 md:grid-cols-2 text-left">
                    <div>
                        <p class="text-xs uppercase tracking-[0.2em] text-stone-500">Заказ</p>
                        <p class="mt-1 text-lg font-semibold text-stone-800">№ {{ $order->id }}</p>
                    </div>
                    <div>
                        <p class="text-xs uppercase tracking-[0.2em] text-stone-500">Сумма</p>
                        <p class="mt-1 text-lg font-semibold text-[color:var(--ts-accent-2)]">{{ $order->total_price }} ₽</p>
                    </div>
                    <div class="md:col-span-2">
                        <p class="text-xs uppercase tracking-[0.2em] text-stone-500">Формат бронирования</p>
                        <p class="mt-1 text-base text-stone-700">
                            @if(($order->booking_mode ?? 'room') === 'table')
                                @php
                                    $tables = is_array($order->table_numbers ?? null) ? $order->table_numbers : [];
                                @endphp
                                @if(count($tables) > 0)
                                    Столы №{{ implode(', №', $tables) }}
                                @else
                                    Столы ({{ $order->tables_count ?? 1 }})
                                @endif
                            @else
                                Вся комната
                            @endif
                        </p>
                    </div>

                    @if($order->promo_code)
                        <div class="md:col-span-2 rounded-xl border border-[#f0c49a] bg-[#fff4e6] px-4 py-3 text-sm text-[#7a4a1a]">
                            Промокод <span class="font-semibold">{{ $order->promo_code }}</span>
                            применен: скидка {{ $order->discount_percent }}% ({{ $order->discount_amount }} ₽)
                        </div>
                    @endif
                </div>
            </div>

            <div class="relative mt-8 flex justify-center gap-3">
                <a href="{{ route('orders.history') }}" class="ts-button-secondary">Мои заказы</a>
                <a href="{{ route('dashboard') }}" class="ts-button-primary">На главную</a>
            </div>
        </div>
    </section>
</x-app-layout>