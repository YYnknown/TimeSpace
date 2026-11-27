<?php

namespace App\Http\Controllers;

use App\Models\MenuItem;
use App\Models\Order;
use App\Models\OrderMenuItem;
use App\Models\Room;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class RoomController extends Controller
{
    /**
     * РЎРїРёСЃРѕРє РєРѕРјРЅР°С‚
     */
    public function index()
    {
        return Room::all();
    }

    /**
     * РЎС‚СЂР°РЅРёС†Р° СЃРѕР·РґР°РЅРёСЏ РєРѕРјРЅР°С‚С‹
     */
    public function create()
    {
        return view('rooms.create');
    }

    /**
     * РЎРѕР·РґР°РЅРёРµ РєРѕРјРЅР°С‚С‹
     */
    public function store(Request $request)
    {
        $data = $request->validate([
            'name' => 'required|string|max:255',
            'price_per_minute' => 'required|numeric',
            'booking_mode' => 'required|in:room,table',
            'tables_count' => 'nullable|integer|min:0',
            'max_people' => 'required|integer|min:1',
            'description' => 'nullable|string',
            'preview_img' => 'nullable|image|max:4096',
        ]);

        if ($data['booking_mode'] === 'table' && (int) ($data['tables_count'] ?? 0) < 1) {
            return back()
                ->withErrors(['tables_count' => 'Р”Р»СЏ СЂРµР¶РёРјР° Р±СЂРѕРЅРёСЂРѕРІР°РЅРёСЏ РїРѕ СЃС‚РѕР»Р°Рј СѓРєР°Р¶РёС‚Рµ С…РѕС‚СЏ Р±С‹ 1 СЃС‚РѕР».'])
                ->withInput();
        }

        if ($data['booking_mode'] === 'room') {
            $data['tables_count'] = 0;
        }

        $data['is_active'] = $request->has('is_active');

        if ($request->hasFile('preview_img')) {
            $data['preview_img'] = $request->file('preview_img')->store('rooms', 'public');
        }

        Room::create($data);

        return redirect()->route('dashboard');
    }

    /**
     * Р¤РѕСЂРјР° Р±СЂРѕРЅРёСЂРѕРІР°РЅРёСЏ РєРѕРјРЅР°С‚С‹
     */
    public function bookForm($id)
    {
        $room = Room::findOrFail($id);
        $menuItems = MenuItem::where('stock', '>', 0)->get(); // СѓСЃР»СѓРіРё

        return view('rooms.book', compact('room', 'menuItems'));
    }

    /**
     * РЎРѕР·РґР°РЅРёРµ Р±СЂРѕРЅРёСЂРѕРІР°РЅРёСЏ РєРѕРјРЅР°С‚С‹
     */
    public function book(Request $request, $id)
    {
        $room = Room::findOrFail($id);

        $request->validate([
            'start_time' => 'required|date|after:now',
            'end_time'   => 'required|date|after:start_time',
            'people_count' => 'required|integer|min:1',
            'menu_items' => 'array',
            'menu_items.*.id' => 'integer',
            'menu_items.*.quantity' => 'integer|min:1',
        ]);

        // РџСЂРѕРІРµСЂРєР° Р·Р°РЅСЏС‚РѕСЃС‚Рё РєРѕРјРЅР°С‚С‹ (РїРµСЂРµСЃРµС‡РµРЅРёРµ РІСЂРµРјРµРЅРё)
        $busy = Order::where('room_id', $room->room_id)
            ->where(function ($q) use ($request) {
                $q->whereBetween('start_time', [$request->start_time, $request->end_time])
                    ->orWhereBetween('end_time', [$request->start_time, $request->end_time])
                    ->orWhere(function ($q2) use ($request) {
                        $q2->where('start_time', '<=', $request->start_time)
                            ->where('end_time', '>=', $request->end_time);
                    });
            })
            ->exists();

        if ($busy) {
            return back()->withErrors(['РљРѕРјРЅР°С‚Р° Р·Р°РЅСЏС‚Р° РЅР° РІС‹Р±СЂР°РЅРЅРѕРµ РІСЂРµРјСЏ']);
        }

        // РЎРѕР·РґР°С‘Рј Р·Р°РєР°Р·
        $order = Order::create([
            'user_id' => Auth::id(),
            'room_id' => $room->room_id,
            'start_time' => $request->start_time,
            'end_time' => $request->end_time,
            'people_count' => (int) $request->people_count,
            'total_price' => 0,
            'status' => 'paid',
        ]);

        $total = 0;

        // === РЈСЃР»СѓРіРё ===
        if ($request->menu_items) {
            foreach ($request->menu_items as $itemData) {
                if (!isset($itemData['id']) || !$itemData['id']) continue;

                $menuItem = MenuItem::find($itemData['id']);
                if (!$menuItem) continue;

                $quantity = max(1, (int)($itemData['quantity'] ?? 1));
                $price = $menuItem->price;

                OrderMenuItem::create([
                    'order_id' => $order->id,
                    'menu_item_id' => $menuItem->item_id,
                    'quantity' => $quantity,
                    'price' => $price,
                ]);

                $total += $price * $quantity;
            }
        }

        // Р¦РµРЅР° РєРѕРјРЅР°С‚С‹ (РїРѕ РјРёРЅСѓС‚Р°Рј)
        $minutes = (strtotime($request->end_time) - strtotime($request->start_time)) / 60;
        $total += $minutes * $room->price_per_minute * (int) $request->people_count;

        // РћР±РЅРѕРІР»СЏРµРј СЃСѓРјРјСѓ Р·Р°РєР°Р·Р°
        $order->update(['total_price' => $total]);

        // РџРµСЂРµС…РѕРґ РЅР° СЃС‚СЂР°РЅРёС†Сѓ РѕРїР»Р°С‚С‹
        return redirect()->route('payment.success', $order->id);
    }

    /**
     * РЎС‚СЂР°РЅРёС†Р° СЂРµРґР°РєС‚РёСЂРѕРІР°РЅРёСЏ РєРѕРјРЅР°С‚С‹
     */
    public function edit($id)
    {
        $room = Room::findOrFail($id);
        return view('rooms.edit', compact('room'));
    }

    /**
     * РћР±РЅРѕРІР»РµРЅРёРµ РєРѕРјРЅР°С‚С‹
     */
    public function update(Request $request, $id)
    {
        $room = Room::findOrFail($id);

        $data = $request->validate([
            'name' => 'required|string|max:255',
            'price_per_minute' => 'required|numeric',
            'booking_mode' => 'required|in:room,table',
            'tables_count' => 'nullable|integer|min:0',
            'max_people' => 'required|integer|min:1',
            'description' => 'nullable|string',
            'preview_img' => 'nullable|image|max:4096',
        ]);

        if ($data['booking_mode'] === 'table' && (int) ($data['tables_count'] ?? 0) < 1) {
            return back()
                ->withErrors(['tables_count' => 'Р”Р»СЏ СЂРµР¶РёРјР° Р±СЂРѕРЅРёСЂРѕРІР°РЅРёСЏ РїРѕ СЃС‚РѕР»Р°Рј СѓРєР°Р¶РёС‚Рµ С…РѕС‚СЏ Р±С‹ 1 СЃС‚РѕР».'])
                ->withInput();
        }

        if ($data['booking_mode'] === 'room') {
            $data['tables_count'] = 0;
        }

        $data['is_active'] = $request->has('is_active');

        if ($request->hasFile('preview_img')) {
            $data['preview_img'] = $request->file('preview_img')->store('rooms', 'public');
        }

        $room->update($data);

        return redirect()->route('dashboard');
    }

    /**
     * РЈРґР°Р»РµРЅРёРµ РєРѕРјРЅР°С‚С‹
     */
    public function destroy($id)
    {
        Room::findOrFail($id)->delete();
        return redirect()->route('dashboard');
    }
}

