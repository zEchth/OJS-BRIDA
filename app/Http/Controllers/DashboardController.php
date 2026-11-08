<?php

namespace App\Http\Controllers;

use App\Services\DashboardData;
use App\Support\ActiveContext;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    /** Author tidak punya dasbor: ringkasannya ada di halaman Naskah. */
    public function __invoke(Request $request): View|RedirectResponse
    {
        $user       = $request->user();
        $assignment = ActiveContext::resolve($user);

        if (! $assignment) {
            return view('dashboard.no-role');
        }

        if ($assignment->role->slug === 'author') {
            return redirect()->route('submissions.index');
        }

        [$view, $data] = (new DashboardData($user, $assignment))->build();

        return view($view, $data);
    }
}
