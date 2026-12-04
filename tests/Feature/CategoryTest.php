<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Services\CategoryService;
use Tests\TeachingCase;

class CategoryTest extends TeachingCase
{
    public function test_departments_become_categories_without_changing_program_departments(): void
    {
        $this->assertSame(11, Category::count());
        $this->assertNotNull(Category::where('department_id', $this->program->department_id)->first());
        $this->assertSame($this->program->department_id, $this->program->fresh()->department_id);
    }

    public function test_staff_can_manage_tree_and_cannot_create_cycles_or_delete_used_categories(): void
    {
        $this->actingAs($this->account('admin'));
        $root = Category::first();
        $child = $this->postJson('/admin/categories', ['slug' => 'child', 'names' => ['ar' => 'قسم', 'en' => 'Section', 'fr' => 'Section'], 'parent_id' => $root->id,
            'active' => true, 'show_on_home' => true])->assertCreated()->json('id');
        $this->putJson('/admin/categories/'.$root->id, ['parent_id' => $child])->assertUnprocessable();
        $this->postJson('/admin/categories/reorder', ['ids' => [$root->id, $root->id]])->assertUnprocessable();
        $this->postJson('/admin/categories/reorder', ['ids' => [$child]])->assertOk();
        $this->program->update(['category_id' => $child]);
        $this->deleteJson('/admin/categories/'.$child)->assertUnprocessable();
        $this->deleteJson('/admin/categories/'.$root->id)->assertUnprocessable();
        $this->getJson('/admin/categories')->assertOk()->assertSee('child');
        $this->assertGreaterThan(0, \Spatie\Activitylog\Models\Activity::where('log_name', 'categories')->count());
    }

    public function test_non_staff_cannot_write_categories_and_validation_rejects_unsafe_metadata(): void
    {
        $this->actingAs($this->teacher)->postJson('/admin/categories', [])->assertForbidden();
        $this->actingAs($this->account('admin'))->postJson('/admin/categories', ['slug' => '../bad', 'names' => ['ar' => 'x'], 'colour' => 'url(evil)'])->assertUnprocessable();
        $this->assertNotEmpty(app(CategoryService::class)->tree(true));
    }
}
