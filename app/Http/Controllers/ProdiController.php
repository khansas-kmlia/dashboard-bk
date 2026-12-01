<?php

namespace App\Http\Controllers;

use App\Models\CounselingRecord;
use App\Models\Identity;
use App\Models\ProdiItem;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class ProdiController extends Controller
{
    /**
     * Display the Master Prodi management page (Super Admin only).
     */
    public function index(): View
    {
        $prodiItems = ProdiItem::allResolved();

        $identityCounts = Identity::query()
            ->whereNotNull('prodi')
            ->selectRaw('prodi, count(*) as total')
            ->groupBy('prodi')
            ->pluck('total', 'prodi')
            ->all();

        $caseCounts = CounselingRecord::query()
            ->whereNotNull('student_class')
            ->selectRaw('student_class, count(*) as total')
            ->groupBy('student_class')
            ->pluck('total', 'student_class')
            ->all();

        return view('prodi.index', [
            'prodiItems' => $prodiItems,
            'identityCounts' => $identityCounts,
            'caseCounts' => $caseCounts,
        ]);
    }

    /**
     * Store a newly created Prodi option.
     */
    public function store(Request $request): RedirectResponse
    {
        ProdiItem::allResolved();

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:100', 'unique:prodi_items,name'],
            'description' => ['nullable', 'string', 'max:255'],
        ], [
            'name.required' => 'Nama pilihan Prodi wajib diisi.',
            'name.unique' => 'Pilihan Prodi tersebut sudah terdaftar.',
        ]);

        $prodi = ProdiItem::create($validated);

        return redirect()
            ->route('prodi.index')
            ->with('success', "Pilihan Prodi \"{$prodi->name}\" berhasil ditambahkan.");
    }

    /**
     * Show the form for editing the specified Prodi option.
     */
    public function edit(ProdiItem $prodiItem): View
    {
        return view('prodi.edit', [
            'prodiItem' => $prodiItem,
        ]);
    }

    /**
     * Update an existing Prodi option and synchronize existing records.
     */
    public function update(Request $request, ProdiItem $prodiItem): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:100', Rule::unique('prodi_items', 'name')->ignore($prodiItem->id)],
            'description' => ['nullable', 'string', 'max:255'],
        ], [
            'name.required' => 'Nama pilihan Prodi wajib diisi.',
            'name.unique' => 'Nama pilihan Prodi tersebut sudah digunakan.',
        ]);

        $oldName = $prodiItem->name;
        $prodiItem->update($validated);

        if ($oldName !== $validated['name']) {
            Identity::where('prodi', $oldName)->update(['prodi' => $validated['name']]);
            CounselingRecord::where('student_class', $oldName)->update(['student_class' => $validated['name']]);
        }

        return redirect()
            ->route('prodi.index')
            ->with('success', "Pilihan Prodi \"{$prodiItem->name}\" berhasil diperbarui.");
    }

    /**
     * Remove the specified Prodi option if not in use.
     */
    public function destroy(ProdiItem $prodiItem): RedirectResponse
    {
        $identityUsage = Identity::where('prodi', $prodiItem->name)->count();
        $caseUsage = CounselingRecord::where('student_class', $prodiItem->name)->count();
        $totalUsage = $identityUsage + $caseUsage;

        if ($totalUsage > 0) {
            return redirect()
                ->route('prodi.index')
                ->with('error', "Prodi \"{$prodiItem->name}\" tidak dapat dihapus karena sedang digunakan pada {$identityUsage} data identitas dan {$caseUsage} data kasus.");
        }

        if (ProdiItem::count() <= 1) {
            return redirect()
                ->route('prodi.index')
                ->with('error', 'Minimal harus terdapat 1 pilihan Prodi aktif di dalam sistem.');
        }

        $name = $prodiItem->name;
        $prodiItem->delete();

        return redirect()
            ->route('prodi.index')
            ->with('success', "Pilihan Prodi \"{$name}\" berhasil dihapus.");
    }
}
