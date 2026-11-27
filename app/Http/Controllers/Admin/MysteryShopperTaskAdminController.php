<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\MysteryShopperTask;
use App\Models\Room;
use App\Models\User;
use Illuminate\Http\Request;

class MysteryShopperTaskAdminController extends Controller
{
    public function index(Request $request)
    {
        $query = MysteryShopperTask::query()
            ->with(['user', 'room', 'order', 'report'])
            ->orderByDesc('id');

        if ($request->filled('status')) {
            $query->where('status', $request->string('status')->toString());
        }

        if ($request->filled('user')) {
            $search = $request->string('user')->toString();
            $query->whereHas('user', function ($q) use ($search) {
                $q->where('name', 'like', '%' . $search . '%')
                    ->orWhere('email', 'like', '%' . $search . '%');
            });
        }

        $tasks = $query->paginate(20)->withQueryString();

        return view('admin.mystery_shopper.tasks.index', compact('tasks'));
    }

    public function create()
    {
        $users = User::query()
            ->where('is_admin', false)
            ->orderBy('name')
            ->get(['id', 'name', 'email']);
        $rooms = Room::query()->orderBy('name')->get();

        return view('admin.mystery_shopper.tasks.create', compact('users', 'rooms'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'user' => ['required', 'string', 'max:255'],
            'room_id' => ['nullable', 'integer', 'exists:rooms,room_id'],
            'title' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
        ]);

        $userInput = trim((string) $validated['user']);
        $assignee = User::query()
            ->where('is_admin', false)
            ->where('email', $userInput)
            ->first();

        if (! $assignee) {
            $matches = User::query()
                ->where('is_admin', false)
                ->where('name', $userInput)
                ->limit(2)
                ->get(['id', 'name', 'email']);

            if ($matches->count() === 1) {
                $assignee = $matches->first();
            } elseif ($matches->count() > 1) {
                return back()
                    ->withErrors(['user' => 'Найдено несколько пользователей с таким именем. Уточните email.'])
                    ->withInput();
            }
        }

        if (! $assignee) {
            return back()
                ->withErrors(['user' => 'Пользователь не найден. Выберите из списка или укажите email.'])
                ->withInput();
        }

        $task = MysteryShopperTask::create([
            'user_id' => (int) $assignee->id,
            'room_id' => $validated['room_id'] ?? null,
            'title' => $validated['title'],
            'description' => $validated['description'] ?? null,
            'status' => 'pending',
        ]);

        return redirect()
            ->route('admin.mystery-shopper.tasks.show', $task)
            ->with('info', 'Задание создано.');
    }

    public function show(MysteryShopperTask $task)
    {
        $task->load(['user', 'room', 'order.room', 'report']);

        return view('admin.mystery_shopper.tasks.show', compact('task'));
    }

    public function cancel(MysteryShopperTask $task)
    {
        if (in_array($task->status, ['completed', 'cancelled'], true)) {
            return back()->withErrors(['cancel' => 'Нельзя отменить это задание.']);
        }

        $task->update([
            'status' => 'cancelled',
        ]);

        return back()->with('info', 'Задание отменено.');
    }

    public function destroy(MysteryShopperTask $task)
    {
        // If report exists, it will be deleted by FK cascade.
        $task->delete();

        return redirect()
            ->route('admin.mystery-shopper.tasks.index')
            ->with('info', 'Задание удалено.');
    }
}
