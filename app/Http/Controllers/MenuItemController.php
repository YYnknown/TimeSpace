<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\MenuItem;
use App\Models\Category;

class MenuItemController extends Controller
{
    public function index()
    {
        $categories = Category::with(['items' => function ($query) {
            if (! (auth()->check() && (bool) auth()->user()?->is_admin)) {
                $query->where('stock', '>', 0);
            }
            $query->latest();
        }])->get();

        return view('menu.index', compact('categories'));
    }

    public function create()
    {
        $categories = Category::all();
        return view('menu.create', compact('categories'));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'category_id' => 'required|integer',
            'name' => 'required|string|max:255',
            'description' => 'nullable|string',
            'price' => 'required|numeric|min:1',
            'stock' => 'nullable|integer|min:0',
            'image' => 'nullable|image|max:4096',
        ]);
        $data['stock'] = array_key_exists('stock', $data) ? (int) $data['stock'] : 100;

        if ($request->hasFile('image')) {
            $data['image_url'] = $request->file('image')->store('menu', 'public');
        }

        MenuItem::create($data);

        return redirect()->route('menu.index');
    }

    public function edit($id)
    {
        $item = MenuItem::findOrFail($id);
        $categories = Category::all();
        return view('menu.edit', compact('item', 'categories'));
    }

    public function update(Request $request, $id)
    {
        $item = MenuItem::findOrFail($id);

        $data = $request->validate([
            'category_id' => 'required|integer',
            'name' => 'required|string|max:255',
            'description' => 'nullable|string',
            'price' => 'required|numeric|min:1',
            'stock' => 'nullable|integer|min:0',
            'image' => 'nullable|image|max:4096',
        ]);
        $data['stock'] = array_key_exists('stock', $data) ? (int) $data['stock'] : (int) ($item->stock ?? 100);

        if ($request->hasFile('image')) {
            $data['image_url'] = $request->file('image')->store('menu', 'public');
        }

        $item->update($data);

        return redirect()->route('menu.index');
    }

    public function destroy($id)
    {
        MenuItem::findOrFail($id)->delete();
        return redirect()->route('menu.index');
    }
}
