<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\InstructorProfile;
use App\Models\Lesson;
use App\Models\LessonFile;
use App\Models\Program;
use Illuminate\Support\Facades\Storage;

class CourseDiscoveryController extends Controller
{
    public function photo(string $locale, int $id)
    {
        $p = InstructorProfile::publiclyVisible()->findOrFail($id);
        abort_unless($p->derivative_path && Storage::disk('learning')->exists($p->derivative_path), 404);
        return response()->file(Storage::disk('learning')->path($p->derivative_path), ['Content-Type' => 'image/jpeg', 'Cache-Control' => 'private, no-store', 'X-Content-Type-Options' => 'nosniff']);
    }
}
