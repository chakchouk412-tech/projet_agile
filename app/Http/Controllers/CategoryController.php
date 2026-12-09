<?php

namespace App\Http\Controllers;

use App\Models\Category;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class CategoryController extends Controller
{
    public function index(Request $request): View
    {
        return view('categories.index', [
            'categories' => $request->user()->categories()->withCount('transactions')->orderBy('name')->get(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => [
                'required', 'string', 'max:80',
                Rule::unique('categories', 'name')->where(fn ($query) => $query->where('user_id', $request->user()->id)),
            ],
            'type' => ['required', 'in:income,expense'],
            'description' => ['nullable', 'string', 'max:200'],
        ]);

        $request->user()->categories()->create($validated);

        return back()->with('status', 'Catégorie ajoutée.');
    }

    public function destroy(Request $request, Category $category): RedirectResponse
    {
        abort_unless($category->user_id === $request->user()->id, 404);
        $category->delete();

        return back()->with('status', 'Catégorie supprimée.');
    }
}