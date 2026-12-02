<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Support\Facades\{DB, Validator};
use Illuminate\Support\Str;
use Illuminate\Validation\{Rule, ValidationException};

class UserCsvTransfer
{
    public function import(User $u, string $csv, bool $dryRun): array
    {
        abort_unless($u->staffCan('users.transfer'), 403);
        $fp = fopen('php://temp', 'r+'); fwrite($fp, preg_replace('/^\xEF\xBB\xBF/', '', $csv)); rewind($fp);
        if (fgetcsv($fp, 0, ',', '"', '') !== ['name', 'email', 'role', 'locale']) { fclose($fp); throw ValidationException::withMessages(['csv' => __('completeness.csv_header')]); }
        $rows = []; $errors = []; $seen = []; $line = 1;
        while (($row = fgetcsv($fp, 0, ',', '"', '')) !== false) {
            $line++;
            if ($line > 201) { fclose($fp); throw ValidationException::withMessages(['csv' => __('completeness.csv_limit')]); }
            if (count($row) !== 4) { $errors[] = ['row' => $line, 'fields' => ['columns']]; continue; }
            $data = array_combine(['name', 'email', 'role', 'locale'], $row); $data['email'] = mb_strtolower(trim($data['email']));
            $v = Validator::make($data, ['name' => ['required', 'string', 'max:120'], 'email' => ['required', 'email:rfc', 'max:255'], 'role' => ['required', Rule::in(['student', 'guardian', 'teacher'])], 'locale' => ['required', Rule::in(['ar', 'en', 'fr'])]]);
            $fields = array_keys($v->errors()->toArray());
            if (isset($seen[$data['email']])) $fields[] = 'email';
            $seen[$data['email']] = true;
            if ($fields) $errors[] = ['row' => $line, 'fields' => array_values(array_unique($fields))];
            $rows[] = ['row' => $line, 'data' => $data];
        }
        fclose($fp);
        if (! $rows && ! $errors) throw ValidationException::withMessages(['csv' => __('completeness.csv_empty')]);
        // One lookup for all emails; include soft-deleted records to avoid reviving old identities.
        $check = function () use ($rows, $errors) {
            $emails = array_column(array_column($rows, 'data'), 'email');
            $existing = DB::table('users')->whereIn(DB::raw('LOWER(email)'), $emails)->pluck('email')->map(fn ($e) => mb_strtolower($e))->all();
            foreach ($rows as $row) if (in_array($row['data']['email'], $existing, true)) $errors[] = ['row' => $row['row'], 'fields' => ['email']];
            return $errors;
        };
        if ($dryRun) { $errors = $check(); return ['dry_run' => true, 'rows' => $line - 1, 'valid' => $errors === [], 'errors' => $errors, 'created' => 0]; }
        return DB::transaction(function () use ($u, $rows, $check, $line) {
            SettingLock::lock(); $errors = $check();
            if ($errors) throw ValidationException::withMessages(['csv' => __('completeness.csv_invalid')]);
            foreach ($rows as $row) {
                $data = $row['data']; $new = User::create(['name' => $data['name'], 'email' => $data['email'], 'locale' => $data['locale'], 'password' => Str::random(64)]);
                $new->assignRole($data['role']); // Database default is pending; no approval/consent/password is fabricated.
            }
            activity('users')->causedBy($u)->withProperties(['count' => count($rows)])->event('users.imported')->log('users.imported');
            return ['dry_run' => false, 'rows' => $line - 1, 'valid' => true, 'errors' => [], 'created' => count($rows)];
        });
    }
}
