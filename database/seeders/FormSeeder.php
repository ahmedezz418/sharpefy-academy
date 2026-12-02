<?php

namespace Database\Seeders;

use App\Models\FormDefinition;
use Illuminate\Database\Seeder;

class FormSeeder extends Seeder
{
    private function field(string $key, string $type, array $labels, bool $required = true, array $extra = []): array
    {
        return ['key' => $key, 'type' => $type, 'labels' => array_combine(['ar', 'en', 'fr'], $labels), 'required' => $required] + $extra;
    }

    public function run(): void
    {
        $f = fn (...$args) => $this->field(...$args);
        $options = fn ($rows) => array_map(fn ($r) => ['value' => $r[0], 'labels' => array_combine(['ar', 'en', 'fr'], array_slice($r, 1))], $rows);
        $definitions = [
            ['slug' => 'placement', 'kind' => 'placement', 'titles' => ['ar' => 'توجيه المسار المهني', 'en' => 'Career Track Guidance', 'fr' => 'Orientation de parcours'], 'fields' => [
                $f('audience', 'select', ['الفئة', 'Learner profile', 'Profil'], true, ['options' => $options([['professional', 'متعلم / محترف', 'Professional / Adult', 'Professionnel / Adulte'], ['student', 'طالب جامعي / ناشئ', 'University / Youth', 'Étudiant / Jeune']])]),
                $f('age_group', 'text', ['الخبرة الحالية', 'Current role or background', 'Expérience actuelle']),
                $f('goal', 'select', ['المسار المطلوب', 'Target Track', 'Filière souhaitée'], true, ['options' => $options([
                    ['software', 'هندسة البرمجيات والويب', 'Software & Web Engineering', 'Ingénierie Logicielle & Web'],
                    ['ai', 'الذكاء الاصطناعي وعلوم البيانات', 'AI & Data Science', 'IA & Data Science'],
                    ['design', 'تصميم المنتجات وتجربة المستخدم', 'Product Design & UX', 'Design Produit & UX'],
                    ['business', 'الأعمال والقيادة الاستراتيجية', 'Business & Leadership', 'Business & Leadership'],
                    ['marketing', 'التسويق الرقمي والنمو', 'Digital Marketing & Growth', 'Marketing Digital & Croissance'],
                    ['other', 'أخرى', 'Other', 'Autre'],
                ])]),
                $f('other_goal', 'text', ['تفاصيل إضافية', 'Optional detail', 'Précision facultative'], false, ['condition' => ['field' => 'goal', 'equals' => 'other']]),
                $f('level', 'text', ['المستوى الحالي', 'Current skill level', 'Niveau actuel']),
                $f('availability', 'long_text', ['الأيام والأوقات المتاحة', 'Preferred cohort schedule', 'Jours et horaires disponibles']),
                $f('timezone', 'text', ['المنطقة الزمنية', 'Time zone', 'Fuseau horaire']),
                $f('name', 'text', ['الاسم الكامل', 'Full name', 'Nom complet']),
                $f('reply', 'email', ['البريد الإلكتروني', 'Email address', 'Adresse e-mail']),
                $f('learning_need', 'long_text', ['أهدافك المهنية أو أسئلتك', 'Career goals or questions', 'Objectifs professionnels ou questions'], false),
            ]],
            ['slug' => 'contact', 'kind' => 'contact', 'titles' => ['ar' => 'تواصل مع أكاديمية شاربفاي', 'en' => 'Contact Sharpefy Academy', 'fr' => 'Contacter Sharpefy Academy'], 'fields' => [
                $f('name', 'text', ['الاسم الكامل', 'Full name', 'Nom complet']),
                $f('reply', 'email', ['البريد الإلكتروني', 'Email address', 'Adresse e-mail']),
                $f('message', 'long_text', ['الرسالة', 'Message', 'Message']),
            ]],
            ['slug' => 'supported-seat', 'kind' => 'support', 'titles' => ['ar' => 'طلب منحة أو دعم دراسي', 'en' => 'Scholarship & Tuition Support', 'fr' => 'Demande de bourse'], 'fields' => [
                $f('program', 'text', ['البرنامج المطلوب', 'Requested course or track', 'Programme souhaité']),
                $f('ability', 'text', ['الميزانية المتاحة (اختياري)', 'Estimated budget (optional)', 'Budget estimé (facultatif)'], false),
                $f('need', 'long_text', ['نبذة عن أهدافك وطلب الدعم', 'Brief statement of goals & need', 'Brève présentation de vos objectifs']),
                $f('reply', 'email', ['البريد الإلكتروني', 'Email address', 'Adresse e-mail']),
            ]],
        ];

        foreach ($definitions as $d) {
            $form = FormDefinition::updateOrCreate(
                ['slug' => $d['slug']],
                array_intersect_key($d, array_flip(['titles', 'fields']))
            );
            $form->forceFill(['kind' => $d['kind'], 'status' => 'published'])->save();
        }
    }
}
