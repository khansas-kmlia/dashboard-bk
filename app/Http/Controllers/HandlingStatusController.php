<?php

namespace App\Http\Controllers;

use App\Models\CaseStatusItem;
use App\Models\CounselingRecord;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class HandlingStatusController extends Controller
{
    /**
     * Display the Master Status Penanganan page (Super Admin only).
     */
    public function index(): View
    {
        $statuses = CaseStatusItem::allResolved();

        $caseCounts = CounselingRecord::query()
            ->selectRaw('status, count(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status')
            ->all();

        return view('statuses.index', [
            'statuses' => $statuses,
            'caseCounts' => $caseCounts,
            'colorThemes' => CaseStatusItem::colorThemes(),
        ]);
    }

    /**
     * Store a newly created handling status.
     */
    public function store(Request $request): RedirectResponse
    {
        CaseStatusItem::allResolved();

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:100', 'unique:case_statuses,name'],
            'color' => ['required', Rule::in(array_keys(CaseStatusItem::colorThemes()))],
            'description' => ['nullable', 'string', 'max:255'],
        ], [
            'name.required' => 'Nama status penanganan wajib diisi.',
            'name.unique' => 'Nama status penanganan tersebut sudah terdaftar.',
        ]);

        $status = CaseStatusItem::create($validated);

        return redirect()
            ->route('statuses.index')
            ->with('success', "Status penanganan \"{$status->name}\" berhasil ditambahkan.");
    }

    /**
     * Update an existing handling status and sync counseling records.
     */
    public function update(Request $request, CaseStatusItem $caseStatusItem): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:100', Rule::unique('case_statuses', 'name')->ignore($caseStatusItem->id)],
            'color' => ['required', Rule::in(array_keys(CaseStatusItem::colorThemes()))],
            'description' => ['nullable', 'string', 'max:255'],
        ], [
            'name.required' => 'Nama status penanganan wajib diisi.',
            'name.unique' => 'Nama status penanganan tersebut sudah digunakan.',
        ]);

        $oldName = $caseStatusItem->name;
        $caseStatusItem->update($validated);

        if ($oldName !== $validated['name']) {
            CounselingRecord::where('status', $oldName)->update(['status' => $validated['name']]);
        }

        return redirect()
            ->route('statuses.index')
            ->with('success', "Status penanganan \"{$caseStatusItem->name}\" berhasil diperbarui.");
    }

    /**
     * Remove a handling status if not in use.
     */
    public function destroy(CaseStatusItem $caseStatusItem): RedirectResponse
    {
        $usageCount = CounselingRecord::where('status', $caseStatusItem->name)->count();

        if ($usageCount > 0) {
            return redirect()
                ->route('statuses.index')
                ->with('error', "Status \"{$caseStatusItem->name}\" tidak dapat dihapus karena sedang digunakan oleh {$usageCount} data kasus.");
        }

        if (CaseStatusItem::count() <= 1) {
            return redirect()
                ->route('statuses.index')
                ->with('error', 'Minimal harus terdapat 1 status penanganan aktif di dalam sistem.');
        }

        $name = $caseStatusItem->name;
        $caseStatusItem->delete();

        return redirect()
            ->route('statuses.index')
            ->with('success', "Status penanganan \"{$name}\" berhasil dihapus.");
    }
}
