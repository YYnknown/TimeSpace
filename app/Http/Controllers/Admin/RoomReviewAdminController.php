<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\RoomReview;
use Illuminate\Http\Request;

class RoomReviewAdminController extends Controller
{
    public function index(Request $request)
    {
        $query = RoomReview::query()
            ->with(['room', 'user', 'photos', 'order'])
            ->orderByDesc('id');

        if ($request->filled('room')) {
            $search = $request->string('room')->toString();
            $query->whereHas('room', function ($q) use ($search) {
                $q->where('name', 'like', '%' . $search . '%');
            });
        }

        if ($request->filled('user')) {
            $search = $request->string('user')->toString();
            $query->whereHas('user', function ($q) use ($search) {
                $q->where('name', 'like', '%' . $search . '%')
                    ->orWhere('email', 'like', '%' . $search . '%');
            });
        }

        if ($request->filled('rating')) {
            $query->where('rating', (int) $request->input('rating'));
        }

        $reviews = $query->paginate(20)->withQueryString();

        return view('admin.reviews.index', compact('reviews'));
    }
}
