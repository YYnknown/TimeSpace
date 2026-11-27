<?php

namespace App\Http\Controllers;

use App\Models\Category;
use Illuminate\Http\Request;

class CategoryController extends Controller
{
    public function index()
    {
        return response()->json(
            Category::query()
                ->select(['id', 'name', 'slug'])
                ->orderBy('name')
                ->get()
        );
    }

    public function show(int $id)
    {
        return response()->json(
            Category::query()
                ->select(['id', 'name', 'slug'])
                ->findOrFail($id)
        );
    }

    public function create()
    {
        $categories = Category::query()
            ->withCount('items')
            ->orderByDesc('id')
            ->get();

        return view('category.create', compact('categories'));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'name' => 'required|string|max:255',
            'slug' => 'required|string|max:255|unique:categories,slug',
        ]);

        Category::create($data);

        return redirect()
            ->route('categories.create')
            ->with('success', 'Категория создана!');
    }

    public function destroy(int $id)
    {
        $category = Category::findOrFail($id);
        $category->delete();

        return redirect()
            ->route('categories.create')
            ->with('success', 'Категория удалена!');
    }
}
