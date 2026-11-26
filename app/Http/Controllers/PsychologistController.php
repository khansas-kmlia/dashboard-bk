<?php

namespace App\Http\Controllers;

use App\Models\CounselingRecord;
use App\Models\PsychologistItem;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class PsychologistController extends Controller
{
    /**
     * Display the unified Master Pilihan Psikolog & Asisten Psikolog page (Super Admin only).
     */
    public function index(Request $request): View
    {
        $allPsychologists = PsychologistItem::allResolved();
        $selectedStatus = $request->string('status')->trim()->toString();

        $psychologists = in_array($selectedStatus, PsychologistItem::statuses(), true)
            ? $allPsychologists->filter(fn (PsychologistItem $item): bool => $item->status === $selectedStatus)->values()
            : $allPsychologists;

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
        foreach ($allPsychologists as $item) {
            $caseCounts[$item->name] = $item->status === PsychologistItem::STATUS_ASISTEN_PSIKOLOG
                ? (int) ($assistantCounts[$item->name] ?? 0) + (int) ($counselorCounts[$item->name] ?? 0)
                : (int) ($counselorCounts[$item->name] ?? 0) + (int) ($assistantCounts[$item->name] ?? 0);
        }

        $totalPsikolog = $allPsychologists->where('status', PsychologistItem::STATUS_PSIKOLOG)->count();
        $totalAsisten = $allPsychologists->where('status', PsychologistItem::STATUS_ASISTEN_PSIKOLOG)->count();

        return view('psychologists.index', [
            'psychologists' => $psychologists,
            'allCount' => $allPsychologists->count(),
            'totalPsikolog' => $totalPsikolog,
            'totalAsisten' => $totalAsisten,
            'selectedStatus' => $selectedStatus,
            'statuses' => PsychologistItem::statuses(),
            'caseCounts' => $caseCounts,
        ]);
    }

    /**
     * Store a newly created psychologist or assistant psychologist option.
     */
    public function store(Request $request): RedirectResponse
    {
        PsychologistItem::allResolved();

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:150', 'unique:psychologists,name'],
            'status' => ['required', 'string', Rule::in(PsychologistItem::statuses())],
            'description' => ['nullable', 'string', 'max:255'],
        ], [
            'name.required' => 'Nama psikolog / asisten wajib diisi.',
            'name.unique' => 'Nama tersebut sudah terdaftar pada Master Psikolog.',
            'status.required' => 'Status personil wajib dipilih.',
            'status.in' => 'Status personil harus Psikolog atau Asisten Psikolog.',
        ]);

        $psychologist = PsychologistItem::create($validated);

        return redirect()
            ->route('psychologists.index')
            ->with('success', "{$psychologist->status} \"{$psychologist->name}\" berhasil ditambahkan.");
    }

    /**
     * Show the form for editing an existing psychologist or assistant psychologist (Super Admin only).
     */
    public function edit(PsychologistItem $psychologistItem): View
    {
        return view('psychologists.edit', [
            'psychologist' => $psychologistItem,
            'statuses' => PsychologistItem::statuses(),
        ]);
    }

    /**
     * Update an existing entry and synchronize existing counseling records.
     */
    public function update(Request $request, PsychologistItem $psychologistItem): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:150', Rule::unique('psychologists', 'name')->ignore($psychologistItem->id)],
            'status' => ['required', 'string', Rule::in(PsychologistItem::statuses())],
            'description' => ['nullable', 'string', 'max:255'],
        ], [
            'name.required' => 'Nama psikolog / asisten wajib diisi.',
            'name.unique' => 'Nama tersebut sudah digunakan.',
            'status.required' => 'Status personil wajib dipilih.',
            'status.in' => 'Status personil harus Psikolog atau Asisten Psikolog.',
        ]);

        $oldName = $psychologistItem->name;
        $psychologistItem->update($validated);

        if ($oldName !== $validated['name']) {
            CounselingRecord::where('counselor_name', $oldName)->update(['counselor_name' => $validated['name']]);
            CounselingRecord::where('assistant_psychologist_name', $oldName)->update(['assistant_psychologist_name' => $validated['name']]);
        }

        return redirect()
            ->route('psychologists.index')
            ->with('success', "Data {$psychologistItem->status} \"{$psychologistItem->name}\" berhasil diperbarui.");
    }

    /**
     * Remove an entry if not currently assigned to any counseling record.
     */
    public function destroy(PsychologistItem $psychologistItem): RedirectResponse
    {
        $usageCount = CounselingRecord::where('counselor_name', $psychologistItem->name)->count()
            + CounselingRecord::where('assistant_psychologist_name', $psychologistItem->name)->count();

        if ($usageCount > 0) {
            return redirect()
                ->route('psychologists.index')
                ->with('error', "{$psychologistItem->status} \"{$psychologistItem->name}\" tidak dapat dihapus karena tercatat pada {$usageCount} data kasus.");
        }

        if ($psychologistItem->status === PsychologistItem::STATUS_PSIKOLOG
            && PsychologistItem::where('status', PsychologistItem::STATUS_PSIKOLOG)->count() <= 1) {
            return redirect()
                ->route('psychologists.index')
                ->with('error', 'Minimal harus terdapat 1 personil berstatus Psikolog aktif di dalam sistem.');
        }

        $name = $psychologistItem->name;
        $status = $psychologistItem->status;
        $psychologistItem->delete();

        return redirect()
            ->route('psychologists.index')
            ->with('success', "{$status} \"{$name}\" berhasil dihapus.");
    }
}
