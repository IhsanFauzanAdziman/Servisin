<?php
// Penjelasan: Memeriksa hak akses peran sebelum permintaan diteruskan ke controller.


namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class EnsureRole
{
    // Penjelasan: Memeriksa peran akun sebelum meneruskan permintaan ke tahap berikutnya.
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        $user = Auth::user();

        if (! $user || ! in_array($user->role, $roles, true)) {
            abort(403, 'Akses tidak diizinkan untuk peran ini.');
        }

        if ($user->role === 'mekanik') {
            $profile = $user->mechanicProfile;
            if (! $profile || $profile->status === 'tidak_aktif') {
                abort(403, 'Akun mekanik belum aktif atau belum ditautkan.');
            }
        }

        return $next($request);
    }
}
