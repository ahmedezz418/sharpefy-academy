<?php

namespace Database\Seeders;

use App\Models\CareerPath;
use App\Models\Category;
use App\Models\Department;
use App\Models\Program;
use App\Models\Specialty;
use Illuminate\Database\Seeder;

class SharpefyLaunchSeeder extends Seeder
{
    public function run(): void
    {
        $this->call(DepartmentSeeder::class);
        $data = json_decode(file_get_contents(database_path('data/sharpefy-registry.json')), true, flags: JSON_THROW_ON_ERROR);
        foreach ($data['specialties'] as $hub => $specialties) {
            $department = Department::where('slug', strtolower($hub))->firstOrFail();
            foreach ($specialties as $code => $name) {
                $english=$data['specialties_en'][$hub][$code];
                $specialty=Specialty::firstOrCreate(['department_id' => $department->id, 'code' => $code], ['name' => ['fr' => $name, 'en' => $english, 'ar' => $name]]);
                if($specialty->getTranslation('name','en',false)===$name){$specialty->setTranslation('name','en',$english);$specialty->save();}
            }
        }
        foreach ($data['programmes'] as [$code,$fr,$en,$wave]) {
            [$hub,$specialty,$type,$level] = explode('-', $code);
            $department = Department::where('slug', strtolower($hub))->firstOrFail();
            $p = Program::firstOrNew(['code' => $code]);
            if ($p->exists) {
                continue;
            } // Preserve all editorial changes and publication decisions.
            $p->fill(['slug' => strtolower($code), 'department_id' => $department->id, 'category_id' => Category::where('slug', strtolower($hub))->value('id'),
                'title' => ['fr' => $fr, 'en' => $en], 'level' => substr($level, 0, 1), 'weeks' => match (substr($level, 0, 1)) {
                    'F' => $type === 'I' ? 2 : 3,'P' => 4,'E' => 6,'X' => 2
                },
                'sessions_count' => 1, 'minutes_per_session' => 30]);
            $p->specialty_id = Specialty::where('department_id', $department->id)->where('code', $specialty)->value('id');
            $p->programme_type = $type === 'I' ? 'Insight' : 'Skill';
            $p->price_cents = match (substr($level, 0, 1)) {
                'F' => 2900,'P' => 4900,'E' => 7900,'X' => 9900
            };
            $p->membership_tier = $type === 'I' ? 1 : 2;
            $p->opening_at = $wave ? '2026-12-26 00:00:00' : null;
            $p->save(); // Remains draft until content is supplied and a human approves it.
        }
        foreach ($data['paths'] as [$code,$fr,$en]) {
            $programs = match ($code) {
                'DAI-AUT-C-E0001' => array_column(array_filter($data['programmes'], fn ($p) => str_starts_with($p[0], 'DAI-')), 0),
                'MKT-STR-C-P0001' => ['MKT-STR-I-F0001', 'MKT-SOC-S-F0001', 'MKT-ADS-S-P0001', 'DSN-BRD-S-F0001', 'WEB-FE-S-F0001'],
                default => [],
            };
            CareerPath::firstOrCreate(['code' => $code], ['name' => ['fr' => $fr, 'en' => $en], 'program_codes' => $programs, 'start_level' => 'F', 'end_level' => substr(explode('-', $code)[3], 0, 1)]);
        }
    }
}
