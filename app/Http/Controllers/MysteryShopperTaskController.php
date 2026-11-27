<?php

namespace App\Http\Controllers;

use App\Models\MysteryShopperTask;
use App\Models\Order;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class MysteryShopperTaskController extends Controller
{
    public function index()
    {
        $tasks = MysteryShopperTask::query()
            ->where('user_id', Auth::id())
            ->whereIn('status', ['pending', 'booked', 'completed'])
            ->with(['room', 'order.room', 'report'])
            ->orderByDesc('id')
            ->get();

        return view('mystery_shopper.tasks.index', compact('tasks'));
    }

    public function linkForm(MysteryShopperTask $task)
    {
        $this->ensureOwnTask($task);

        if ($task->status !== 'pending' || $task->order_id) {
            abort(403, 'Нельзя привязать бронирование к этому заданию.');
        }

        $linkedOrderIds = MysteryShopperTask::query()
            ->whereNotNull('order_id')
            ->pluck('order_id')
            ->all();

        $ordersQuery = Order::query()
            ->where('user_id', Auth::id())
            ->where('status', '!=', 'cancelled')
            ->with('room')
            ->orderByDesc('start_time');

        if ($task->room_id) {
            $ordersQuery->where('room_id', $task->room_id);
        }

        if (count($linkedOrderIds) > 0) {
            $ordersQuery->whereNotIn('id', $linkedOrderIds);
        }

        $orders = $ordersQuery->get();

        return view('mystery_shopper.tasks.link', compact('task', 'orders'));
    }

    public function linkStore(Request $request, MysteryShopperTask $task)
    {
        $this->ensureOwnTask($task);

        if ($task->status !== 'pending' || $task->order_id) {
            abort(403, 'Нельзя привязать бронирование к этому заданию.');
        }

        $validated = $request->validate([
            'order_id' => ['required', 'integer', 'exists:orders,id'],
        ]);

        $order = Order::query()->whereKey((int) $validated['order_id'])->firstOrFail();

        if ((int) $order->user_id !== (int) Auth::id()) {
            abort(403, 'Нельзя привязать чужое бронирование.');
        }

        if (($order->status ?? null) === 'cancelled') {
            return back()->withErrors(['order_id' => 'Нельзя привязать отменённое бронирование.']);
        }

        if ($task->room_id && (int) $order->room_id !== (int) $task->room_id) {
            return back()->withErrors(['order_id' => 'Это бронирование не соответствует комнате задания.']);
        }

        $alreadyLinked = MysteryShopperTask::query()
            ->where('order_id', $order->id)
            ->exists();
        if ($alreadyLinked) {
            return back()->withErrors(['order_id' => 'Это бронирование уже связано с другим заданием.']);
        }

        $task->update([
            'order_id' => $order->id,
            'status' => 'booked',
        ]);

        return redirect()
            ->route('mystery-shopper.tasks.index')
            ->with('info', 'Бронирование привязано к заданию.');
    }

    private function ensureOwnTask(MysteryShopperTask $task): void
    {
        if ((int) $task->user_id !== (int) Auth::id()) {
            abort(403);
        }
    }
}
