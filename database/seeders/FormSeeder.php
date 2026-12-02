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
            ['slug' => 'placement', 'kind' => 'placement', 'titles' => ['ar' => 'نموذج التوجيه', 'en' => 'Placement form', 'fr' => 'Formulaire d’orientation'], 'fields' => [
                $f('audience', 'select', ['لمن البرنامج؟', 'Who is the program for?', 'À qui est destiné le programme ?'], true, ['options' => $options([['adult', 'بالغ', 'Adult', 'Adulte'], ['child', 'طفل', 'Child', 'Enfant']])]),
                $f('age_group', 'text', ['الفئة العمرية', 'Age group', 'Tranche d’âge']),
                $f('goal', 'select', ['الهدف', 'Goal', 'Objectif'], true, ['options' => $options([['quran', 'القرآن الكريم', 'Qur’an', 'Coran'], ['arabic', 'اللغة العربية', 'Arabic', 'Arabe'], ['hadith', 'الحديث', 'Hadith', 'Hadith'], ['fiqh', 'الفقه', 'Fiqh', 'Fiqh'], ['other', 'أخرى', 'Other', 'Autre']])]),
                $f('other_goal', 'text', ['مساحة اختيارية', 'Optional detail', 'Précision facultative'], false, ['condition' => ['field' => 'goal', 'equals' => 'other']]),
                $f('level', 'text', ['مستوى تقريبي', 'Approximate level', 'Niveau approximatif']),
                $f('availability', 'long_text', ['أيام وأوقات متاحة', 'Available days and times', 'Jours et horaires disponibles']),
                $f('timezone', 'text', ['المنطقة الزمنية', 'Time zone', 'Fuseau horaire']),
                $f('name', 'text', ['اسم', 'Name', 'Nom']), $f('reply', 'email', ['وسيلة رد', 'Reply email', 'Courriel de réponse']),
                $f('learning_need', 'long_text', ['احتياج تعليمي يرغب في مشاركته', 'Learning need you wish to share', 'Besoin pédagogique à partager'], false),
            ]],
            ['slug' => 'contact', 'kind' => 'contact', 'titles' => ['ar' => 'تواصل معنا', 'en' => 'Contact us', 'fr' => 'Nous contacter'], 'fields' => [
                $f('name', 'text', ['اسم', 'Name', 'Nom']), $f('reply', 'email', ['وسيلة رد', 'Reply email', 'Courriel de réponse']), $f('message', 'long_text', ['الرسالة', 'Message', 'Message']),
            ]],
            ['slug' => 'supported-seat', 'kind' => 'support', 'titles' => ['ar' => 'طلب مقعد مدعوم', 'en' => 'Supported-seat request', 'fr' => 'Demande de place aidée'], 'fields' => [
                $f('program', 'text', ['برنامج مطلوب', 'Requested program', 'Programme souhaité']),
                $f('ability', 'text', ['قدرة دفع تقريبية اختيارية', 'Approximate ability to pay (optional)', 'Capacité de paiement approximative (facultatif)'], false),
                $f('need', 'long_text', ['شرح مختصر للحاجة', 'Brief explanation of need', 'Brève explication du besoin']),
                $f('reply', 'email', ['وسيلة رد', 'Reply email', 'Courriel de réponse']),
            ]],
        ];
        // Drafts until the owner supplies privacy wording, retention and approved response times.
        foreach ($definitions as $d) {
            if (! FormDefinition::where('slug', $d['slug'])->exists()) {
                $form = FormDefinition::create(array_intersect_key($d, array_flip(['slug', 'titles', 'fields'])));
                $form->forceFill(['kind' => $d['kind'], 'status' => 'draft'])->save();
            }
        }
    }
}
