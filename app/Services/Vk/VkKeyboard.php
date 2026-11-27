<?php

namespace App\Services\Vk;

class VkKeyboard
{
    public static function mainMenu(): array
    {
        return [
            'one_time' => false,
            'buttons' => [
                [
                    self::btn('Забронировать', ['command' => 'book'], 'primary'),
                    self::btn('Мои бронирования', ['command' => 'my'], 'secondary'),
                ],
                [
                    self::btn('Отменить бронь', ['command' => 'cancel_booking'], 'negative'),
                    self::btn('Сменить email', ['command' => 'reset_email'], 'secondary'),
                ],
            ],
        ];
    }

    public static function backToMenu(): array
    {
        return [
            'one_time' => false,
            'buttons' => [
                [self::btn('Главное меню', ['command' => 'menu'], 'secondary')],
            ],
        ];
    }

    public static function cancelFlow(): array
    {
        return [
            'one_time' => false,
            'buttons' => [
                [self::btn('Отмена', ['command' => 'flow_cancel'], 'negative')],
            ],
        ];
    }

    public static function yesNo(string $yesCommand, string $noCommand): array
    {
        return [
            'one_time' => false,
            'buttons' => [
                [
                    self::btn('Да', ['command' => $yesCommand], 'primary'),
                    self::btn('Нет', ['command' => $noCommand], 'secondary'),
                ],
            ],
        ];
    }

    public static function btn(string $label, array $payload, string $color = 'primary'): array
    {
        return [
            'action' => [
                'type' => 'text',
                'label' => $label,
                'payload' => json_encode($payload, JSON_UNESCAPED_UNICODE),
            ],
            'color' => $color,
        ];
    }
}

