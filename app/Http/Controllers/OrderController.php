<?php

namespace App\Http\Controllers;

use App\Models\Room;
use App\Models\MenuItem;
use App\Models\Order;
use App\Models\OrderMenuItem;
use App\Models\PromoCode;
use App\Services\BookingService;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Carbon;

class OrderController extends Controller
{

    public function bookingForm($room_id)
    {
        $room = Room::findOrFail($room_id);

        if (!$room->is_active) {
            abort(403, 'Эта комната недоступна для бронирования.');
        }

        $menuItems = MenuItem::with('category')
            ->where('stock', '>', 0)
            ->orderBy('category_id')
            ->orderBy('name')
            ->get();

        return view('rooms.book', compact('room', 'menuItems'));
    }

    public function createBooking(Request $request, $room_id, BookingService $bookingService)
    {
        $request->validate([
            'date'  => 'required|date',
            'times' => 'required',
            'people_count' => 'required|integer|min:1',

            'menu_items' => 'array',
            'menu_items.*.id' => 'nullable|integer|exists:menu_items,item_id',
            'menu_items.*.quantity' => 'nullable|integer|min:1',

            'table_numbers' => 'nullable|string',
            'promo_code' => 'nullable|string|max:50',
        ]);

        $selectedTimes = json_decode((string) $request->times, true);
        if (! is_array($selectedTimes)) {
            $selectedTimes = [];
        }

        $tableNumbers = [];
        if (is_string($request->table_numbers) && trim((string) $request->table_numbers) !== '') {
            $decodedTables = json_decode((string) $request->table_numbers, true);
            if (is_array($decodedTables)) {
                $tableNumbers = array_map('intval', $decodedTables);
            }
        }

        $normalizedMenu = [];
        if (is_array($request->menu_items)) {
            foreach ($request->menu_items as $itemData) {
                $itemId = (int) ($itemData['id'] ?? 0);
                if ($itemId < 1) {
                    continue;
                }
                $normalizedMenu[] = [
                    'id' => $itemId,
                    'quantity' => max(1, (int) ($itemData['quantity'] ?? 1)),
                ];
            }
        }

        $order = $bookingService->createBooking(
            (int) Auth::id(),
            (int) $room_id,
            (string) $request->date,
            $selectedTimes,
            (int) $request->people_count,
            $tableNumbers,
            $normalizedMenu,
            $request->promo_code,
        );

        return redirect()->route('payment.success', ['order_id' => $order->id]);

        $room = Room::findOrFail($room_id);

        if (!$room->is_active) {
            abort(403, 'Эта комната недоступна для бронирования.');
        }

        $selectedTimes = json_decode($request->times, true);

        if (!$selectedTimes || count($selectedTimes) === 0) {
            return back()->withErrors(['times' => 'Выберите хотя бы один временной слот.']);
        }

        $selectedDate = $request->date;
        $today = date('Y-m-d');

        if ($selectedDate < $today) {
            return back()->withErrors(['date' => 'Нельзя бронировать прошедшую дату.']);
        }

        if ($selectedDate == $today) {
            $currentTime = date('H:i');

            foreach ($selectedTimes as $time) {
                if ($time <= $currentTime) {
                    return back()->withErrors(['times' => 'Нельзя бронировать прошедшее время.']);
                }
            }
        }

        $existingBookings = Order::where('room_id', $room_id)
            ->whereDate('start_time', $selectedDate)
            ->get();

        $busySlots = [];

        foreach ($existingBookings as $booking) {
            $start = strtotime($booking->start_time);
            $end = strtotime($booking->end_time);

            while ($start < $end) {
                $busySlots[] = date('H:i', $start);
                $start = strtotime('+1 hour', $start);
            }
        }

        foreach ($selectedTimes as $time) {
            if (in_array($time, $busySlots)) {
                return back()->withErrors([
                    'times' => "Время $time уже занято, выберите другое."
                ]);
            }
        }

        $startTime = $selectedDate . ' ' . $selectedTimes[0];

        $endTime = $selectedDate . ' ' . end($selectedTimes);
        $endTime = date('Y-m-d H:i', strtotime($endTime . ' +1 hour'));

        $hoursCount = count($selectedTimes);
        $roomCost = $hoursCount * 60 * $room->price_per_minute;

        $servicesTotal = 0;
        $orderMenuItems = [];

        if ($request->menu_items) {
            foreach ($request->menu_items as $itemData) {
                if (empty($itemData['id'])) {
                    continue;
                }

                $menuItem = MenuItem::find($itemData['id']);
                if (!$menuItem) continue;

                $qty = max(1, (int)($itemData['quantity'] ?? 1));

                $servicesTotal += $menuItem->price * $qty;

                $orderMenuItems[] = [
                    'menu_item_id' => $menuItem->item_id,
                    'quantity' => $qty,
                    'price' => $menuItem->price,
                ];
            }
        }

        $total = $roomCost + $servicesTotal;

        $normalizedPromoCode = null;
        if (is_string($request->promo_code) && trim($request->promo_code) !== '') {
            $normalizedPromoCode = mb_strtoupper(trim($request->promo_code), 'UTF-8');
        }

        $orderId = null;

        DB::transaction(function () use (
            $normalizedPromoCode,
            $total,
            $room,
            $startTime,
            $endTime,
            $orderMenuItems,
            &$orderId
        ) {
            $promo = null;
            $discountPercent = 0;
            $discountAmount = 0.0;
            $totalAfterDiscount = $total;

            if ($normalizedPromoCode) {
                $promo = PromoCode::query()
                    ->where('code', $normalizedPromoCode)
                    ->lockForUpdate()
                    ->first();

                if (!$promo) {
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

            $order = Order::create([
                'user_id' => Auth::id(),
                'room_id' => $room->room_id,
                'start_time' => $startTime,
                'end_time' => $endTime,
                'promo_code_id' => $promo?->id,
                'promo_code' => $promo?->code,
                'discount_percent' => $discountPercent,
                'discount_amount' => $discountAmount,
                'total_price' => $totalAfterDiscount,
                'status' => 'paid',
            ]);

            $orderId = $order->id;

            foreach ($orderMenuItems as $item) {
                OrderMenuItem::create([
                    'order_id' => $order->id,
                    'menu_item_id' => $item['menu_item_id'],
                    'quantity' => $item['quantity'],
                    'price' => $item['price'],
                ]);
            }

            if ($promo) {
                $promo->increment('times_used');
            }
        });

        return redirect()->route('payment.success', ['order_id' => $orderId]);
    }

    public function success($order_id)
    {
        $order = Order::with('room', 'items.menuItem')->findOrFail($order_id);

        return view('payment.success', compact('order'));
    }

    public function adminBookings(Request $request)
    {
        $query = Order::with('user', 'room')->orderBy('start_time', 'desc');

        if ($request->search) {
            $query->whereHas('user', function ($q) use ($request) {
                $q->where('name', 'LIKE', '%' . $request->search . '%');
            });
        }

        $bookings = $query->paginate(15);

        return view('admin_bookings', compact('bookings'));
    }

    public function userOrdersHistory()
    {
        $orders = Order::where('user_id', Auth::id())
            ->with('room')  
            ->orderBy('start_time', 'desc') 
            ->paginate(15); 

        return view('orders.history', compact('orders'));
    }

    public function cancelBooking($order_id)
    {
        $order = Order::findOrFail($order_id);

        $user = Auth::user();
        if (!$user || ($order->user_id !== $user->id && !($user->is_admin ?? false))) {
            abort(403, 'Access denied');
        }

        if ($order->status === 'cancelled') {
            return back()->with('info', 'Бронирование уже отменено.');
        }

        if (! $order->canCancel()) {
            return back()->withErrors(['cancel' => 'Нельзя отменить бронирование, которое уже началось или завершилось.']);
            return back()->withErrors(['cancel' => 'Нельзя отменить бронирование, которое уже началось.']);
        }

        $order->update([
            'status' => 'cancelled',
        ]);

        return back();
    }


}
