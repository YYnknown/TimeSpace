<?php

namespace App\Http\Controllers;

use App\Models\BoardGame;
use Illuminate\Http\Request;

class BoardGameController extends Controller
{
    public function index()
    {
        $boardGames = BoardGame::where('is_active', true)->latest()->get();
        return view('board-games.index', compact('boardGames'));
    }

    public function create()
    {
        return view('board-games.create');
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'name' => 'required|string|max:255',
            'description' => 'required|string',
            'platform' => 'required|string|max:50',
            'game_type' => 'required|string|max:255',
            'players' => 'required|string|max:100',
            'image' => 'nullable|image|max:4096',
        ]);

        $data['is_active'] = $request->has('is_active');

        if ($request->hasFile('image')) {
            $path = $request->file('image')->store('board-games', 'public');
            $data['image_path'] = 'storage/' . $path;
        }

        $data['rules'] = '';

        BoardGame::create($data);

        return redirect()->route('board-games.index');
    }

    public function edit($id)
    {
        $boardGame = BoardGame::findOrFail($id);
        return view('board-games.edit', compact('boardGame'));
    }

    public function update(Request $request, $id)
    {
        $boardGame = BoardGame::findOrFail($id);

        $data = $request->validate([
            'name' => 'required|string|max:255',
            'description' => 'required|string',
            'platform' => 'required|string|max:50',
            'game_type' => 'required|string|max:255',
            'players' => 'required|string|max:100',
            'image' => 'nullable|image|max:4096',
        ]);

        $data['is_active'] = $request->has('is_active');

        if ($request->hasFile('image')) {
            $path = $request->file('image')->store('board-games', 'public');
            $data['image_path'] = 'storage/' . $path;
        }

        $boardGame->update($data);

        return redirect()->route('board-games.index');
    }

    public function destroy($id)
    {
        BoardGame::findOrFail($id)->delete();
        return redirect()->route('board-games.index');
    }
}
