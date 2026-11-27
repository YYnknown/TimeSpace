<?php

namespace App\Http\Controllers;

use App\Models\PromoCode;
use Illuminate\Http\Request;

class PromoCodeController extends Controller
{
    public function index()
    {
        $promoCodes = PromoCode::orderBy('created_at', 'desc')->paginate(20);

        return view('promocodes.index', compact('promoCodes'));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'code' => 'required|string|max:50|unique:promo_codes,code',
            'discount_percent' => 'required|integer|min:1|max:100',
            'usage_limit' => 'required|integer|min:1',
        ]);

        $data['code'] = mb_strtoupper(trim($data['code']), 'UTF-8');

        PromoCode::create($data);

        return redirect()->route('promocodes.index')->with('success', 'Промокод создан!');
    }
}
