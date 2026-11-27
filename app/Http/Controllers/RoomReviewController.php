<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Models\Room;
use App\Models\RoomReview;
use App\Models\RoomReviewPhoto;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class RoomReviewController extends Controller
{
    public function index(Room $room)
    {
        $reviews = RoomReview::query()
            ->where('room_id', $room->room_id)
            ->with(['user', 'photos'])
            ->orderByDesc('id')
            ->paginate(15);

        return view('rooms.reviews.index', compact('room', 'reviews'));
    }

    public function create(Room $room)
    {
        $user = Auth::user();
        if (! $user) {
            return redirect()->route('login');
        }
        if (($user->is_admin ?? false) === true) {
            abort(403, 'Администратор не может оставлять отзывы.');
        }

        $eligibleOrders = $this->eligibleOrdersQuery($room, $user->id)->get();

        return view('rooms.reviews.create', [
            'room' => $room,
            'eligibleOrders' => $eligibleOrders,
        ]);
    }

    public function store(Request $request, Room $room)
    {
        $user = Auth::user();
        if (! $user) {
            return redirect()->route('login');
        }
        if (($user->is_admin ?? false) === true) {
            abort(403, 'Администратор не может оставлять отзывы.');
        }

        $validated = $request->validate([
            'order_id' => ['required', 'integer', 'exists:orders,id'],
            'rating' => ['required', 'integer', 'min:1', 'max:5'],
            'text' => ['nullable', 'string', 'max:5000'],
            'photos' => ['nullable', 'array', 'max:6'],
            'photos.*' => ['image', 'max:6144'],
        ]);

        $orderId = (int) $validated['order_id'];

        $order = $this->eligibleOrdersQuery($room, $user->id)
            ->whereKey($orderId)
            ->first();

        if (! $order) {
            abort(403, 'Нельзя оставить отзыв по этому бронированию.');
        }

        $alreadyReviewed = RoomReview::query()->where('order_id', $orderId)->exists();
        if ($alreadyReviewed) {
            return back()->withErrors(['order_id' => 'Отзыв по этому бронированию уже оставлен.'])->withInput();
        }

        DB::transaction(function () use ($validated, $room, $user, $orderId, $request) {
            $review = RoomReview::create([
                'room_id' => $room->room_id,
                'user_id' => $user->id,
                'order_id' => $orderId,
                'rating' => (int) $validated['rating'],
                'text' => $validated['text'] ?? null,
            ]);

            $files = $request->file('photos', []);
            if (is_array($files)) {
                foreach ($files as $file) {
                    if (! $file) {
                        continue;
                    }
                    $path = $file->store('reviews', 'public');
                    RoomReviewPhoto::create([
                        'review_id' => $review->id,
                        'path' => $path,
                    ]);
                }
            }
        });

        return redirect()
            ->route('rooms.reviews.index', $room)
            ->with('info', 'Отзыв отправлен. Спасибо!');
    }

    private function eligibleOrdersQuery(Room $room, int $userId)
    {
        $reviewedOrderIds = RoomReview::query()->pluck('order_id')->all();

        $query = Order::query()
            ->where('user_id', $userId)
            ->where('room_id', $room->room_id)
            ->where('status', '!=', 'cancelled')
            ->orderByDesc('end_time');

        if (count($reviewedOrderIds) > 0) {
            $query->whereNotIn('id', $reviewedOrderIds);
        }

        // Only completed bookings
        return $query->where('end_time', '<=', now());
    }
}
