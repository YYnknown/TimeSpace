<?php

namespace App\Services\Vk;

use App\Models\Category;
use App\Models\MenuItem;
use App\Models\Order;
use App\Models\PromoCode;
use App\Models\Room;
use App\Models\User;
use App\Models\VkBotSession;
use App\Models\VkUserLink;
use App\Services\AuthCodeService;
use App\Services\BookingService;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Validation\ValidationException;

class VkBookingBotService
{
    private const CLOSE_TIME = '22:00';

    public function __construct(
        private readonly VkMessageService $vk,
        private readonly BookingService $bookingService,
    ) {
    }

    /**
     * @param array<string, mixed> $message
     * @param array<string, mixed>|null $payload
     */
    public function onMessage(array $message, ?array $payload): void
    {
        $peerId = (int) ($message['peer_id'] ?? 0);
        if ($peerId < 1) {
            return;
        }

        $vkUserId = isset($message['from_id']) ? (int) $message['from_id'] : null;
        $text = trim((string) ($message['text'] ?? ''));

        $command = is_array($payload) ? (string) ($payload['command'] ?? '') : '';
        if ($command === '' && $text !== '') {
            $command = $this->guessCommandFromText($text);
        }

        if ($command === 'help') {
            $this->sendHelp($peerId);
            return;
        }

        $link = VkUserLink::query()->firstOrCreate(
            ['peer_id' => $peerId],
            ['vk_user_id' => $vkUserId],
        );

        if ($vkUserId && ! $link->vk_user_id) {
            $link->vk_user_id = $vkUserId;
            $link->save();
        }

        $session = VkBotSession::query()->firstOrCreate(
            ['peer_id' => $peerId],
            ['step' => 'start', 'payload' => []],
        );

        if ($command === 'flow_cancel') {
            $this->handleFlowCancel($peerId, $link, $session);
            return;
        }

        // Если пользователь прислал email в любом состоянии до подтверждения — воспринимаем как попытку привязки.
        if ((! $link->verified_at || ! $link->user_id) && $this->looksLikeEmail($text)) {
            if ((string) $session->step !== 'await_email') {
                $session->update(['step' => 'await_email']);
            }
        }

        if (! $link->verified_at || ! $link->user_id) {
            $this->handleAuthFlow($peerId, $link, $session, $text);
            return;
        }

        if ($command === 'unlink_email') {
            $this->startUnlinkEmail($peerId, $link, $session);
            return;
        }

        if ($this->shouldSendWelcomeBackMessage($session, $command)) {
            $this->markWelcomeBackAsSent($session);
            $session->update(['step' => 'menu']);
            $this->vk->send(
                $peerId,
                "Привет! Я бот TimeSpace. Через меня можно забронировать комнату или столик в антикафе.\nНапишите «Бронь», чтобы начать оформление.",
            );
            return;
        }

        $this->handleMainFlow($peerId, $link, $session, $text, $command);
    }

    private function guessCommandFromText(string $text): string
    {
        $t = mb_strtolower(trim($text));
        $t = preg_replace('/\s+/u', ' ', $t);

        return match (true) {
            $t === 'help', $t === '/help', $t === 'помощь', $t === 'команды' => 'help',
            $t === 'отмена', $t === '/cancel', $t === 'cancel', $t === 'назад' => 'flow_cancel',
            $t === 'бронь', $t === 'бронирование' => 'book',
            $t === 'забронировать' => 'book',
            $t === 'мои бронирования' => 'my',
            $t === 'отменить бронь' => 'cancel_booking',
            $t === 'отвязать email' => 'unlink_email',
            $t === 'меню' => 'food_menu',
            default => '',
        };
    }

    private function looksLikeEmail(string $text): bool
    {
        $email = mb_strtolower(trim($text));
        return (bool) filter_var($email, FILTER_VALIDATE_EMAIL);
    }

    private function sendHelp(int $peerId): void
    {
        $this->vk->send($peerId, $this->mainMenuText());
    }

    private function mainMenuText(): string
    {
        return implode("\n", [
            'Доступные команды:',
            '- меню — показать меню антикафе',
            '- забронировать (или "бронь") — начать бронирование',
            '- мои бронирования — показать ваши брони',
            '- отменить бронь — отменить будущую бронь по ID',
            '- отвязать email — отвязать аккаунт',
            '- помощь (или help) — подсказка',
        ]);
    }

    private function resetLink(VkUserLink $link): void
    {
        $link->update([
            'user_id' => null,
            'email' => null,
            'verified_at' => null,
        ]);
    }

    private function resetSessionToMenu(int $peerId): void
    {
        $existing = VkBotSession::query()->where('peer_id', $peerId)->first();
        $existingPayload = $existing && is_array($existing->payload) ? $existing->payload : [];
        $meta = is_array($existingPayload['meta'] ?? null) ? $existingPayload['meta'] : [];

        VkBotSession::query()->updateOrCreate(
            ['peer_id' => $peerId],
            ['step' => 'menu', 'payload' => ['meta' => $meta]],
        );
    }

    private function shouldSendWelcomeBackMessage(VkBotSession $session, string $command): bool
    {
        if ($command !== '') {
            return false;
        }

        $step = (string) ($session->step ?? 'menu');
        if (! in_array($step, ['start', 'menu'], true)) {
            return false;
        }

        $payload = is_array($session->payload) ? $session->payload : [];
        $meta = is_array($payload['meta'] ?? null) ? $payload['meta'] : [];

        return empty($meta['welcome_back_sent']);
    }

    private function markWelcomeBackAsSent(VkBotSession $session): void
    {
        $payload = is_array($session->payload) ? $session->payload : [];
        $meta = is_array($payload['meta'] ?? null) ? $payload['meta'] : [];
        $meta['welcome_back_sent'] = true;

        $session->update(['payload' => array_merge($payload, ['meta' => $meta])]);
    }

    private function handleFlowCancel(int $peerId, VkUserLink $link, VkBotSession $session): void
    {
        $this->resetSessionToMenu($peerId);
        $this->vk->send($peerId, 'Ок. Возвращаю в главное меню.');
        $this->vk->send($peerId, $this->mainMenuText());
    }

    private function startUnlinkEmail(int $peerId, VkUserLink $link, VkBotSession $session): void
    {
        $email = (string) ($link->email ?? '');
        $userId = (int) ($link->user_id ?? 0);

        if ($userId < 1 || $email === '' || ! $link->verified_at) {
            $this->vk->send($peerId, "Аккаунт не привязан.\n\n" . $this->mainMenuText());
            $this->resetSessionToMenu($peerId);
            return;
        }

        $code = AuthCodeService::storeEmailVerificationCode($userId);

        try {
            Mail::raw("Код подтверждения для отвязки VK-бота TimeSpace: {$code}\nКод действует 10 минут.", function ($m) use ($email): void {
                $m->to($email)->subject('TimeSpace: код для отвязки VK-бота');
            });
        } catch (\Throwable $e) {
            Log::error('VK bot unlink email send failed', ['email' => $email, 'error' => $e->getMessage()]);
            $this->vk->send($peerId, 'Не удалось отправить письмо с кодом. Попробуйте позже.');
            return;
        }

        $payload = is_array($session->payload) ? $session->payload : [];
        $meta = is_array($payload['meta'] ?? null) ? $payload['meta'] : [];

        $session->update([
            'step' => 'await_unlink_code',
            'payload' => ['meta' => $meta],
        ]);

        $this->vk->send($peerId, "Я отправил код на {$email}. Введите 6-значный код:\n(или напишите «отмена», чтобы выйти в меню)");
    }

    private function handleAuthFlow(int $peerId, VkUserLink $link, VkBotSession $session, string $text): void
    {
        $step = (string) ($session->step ?? 'start');

        if ($step === 'start' || $step === 'menu') {
            $session->update(['step' => 'await_email', 'payload' => []]);
            $this->vk->send(
                $peerId,
                "Чтобы начать, отправьте email, на который вы зарегистрированы на сайте:\n(или напишите «отмена», чтобы выйти в меню)",
            );
            return;
        }

        if ($step === 'await_email') {
            $email = mb_strtolower(trim($text));
            if (! filter_var($email, FILTER_VALIDATE_EMAIL)) {
                $this->vk->send($peerId, 'Похоже, это не email. Попробуйте ещё раз:');
                return;
            }

            $user = User::query()->where('email', $email)->first();
            if (! $user) {
                $this->vk->send(
                    $peerId,
                    "Пользователь с такой почтой не найден. Зарегистрируйтесь на сайте TimeSpace, затем вернитесь в бот.\n\nВведите другой email:",
                );
                return;
            }

            $code = AuthCodeService::storeEmailVerificationCode((int) $user->id);

            try {
                Mail::raw("Код подтверждения для привязки VK-бота TimeSpace: {$code}\nКод действует 10 минут.", function ($m) use ($email): void {
                    $m->to($email)->subject('TimeSpace: код подтверждения VK-бота');
                });
            } catch (\Throwable $e) {
                Log::error('VK bot email send failed', ['email' => $email, 'error' => $e->getMessage()]);
                $this->vk->send($peerId, 'Не удалось отправить письмо с кодом. Попробуйте позже.');
                return;
            }

            $link->update([
                'user_id' => (int) $user->id,
                'email' => $email,
                'verified_at' => null,
            ]);

            $session->update([
                'step' => 'await_email_code',
                'payload' => ['user_id' => (int) $user->id],
            ]);

            $this->vk->send($peerId, "Я отправил код на {$email}. Введите 6-значный код:");
            return;
        }

        if ($step === 'await_email_code') {
            $userId = (int) ($session->payload['user_id'] ?? $link->user_id ?? 0);
            $code = preg_replace('/\\s+/', '', $text);

            if (! preg_match('/^\\d{6}$/', (string) $code)) {
                $this->vk->send($peerId, 'Код должен быть из 6 цифр. Введите код ещё раз:');
                return;
            }

            if (! AuthCodeService::verifyEmailVerificationCode($userId, (string) $code)) {
                $this->vk->send($peerId, 'Неверный код (или он истёк). Попробуйте ещё раз:');
                return;
            }

            $link->update(['verified_at' => now()]);
            $payload = is_array($session->payload) ? $session->payload : [];
            $meta = is_array($payload['meta'] ?? null) ? $payload['meta'] : [];
            $session->update(['step' => 'menu', 'payload' => ['meta' => $meta]]);
            $this->vk->send($peerId, "Готово! Аккаунт привязан.\n\n" . $this->mainMenuText());
            return;
        }

        $session->update(['step' => 'await_email', 'payload' => []]);
        $this->vk->send($peerId, "Введите email для привязки аккаунта:\n(или напишите «отмена», чтобы выйти в меню)");
    }

    private function handleMainFlow(int $peerId, VkUserLink $link, VkBotSession $session, string $text, string $command): void
    {
        $step = (string) ($session->step ?? 'menu');

        if ($step === 'await_unlink_code') {
            $userId = (int) ($link->user_id ?? 0);
            $code = preg_replace('/\\s+/', '', $text);

            if ($userId < 1) {
                $this->resetSessionToMenu($peerId);
                $this->vk->send($peerId, "Аккаунт не привязан.\n\n" . $this->mainMenuText());
                return;
            }

            if (! preg_match('/^\\d{6}$/', (string) $code)) {
                $this->vk->send($peerId, 'Код должен быть из 6 цифр. Введите код ещё раз:');
                return;
            }

            if (! AuthCodeService::verifyEmailVerificationCode($userId, (string) $code)) {
                $this->vk->send($peerId, 'Неверный код (или он истёк). Попробуйте ещё раз:');
                return;
            }

            $this->resetLink($link);
            $this->resetSessionToMenu($peerId);
            $this->vk->send($peerId, "Готово! Email отвязан.\n\n" . $this->mainMenuText());
            return;
        }

        if ($command === 'help') {
            $this->sendHelp($peerId);
            $this->resetSessionToMenu($peerId);
            return;
        }

        if ($command === 'food_menu') {
            $this->showFoodMenu($peerId);
            $this->resetSessionToMenu($peerId);
            return;
        }

        if ($command === 'book') {
            $this->startBooking($peerId, $session);
            return;
        }

        if ($command === 'my') {
            $this->showMyBookings($peerId, (int) $link->user_id);
            $this->resetSessionToMenu($peerId);
            return;
        }

        if ($command === 'cancel_booking') {
            $session->update(['step' => 'cancel_pick', 'payload' => []]);
            $this->vk->send($peerId, 'Введите ID брони, которую хотите отменить (только будущую):');
            return;
        }

        if ($step === 'booking_room') {
            $this->handleChooseRoom($peerId, $session, $text);
            return;
        }
        if ($step === 'booking_date') {
            $this->handleChooseDate($peerId, $session, $text);
            return;
        }
        if ($step === 'booking_time') {
            $this->handleChooseTime($peerId, $session, $text);
            return;
        }
        if ($step === 'booking_duration') {
            $this->handleChooseDuration($peerId, $session, $text);
            return;
        }
        if ($step === 'booking_tables') {
            $this->handleChooseTables($peerId, $session, $text);
            return;
        }
        if ($step === 'booking_people') {
            $this->handleChoosePeople($peerId, $session, $text);
            return;
        }
        if ($step === 'menu_prompt') {
            $this->handleMenuPrompt($peerId, $session, $text, $command);
            return;
        }
        if ($step === 'menu_category_pick') {
            $this->handleMenuCategoryPick($peerId, $session, $text);
            return;
        }
        if ($step === 'menu_item_pick') {
            $this->handleMenuItemPick($peerId, $session, $text);
            return;
        }
        if ($step === 'menu_qty') {
            $this->handleMenuQty($peerId, $session, $text);
            return;
        }
        if ($step === 'promo') {
            $this->handlePromo($peerId, $session, $text);
            return;
        }
        if ($step === 'confirm') {
            $this->handleConfirm($peerId, $link, $session, $command, $text);
            return;
        }
        if ($step === 'cancel_pick') {
            $this->handleCancelPick($peerId, $link, $session, $text);
            return;
        }

        $this->vk->send($peerId, $this->mainMenuText());
        $this->resetSessionToMenu($peerId);
    }

    private function showFoodMenu(int $peerId): void
    {
        $categories = Category::query()
            ->with(['items' => function ($q) {
                $q->where('stock', '>', 0)->orderBy('name');
            }])
            ->orderBy('name')
            ->get();

        $uncategorized = MenuItem::query()
            ->whereNull('category_id')
            ->where('stock', '>', 0)
            ->orderBy('name')
            ->get();

        $lines = [];
        $lines[] = 'Меню TimeSpace:';

        $hasAnything = false;
        foreach ($categories as $cat) {
            if ($cat->items->count() < 1) {
                continue;
            }
            $hasAnything = true;
            $lines[] = '';
            $lines[] = strtoupper((string) $cat->name);
            foreach ($cat->items as $item) {
                $price = number_format((float) $item->price, 0, '.', ' ');
                $stock = (int) ($item->stock ?? 0);
                $lines[] = "- {$item->name} ({$stock}) — {$price} ₽";
            }
        }

        if ($uncategorized->count() > 0) {
            $hasAnything = true;
            $lines[] = '';
            $lines[] = 'БЕЗ КАТЕГОРИИ';
            foreach ($uncategorized as $item) {
                $price = number_format((float) $item->price, 0, '.', ' ');
                $stock = (int) ($item->stock ?? 0);
                $lines[] = "- {$item->name} ({$stock}) — {$price} ₽";
            }
        }

        if (! $hasAnything) {
            $this->vk->send($peerId, 'Сейчас нет доступных позиций меню.');
            return;
        }

        // Чтобы не упереться в лимиты сообщений VK
        $maxLines = 120;
        if (count($lines) > $maxLines) {
            $lines = array_slice($lines, 0, $maxLines);
            $lines[] = '';
            $lines[] = '…и другие позиции (список слишком большой).';
        }

        $this->vk->send($peerId, implode("\n", $lines));
    }

    private function startBooking(int $peerId, VkBotSession $session): void
    {
        $rooms = Room::query()->where('is_active', true)->orderBy('room_id')->get();

        if ($rooms->count() < 1) {
            $this->vk->send($peerId, 'Сейчас нет доступных комнат для бронирования.');
            return;
        }

        $lines = ["Выберите комнату (ответьте номером):"];
        foreach ($rooms as $i => $room) {
            $mode = ($room->booking_mode ?? 'room') === 'table' ? "столы: {$room->tables_count}" : 'вся комната';
            $lines[] = ($i + 1) . ") {$room->name} ({$mode})";
        }

        $session->update([
            'step' => 'booking_room',
            'payload' => [
                'rooms' => $rooms->pluck('room_id')->all(),
                'booking' => [
                    'menu_items' => [],
                    'table_numbers' => [],
                ],
            ],
        ]);

        $this->vk->send($peerId, implode("\n", $lines));
    }

    private function handleChooseRoom(int $peerId, VkBotSession $session, string $text): void
    {
        $rooms = $session->payload['rooms'] ?? [];
        $idx = (int) trim($text);

        if ($idx < 1 || $idx > count($rooms)) {
            $this->vk->send($peerId, 'Введите номер комнаты из списка.');
            return;
        }

        $roomId = (int) $rooms[$idx - 1];
        $room = Room::query()->find($roomId);
        if (! $room || ! $room->is_active) {
            $this->vk->send($peerId, 'Комната недоступна. Выберите другую.');
            $this->startBooking($peerId, $session);
            return;
        }

        $payload = $session->payload;
        $payload['booking']['room_id'] = $roomId;
        $payload['booking']['booking_mode'] = ($room->booking_mode ?? 'room') === 'table' ? 'table' : 'room';
        $payload['booking']['tables_count_total'] = (int) ($room->tables_count ?? 0);
        $payload['booking']['room_name'] = (string) $room->name;

        $session->update(['step' => 'booking_date', 'payload' => $payload]);
        $this->vk->send($peerId, 'Введите дату бронирования в формате YYYY-MM-DD:');
    }

    private function handleChooseDate(int $peerId, VkBotSession $session, string $text): void
    {
        $date = trim($text);
        if (! preg_match('/^\\d{4}-\\d{2}-\\d{2}$/', $date)) {
            $this->vk->send($peerId, 'Некорректная дата. Формат: YYYY-MM-DD.');
            return;
        }

        if ($date < now()->toDateString()) {
            $this->vk->send($peerId, 'Нельзя выбрать прошедшую дату. Введите дату ещё раз.');
            return;
        }

        $payload = $session->payload;
        $payload['booking']['date'] = $date;
        $session->update(['step' => 'booking_time', 'payload' => $payload]);
        $this->vk->send(
            $peerId,
            'Введите время начала (например, 12:00). Доступные слоты: ' . implode(', ', $this->availableStartSlots()),
        );
    }

    private function handleChooseTime(int $peerId, VkBotSession $session, string $text): void
    {
        $time = trim($text);
        if (! in_array($time, $this->availableStartSlots(), true)) {
            $this->vk->send($peerId, 'Некорректное время. Пример: 12:00. Введите снова.');
            return;
        }

        $payload = $session->payload;
        $payload['booking']['start_time'] = $time;
        $session->update(['step' => 'booking_duration', 'payload' => $payload]);
        $date = (string) ($payload['booking']['date'] ?? '');
        $maxHours = $this->maxDurationHours($date, $time);
        if ($maxHours < 1) {
            $this->vk->send($peerId, 'Это время слишком позднее. Выберите другое время начала.');
            $session->update(['step' => 'booking_time', 'payload' => $payload]);
            return;
        }
        $this->vk->send($peerId, "Введите длительность в часах (1-{$maxHours}):");
    }

    private function handleChooseDuration(int $peerId, VkBotSession $session, string $text): void
    {
        $hours = (int) trim($text);
        $payload = $session->payload;
        $date = (string) ($payload['booking']['date'] ?? '');
        $start = (string) ($payload['booking']['start_time'] ?? '');
        $maxHours = $this->maxDurationHours($date, $start);
        if ($hours < 1 || $hours > $maxHours) {
            $this->vk->send($peerId, "Длительность должна быть от 1 до {$maxHours} часов.");
            return;
        }

        $startIdx = array_search($start, BookingService::TIME_SLOTS, true);
        if ($startIdx === false) {
            $this->vk->send($peerId, 'Не удалось определить время. Начните заново: "меню".');
            $this->resetSessionToMenu($peerId);
            return;
        }

        $slice = array_slice(BookingService::TIME_SLOTS, $startIdx, $hours);
        if (count($slice) !== $hours) {
            $this->vk->send($peerId, 'Это время слишком позднее для такой длительности. Выберите другое время начала.');
            $session->update(['step' => 'booking_time', 'payload' => $payload]);
            return;
        }

        $payload['booking']['times'] = $slice;

        if (($payload['booking']['booking_mode'] ?? 'room') === 'table') {
            $session->update(['step' => 'booking_tables', 'payload' => $payload]);
            $max = (int) ($payload['booking']['tables_count_total'] ?? 0);
            $this->vk->send($peerId, "Выберите столики: введите номера через запятую (например, 1,2). Доступно 1..{$max}.");
            return;
        }

        try {
            $this->bookingService->validateBookingInput(
                (int) ($payload['booking']['room_id'] ?? 0),
                (string) ($payload['booking']['date'] ?? ''),
                $slice,
                1,
                [],
                [],
                null,
            );
        } catch (ValidationException $e) {
            $this->vk->send($peerId, $this->firstErrorMessage($e) ?? 'Выбранное время недоступно. Выберите другое.');
            $session->update(['step' => 'booking_time', 'payload' => $payload]);
            return;
        }

        $session->update(['step' => 'booking_people', 'payload' => $payload]);
        $this->vk->send($peerId, 'Введите количество гостей:');
    }

    private function handleChooseTables(int $peerId, VkBotSession $session, string $text): void
    {
        $payload = $session->payload;
        $max = (int) ($payload['booking']['tables_count_total'] ?? 0);

        $parts = preg_split('/[\\s,;]+/', trim($text));
        $tables = [];
        foreach ($parts as $p) {
            if ($p === '') continue;
            $n = (int) $p;
            if ($n < 1 || $n > $max) {
                $this->vk->send($peerId, "Некорректный номер столика. Допустимо 1..{$max}.");
                return;
            }
            $tables[] = $n;
        }

        $tables = array_values(array_unique($tables));
        sort($tables);
        if (count($tables) < 1) {
            $this->vk->send($peerId, 'Нужно выбрать хотя бы один столик.');
            return;
        }

        $payload['booking']['table_numbers'] = $tables;

        try {
            $this->bookingService->validateBookingInput(
                (int) ($payload['booking']['room_id'] ?? 0),
                (string) ($payload['booking']['date'] ?? ''),
                is_array($payload['booking']['times'] ?? null) ? $payload['booking']['times'] : [],
                1,
                $tables,
                [],
                null,
            );
        } catch (ValidationException $e) {
            $this->vk->send($peerId, $this->firstErrorMessage($e) ?? 'Выбранные столики/время недоступны. Выберите заново.');
            $session->update(['step' => 'booking_tables', 'payload' => $payload]);
            return;
        }

        $session->update(['step' => 'booking_people', 'payload' => $payload]);
        $this->vk->send($peerId, 'Введите количество гостей:');
    }

    private function handleChoosePeople(int $peerId, VkBotSession $session, string $text): void
    {
        $people = (int) trim($text);
        if ($people < 1) {
            $this->vk->send($peerId, 'Количество гостей должно быть >= 1.');
            return;
        }

        $payload = $session->payload;
        try {
            $this->bookingService->validateBookingInput(
                (int) ($payload['booking']['room_id'] ?? 0),
                (string) ($payload['booking']['date'] ?? ''),
                is_array($payload['booking']['times'] ?? null) ? $payload['booking']['times'] : [],
                $people,
                is_array($payload['booking']['table_numbers'] ?? null) ? $payload['booking']['table_numbers'] : [],
                [],
                null,
            );
        } catch (ValidationException $e) {
            $this->vk->send($peerId, $this->firstErrorMessage($e) ?? 'Некорректное количество гостей. Введите снова.');
            return;
        }

        $payload['booking']['people_count'] = $people;
        $session->update(['step' => 'menu_prompt', 'payload' => $payload]);
        $this->vk->send($peerId, "Меню: хотите добавить позиции?\nОтветьте \"Да\" или \"Нет\".");
    }

    private function handleMenuPrompt(int $peerId, VkBotSession $session, string $text, string $command): void
    {
        $local = $command;
        if ($local === '' && $text !== '') {
            $t = mb_strtolower(trim($text));
            if ($t === 'да') $local = 'menu_start';
            if ($t === 'нет' || $t === '-') $local = 'menu_skip';
        }

        if ($local === 'menu_skip') {
            $payload = $session->payload;
            $session->update(['step' => 'promo', 'payload' => $payload]);
            $this->vk->send($peerId, "Введите промокод или напишите '-' чтобы пропустить:");
            return;
        }

        if ($local === 'menu_start') {
            $categories = Category::query()->orderBy('name')->get();
            if ($categories->count() < 1) {
                $payload = $session->payload;
                $session->update(['step' => 'promo', 'payload' => $payload]);
                $this->vk->send($peerId, "Категории меню не найдены. Введите промокод или '-' чтобы пропустить:");
                return;
            }

            $payload = $session->payload;
            $payload['menu_categories'] = $categories->pluck('id')->all();
            $session->update(['step' => 'menu_category_pick', 'payload' => $payload]);

            $lines = ["Выберите категорию (номер) или 0 чтобы завершить меню:"];
            foreach ($categories as $i => $cat) {
                $lines[] = ($i + 1) . ") {$cat->name}";
            }
            $this->vk->send($peerId, implode("\n", $lines));
            return;
        }

        $this->vk->send($peerId, 'Ответьте "Да" или "Нет".');
    }

    private function handleMenuCategoryPick(int $peerId, VkBotSession $session, string $text): void
    {
        $idx = (int) trim($text);
        $cats = $session->payload['menu_categories'] ?? [];

        if ($idx === 0) {
            $payload = $session->payload;
            unset($payload['menu_categories'], $payload['menu_items']);
            $session->update(['step' => 'promo', 'payload' => $payload]);
            $this->vk->send($peerId, "Введите промокод или напишите '-' чтобы пропустить:");
            return;
        }

        if ($idx < 1 || $idx > count($cats)) {
            $this->vk->send($peerId, 'Введите номер категории из списка (или 0 чтобы завершить).');
            return;
        }

        $categoryId = (int) $cats[$idx - 1];
        $items = MenuItem::query()
            ->where('category_id', $categoryId)
            ->where('stock', '>', 0)
            ->orderBy('name')
            ->get();

        if ($items->count() < 1) {
            $this->vk->send($peerId, 'В этой категории нет доступных позиций. Выберите другую категорию.');
            return;
        }

        $payload = $session->payload;
        $payload['menu_items'] = $items->pluck('item_id')->all();
        $session->update(['step' => 'menu_item_pick', 'payload' => $payload]);

        $lines = ["Выберите позицию (номер) или 0 чтобы вернуться к категориям:"];
        foreach ($items as $i => $it) {
            $stock = (int) ($it->stock ?? 0);
            $lines[] = ($i + 1) . ") {$it->name} ({$stock}) — {$it->price} ₽";
        }
        $this->vk->send($peerId, implode("\n", $lines));
    }

    private function handleMenuItemPick(int $peerId, VkBotSession $session, string $text): void
    {
        $idx = (int) trim($text);
        $items = $session->payload['menu_items'] ?? [];

        if ($idx === 0) {
            $payload = $session->payload;
            unset($payload['menu_items']);
            $session->update(['step' => 'menu_category_pick', 'payload' => $payload]);

            $catIds = $payload['menu_categories'] ?? [];
            if (! is_array($catIds) || count($catIds) < 1) {
                $this->vk->send($peerId, 'Категории меню не найдены.');
                return;
            }

            $categories = Category::query()
                ->whereIn('id', $catIds)
                ->orderBy('name')
                ->get();

            $lines = ["Выберите категорию (номер) или 0 чтобы завершить меню:"];
            foreach ($categories as $i => $cat) {
                $lines[] = ($i + 1) . ") {$cat->name}";
            }
            $this->vk->send($peerId, implode("\n", $lines));
            return;
        }

        if ($idx < 1 || $idx > count($items)) {
            $this->vk->send($peerId, 'Введите номер позиции из списка (или 0 чтобы назад).');
            return;
        }

        $payload = $session->payload;
        $payload['selected_menu_item_id'] = (int) $items[$idx - 1];
        $session->update(['step' => 'menu_qty', 'payload' => $payload]);
        $this->vk->send($peerId, 'Введите количество:');
    }

    private function handleMenuQty(int $peerId, VkBotSession $session, string $text): void
    {
        $qty = (int) trim($text);
        if ($qty < 1 || $qty > 99) {
            $this->vk->send($peerId, 'Количество должно быть от 1 до 99.');
            return;
        }

        $payload = $session->payload;
        $itemId = (int) ($payload['selected_menu_item_id'] ?? 0);
        if ($itemId < 1) {
            $this->vk->send($peerId, 'Не удалось определить позицию. Выберите снова.');
            $session->update(['step' => 'menu_category_pick', 'payload' => $payload]);
            return;
        }

        $menuItem = MenuItem::query()
            ->whereKey($itemId)
            ->where('stock', '>', 0)
            ->first();
        if (! $menuItem) {
            $this->vk->send($peerId, 'Эта позиция меню сейчас недоступна. Выберите другую.');
            unset($payload['selected_menu_item_id']);
            $session->update(['step' => 'menu_category_pick', 'payload' => $payload]);
            return;
        }

        $booking = $payload['booking'] ?? [];
        $current = is_array($booking['menu_items'] ?? null) ? $booking['menu_items'] : [];

        $already = 0;
        foreach ($current as $row) {
            if ((int) ($row['id'] ?? 0) === $itemId) {
                $already = (int) ($row['quantity'] ?? 0);
                break;
            }
        }

        $available = (int) ($menuItem->stock ?? 0);
        if (($already + $qty) > $available) {
            $name = (string) ($menuItem->name ?? 'Товар');
            $this->vk->send($peerId, "Недостаточно товара «{$name}». Доступно: {$available}.");
            return;
        }

        $found = false;
        foreach ($current as &$row) {
            if ((int) ($row['id'] ?? 0) === $itemId) {
                $row['quantity'] = (int) ($row['quantity'] ?? 0) + $qty;
                $found = true;
                break;
            }
        }
        unset($row);
        if (! $found) {
            $current[] = ['id' => $itemId, 'quantity' => $qty];
        }

        $booking['menu_items'] = $current;
        $payload['booking'] = $booking;
        unset($payload['selected_menu_item_id']);

        $session->update(['step' => 'menu_category_pick', 'payload' => $payload]);

        $catIds = $payload['menu_categories'] ?? [];
        if (! is_array($catIds) || count($catIds) < 1) {
            $this->vk->send($peerId, 'Добавлено. Выберите следующую категорию (или 0 чтобы завершить меню).');
            return;
        }

        $categories = Category::query()
            ->whereIn('id', $catIds)
            ->orderBy('name')
            ->get();

        $lines = ["Добавлено.\nВыберите категорию (номер) или 0 чтобы завершить меню:"];
        foreach ($categories as $i => $cat) {
            $lines[] = ($i + 1) . ") {$cat->name}";
        }
        $this->vk->send($peerId, implode("\n", $lines));
    }

    /**
     * @return array<int, string>
     */
    private function availableStartSlots(): array
    {
        return array_values(array_filter(
            BookingService::TIME_SLOTS,
            fn (string $t): bool => $t < self::CLOSE_TIME,
        ));
    }

    private function maxDurationHours(string $date, string $startTime): int
    {
        $startIdx = array_search($startTime, BookingService::TIME_SLOTS, true);
        $closeIdx = array_search(self::CLOSE_TIME, BookingService::TIME_SLOTS, true);

        if ($startIdx !== false && $closeIdx !== false) {
            return max(0, (int) $closeIdx - (int) $startIdx);
        }

        if ($date !== '' && $startTime !== '') {
            try {
                $start = Carbon::parse("{$date} {$startTime}");
                $close = Carbon::parse("{$date} " . self::CLOSE_TIME);
                $diff = $start->diffInHours($close, false);
                return max(0, (int) $diff);
            } catch (\Throwable) {
                // ignore
            }
        }

        return 0;
    }

    private function handlePromo(int $peerId, VkBotSession $session, string $text): void
    {
        $promo = trim($text);
        if ($promo === '-' || $promo === '') {
            $promo = null;
        }

        $payload = $session->payload;
        if (! is_array($payload['booking'] ?? null)) {
            $payload['booking'] = [];
        }

        if ($promo === null) {
            $payload['booking']['promo_code'] = null;
            unset($payload['booking']['promo_discount_percent'], $payload['booking']['promo_discount_amount']);
        } else {
            $normalized = mb_strtoupper(trim((string) $promo), 'UTF-8');
            $promoModel = PromoCode::query()->where('code', $normalized)->first();
            if (! $promoModel) {
                $this->vk->send($peerId, "Промокод не найден. Введите промокод ещё раз или '-' чтобы пропустить:");
                return;
            }

            if (($promoModel->usage_limit - $promoModel->times_used) < 1) {
                $this->vk->send($peerId, "Лимит использования промокода исчерпан. Введите другой промокод или '-' чтобы пропустить:");
                return;
            }

            $discountPercent = max(0, (int) ($promoModel->discount_percent ?? 0));
            if ($discountPercent < 1) {
                $this->vk->send($peerId, "Промокод недействителен. Введите другой промокод или '-' чтобы пропустить:");
                return;
            }

            $payload['booking']['promo_code'] = $normalized;
            $payload['booking']['promo_discount_percent'] = $discountPercent;
        }
        $session->update(['step' => 'confirm', 'payload' => $payload]);

        $summary = $this->buildBookingSummary($payload['booking'] ?? []);
        $this->vk->send($peerId, $summary . "\n\nПодтвердить бронирование? Ответьте \"Да\" или \"Нет\".");
    }

    private function buildBookingSummary(array $booking): string
    {
        $roomName = (string) ($booking['room_name'] ?? '');
        $roomId = (int) ($booking['room_id'] ?? 0);
        $date = (string) ($booking['date'] ?? '');
        $times = is_array($booking['times'] ?? null) ? $booking['times'] : [];
        $start = $times[0] ?? ($booking['start_time'] ?? '');
        $end = '';
        if (count($times) > 0) {
            $end = end($times);
            $end = date('H:i', strtotime($end . ' +1 hour'));
        }

        $lines = [];
        $lines[] = 'Итог:';
        $lines[] = "Комната: {$roomName}";
        $lines[] = "Дата: {$date}";
        $lines[] = "Время: {$start}–{$end}";
        $lines[] = 'Гостей: ' . (int) ($booking['people_count'] ?? 1);
        if (($booking['booking_mode'] ?? 'room') === 'table') {
            $tables = is_array($booking['table_numbers'] ?? null) ? $booking['table_numbers'] : [];
            if (count($tables) > 0) {
                $lines[] = 'Столы: ' . implode(', ', $tables);
            }
        }
        if (! empty($booking['promo_code'])) {
            $lines[] = 'Промокод: ' . (string) $booking['promo_code'];
        }

        $bookingCost = 0;
        if ($roomId > 0 && count($times) > 0) {
                $room = Room::query()->find($roomId);
            if ($room) {
                $hoursCount = count($times);
                $minutes = $hoursCount * 60;
                $peopleCount = max(1, (int) ($booking['people_count'] ?? 1));
                $bookingCost = $minutes * (int) ($room->price_per_minute ?? 0) * $peopleCount;
            }
        }
        $lines[] = 'Бронь: ' . (string) $bookingCost . ' ₽';

        $menuItems = is_array($booking['menu_items'] ?? null) ? $booking['menu_items'] : [];
        $menuTotal = 0;
        if (count($menuItems) > 0) {
            $ids = array_values(array_unique(array_map(
                fn (mixed $row): int => (int) (is_array($row) ? ($row['id'] ?? 0) : 0),
                $menuItems,
            )));
            $ids = array_values(array_filter($ids, fn (int $id): bool => $id > 0));

            $itemsById = MenuItem::query()
                ->whereIn('item_id', $ids)
                ->get()
                ->keyBy('item_id');

            $lines[] = 'Меню:';
            foreach ($menuItems as $row) {
                if (! is_array($row)) {
                    continue;
                }
                $id = (int) ($row['id'] ?? 0);
                $qty = (int) ($row['quantity'] ?? 0);
                if ($id < 1 || $qty < 1) {
                    continue;
                }

                $it = $itemsById->get($id);
                $name = $it?->name ?? ('Позиция #' . $id);
                $price = (int) ($it?->price ?? 0);
                $menuTotal += $price * $qty;

                $lines[] = "- {$name} ×{$qty} — {$price} ₽/шт";
            }
        }

        if ($menuTotal > 0) {
            $lines[] = "Меню итого: {$menuTotal} ₽";
        }

        $subTotal = $bookingCost + $menuTotal;
        $lines[] = 'Цена без скидки: ' . (string) $subTotal . ' ₽';

        $discountPercent = (int) ($booking['promo_discount_percent'] ?? 0);
        if ($discountPercent > 0) {
            $discountAmount = (int) round(($subTotal * $discountPercent) / 100);
            $discountAmount = max(0, min($discountAmount, $subTotal));
            $after = max(0, $subTotal - $discountAmount);
            $lines[] = "Скидка: {$discountPercent}% (-{$discountAmount} ₽)";
            $lines[] = 'Итого: ' . (string) $after . ' ₽';
        } else {
            $lines[] = 'Итого: ' . (string) $subTotal . ' ₽';
        }

        return implode("\n", $lines);
    }

    private function handleConfirm(int $peerId, VkUserLink $link, VkBotSession $session, string $command, string $text): void
    {
        $local = $command;
        if ($local === '' && $text !== '') {
            $t = mb_strtolower(trim($text));
            if ($t === 'да') $local = 'confirm_yes';
            if ($t === 'нет') $local = 'confirm_no';
        }

        if ($local === 'confirm_no') {
            $this->resetSessionToMenu($peerId);
            $this->vk->send($peerId, "Ок, бронирование отменено.\n\n" . $this->mainMenuText());
            return;
        }

        if ($local !== 'confirm_yes') {
            $this->vk->send($peerId, 'Ответьте "Да" или "Нет".');
            return;
        }

        $b = $session->payload['booking'] ?? [];

        try {
            $order = $this->bookingService->createBooking(
                (int) $link->user_id,
                (int) ($b['room_id'] ?? 0),
                (string) ($b['date'] ?? ''),
                is_array($b['times'] ?? null) ? $b['times'] : [],
                (int) ($b['people_count'] ?? 1),
                is_array($b['table_numbers'] ?? null) ? $b['table_numbers'] : [],
                is_array($b['menu_items'] ?? null) ? $b['menu_items'] : [],
                $b['promo_code'] ?? null,
            );

            $this->resetSessionToMenu($peerId);
            $this->vk->send($peerId, "Бронирование создано!\n\n" . $this->bookingService->formatOrderForBot($order));
        } catch (ValidationException $e) {
            $this->vk->send($peerId, ($this->firstErrorMessage($e) ?? 'Не удалось создать бронирование.') . "\n\n" . $this->mainMenuText());
            $this->resetSessionToMenu($peerId);
        } catch (\Throwable $e) {
            Log::error('VK booking create exception', ['peer_id' => $peerId, 'error' => $e->getMessage()]);
            $this->vk->send($peerId, 'Техническая ошибка. Попробуйте позже.');
            $this->resetSessionToMenu($peerId);
        }
    }

    private function showMyBookings(int $peerId, int $userId): void
    {
        $orders = Order::query()
            ->with('room')
            ->where('user_id', $userId)
            ->orderBy('start_time', 'desc')
            ->limit(10)
            ->get();

        if ($orders->count() < 1) {
            $this->vk->send($peerId, "У вас пока нет бронирований.\n\n" . $this->mainMenuText());
            return;
        }

        $active = $orders->filter(fn ($o) => in_array($o->uiStatus(), ['upcoming', 'in_progress'], true));
        $past = $orders->diff($active);

        $lines = [];
        if ($active->count() > 0) {
            $lines[] = "Активные брони:";
            foreach ($active as $o) {
                $lines[] = $this->shortOrderLine($o);
            }
        }
        if ($past->count() > 0) {
            if (count($lines) > 0) $lines[] = '';
            $lines[] = "Прошлые/отменённые:";
            foreach ($past as $o) {
                $lines[] = $this->shortOrderLine($o);
            }
        }

        $this->vk->send($peerId, implode("\n", $lines) . "\n\n" . $this->mainMenuText());
    }

    private function shortOrderLine(Order $o): string
    {
        $roomName = $o->room?->name ?? ('Комната #' . $o->room_id);
        $start = Carbon::parse($o->start_time);
        $end = Carbon::parse($o->end_time);
        $status = $o->uiStatusLabel();

        return "#{$o->id} {$roomName} {$start->toDateString()} {$start->format('H:i')}-{$end->format('H:i')} ({$status}) {$o->total_price}₽";
    }

    private function handleCancelPick(int $peerId, VkUserLink $link, VkBotSession $session, string $text): void
    {
        $id = (int) trim($text);
        if ($id < 1) {
            $this->vk->send($peerId, 'Введите числовой ID брони.');
            return;
        }

        $order = Order::query()
            ->where('id', $id)
            ->where('user_id', (int) $link->user_id)
            ->first();

        if (! $order) {
            $this->vk->send($peerId, "Бронь не найдена (или она не ваша).\n\n" . $this->mainMenuText());
            $this->resetSessionToMenu($peerId);
            return;
        }

        if (! $order->canCancel()) {
            $this->vk->send($peerId, "Нельзя отменить бронь, которая уже началась, завершена или уже отменена.\n\n" . $this->mainMenuText());
            $this->resetSessionToMenu($peerId);
            return;
        }

        $order->update(['status' => 'cancelled']);

        $this->vk->send($peerId, "Готово, бронь #{$order->id} отменена.\n\n" . $this->mainMenuText());
        $this->resetSessionToMenu($peerId);
    }

    private function firstErrorMessage(ValidationException $e): ?string
    {
        $errors = $e->errors();
        if (! is_array($errors) || count($errors) < 1) {
            return null;
        }
        $first = array_values($errors)[0] ?? null;
        if (is_array($first) && isset($first[0])) {
            return (string) $first[0];
        }
        return null;
    }
}
