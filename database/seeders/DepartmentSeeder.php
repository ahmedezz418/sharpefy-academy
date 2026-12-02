<?php

namespace Database\Seeders;

use App\Models\Department;
use Illuminate\Database\Seeder;

class DepartmentSeeder extends Seeder
{
    /** The eight departments of the handbook. The Arabic name is the handbook's own wording. */
    public const DEPARTMENTS = [
        'العربية' => ['arabic', 'Arabic', 'Arabe'],
        'التلاوة والتجويد' => ['recitation', 'Recitation and Tajweed', 'Récitation et tajwid'],
        'الحفظ والمراجعة' => ['memorization', 'Memorization and Review', 'Mémorisation et révision'],
        'القراءات' => ['qiraat', 'Qira’at (Recitation Styles)', 'Qira’at (modes de récitation)'],
        'علوم القرآن والتدبر' => ['quran-sciences', 'Qur’an Sciences and Reflection', 'Sciences du Coran et méditation'],
        'القصص القرآني' => ['quran-stories', 'Qur’anic Stories', 'Récits coraniques'],
        'الحديث' => ['hadith', 'Hadith', 'Hadith'],
        'الفقه' => ['fiqh', 'Fiqh', 'Fiqh'],
    ];

    public function run(): void
    {
        $sort = 0;
        foreach (self::DEPARTMENTS as $ar => [$slug, $en, $fr]) {
            $department = Department::firstOrNew(['slug' => $slug]);
            $department->name = ['ar' => $ar, 'en' => $en, 'fr' => $fr];
            $department->sort = ++$sort;
            $department->save();
            \App\Models\Category::firstOrCreate(['department_id' => $department->id], ['slug' => $slug, 'name' => $department->getTranslations('name'), 'position' => $sort]);
        }
    }
}
