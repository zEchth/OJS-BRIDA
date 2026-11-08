<?php

namespace App\Http\Controllers\Manage;

use App\Http\Controllers\Controller;
use App\Models\Journal;
use App\Models\PublicationFlowStep;
use App\Services\JournalProvisioner;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class PublicationFlowController extends Controller
{
    public function edit(Journal $journal, JournalProvisioner $provisioner): View
    {
        $provisioner->resetPublicationFlow($journal, onlyIfEmpty: true);

        $steps = $journal->publicationFlowSteps()->get(['title', 'description', 'icon', 'color'])->values()->all();

        $iconSvgs = collect(PublicationFlowStep::ICONS)
            ->mapWithKeys(fn ($label, $name) => [$name => Blade::render('<x-icon name="'.$name.'" class="h-3.5 w-3.5" />')])
            ->all();

        return view('manage.publication-flow', compact('journal', 'steps', 'iconSvgs'));
    }

    public function update(Request $request, Journal $journal): RedirectResponse
    {
        $request->merge(['show_publication_flow' => $request->boolean('show_publication_flow')]);

        $data = $request->validate(
            [
                'show_publication_flow' => ['boolean'],
                'steps'                 => ['required', 'array', 'min:'.PublicationFlowStep::MIN_STEPS, 'max:'.PublicationFlowStep::MAX_STEPS],
                'steps.*.title'         => ['required', 'string', 'max:80'],
                'steps.*.description'   => ['nullable', 'string', 'max:300'],
                'steps.*.icon'          => ['required', Rule::in(array_keys(PublicationFlowStep::ICONS))],
                'steps.*.color'         => ['required', Rule::in(array_keys(PublicationFlowStep::COLORS))],
            ],
            [
                'steps.required' => 'Alur publikasi minimal punya '.PublicationFlowStep::MIN_STEPS.' langkah.',
                'steps.min'      => 'Alur publikasi minimal punya '.PublicationFlowStep::MIN_STEPS.' langkah.',
                'steps.max'      => 'Alur publikasi maksimal '.PublicationFlowStep::MAX_STEPS.' langkah.',
            ],
            ['steps.*.title' => 'judul langkah', 'steps.*.description' => 'deskripsi langkah', 'steps.*.icon' => 'ikon', 'steps.*.color' => 'warna']
        );

        DB::transaction(function () use ($journal, $data) {
            $journal->update(['show_publication_flow' => $data['show_publication_flow']]);

            $journal->publicationFlowSteps()->delete();

            foreach (array_values($data['steps']) as $i => $step) {
                $journal->publicationFlowSteps()->create([
                    'title'       => $step['title'],
                    'description' => $step['description'] ?? null,
                    'icon'        => $step['icon'],
                    'color'       => $step['color'],
                    'sort_order'  => $i + 1,
                ]);
            }
        });

        return redirect()->route('journal.manage.flow.edit', $journal)->with('status', 'Alur publikasi disimpan.');
    }

    public function reset(Journal $journal, JournalProvisioner $provisioner): RedirectResponse
    {
        $provisioner->resetPublicationFlow($journal);

        return redirect()->route('journal.manage.flow.edit', $journal)->with('status', 'Alur publikasi dikembalikan ke bawaan.');
    }
}
