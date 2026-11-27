<?php

namespace App\Http\Controllers;

use App\Models\MysteryShopperReport;
use App\Models\MysteryShopperTask;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class MysteryShopperReportController extends Controller
{
    public function create(MysteryShopperTask $task)
    {
        $this->ensureCanReport($task);

        return view('mystery_shopper.reports.create', compact('task'));
    }

    public function store(Request $request, MysteryShopperTask $task)
    {
        $this->ensureCanReport($task);

        $validated = $request->validate([
            'booking_score' => ['required', 'integer', 'min:1', 'max:5'],
            'cleanliness_score' => ['required', 'integer', 'min:1', 'max:5'],
            'staff_score' => ['required', 'integer', 'min:1', 'max:5'],
            'room_match_score' => ['required', 'integer', 'min:1', 'max:5'],
            'menu_score' => ['nullable', 'integer', 'min:1', 'max:5'],
            'comment' => ['nullable', 'string', 'max:5000'],
        ]);

        MysteryShopperReport::create([
            'task_id' => $task->id,
            'order_id' => $task->order_id,
            'user_id' => Auth::id(),
            'booking_score' => (int) $validated['booking_score'],
            'cleanliness_score' => (int) $validated['cleanliness_score'],
            'staff_score' => (int) $validated['staff_score'],
            'room_match_score' => (int) $validated['room_match_score'],
            'menu_score' => $validated['menu_score'] ?? null,
            'comment' => $validated['comment'] ?? null,
        ]);

        $task->update([
            'status' => 'completed',
        ]);

        return redirect()
            ->route('mystery-shopper.tasks.index')
            ->with('info', 'Отчёт отправлен. Спасибо!');
    }

    private function ensureCanReport(MysteryShopperTask $task): void
    {
        if ((int) $task->user_id !== (int) Auth::id()) {
            abort(403);
        }

        if ($task->status !== 'booked' || ! $task->order_id) {
            abort(403, 'Задание не связано с бронированием.');
        }

        $task->loadMissing(['order', 'report']);

        if ($task->report) {
            abort(403, 'Отчёт уже отправлен.');
        }

        if (! $task->order) {
            abort(403, 'Бронирование не найдено.');
        }

        if (($task->order->status ?? null) === 'cancelled') {
            abort(403, 'Бронирование отменено.');
        }

        if ($task->order->uiStatus() !== 'completed') {
            abort(403, 'Отчёт можно заполнить только после завершения бронирования.');
        }
    }
}
