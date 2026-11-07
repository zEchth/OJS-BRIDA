<?php

namespace App\Http\Middleware;

use App\Models\UserNotification;
use App\Support\ActiveContext;
use App\Support\Navigation;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\View;
use Symfony\Component\HttpFoundation\Response;

class ShareActiveContext
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user) {
            $assignment = ActiveContext::resolve($user);

            // Pada halaman /j/{jurnal}/..., konteks mengikuti jurnal di URL bila pengguna punya peran di sana
            if (app()->bound('current_journal')) {
                $journal = app('current_journal');

                if ($assignment?->journal_id !== $journal->id) {
                    $forJournal = ActiveContext::forJournal($user, $journal);

                    if ($forJournal) {
                        session([ActiveContext::SESSION_KEY => $forJournal->id]);
                        $assignment = $forJournal;
                    }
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
}
