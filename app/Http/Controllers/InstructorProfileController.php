<?php

namespace App\Http\Controllers;

use App\Geocoding\Geocoder;
use App\Http\Requests\InstructorProfileRequest;
use App\Models\InstructorProfile;
use App\Services\DiscoveryImages;
use App\Services\InstructorProfiles;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class InstructorProfileController extends Controller
{
    private function data(?InstructorProfile $p): array
    {
        return ['profile' => $p, 'incomplete' => app(InstructorProfiles::class)->incomplete($p)];
    }
    public function show(Request $r)
    {
        Gate::authorize('create', InstructorProfile::class);
        return response()->json($this->data(InstructorProfile::where('user_id', $r->user()->id)->first()))->header('Cache-Control', 'no-store');
    }
    public function save(InstructorProfileRequest $r, InstructorProfiles $s) { return response()->json($this->data($s->save($r->user(), $r->validated()))); }
    public function photo(InstructorProfileRequest $r, DiscoveryImages $images)
    {
        $p = InstructorProfile::where('user_id', $r->user()->id)->firstOrFail();
        return response()->json($this->data($images->profile($r->user(), $p, $r->file('photo'))));
    }
    public function cities(Request $r, Geocoder $g)
    {
        Gate::authorize('create', InstructorProfile::class);
        $d = $r->validate(['q' => ['nullable', 'string', 'max:80'], 'country' => ['nullable', 'regex:/^[A-Z]{2}$/']]);
        return response()->json(['cities' => $g->search($d['q'] ?? '', $d['country'] ?? null)]);
    }
    public function index(Request $r)
    {
        Gate::authorize('viewAny', InstructorProfile::class);
        $d = $r->validate(['page' => ['nullable', 'integer', 'min:1', 'max:10000']]);
        return \App\Support\AdminScreen::respond($r, 'InstructorProfiles', InstructorProfile::orderBy('id')->paginate(20), ['moderate' => $r->user()->can('moderate', new InstructorProfile)]);
    }
    public function moderate(InstructorProfileRequest $r, InstructorProfile $profile, InstructorProfiles $s) { return response()->json($this->data($s->moderate($r->user(), $profile, $r->validated('action')))); }
}
