<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Department;
use Illuminate\Database\Seeder;

class DepartmentSeeder extends Seeder
{
    /** Core Sharpefy Academy faculties & course tracks (en, ar, fr). */
    public const DEPARTMENTS = [
        'هندسة البرمجيات والويب' => ['software-engineering', 'Software & Web Engineering', 'Ingénierie Logicielle & Web', 'solar:code-circle-bold-duotone', '#6C63FF'],
        'الذكاء الاصطناعي وعلوم البيانات' => ['ai-data-science', 'AI & Data Science', 'IA & Data Science', 'solar:cpu-bolt-bold-duotone', '#00F5D4'],
        'تصميم المنتجات وتجربة المستخدم' => ['product-design', 'Product Design & UX', 'Design Produit & UX', 'solar:palette-bold-duotone', '#FF6584'],
        'الأعمال والقيادة الاستراتيجية' => ['business-leadership', 'Business & Leadership', 'Business & Leadership', 'solar:chart-square-bold-duotone', '#A855F7'],
        'التسويق الرقمي والنمو' => ['digital-marketing', 'Digital Marketing & Growth', 'Marketing Digital & Croissance', 'solar:graph-up-bold-duotone', '#38BDF8'],
        'السحابة والأمن السيبراني' => ['cloud-cybersecurity', 'Cloud, DevOps & Security', 'Cloud, DevOps & Sécurité', 'solar:shield-check-bold-duotone', '#34D399'],
        'المهارات المهنية والتنفيذية' => ['career-executive', 'Career & Executive Skills', 'Compétences Carrière & Exécutif', 'solar:diploma-verified-bold-duotone', '#F59E0B'],
    ];

    public function run(): void
    {
        $sort = 0;
        foreach (self::DEPARTMENTS as $ar => [$slug, $en, $fr, $icon, $color]) {
            $department = Department::firstOrNew(['slug' => $slug]);
            $department->name = ['ar' => $ar, 'en' => $en, 'fr' => $fr];
            $department->sort = ++$sort;
            $department->save();

            Category::updateOrCreate(
                ['department_id' => $department->id],
                [
                    'slug' => $slug,
                    'name' => $department->getTranslations('name'),
                    'icon_key' => $icon,
                    'colour' => $color,
                    'active' => true,
                    'show_on_home' => true,
                    'position' => $sort,
                ]
            );
        }
    }
}
