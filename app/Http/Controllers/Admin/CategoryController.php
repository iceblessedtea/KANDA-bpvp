<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreCategoryRequest;
use App\Http\Requests\Admin\UpdateCategoryRequest;
use App\Models\Category;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Str;
use Illuminate\View\View;

class CategoryController extends Controller
{
    public function index(): View
    {
        $categories = Category::query()
            ->withCount(['agendas' => fn ($q) => $q->withTrashed()])
            ->ordered()
            ->get();

        return view('admin.categories.index', [
            'categories' => $categories,
        ]);
    }

    public function create(): View
    {
        $nextOrder = ((int) Category::query()->max('sort_order')) + 1;

        return view('admin.categories.create', [
            'nextOrder' => $nextOrder,
        ]);
    }

    public function store(StoreCategoryRequest $request): RedirectResponse
    {
        $validated = $request->validated();

        $baseSlug = Str::slug($validated['name']) ?: 'kategori';
        $slug = $baseSlug;
        $counter = 2;
        while (Category::query()->where('slug', $slug)->exists()) {
            $slug = "{$baseSlug}-{$counter}";
            $counter++;
        }

        Category::create([
            'name' => $validated['name'],
            'slug' => $slug,
            'form_type' => $validated['form_type'],
            'color' => $validated['color'],
            'sort_order' => $validated['sort_order'],
            'is_active' => $request->boolean('is_active', true),
        ]);

        return redirect()
            ->route('admin.categories.index')
            ->with('status', 'Kategori baru berhasil ditambahkan.');
    }

    public function edit(Category $category): View
    {
        return view('admin.categories.edit', [
            'category' => $category,
        ]);
    }

    public function update(UpdateCategoryRequest $request, Category $category): RedirectResponse
    {
        $validated = $request->validated();

        $category->update([
            'name' => $validated['name'],
            'color' => $validated['color'],
            'sort_order' => $validated['sort_order'],
            'is_active' => $request->boolean('is_active', false),
        ]);

        return redirect()
            ->route('admin.categories.index')
            ->with('status', "Kategori {$category->name} berhasil diperbarui.");
    }

    public function destroy(Category $category): RedirectResponse
    {
        if ($category->agendas()->withTrashed()->exists()) {
            return back()->withErrors([
                'general' => "Kategori \"{$category->name}\" sudah dipakai pada agenda sehingga tidak dapat dihapus. Nonaktifkan kategori jika tidak ingin dipakai lagi.",
            ]);
        }

        $name = $category->name;
        $category->delete();

        return redirect()
            ->route('admin.categories.index')
            ->with('status', "Kategori {$name} berhasil dihapus.");
    }
}
