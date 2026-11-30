<?php

namespace App\Http\Middleware;

use App\Enums\RoleSlug;
use App\Models\UserNotification;
use App\Support\ActiveContext;
use App\Support\Navigation;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\View;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Response;

class ShareActiveContext
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user) {
            $assignment = ActiveContext::resolve($user);

            // Konteks mengikuti halaman yang dibuka (misalnya dari notifikasi): peran dan, di /j/{jurnal}/..., jurnalnya
            $roles = $this->pageRoles($request);

            if ($roles !== []) {
                $journal    = app()->bound('current_journal') ? app('current_journal') : null;
                $assignment = ActiveContext::forPage($user, $assignment, $roles, $journal);

                if ($assignment) {
                    session([ActiveContext::SESSION_KEY => $assignment->id]);
                }
            }

            $unread = UserNotification::where('user_id', $user->id)
                ->where('is_read', false)
                ->count();

            View::share([
                'activeAssignment' => $assignment,
                'myAssignments'    => ActiveContext::switchable($user->activeAssignments()),
                'unreadCount'      => $unread,
                'navItems'         => Navigation::for($assignment, $unread),
            ]);
        }

        return $next($request);
    }

    /**
     * Peran yang membuka halaman ini: irisan semua middleware `role:` pada route-nya. Halaman Author tidak memakai
     * middleware itu (kepemilikan naskah lewat Policy) sehingga dikenali dari nama route. Daftar kosong = halaman
     * umum (dasbor, notifikasi, pengaturan akun) yang tidak mengubah peran aktif.
     *
     * @return list<RoleSlug>
     */
    private function pageRoles(Request $request): array
    {
        if ($request->routeIs('submissions.*', 'wizard.*')) {
            return [RoleSlug::Author];
        }

        $groups = collect($request->route()?->gatherMiddleware())
            ->filter(fn ($middleware) => is_string($middleware) && str_starts_with($middleware, 'role:'))
            ->map(fn (string $middleware) => explode(',', Str::after($middleware, 'role:')))
            ->values();

        if ($groups->isEmpty()) {
            return [];
        }

        $allowed = $groups->reduce(fn (array $carry, array $roles) => array_intersect($carry, $roles), $groups->first());

        return array_values(array_map(RoleSlug::from(...), $allowed));
    }
}
