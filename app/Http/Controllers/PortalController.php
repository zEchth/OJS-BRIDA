<?php

namespace App\Http\Controllers;

use App\Models\Journal;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PortalController extends Controller
{
    public function index(Request $request): View
    {
        $type = $request->query('type');
        $type = in_array($type, ['jurnal', 'artikel', 'penulis'], true) ? $type : 'jurnal';

        $q    = trim((string) $request->query('q', ''));
        $sort = $request->query('sort') === 'terbaru' ? 'terbaru' : 'relevan';

        $journals = null;

        // Pencarian artikel & penulis aktif di Fase 8 (setelah ada artikel terbit)
        if ($type === 'jurnal' && $q !== '') {
            $escaped = addcslashes($q, '%_\\');
            $like    = '%'.$escaped.'%';

            $journals = Journal::active()
                ->where(function ($where) use ($like) {
                    $where->where('name', 'like', $like)
                        ->orWhere('abbreviation', 'like', $like)
                        ->orWhere('publisher', 'like', $like);
                })
                ->when(
                    $sort === 'terbaru',
                    fn ($query) => $query->latest(),
                    fn ($query) => $query->orderByRaw('(name LIKE ?) DESC, name ASC', [$escaped.'%'])
                )
                ->paginate(6)
                ->withQueryString();
        }

        return view('public.portal', compact('type', 'q', 'sort', 'journals'));
    }
}