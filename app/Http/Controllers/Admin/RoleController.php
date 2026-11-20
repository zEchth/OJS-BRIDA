<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Role;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class RoleController extends Controller
{
    public function index(): View
    {
        $roles = Role::orderBy('id')->get();

        $counts = DB::table('user_journal_roles')
            ->selectRaw("role_id, SUM(status = 'active') as active, SUM(status = 'pending') as pending, SUM(status = 'inactive') as inactive")
            ->groupBy('role_id')
            ->get()
            ->keyBy('role_id');

        $descriptions = [
            'system_admin'   => 'Mengelola seluruh sistem: jurnal, pengguna, dan penetapan peran. Berlaku global.',
            'journal_admin'  => 'Mengelola satu jurnal: pengaturan, seksi, tenggat, pengguna, dan persetujuan peran.',
            'eic'            => 'Melakukan screening, menugaskan Section Editor, dan memutuskan naskah.',
            'section_editor' => 'Mengundang reviewer, mengevaluasi review, memberi rekomendasi ke EIC, dan memeriksa revisi.',
            'copy_editor'    => 'Menyunting naskah yang diterima sebelum masuk produksi.',
            'reviewer'       => 'Menelaah naskah dan memberi rekomendasi kepada editor.',
            'author'         => 'Mengirim naskah dan merevisinya.',
        ];

        return view('admin.roles.index', compact('roles', 'counts', 'descriptions'));
    }
}
