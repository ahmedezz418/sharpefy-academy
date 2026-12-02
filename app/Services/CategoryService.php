<?php

namespace App\Services;

use App\Models\Category;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

class CategoryService
{
    public function save(User $actor, array $data, ?Category $category = null): Category
    {
        Gate::forUser($actor)->authorize('create', Category::class);
        return DB::transaction(function () use ($actor, $data, $category) {
            // Serialize tree edits and deletion with course assignment on category rows.
            $all = Category::orderBy('id')->lockForUpdate()->get()->keyBy('id');
            $category = $category ? $all->get($category->id) : new Category;
            $parent = $data['parent_id'] ?? null;
            $seen = [];
            while ($parent) {
                if ($parent === $category->id || isset($seen[$parent])) {
                    throw ValidationException::withMessages(['parent_id' => __('discovery.category_cycle')]);
                }
                $seen[$parent] = true;
                $parent = $all->get($parent)?->parent_id;
            }
            $category->fill(array_intersect_key($data, array_flip(['slug', 'parent_id', 'icon_key', 'colour', 'active', 'show_on_home', 'featured'])));
            foreach (['names' => 'name', 'descriptions' => 'description'] as $input => $field) {
                if (isset($data[$input])) $category->setTranslations($field, array_map(fn ($v) => $v ?? '', $data[$input]));
            }
            $category->save();
            activity('categories')->causedBy($actor)->performedOn($category)->event('category.saved')->log('category.saved');
            return $category;
        });
    }

    public function reorder(User $actor, array $ids): void
    {
        Gate::forUser($actor)->authorize('create', Category::class);
        DB::transaction(function () use ($actor, $ids) {
            $rows = Category::whereIn('id', $ids)->orderBy('id')->lockForUpdate()->get();
            if ($rows->count() !== count($ids) || $rows->pluck('parent_id')->unique()->count() !== 1 || Category::where('parent_id', $rows->first()->parent_id)->count() !== count($ids)) {
                throw ValidationException::withMessages(['ids' => __('discovery.invalid_order')]);
            }
            foreach ($ids as $i => $id) { $c = $rows->firstWhere('id', $id); $c->position = $i; $c->save(); }
            activity('categories')->causedBy($actor)->event('category.reordered')->log('category.reordered');
        });
    }

    public function delete(User $actor, Category $category): void
    {
        Gate::forUser($actor)->authorize('delete', $category);
        DB::transaction(function () use ($actor, $category) {
            $category = Category::whereKey($category->id)->lockForUpdate()->firstOrFail();
            if ($category->programs()->exists() || $category->children()->exists()) {
                throw ValidationException::withMessages(['category' => __('discovery.category_in_use')]);
            }
            activity('categories')->causedBy($actor)->performedOn($category)->event('category.deleted')->log('category.deleted');
            $category->delete();
        });
    }

    public function tree(bool $public = false): array
    {
        $rows = Category::orderBy('position')->orderBy('id')->get();
        $branch = function ($parent) use (&$branch, $rows, $public) {
            return $rows->where('parent_id', $parent)->filter(fn ($c) => ! $public || $c->active)->map(fn ($c) => [
                'id' => $c->id, 'parent_id' => $c->parent_id, 'slug' => $c->slug, 'names' => $c->getTranslations('name'),
                'descriptions' => $c->getTranslations('description'), 'icon_key' => $c->icon_key, 'colour' => $c->colour,
                'active' => $c->active, 'show_on_home' => $c->show_on_home, 'featured' => $c->featured, 'position' => $c->position,
                'image_url' => $c->image_path ? '/'.app()->getLocale().'/category-images/'.$c->id : null,
                'children' => $branch($c->id),
            ])->values()->all();
        };
        return $branch(null);
    }
}
