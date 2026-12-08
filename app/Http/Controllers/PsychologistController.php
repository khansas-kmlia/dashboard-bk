<?php

namespace App\Http\Controllers;

use App\Models\CounselingRecord;
use App\Models\CounselingSchedule;
use App\Models\PsychologistItem;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class PsychologistController extends Controller
{
    /**
     * Display the Master Pilihan Psikolog page (Super Admin only).
     */
    public function index(): View
    {
        $psychologists = PsychologistItem::allResolved();

        $counselorCounts = CounselingRecord::query()
            ->whereNotNull('counselor_name')
            ->selectRaw('counselor_name, count(*) as total')
            ->groupBy('counselor_name')
            ->pluck('total', 'counselor_name')
            ->all();

        $assistantCounts = CounselingRecord::query()
            ->whereNotNull('assistant_psychologist_name')
            ->selectRaw('assistant_psychologist_name, count(*) as total')
            ->groupBy('assistant_psychologist_name')
            ->pluck('total', 'assistant_psychologist_name')
            ->all();

        $caseCounts = [];
        foreach ($psychologists as $item) {
            $caseCounts[$item->name] = (int) ($counselorCounts[$item->name] ?? 0) + (int) ($assistantCounts[$item->name] ?? 0);
        }

        return view('psychologists.index', [
            'psychologists' => $psychologists,
            'caseCounts' => $caseCounts,
            'statusOptions' => PsychologistItem::statusOptions(),
            'specializationOptions' => PsychologistItem::specializationOptions(),
        ]);
    }

    /**
     * Store a newly created psychologist option.
     */
    public function store(Request $request): RedirectResponse
    {
        PsychologistItem::allResolved();

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:150', 'unique:psychologists,name'],
            'status' => ['nullable', 'string', Rule::in(PsychologistItem::statusOptions())],
            'description' => ['nullable', 'string', Rule::in(PsychologistItem::specializationOptions())],
        ], [
            'name.required' => 'Nama psikolog wajib diisi.',
            'name.unique' => 'Nama psikolog tersebut sudah terdaftar.',
        ]);

        $psychologist = PsychologistItem::create([
            'name' => $validated['name'],
            'status' => $validated['status'] ?? PsychologistItem::STATUS_PSIKOLOG,
            'description' => $validated['description'] ?? PsychologistItem::SPECIALIZATION_PSIKOLOG,
        ]);

        return redirect()
            ->route('psychologists.index')
            ->with('success', "Psikolog \"{$psychologist->name}\" berhasil ditambahkan.");
    }

    /**
     * Show the form for editing an existing psychologist (Super Admin only).
     */
    public function edit(PsychologistItem $psychologistItem): View
    {
        return view('psychologists.edit', [
            'psychologist' => $psychologistItem,
            'statusOptions' => PsychologistItem::statusOptions(),
            'specializationOptions' => PsychologistItem::specializationOptions(),
        ]);
    }

    /**
     * Update an existing psychologist and synchronize existing counseling records.
     */
    public function update(Request $request, PsychologistItem $psychologistItem): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:150', Rule::unique('psychologists', 'name')->ignore($psychologistItem->id)],
            'status' => ['nullable', 'string', Rule::in(PsychologistItem::statusOptions())],
            'description' => ['nullable', 'string', Rule::in(PsychologistItem::specializationOptions())],
        ], [
            'name.required' => 'Nama psikolog wajib diisi.',
            'name.unique' => 'Nama psikolog tersebut sudah digunakan.',
        ]);

        $oldName = $psychologistItem->name;
        $psychologistItem->update([
            'name' => $validated['name'],
            'status' => $validated['status'] ?? $psychologistItem->status ?? PsychologistItem::STATUS_PSIKOLOG,
            'description' => $validated['description'] ?? $psychologistItem->description ?? PsychologistItem::SPECIALIZATION_PSIKOLOG,
        ]);

        if ($oldName !== $validated['name']) {
            CounselingRecord::where('counselor_name', $oldName)->update(['counselor_name' => $validated['name']]);
            CounselingRecord::where('assistant_psychologist_name', $oldName)->update(['assistant_psychologist_name' => $validated['name']]);
            CounselingSchedule::where('counselor_name', $oldName)->update(['counselor_name' => $validated['name']]);
        }

        return redirect()
            ->route('psychologists.index')
            ->with('success', "Data psikolog \"{$psychologistItem->name}\" berhasil diperbarui.");
    }

    /**
     * Remove a psychologist if not currently assigned to any counseling record.
     */
    public function destroy(PsychologistItem $psychologistItem): RedirectResponse
    {
        $usageCount = CounselingRecord::where('counselor_name', $psychologistItem->name)->count()
            + CounselingRecord::where('assistant_psychologist_name', $psychologistItem->name)->count()
            + CounselingSchedule::where('counselor_name', $psychologistItem->name)->count();

        if ($usageCount > 0) {
            return redirect()
                ->route('psychologists.index')
                ->with('error', "Psikolog \"{$psychologistItem->name}\" tidak dapat dihapus karena tercatat pada {$usageCount} data konseling/jadwal.");
        }

        if (PsychologistItem::count() <= 1) {
            return redirect()
                ->route('psychologists.index')
                ->with('error', 'Minimal harus terdapat 1 pilihan psikolog aktif di dalam sistem.');
        }

        $name = $psychologistItem->name;
        $psychologistItem->delete();

        return redirect()
            ->route('psychologists.index')
            ->with('success', "Psikolog \"{$name}\" berhasil dihapus.");
    }
}
