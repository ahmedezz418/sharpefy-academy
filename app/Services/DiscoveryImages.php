<?php

namespace App\Services;

use App\Models\Category;
use App\Models\InstructorProfile;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class DiscoveryImages
{
    private function derivative(UploadedFile $file): string
    {
        $image = @imagecreatefromstring(file_get_contents($file->getPathname()));
        if (! $image) throw ValidationException::withMessages(['photo' => __('learning.invalid_file')]);
        $width = imagesx($image); $height = imagesy($image);
        $scale = min(1, 640 / max($width, $height));
        $canvas = imagecreatetruecolor(max(1, (int) ($width * $scale)), max(1, (int) ($height * $scale)));
        imagefill($canvas, 0, 0, imagecolorallocate($canvas, 255, 255, 255));
        imagecopyresampled($canvas, $image, 0, 0, 0, 0, imagesx($canvas), imagesy($canvas), $width, $height);
        ob_start(); imagejpeg($canvas, null, 85); $bytes = ob_get_clean();
        imagedestroy($image); imagedestroy($canvas);
        $path = 'discovery/derivatives/'.Str::uuid().'.jpg';
        Storage::disk('learning')->put($path, $bytes);
        return $path;
    }

    public function profile(User $actor, InstructorProfile $p, UploadedFile $file): InstructorProfile
    {
        Gate::forUser($actor)->authorize('update', $p);
        $path = $this->derivative($file);
        $original = $file->store('discovery/originals', 'learning');
        try {
            return DB::transaction(function () use ($p, $path, $original, $actor) {
                $p = InstructorProfile::whereKey($p->id)->lockForUpdate()->firstOrFail();
                $old = array_filter([$p->photo_path, $p->derivative_path]);
                $p->photo_path = $original; $p->derivative_path = $path;
                $p->approved_at = null; $p->approved_by = null; $p->visibility = 'hidden'; $p->save();
                DB::afterCommit(fn () => Storage::disk('learning')->delete($old));
                activity('instructors')->causedBy($actor)->performedOn($p)->event('profile.photo')->log('profile.photo');
                return $p;
            });
        } catch (\Throwable $e) { Storage::disk('learning')->delete([$path, $original]); throw $e; }
    }

    public function category(Category $c, UploadedFile $file): void
    {
        $path = $this->derivative($file);
        try {
            DB::transaction(function () use ($c, $path) {
                $c = Category::whereKey($c->id)->lockForUpdate()->firstOrFail();
                $old = $c->image_path; $c->image_path = $path; $c->save();
                if ($old) DB::afterCommit(fn () => Storage::disk('learning')->delete($old));
            });
        } catch (\Throwable $e) { Storage::disk('learning')->delete($path); throw $e; }
    }
}
