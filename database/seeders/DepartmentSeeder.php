<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Department;
use Illuminate\Database\Seeder;

class DepartmentSeeder extends Seeder
{
    /**
     * The 11 SHARPEFY Academy Pôles:
     * 4 open at launch (DAI, MKT, DSN, WEB) + 7 upcoming (Prochainement).
     */
    public const DEPARTMENTS = [
        // 4 Launch Pôles (Open)
        'DAI · البيانات والذكاء الاصطناعي' => ['dai', 'DAI · Data & AI', 'DAI · Data & IA', 'solar:cpu-bolt-bold-duotone', '#6C63FF', 'Open at launch · Orion Agent IA', 'Ouvert au lancement · Orion Agent IA', 'مفتوح عند الإطلاق · Orion Agent IA'],
        'MKT · التسويق والنمو' => ['mkt', 'MKT · Digital Marketing & Growth', 'MKT · Marketing digital & growth', 'solar:graph-up-bold-duotone', '#F59E0B', 'Open at launch · Mira Agent IA', 'Ouvert au lancement · Mira Agent IA', 'مفتوح عند الإطلاق · Mira Agent IA'],
        'DSN · التصميم والمنتج' => ['dsn', 'DSN · Design Systems & Branding', 'DSN · Design systems & branding', 'solar:palette-bold-duotone', '#FF6584', 'Open at launch · Lyra Agent IA', 'Ouvert au lancement · Lyra Agent IA', 'مفتوح عند الإطلاق · Lyra Agent IA'],
        'WEB · تطوير الويب والسحابة' => ['web', 'WEB · Web & Digital Ecosystems', 'WEB · Web & écosystèmes digitaux', 'solar:code-circle-bold-duotone', '#00F5D4', 'Open at launch · Atlas Agent IA', 'Ouvert au lancement · Atlas Agent IA', 'مفتوح عند الإطلاق · Atlas Agent IA'],

        // 7 Upcoming Pôles (Prochainement)
        'CYB · الأمن السيبراني (قريباً)' => ['cyb', 'CYB · Cybersecurity (Coming Soon)', 'CYB · Cybersécurité (Prochainement)', 'solar:shield-check-bold-duotone', '#34D399', 'Coming soon · Aegis Agent IA', 'Prochainement · Aegis Agent IA', 'قريباً · Aegis Agent IA'],
        'SAS · البرمجيات المهنية و SaaS (قريباً)' => ['sas', 'SAS · Business Software & SaaS (Coming Soon)', 'SAS · Logiciels métier & SaaS (Prochainement)', 'solar:wallet-bold-duotone', '#38BDF8', 'Coming soon · Vega Agent IA', 'Prochainement · Vega Agent IA', 'قريباً · Vega Agent IA'],
        'MOB · تطبيقات الهاتف (قريباً)' => ['mob', 'MOB · Mobile Ecosystems (Coming Soon)', 'MOB · Écosystèmes mobiles (Prochainement)', 'solar:widget-5-bold-duotone', '#A855F7', 'Coming soon · Nova Agent IA', 'Prochainement · Nova Agent IA', 'قريباً · Nova Agent IA'],
        'CLD · السحابة والبنية التحتية (قريباً)' => ['cld', 'CLD · Cloud & Infrastructure (Coming Soon)', 'CLD · Cloud & infrastructure (Prochainement)', 'solar:chat-round-dots-bold-duotone', '#FB7185', 'Coming soon · Altair Agent IA', 'Prochainement · Altair Agent IA', 'قريباً · Altair Agent IA'],
        'TRF · الاستشارات والتحول الرقمي (قريباً)' => ['trf', 'TRF · Consulting & Digital Transformation (Coming Soon)', 'TRF · Conseil & transformation digitale (Prochainement)', 'solar:users-group-rounded-bold-duotone', '#818CF8', 'Coming soon · Polaris Agent IA', 'Prochainement · Polaris Agent IA', 'قريباً · Polaris Agent IA'],
        'CAR · المسارات والمهارات المهنية (قريباً)' => ['car', 'CAR · Careers & Professional Skills (Coming Soon)', 'CAR · Carrières & compétences pro (Prochainement)', 'solar:chart-square-bold-duotone', '#FBBF24', 'Coming soon · Deneb Agent IA', 'Prochainement · Deneb Agent IA', 'قريباً · Deneb Agent IA'],
        'OPS · التشغيل والموثوقية والدعم (قريباً)' => ['ops', 'OPS · Operations, Reliability & Support (Coming Soon)', 'OPS · Exploitation, fiabilité & support (Prochainement)', 'solar:bolt-bold-duotone', '#2DD4BF', 'Coming soon · Sirius Agent IA', 'Prochainement · Sirius Agent IA', 'قريباً · Sirius Agent IA'],
    ];

    public function run(): void
    {
        $validSlugs = [];
        $sort = 0;
        foreach (self::DEPARTMENTS as $ar => [$slug, $en, $fr, $icon, $color, $descEn, $descFr, $descAr]) {
            $validSlugs[] = $slug;
            $department = Department::firstOrNew(['slug' => $slug]);
            $department->name = ['ar' => $ar, 'en' => $en, 'fr' => $fr];
            $department->sort = ++$sort;
            $department->save();

            Category::updateOrCreate(
                ['department_id' => $department->id],
                [
                    'slug' => $slug,
                    'name' => $department->getTranslations('name'),
                    'description' => ['en' => $descEn, 'fr' => $descFr, 'ar' => $descAr],
                    'icon_key' => $icon,
                    'colour' => $color,
                    'active' => true,
                    'show_on_home' => true,
                    'position' => $sort,
                ]
            );
        }

        // Hide any old non-Pôle categories so only the 11 Pôles appear on the public site
        Category::whereNotIn('slug', $validSlugs)->update(['active' => false, 'show_on_home' => false]);
    }
}
