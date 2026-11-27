<x-app-layout>
    <section class="max-w-5xl mx-auto px-6 py-10">
        <div class="ts-card p-6 md:p-8">
            <div class="flex flex-wrap items-center justify-between gap-4 mb-6">
                <div>
                    <p class="text-xs uppercase tracking-[0.35em] text-[color:var(--ts-accent-2)]">TimeSpace</p>
                    <h1 class="mt-2 text-3xl md:text-4xl font-semibold ts-display">
                        Бронирование: {{ $room->name }}
                    </h1>
                </div>
                <div class="rounded-2xl border border-[#eadfce] bg-white/80 px-4 py-3 text-sm text-stone-600 space-y-1">
                    <div>Цена: <span class="font-semibold text-[color:var(--ts-accent)]">{{ $room->price_per_minute }} ₽ / мин</span></div>
                    <div>Режим: <span class="font-semibold text-[color:var(--ts-accent-2)]">{{ ($room->booking_mode ?? 'room') === 'table' ? 'По столам' : 'Вся комната' }}</span></div>
                    <div>Макс. людей: <span class="font-semibold">{{ $room->max_people ?? 1 }}</span></div>
                    @if(($room->booking_mode ?? 'room') === 'table')
                        <div>Столов в комнате: <span class="font-semibold">{{ $room->tables_count }}</span></div>
                    @endif
                </div>
            </div>

            @if ($errors->any())
                <div class="mb-4 rounded-xl border border-[#f0c49a] bg-[#fff4e6] px-4 py-3 text-[#7a4a1a]">
                    <ul class="space-y-1 list-none">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <form id="booking-form" action="{{ route('booking.create', $room->room_id) }}" method="POST" class="space-y-8">
                @csrf

                <input type="hidden" id="price-per-minute" value="{{ $room->price_per_minute }}">

                <div>
                    <label class="block text-sm font-semibold text-stone-600">Дата</label>
                    <input
                        type="date"
                        id="booking-date"
                        name="date"
                        value="{{ old('date') }}"
                        class="mt-2 w-full rounded-xl border border-[#e6d8c8] bg-white/80 px-3 py-2"
                        required
                    >
                </div>

                <div>
                    <label class="block text-sm font-semibold text-stone-600">Количество человек</label>
                    <input
                        type="number"
                        name="people_count"
                        id="people-count"
                        min="1"
                        max="{{ max(1, (int) ($room->max_people ?? 1)) }}"
                        value="{{ old('people_count', 1) }}"
                        class="mt-2 w-full rounded-xl border border-[#e6d8c8] bg-white/80 px-3 py-2"
                        required
                    >
                    <p class="text-xs text-stone-500 mt-1">Максимум для этой комнаты: {{ max(1, (int) ($room->max_people ?? 1)) }} человек.</p>
                </div>

                @if (($room->booking_mode ?? 'room') === 'table')
                    <div class="rounded-2xl border border-[#eadfce] bg-white/70 p-5">
                        <div class="flex items-start justify-between gap-4">
                            <div>
                                <label class="block text-sm font-semibold text-stone-700">Выберите столы (плитками)</label>
                                <p class="text-xs text-stone-500 mt-1">Один стол рассчитан максимум на 6 человек.</p>
                            </div>
                            <div class="text-right">
                                <div class="text-xs text-stone-500">Выбрано столов</div>
                                <div class="text-xl font-semibold text-[color:var(--ts-accent)]" id="selected-tables-count">0</div>
                            </div>
                        </div>

                        <div class="mt-4 grid grid-cols-2 sm:grid-cols-3 md:grid-cols-4 gap-3" id="tables-grid">
                            @for ($tableNumber = 1; $tableNumber <= (int) $room->tables_count; $tableNumber++)
                                <button
                                    type="button"
                                    class="table-tile px-4 py-3 rounded-xl border border-[#eadfce] bg-white text-stone-700 font-semibold hover:border-[color:var(--ts-accent)] hover:text-[color:var(--ts-accent)] transition"
                                    data-table-number="{{ $tableNumber }}"
                                >
                                    Стол №{{ $tableNumber }}
                                </button>
                            @endfor
                        </div>

                        <input type="hidden" name="table_numbers" id="selected-table-numbers" value="{{ old('table_numbers', '[]') }}">

                        <div id="tables-suggestion" class="mt-4 rounded-xl border border-[#f0c49a] bg-[#fff4e6] px-4 py-3 text-sm text-[#7a4a1a]"></div>
                    </div>
                @endif

                <div id="booking-alert" class="rounded-xl border border-[#f0c49a] bg-[#fff4e6] px-4 py-3 text-sm text-[#7a4a1a] opacity-0 -translate-y-1 pointer-events-none transition-all duration-200"></div>

                <div id="time-selector" class="hidden">
                    <label class="block text-sm font-semibold text-stone-600 mb-3">Время (можно выбрать несколько)</label>

                    <div class="grid grid-cols-3 sm:grid-cols-4 gap-3" id="time-grid">
                        @foreach(['10:00','11:00','12:00','13:00','14:00','15:00','16:00','17:00','18:00','19:00','20:00','21:00'] as $time)
                            <button
                                type="button"
                                class="time-slot px-4 py-2 rounded-xl border border-[#eadfce] bg-white/80 text-stone-700 hover:border-[color:var(--ts-accent)] hover:text-[color:var(--ts-accent)] transition"
                                data-time="{{ $time }}"
                            >
                                {{ $time }}
                            </button>
                        @endforeach
                    </div>

                    <input type="hidden" name="times" id="selected-times" value="{{ old('times') }}">
                </div>

                <div class="rounded-2xl border border-[#eadfce] bg-white/70 p-5">
                    @php
                        $groupedMenuItems = $menuItems->groupBy(fn ($item) => $item->category->name ?? 'Без категории');
                    @endphp

                    <button
                        type="button"
                        id="menu-services-toggle"
                        class="w-full flex items-center justify-between gap-4 text-left"
                        aria-expanded="false"
                        aria-controls="menu-services-content"
                    >
                        <span class="text-lg font-semibold">Меню</span>
                        <span class="inline-flex items-center gap-2 text-sm text-stone-600">
                            <span id="menu-services-toggle-text">Развернуть</span>
                            <svg id="menu-services-arrow" class="h-4 w-4 transition-transform duration-200" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                                <path fill-rule="evenodd" d="M5.23 7.21a.75.75 0 0 1 1.06.02L10 11.168l3.71-3.94a.75.75 0 1 1 1.08 1.04l-4.25 4.514a.75.75 0 0 1-1.08 0L5.21 8.268a.75.75 0 0 1 .02-1.06Z" clip-rule="evenodd" />
                            </svg>
                        </span>
                    </button>

                    <div id="menu-services-content" class="hidden mt-4 space-y-4">
                        @foreach ($groupedMenuItems as $categoryName => $items)
                            <div class="rounded-xl border border-[#eadfce] bg-white/60 p-3">
                                <div class="mb-2 text-xs font-semibold uppercase tracking-[0.2em] text-stone-500">{{ $categoryName }}</div>

                                <div class="space-y-2">
                                    @foreach ($items as $item)
                                        <label class="flex flex-wrap items-center gap-4 rounded-xl border border-transparent bg-white/80 px-3 py-2 hover:border-[#eadfce] transition">
                                            <input type="checkbox"
                                                   name="menu_items[{{ $item->item_id }}][id]"
                                                   value="{{ $item->item_id }}"
                                                   data-price="{{ $item->price }}"
                                                   class="rounded border-[#e6d8c8] text-[color:var(--ts-accent)]">
                                            <span class="flex-1">
                                                <span class="font-medium text-stone-700">{{ $item->name }} — {{ $item->price }} ₽</span>
                                                <span class="block text-xs text-stone-500 mt-0.5">Категория: {{ $categoryName }}</span>
                                            </span>

                                            <input type="number"
                                                   name="menu_items[{{ $item->item_id }}][quantity]"
                                                   placeholder="Кол-во"
                                                   min="1"
                                                   data-stock="{{ (int) ($item->stock ?? 0) }}"
                                                   value="1"
                                                   class="w-24 rounded-lg border border-[#e6d8c8] bg-white/80 px-2 py-1">
                                        </label>
                                    @endforeach
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>
                <div class="rounded-2xl border border-[#eadfce] bg-white/70 p-5">
                    <label class="block text-sm font-semibold text-stone-600">Промокод</label>
                    <input
                        type="text"
                        name="promo_code"
                        value="{{ old('promo_code') }}"
                        class="mt-2 w-full rounded-xl border border-[#e6d8c8] bg-white/80 px-3 py-2"
                        placeholder="Введите промокод"
                    >
                    <p class="text-sm text-stone-500 mt-1">Скидка применяется после проверки на сервере.</p>
                </div>

                <div class="flex flex-wrap items-center justify-between gap-4 rounded-2xl border border-[#eadfce] bg-white/80 px-5 py-4">
                    <div class="text-sm uppercase tracking-[0.25em] text-stone-500">Итого</div>
                    <div class="text-xl font-semibold text-[color:var(--ts-accent)]">
                        <span id="total-price">0</span> ₽
                    </div>
                </div>

                <div class="flex justify-end">
                    <button class="ts-button-primary" type="submit">
                        Забронировать
                    </button>
                </div>
            </form>
        </div>
    </section>

    <script>
        const dateInput = document.getElementById('booking-date');
        const timeSelector = document.getElementById('time-selector');
        const selectedTimesInput = document.getElementById('selected-times');
        const peopleCountInput = document.getElementById('people-count');
        const pricePerMinute = Number(document.getElementById('price-per-minute').value || 0);
        const totalPriceEl = document.getElementById('total-price');
        const alertBox = document.getElementById('booking-alert');
        const bookingForm = document.getElementById('booking-form');

        const tableNumbersInput = document.getElementById('selected-table-numbers');
        const tablesSuggestion = document.getElementById('tables-suggestion');
        const selectedTablesCountEl = document.getElementById('selected-tables-count');
        const tableTiles = Array.from(document.querySelectorAll('.table-tile'));
        const menuServicesToggle = document.getElementById('menu-services-toggle');
        const menuServicesContent = document.getElementById('menu-services-content');
        const menuServicesArrow = document.getElementById('menu-services-arrow');
        const menuServicesToggleText = document.getElementById('menu-services-toggle-text');

        const timeOrder = ['10:00','11:00','12:00','13:00','14:00','15:00','16:00','17:00','18:00','19:00','20:00','21:00'];
        const timeIndex = Object.fromEntries(timeOrder.map((t, i) => [t, i]));

        let selectedTimes = [];
        let selectedTables = [];

        if (selectedTimesInput && selectedTimesInput.value) {
            try {
                const initialTimes = JSON.parse(selectedTimesInput.value);
                if (Array.isArray(initialTimes)) {
                    selectedTimes = initialTimes;
                }
            } catch (e) {
                selectedTimes = [];
            }
        }

        if (tableNumbersInput && tableNumbersInput.value) {
            try {
                const initialTables = JSON.parse(tableNumbersInput.value);
                if (Array.isArray(initialTables)) {
                    selectedTables = initialTables.map(Number).filter(Number.isInteger).filter(n => n > 0);
                }
            } catch (e) {
                selectedTables = [];
            }
        }

        function showBookingAlert(message) {
            if (!alertBox) return;
            alertBox.textContent = message;
            alertBox.classList.remove('opacity-0', '-translate-y-1', 'pointer-events-none');
            alertBox.classList.add('opacity-100', 'translate-y-0');
            clearTimeout(alertBox._timeout);
            alertBox._timeout = setTimeout(() => {
                alertBox.classList.add('opacity-0', '-translate-y-1', 'pointer-events-none');
                alertBox.classList.remove('opacity-100', 'translate-y-0');
            }, 5000);
        }

        function requiredTablesByPeople() {
            const people = Math.max(1, Number(peopleCountInput?.value || 1));
            return Math.ceil(people / 6);
        }

        function syncTablesUI() {
            if (!tableNumbersInput) return;

            selectedTables = Array.from(new Set(selectedTables)).sort((a, b) => a - b);
            tableNumbersInput.value = JSON.stringify(selectedTables);

            tableTiles.forEach((tile) => {
                const tableNumber = Number(tile.dataset.tableNumber);
                const active = selectedTables.includes(tableNumber);

                tile.classList.toggle('bg-[color:var(--ts-accent)]', active);
                tile.classList.toggle('text-white', active);
                tile.classList.toggle('border-[color:var(--ts-accent)]', active);
                tile.classList.toggle('bg-white', !active);
                tile.classList.toggle('text-stone-700', !active);
                tile.classList.toggle('border-[#eadfce]', !active);
            });

            if (selectedTablesCountEl) {
                selectedTablesCountEl.textContent = String(selectedTables.length);
            }

            const required = requiredTablesByPeople();
            if (tablesSuggestion) {
                if (selectedTables.length < required) {
                    const needMore = required - selectedTables.length;
                    tablesSuggestion.textContent = `Для ${peopleCountInput.value || 1} человек нужно минимум ${required} стол(ов). Выберите еще ${needMore}.`;
                } else {
                    tablesSuggestion.textContent = `Отлично: столов достаточно (минимум ${required}).`;
                }
            }
        }

        function getServicesTotal() {
            let total = 0;
            document.querySelectorAll('input[type="checkbox"][name^="menu_items"]').forEach((checkbox) => {
                if (!checkbox.checked) return;
                const price = Number(checkbox.dataset.price || 0);
                const quantityInput = checkbox.closest('label').querySelector('input[type="number"]');
                const qty = Math.max(1, Number(quantityInput?.value || 1));
                total += price * qty;
            });
            return total;
        }

        function setMenuServicesExpanded(expanded) {
            if (!menuServicesToggle || !menuServicesContent) return;

            menuServicesContent.classList.toggle('hidden', !expanded);
            menuServicesToggle.setAttribute('aria-expanded', expanded ? 'true' : 'false');
            menuServicesArrow?.classList.toggle('rotate-180', expanded);

            if (menuServicesToggleText) {
                menuServicesToggleText.textContent = expanded ? 'Свернуть' : 'Развернуть';
            }
        }

        function validateMenuStocks() {
            const checked = Array.from(document.querySelectorAll('input[type="checkbox"][name^="menu_items"]'))
                .filter((cb) => cb.checked);

            for (const checkbox of checked) {
                const quantityInput = checkbox.closest('label')?.querySelector('input[type="number"]');
                const requested = Math.max(1, Number(quantityInput?.value || 1));
                const available = Math.max(0, Number(quantityInput?.dataset?.stock || 0));

                if (requested > available) {
                    const nameLine = checkbox.closest('label')?.querySelector('.font-medium')?.textContent || '';
                    const name = (nameLine.split('—')[0] || '').trim() || 'Товар';
                    showBookingAlert(`Недостаточно товара «${name}». Доступно: ${available}.`);
                    setMenuServicesExpanded(true);
                    return false;
                }
            }

            return true;
        }

        function updateTotal() {
            const minutes = selectedTimes.length * 60;
            const peopleCount = Math.max(1, Number(peopleCountInput?.value || 1));
            const roomTotal = minutes * pricePerMinute * peopleCount;
            const servicesTotal = getServicesTotal();
            const total = roomTotal + servicesTotal;
            totalPriceEl.textContent = Math.round(total);
        }

        function restoreSelectedTimeButtons() {
            document.querySelectorAll('.time-slot').forEach(slot => {
                const time = slot.dataset.time;
                if (selectedTimes.includes(time)) {
                    slot.classList.add('bg-[color:var(--ts-accent)]', 'text-white', 'border-[color:var(--ts-accent)]');
                    slot.classList.remove('text-stone-700', 'bg-white/80', 'border-[#eadfce]');
                }
            });

            if (selectedTimes.length > 0) {
                timeSelector.classList.remove('hidden');
            }
        }

        dateInput.addEventListener('change', () => {
            timeSelector.classList.remove('hidden');
        });

        peopleCountInput.addEventListener('input', () => {
            syncTablesUI();
            updateTotal();
        });

        tableTiles.forEach((tile) => {
            tile.addEventListener('click', () => {
                const tableNumber = Number(tile.dataset.tableNumber);
                if (selectedTables.includes(tableNumber)) {
                    selectedTables = selectedTables.filter((n) => n !== tableNumber);
                } else {
                    selectedTables.push(tableNumber);
                }

                syncTablesUI();
            });
        });

        if (menuServicesToggle) {
            const hasSelectedServices = Array.from(
                document.querySelectorAll('input[type="checkbox"][name^="menu_items"]')
            ).some((checkbox) => checkbox.checked);

            setMenuServicesExpanded(hasSelectedServices);

            menuServicesToggle.addEventListener('click', () => {
                const expanded = menuServicesToggle.getAttribute('aria-expanded') === 'true';
                setMenuServicesExpanded(!expanded);
            });
        }

        document.querySelectorAll('input[type="checkbox"][name^="menu_items"], input[type="number"][name^="menu_items"]').forEach(el => {
            el.addEventListener('input', updateTotal);
            el.addEventListener('change', updateTotal);
        });

        document.querySelectorAll('.time-slot').forEach(slot => {
            slot.addEventListener('click', () => {
                const time = slot.dataset.time;

                if (selectedTimes.includes(time)) {
                    if (selectedTimes.length > 1) {
                        const indices = selectedTimes.map(t => timeIndex[t]).sort((a, b) => a - b);
                        const min = indices[0];
                        const max = indices[indices.length - 1];
                        const idx = timeIndex[time];

                        if (idx !== min && idx !== max) {
                            showBookingAlert('Можно убирать только крайние интервалы. Время должно быть подряд.');
                            return;
                        }
                    }

                    selectedTimes = selectedTimes.filter(t => t !== time);
                    slot.classList.remove('bg-[color:var(--ts-accent)]', 'text-white', 'border-[color:var(--ts-accent)]');
                    slot.classList.add('text-stone-700', 'bg-white/80', 'border-[#eadfce]');
                } else {
                    if (selectedTimes.length > 0) {
                        const indices = selectedTimes.map(t => timeIndex[t]).sort((a, b) => a - b);
                        const min = indices[0];
                        const max = indices[indices.length - 1];
                        const idx = timeIndex[time];
                        const isAdjacent = idx === min - 1 || idx === max + 1;

                        if (!isAdjacent) {
                            showBookingAlert('Выберите подряд идущие часы без пропусков.');
                            return;
                        }
                    }

                    selectedTimes.push(time);
                    slot.classList.add('bg-[color:var(--ts-accent)]', 'text-white', 'border-[color:var(--ts-accent)]');
                    slot.classList.remove('text-stone-700', 'bg-white/80', 'border-[#eadfce]');
                }

                selectedTimesInput.value = JSON.stringify(selectedTimes);
                updateTotal();
            });
        });

        bookingForm.addEventListener('submit', (e) => {
            if (!validateMenuStocks()) {
                e.preventDefault();
                return;
            }

            if (!tableNumbersInput) return;

            const required = requiredTablesByPeople();
            if (selectedTables.length < required) {
                e.preventDefault();
                showBookingAlert(`Для ${peopleCountInput.value || 1} человек нужно минимум ${required} стол(ов).`);
            }
        });

        restoreSelectedTimeButtons();
        syncTablesUI();
        updateTotal();
    </script>
</x-app-layout>

