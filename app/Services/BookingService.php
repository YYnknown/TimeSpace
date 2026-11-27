<?php

namespace App\Services;

use App\Models\MenuItem;
use App\Models\Order;
use App\Models\OrderMenuItem;
use App\Models\PromoCode;
use App\Models\Room;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class BookingService
{
    public const TIME_SLOTS = [
        '10:00','11:00','12:00','13:00','14:00','15:00',
        '16:00','17:00','18:00','19:00','20:00','21:00',
    ];

    /**
     * @param array<int, string> $times list of hour slots, e.g. ["12:00","13:00"]
     * @param array<int, int> $tableNumbers selected tables for table-booking rooms
     * @param array<int, array{id:int,quantity:int}> $menuItems
     */
    public function createBooking(
        int $userId,
        int $roomId,
        string $date,
        array $times,
        int $peopleCount = 1,
        array $tableNumbers = [],
        array $menuItems = [],
        ?string $promoCode = null,
    ): Order {
        $this->validateBookingInput($roomId, $date, $times, $peopleCount, $tableNumbers, $menuItems, $promoCode);

        return $this->createBookingInternal($userId, $roomId, $date, $times, $peopleCount, $tableNumbers, $menuItems, $promoCode);
    }

    /**
     * Проверяет корректность и занятость, но ничего не создаёт.
     *
     * @param array<int, string> $times
     * @param array<int, int> $tableNumbers
     * @param array<int, array{id:int,quantity:int}> $menuItems
     */
    public function validateBookingInput(
        int $roomId,
        string $date,
        array $times,
        int $peopleCount = 1,
        array $tableNumbers = [],
        array $menuItems = [],
        ?string $promoCode = null,
    ): void {
        $room = Room::query()->findOrFail($roomId);

        if (! $room->is_active) {
            throw ValidationException::withMessages([
                'room' => 'Эта комната недоступна для бронирования.',
            ]);
        }

        $date = trim($date);
        if (! preg_match('/^\\d{4}-\\d{2}-\\d{2}$/', $date)) {
            throw ValidationException::withMessages(['date' => 'Некорректная дата.']);
        }

        $today = now()->toDateString();
        if ($date < $today) {
            throw ValidationException::withMessages(['date' => 'Нельзя бронировать прошедшую дату.']);
        }

        $times = array_values(array_filter(array_map('trim', $times), fn ($t) => $t !== ''));
        if (count($times) < 1) {
            throw ValidationException::withMessages(['times' => 'Выберите хотя бы один временной слот.']);
        }

        $this->assertTimesAreValidAndContiguous($times);
        $this->assertTimesNotInPast($date, $times);

        $startTime = $date . ' ' . $times[0];
        $endTime = $date . ' ' . end($times);
        $endTime = date('Y-m-d H:i', strtotime($endTime . ' +1 hour'));

        $tableNumbers = array_values(array_unique(array_map('intval', $tableNumbers)));
        sort($tableNumbers);

        if (($room->booking_mode ?? 'room') === 'table') {
            if ((int) ($room->tables_count ?? 0) < 1) {
                throw ValidationException::withMessages(['tables' => 'Для этой комнаты не настроены столы.']);
            }

            if (count($tableNumbers) < 1) {
                throw ValidationException::withMessages(['tables' => 'Выберите хотя бы один столик.']);
            }

            foreach ($tableNumbers as $n) {
                if ($n < 1 || $n > (int) $room->tables_count) {
                    throw ValidationException::withMessages(['tables' => 'Некорректный номер столика.']);
                }
            }
        } else {
            $tableNumbers = [];
        }

        $peopleCount = max(1, (int) $peopleCount);
        $maxPeople = max(1, (int) ($room->max_people ?? 1));
        if (($room->booking_mode ?? 'room') === 'table') {
            $selectedTables = max(1, count($tableNumbers));
            $maxByTables = 6 * $selectedTables;
            $effectiveMax = min($maxPeople, $maxByTables);
            if ($peopleCount > $effectiveMax) {
                throw ValidationException::withMessages([
                    'people_count' => "Максимум для выбранных столиков: {$effectiveMax} (по 6 на столик).",
                ]);
            }
        } else {
            if ($peopleCount > $maxPeople) {
                throw ValidationException::withMessages([
                    'people_count' => "Максимум для этой комнаты: {$maxPeople}.",
                ]);
            }
        }

        $this->assertNotBusy($room, $date, $times, $tableNumbers);

        $hoursCount = count($times);
        // Room cost is calculated as "per-minute per-person" (matches frontend calculation).
        $roomCost = $hoursCount * 60 * (int) $room->price_per_minute * max(1, (int) $peopleCount);

        $servicesTotal = 0.0;
        $orderMenuItems = [];
        foreach ($menuItems as $itemData) {
            $itemId = (int) ($itemData['id'] ?? 0);
            if ($itemId < 1) {
                continue;
            }

            $qty = max(1, (int) ($itemData['quantity'] ?? 1));
            $menuItem = MenuItem::query()
                ->whereKey($itemId)
                ->first();

            if (! $menuItem || (int) ($menuItem->stock ?? 0) < 1) {
                throw ValidationException::withMessages([
                    'menu' => 'Одна из выбранных позиций меню недоступна.',
                ]);
            }

            $available = (int) ($menuItem->stock ?? 0);
            if ($qty > $available) {
                $name = (string) ($menuItem->name ?? 'Товар');
                throw ValidationException::withMessages([
                    'menu' => "Недостаточно товара «{$name}». Доступно: {$available}.",
                ]);
            }

            $available = (int) ($menuItem->stock ?? 0);
            if ($qty > $available) {
                $name = (string) ($menuItem->name ?? 'Товар');
                throw ValidationException::withMessages([
                    'menu' => "Недостаточно товара «{$name}». Доступно: {$available}.",
                ]);
            }

            $servicesTotal += (float) $menuItem->price * $qty;
            $orderMenuItems[] = [
                'menu_item_id' => $menuItem->item_id,
                'quantity' => $qty,
                'price' => $menuItem->price,
            ];
        }

        $total = (float) $roomCost + (float) $servicesTotal;

        $normalizedPromoCode = null;
        if (is_string($promoCode) && trim($promoCode) !== '') {
            $normalizedPromoCode = mb_strtoupper(trim($promoCode), 'UTF-8');
        }

    }

    /**
     * @param array<int, string> $times
     * @param array<int, int> $tableNumbers
     * @param array<int, array{id:int,quantity:int}> $menuItems
     */
    private function createBookingInternal(
        int $userId,
        int $roomId,
        string $date,
        array $times,
        int $peopleCount,
        array $tableNumbers,
        array $menuItems,
        ?string $promoCode,
    ): Order {
        $room = Room::query()->findOrFail($roomId);

        // повторно нормализуем промокод (validateBookingInput не приводит к норме)
        $normalizedPromoCode = null;
        if (is_string($promoCode) && trim($promoCode) !== '') {
            $normalizedPromoCode = mb_strtoupper(trim($promoCode), 'UTF-8');
        }

        $hoursCount = count($times);
        // Room cost is calculated as "per-minute per-person" (matches frontend calculation).
        $roomCost = $hoursCount * 60 * (int) $room->price_per_minute * max(1, (int) $peopleCount);

        $servicesTotal = 0.0;
        $orderMenuItems = [];
        foreach ($menuItems as $itemData) {
            $itemId = (int) ($itemData['id'] ?? 0);
            if ($itemId < 1) {
                continue;
            }

            $qty = max(1, (int) ($itemData['quantity'] ?? 1));
            $menuItem = MenuItem::query()
                ->whereKey($itemId)
                ->first();

            if (! $menuItem || (int) ($menuItem->stock ?? 0) < 1) {
                throw ValidationException::withMessages([
                    'menu' => 'Одна из выбранных позиций меню недоступна.',
                ]);
            }

            $servicesTotal += (float) $menuItem->price * $qty;
            $orderMenuItems[] = [
                'menu_item_id' => $menuItem->item_id,
                'quantity' => $qty,
                'price' => $menuItem->price,
            ];
        }

        $total = (float) $roomCost + (float) $servicesTotal;

        $startTime = $date . ' ' . $times[0];
        $endTime = $date . ' ' . end($times);
        $endTime = date('Y-m-d H:i', strtotime($endTime . ' +1 hour'));

        return DB::transaction(function () use (
            $normalizedPromoCode,
            $total,
            $room,
            $startTime,
            $endTime,
            $orderMenuItems,
            $userId,
            $peopleCount,
            $tableNumbers,
        ): Order {
            $promo = null;
            $discountPercent = 0;
            $discountAmount = 0.0;
            $totalAfterDiscount = $total;

            if ($normalizedPromoCode) {
                $promo = PromoCode::query()
                    ->where('code', $normalizedPromoCode)
                    ->lockForUpdate()
                    ->first();

                if (! $promo) {
                    throw ValidationException::withMessages([
                        'promo_code' => 'Промокод не найден.',
                    ]);
                }

                if (($promo->usage_limit - $promo->times_used) < 1) {
                    throw ValidationException::withMessages([
                        'promo_code' => 'Лимит использования промокода исчерпан.',
                    ]);
                }

                $discountPercent = max(0, (int) $promo->discount_percent);
                if ($discountPercent < 1) {
                    throw ValidationException::withMessages([
                        'promo_code' => 'Промокод недействителен.',
                    ]);
                }

                $discountAmount = round(($total * $discountPercent) / 100, 2);
                $discountAmount = max(0, min($discountAmount, $total));
                $totalAfterDiscount = max(0, $total - $discountAmount);
            }

            if (count($orderMenuItems) > 0) {
                $ids = array_values(array_unique(array_map(
                    fn (array $row): int => (int) ($row['menu_item_id'] ?? 0),
                    $orderMenuItems,
                )));
                $ids = array_values(array_filter($ids, fn (int $id): bool => $id > 0));

                $locked = MenuItem::query()
                    ->whereIn('item_id', $ids)
                    ->lockForUpdate()
                    ->get()
                    ->keyBy('item_id');

                $remainingById = [];
                foreach ($orderMenuItems as $row) {
                    $id = (int) ($row['menu_item_id'] ?? 0);
                    $qty = max(1, (int) ($row['quantity'] ?? 1));

                    /** @var ?MenuItem $menuItem */
                    $menuItem = $locked->get($id);
                    if (! $menuItem) {
                        throw ValidationException::withMessages([
                            'menu' => 'Одна из выбранных позиций меню недоступна (закончилась).',
                        ]);
                    }

                    if (! array_key_exists($id, $remainingById)) {
                        $remainingById[$id] = (int) ($menuItem->stock ?? 0);
                    }

                    if ($qty > $remainingById[$id]) {
                        $name = (string) ($menuItem->name ?? 'Товар');
                        throw ValidationException::withMessages([
                            'menu' => "Недостаточно товара «{$name}». Доступно: {$remainingById[$id]}.",
                        ]);
                    }

                    $remainingById[$id] -= $qty;
                }

                foreach ($remainingById as $id => $remaining) {
                    MenuItem::query()->whereKey($id)->update(['stock' => $remaining]);
                }
            }

            $bookingMode = ($room->booking_mode ?? 'room') === 'table' ? 'table' : 'room';
            $tablesCount = $bookingMode === 'table' ? count($tableNumbers) : null;

            $order = Order::query()->create([
                'user_id' => $userId,
                'room_id' => $room->room_id,
                'start_time' => $startTime,
                'end_time' => $endTime,
                'people_count' => $peopleCount,
                'booking_mode' => $bookingMode,
                'tables_count' => $tablesCount,
                'table_numbers' => $bookingMode === 'table' ? $tableNumbers : null,
                'promo_code_id' => $promo?->id,
                'promo_code' => $promo?->code,
                'discount_percent' => $discountPercent,
                'discount_amount' => $discountAmount,
                'total_price' => $totalAfterDiscount,
                'status' => 'paid',
            ]);

            foreach ($orderMenuItems as $item) {
                OrderMenuItem::query()->create([
                    'order_id' => $order->id,
                    'menu_item_id' => $item['menu_item_id'],
                    'quantity' => $item['quantity'],
                    'price' => $item['price'],
                ]);
            }

            if ($promo) {
                $promo->increment('times_used');
            }

            return $order;
        });
    }

    /**
     * @param array<int, string> $times
     */
    private function assertTimesAreValidAndContiguous(array $times): void
    {
        $timeIndex = array_flip(self::TIME_SLOTS);

        $indexes = [];
        foreach ($times as $t) {
            if (! isset($timeIndex[$t])) {
                throw ValidationException::withMessages(['times' => 'Некорректный временной слот.']);
            }
            $indexes[] = $timeIndex[$t];
        }

        $indexes = array_values(array_unique($indexes));
        sort($indexes);

        for ($i = 1; $i < count($indexes); $i++) {
            if ($indexes[$i] !== ($indexes[$i - 1] + 1)) {
                throw ValidationException::withMessages(['times' => 'Слоты должны идти подряд.']);
            }
        }
    }

    /**
     * @param array<int, string> $times
     */
    private function assertTimesNotInPast(string $date, array $times): void
    {
        if ($date !== now()->toDateString()) {
            return;
        }

        $currentTime = now()->format('H:i');
        foreach ($times as $t) {
            if ($t <= $currentTime) {
                throw ValidationException::withMessages(['times' => 'Нельзя бронировать прошедшее время.']);
            }
        }
    }

    /**
     * @param array<int, string> $times
     * @param array<int, int> $tableNumbers
     */
    private function assertNotBusy(Room $room, string $date, array $times, array $tableNumbers): void
    {
        $orders = Order::query()
            ->where('room_id', $room->room_id)
            ->whereDate('start_time', $date)
            ->where('status', '!=', 'cancelled')
            ->get();

        $requested = $times;

        foreach ($orders as $booking) {
            $busySlots = [];
            $start = strtotime((string) $booking->start_time);
            $end = strtotime((string) $booking->end_time);

            while ($start < $end) {
                $busySlots[] = date('H:i', $start);
                $start = strtotime('+1 hour', $start);
            }

            $overlaps = count(array_intersect($requested, $busySlots)) > 0;
            if (! $overlaps) {
                continue;
            }

            if (($room->booking_mode ?? 'room') !== 'table') {
                throw ValidationException::withMessages(['times' => 'Выбранное время уже занято.']);
            }

            $bookingMode = $booking->booking_mode ?? 'room';
            if ($bookingMode === 'room') {
                throw ValidationException::withMessages(['times' => 'Выбранное время уже занято.']);
            }

            $busyTables = is_array($booking->table_numbers ?? null) ? $booking->table_numbers : [];
            if (count(array_intersect($tableNumbers, $busyTables)) > 0) {
                throw ValidationException::withMessages(['tables' => 'Выбранные столики уже заняты в это время.']);
            }
        }
    }

    public function formatOrderForBot(Order $order): string
    {
        $roomName = $order->room?->name ?? ('Комната #' . $order->room_id);
        $start = Carbon::parse($order->start_time);
        $end = Carbon::parse($order->end_time);

        $order->loadMissing('items.menuItem');

        $lines = [];
        $lines[] = "Бронь #{$order->id}";
        $lines[] = "Комната: {$roomName}";
        $lines[] = 'Дата: ' . $start->toDateString();
        $lines[] = 'Время: ' . $start->format('H:i') . '–' . $end->format('H:i');
        $lines[] = 'Гостей: ' . (int) ($order->people_count ?? 1);

        if (($order->booking_mode ?? 'room') === 'table') {
            $tables = is_array($order->table_numbers ?? null) ? $order->table_numbers : [];
            if (count($tables) > 0) {
                $lines[] = 'Столы: ' . implode(', ', $tables);
            }
        }

        $items = $order->items ?? collect();
        if ($items->count() > 0) {
            $lines[] = 'Меню:';
            foreach ($items as $row) {
                $name = $row->menuItem?->name ?? ('Позиция #' . (int) $row->menu_item_id);
                $qty = (int) ($row->quantity ?? 0);
                if ($qty < 1) {
                    continue;
                }
                $unit = (int) ($row->price ?? 0);
                $lines[] = "- {$name} ×{$qty} — {$unit} ₽/шт";
            }
        }

        $lines[] = 'Статус: ' . $order->uiStatusLabel();
        $lines[] = 'Итого: ' . (string) $order->total_price . ' ₽';

        return implode("\n", $lines);
    }
}
