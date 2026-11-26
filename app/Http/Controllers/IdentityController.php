<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreIdentityRequest;
use App\Models\Identity;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class IdentityController extends Controller
{
    /**
     * Display the segmented identity registration form and registered directory.
     */
    public function index(Request $request): View
    {
        $search = $request->string('search')->trim()->toString();
        $prodiFilter = $request->string('prodi')->trim()->toString();
        $tingkatFilter = $request->string('tingkat')->trim()->toString();

        $records = Identity::query()
            ->filter([
                'search' => $search,
                'prodi' => $prodiFilter,
                'tingkat' => $tingkatFilter,
            ])
            ->orderByDesc('id')
            ->paginate(10)
            ->withQueryString();

        return view('bk.identitas', [
            'records' => $records,
            'search' => $search,
            'prodiFilter' => $prodiFilter,
            'tingkatFilter' => $tingkatFilter,
        ]);
    }

    /**
     * Store a newly created identity record.
     */
    public function store(StoreIdentityRequest $request): RedirectResponse
    {
        $data = $this->normalizeNestedLists($request->validated());
        $identity = Identity::create($data);

        return redirect()
            ->route('bk.identitas.show', $identity)
            ->with('success', "Data identitas {$identity->full_name} berhasil disimpan.");
    }

    /**
     * Display a complete printable dossier for an identity.
     */
    public function show(Identity $identity): View
    {
        return view('bk.identitas_show', [
            'identity' => $identity,
        ]);
    }

    /**
     * Show the form for editing an existing identity.
     */
    public function edit(Identity $identity): View
    {
        return view('bk.identitas_edit', [
            'identity' => $identity,
        ]);
    }

    /**
     * Update the specified identity in storage.
     */
    public function update(StoreIdentityRequest $request, Identity $identity): RedirectResponse
    {
        $data = $this->normalizeNestedLists($request->validated());
        $identity->update($data);

        return redirect()
            ->route('bk.identitas.show', $identity)
            ->with('success', "Data identitas {$identity->full_name} berhasil diperbarui.");
    }

    /**
     * Remove the specified identity from storage.
     */
    public function destroy(Identity $identity): RedirectResponse
    {
        $name = $identity->full_name;
        $identity->delete();

        return redirect()
            ->route('bk.identitas')
            ->with('success', "Data identitas {$name} berhasil dihapus.");
    }

    /**
     * Re-index nested JSON arrays so storage preserves sequential lists.
     *
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    private function normalizeNestedLists(array $data): array
    {
        $data['siblings'] = array_values($data['siblings'] ?? []);
        $data['educations'] = array_values($data['educations'] ?? []);

        return $data;
    }
}

