<?php

namespace App\Http\Controllers;

use App\Http\Requests\CategoryRequest;
use App\Models\Category;
use App\Services\CategoryService;
use App\Services\DiscoveryImages;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class CategoryController extends Controller
{
    public function index(Request $r, CategoryService $service) {
        Gate::authorize('viewAny', Category::class);
        return \App\Support\AdminScreen::respond($r, 'Categories', $service->tree(), [
            'create' => $r->user()->can('create', Category::class), 'update' => $r->user()->can('update', new Category),
            'delete' => $r->user()->can('delete', new Category), 'reorder' => $r->user()->can('create', Category::class),
        ]);
    }
    public function save(CategoryRequest $r, CategoryService $service, ?Category $category = null)
    {
        $c = $service->save($r->user(), $r->validated(), $category);
        if ($r->hasFile('image')) app(DiscoveryImages::class)->category($c, $r->file('image'));
        return response()->json(['id' => $c->id], $category ? 200 : 201);
    }
    public function reorder(CategoryRequest $r, CategoryService $s) { $s->reorder($r->user(), $r->validated('ids')); return response()->json(['saved' => true]); }
    public function delete(Request $r, Category $category, CategoryService $s) { $s->delete($r->user(), $category); return response()->noContent(); }
}
