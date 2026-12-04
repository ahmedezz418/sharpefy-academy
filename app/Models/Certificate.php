<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Certificate extends Model
{
    protected $fillable = ['code', 'student_id', 'program_id', 'career_path_id', 'issued_by', 'kind', 'details', 'issued_at', 'student_display_name', 'program_display_name', 'pdf_path'];
    protected $hidden = ['pdf_path'];

    protected function casts(): array
    {
        return ['issued_at' => 'datetime', 'revoked_at' => 'datetime'];
    }

    public function student()
    {
        return $this->belongsTo(User::class, 'student_id');
    }

    public function program()
    {
        return $this->belongsTo(Program::class);
    }
}
