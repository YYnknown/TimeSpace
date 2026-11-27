<?php

namespace App\Http\Controllers;

use App\Models\RoomReview;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class UserReviewController extends Controller
{
    public function index()
    {
        $reviews = RoomReview::query()
            ->where('user_id', Auth::id())
            ->with(['room', 'photos', 'order'])
            ->orderByDesc('id')
            ->paginate(15);

        return view('reviews.my', compact('reviews'));
    }
}
