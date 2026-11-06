<?php

namespace App\Http\Controllers\Manage;

use App\Http\Controllers\Controller;
use App\Models\Journal;
use App\Models\JournalTemplate;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class TemplateController extends Controller
{
    /** Bahasa template yang bisa dipilih. */
    private const LANGUAGES = ['id' => 'Indonesia', 'en' => 'English'];

    public function index(Journal $journal): View
    {
        return view('manage.templates', [
            'journal'   => $journal,
            'templates' => $journal->templates()->with('manuscriptType')->get(),
            'types'     => $this->typeOptions($journal),
            'languages' => self::LANGUAGES,
        ]);
    }

    public function store(Request $request, Journal $journal): RedirectResponse
    {
        $data = $request->validate(
            $this->rules($journal, fileRequired: true),
            $this->messages(),
            $this->attributes()
        );

        JournalTemplate::create([
            'journal_id'         => $journal->id,
            'manuscript_type_id' => $data['manuscript_type_id'] ?? null,
            'label'              => $data['label'],
            'language'           => $data['language'] ?? null,
            'is_active'          => true,
        ] + JournalTemplate::storeUpload($journal, $request->file('file')));

        return redirect()
            ->route('journal.manage.templates.index', $journal)
            ->with('status', 'Template ditambahkan.');
    }

    public function edit(Journal $journal, JournalTemplate $template): View
    {
        return view('manage.template-edit', [
            'journal'   => $journal,
            'template'  => $template,
            'types'     => $this->typeOptions($journal),
            'languages' => self::LANGUAGES,
        ]);
    }

    public function update(Request $request, Journal $journal, JournalTemplate $template): RedirectResponse
    {
        $request->merge(['is_active' => $request->boolean('is_active')]);

        $data = $request->validate(
            $this->rules($journal, fileRequired: false) + ['is_active' => ['boolean']],
            $this->messages(),
            $this->attributes()
        );

        $attributes = [
            'manuscript_type_id' => $data['manuscript_type_id'] ?? null,
            'label'              => $data['label'],
            'language'           => $data['language'] ?? null,
            'is_active'          => $data['is_active'],
        ];

        $oldPath = null;

        if ($request->hasFile('file')) {
            $oldPath = [$template->disk, $template->storage_path];
            $attributes += JournalTemplate::storeUpload($journal, $request->file('file'));
        }

        $template->update($attributes);

        // Objek lama dihapus setelah baris diperbarui agar tidak ada baris yang menunjuk berkas hilang
        if ($oldPath) {
            Storage::disk($oldPath[0])->delete($oldPath[1]);
        }

        return redirect()
            ->route('journal.manage.templates.index', $journal)
            ->with('status', 'Template disimpan.');
    }

    public function destroy(Journal $journal, JournalTemplate $template): RedirectResponse
    {
        $template->delete();
        $template->deleteStoredFile();

        return redirect()
            ->route('journal.manage.templates.index', $journal)
            ->with('status', 'Template dihapus.');
    }

    /** Unduhan untuk staf jurnal, termasuk template nonaktif. */
    public function download(Journal $journal, JournalTemplate $template): StreamedResponse
    {
        return Storage::disk($template->disk)->download($template->storage_path, $template->file_name);
    }

    /**
     * @return array<string, mixed>
     */
    private function rules(Journal $journal, bool $fileRequired): array
    {
        return [
            'label'              => ['required', 'string', 'max:150'],
            'language'           => ['nullable', Rule::in(array_keys(self::LANGUAGES))],
            'manuscript_type_id' => ['nullable', Rule::exists('manuscript_types', 'id')->where('journal_id', $journal->id)],
            'file'               => [
                $fileRequired ? 'required' : 'nullable',
                'file',
                'mimes:'.implode(',', JournalTemplate::EXTENSIONS),
                'max:'.JournalTemplate::MAX_SIZE_KB,
            ],
        ];
    }

    /**
     * @return array<string, string>
     */
    private function messages(): array
    {
        return [
            'file.mimes' => 'Berkas harus berformat DOCX, DOC, ODT, RTF, atau PDF.',
            'file.max'   => 'Ukuran berkas maksimal 10 MB.',
        ];
    }

    /**
     * @return array<string, string>
     */
    private function attributes(): array
    {
        return ['label' => 'label', 'file' => 'berkas', 'language' => 'bahasa', 'manuscript_type_id' => 'jenis naskah'];
    }

    /**
     * @return array<int, string>
     */
    private function typeOptions(Journal $journal): array
    {
        return $journal->manuscriptTypes()->pluck('name', 'id')->all();
    }
}
