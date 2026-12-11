<?php

namespace App\Http\Controllers\Tenant;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Subcategory;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class SubcategoryController extends Controller
{
    public function index(Request $request)
    {
        $query = Subcategory::with('category')
            ->withCount('products')
            ->orderByDesc('id');

        if ($request->filled('category_id')) {
            $query->where('category_id', $request->integer('category_id'));
        }

        return inertia('Tenant/Settings/Subcategories', [
            'subcategories' => $query->get(),
            'categories'    => Category::orderBy('name')->get(['id', 'name', 'slug']),
            'filters'       => $request->only(['category_id']),
        ]);
    }

    public function create(Request $request)
    {
        return inertia('Tenant/Settings/Subcategories/Create', [
            'categories'         => Category::orderBy('name')->get(['id', 'name', 'slug']),
            'defaultCategoryId'  => $request->integer('category_id') ?: null,
        ]);
    }

    public function store(Request $request)
    {
        $categoryId = (int) $request->input('category_id');
        $slugInput = $request->filled('slug')
            ? Str::slug((string) $request->input('slug'))
            : Str::slug((string) $request->input('name'));

        $request->merge(['slug' => $slugInput]);

        $validated = $request->validate([
            'category_id' => ['required', 'exists:categories,id'],
            'name'        => ['required', 'string', 'max:255'],
            'slug'        => [
                'required',
                'string',
                'max:255',
                Rule::unique('subcategories', 'slug')->where(fn ($q) => $q->where('category_id', $categoryId)),
            ],
        ], [
            'slug.unique' => 'Ya existe una subcategoría con ese slug dentro de la categoría seleccionada.',
        ]);

        Subcategory::create($validated);

        return redirect()->route('tenant.settings.subcategories.index')
            ->with('success', 'Subcategoría creada exitosamente.');
    }

    public function edit(Subcategory $subcategory)
    {
        return inertia('Tenant/Settings/Subcategories/Edit', [
            'subcategory' => $subcategory,
            'categories'  => Category::orderBy('name')->get(['id', 'name', 'slug']),
        ]);
    }

    public function update(Request $request, Subcategory $subcategory)
    {
        $categoryId = (int) $request->input('category_id');
        $slugInput = $request->filled('slug')
            ? Str::slug((string) $request->input('slug'))
            : Str::slug((string) $request->input('name'));

        $request->merge(['slug' => $slugInput]);

        $validated = $request->validate([
            'category_id' => ['required', 'exists:categories,id'],
            'name'        => ['required', 'string', 'max:255'],
            'slug'        => [
                'required',
                'string',
                'max:255',
                Rule::unique('subcategories', 'slug')
                    ->where(fn ($q) => $q->where('category_id', $categoryId))
                    ->ignore($subcategory->id),
            ],
        ], [
            'slug.unique' => 'Ya existe una subcategoría con ese slug dentro de la categoría seleccionada.',
        ]);

        $subcategory->update($validated);

        return redirect()->route('tenant.settings.subcategories.index')
            ->with('success', 'Subcategoría actualizada exitosamente.');
    }

    public function destroy(Subcategory $subcategory)
    {
        $subcategory->delete();

        return redirect()->route('tenant.settings.subcategories.index')
            ->with('success', 'Subcategoría eliminada exitosamente.');
    }
}
