<?php

namespace App\Http\Controllers\Manage;

use App\Http\Controllers\Controller;
use App\Models\Journal;
use App\Models\ManuscriptType;
use App\Models\Section;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class StructureController extends Controller
{
    public function index(Journal $journal): View
    {
        $sections = Section::where('journal_id', $journal->id)->with('editors')->orderBy('name')->get();
        $types    = ManuscriptType::where('journal_id', $journal->id)->orderBy('name')->get();

        // Jumlah naskah per seksi dan per jenis (untuk menjelaskan mengapa sebuah item tidak bisa dihapus)
        $sectionUsage = DB::table('submissions')
            ->where('journal_id', $journal->id)
            ->groupBy('section_id')
            ->selectRaw('section_id, count(*) as total')
            ->pluck('total', 'section_id');

        $typeUsage = DB::table('submissions')
            ->where('journal_id', $journal->id)
            ->groupBy('manuscript_type_id')
            ->selectRaw('manuscript_type_id, count(*) as total')
            ->pluck('total', 'manuscript_type_id');

        return view('manage.structure', compact('journal', 'sections', 'types', 'sectionUsage', 'typeUsage'));
    }
}