<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureClassAccess
{
    /** Batasi wali kelas pada kelas tanggung jawabnya sendiri. */
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user && $user->isHomeroom()) {
            $teacherId = $user->teacher?->id;
            $classId = $request->route('class') ?? $request->route('schoolClass') ?? $request->input('class_id');

            if ($classId) {
                $classId = is_object($classId) ? $classId->id : (int) $classId;
                $allowed = \App\Models\SchoolClass::where('id', $classId)
                    ->where('homeroom_teacher_id', $teacherId)
                    ->exists();

                abort_unless($allowed, 403, 'Kelas ini bukan tanggung jawab Anda.');
            }
        }

        return $next($request);
    }
}
