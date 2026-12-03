<?php

namespace App\Http\Controllers;

use App\Models\Division;
use App\Models\StatusHistory;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class DivisionController extends Controller
{
    public function index(): View
    {
        Gate::authorize('viewAny', Division::class);

        $divisions = Division::query()->orderBy('name')->get();

        return view('divisions.index', compact('divisions'));
    }

    public function create(): View
    {
        Gate::authorize('create', Division::class);

        return view('divisions.form', ['division' => new Division()]);
    }

    public function store(Request $request): RedirectResponse
    {
        Gate::authorize('create', Division::class);

        $validated = $request->validate([
            'name' => [
                'required',
                'string',
                'max:100',
                Rule::unique('divisions', 'name')->whereNull('deleted_at'),
            ],
            'description' => ['nullable', 'string'],
        ]);

        $trashedDivision = Division::onlyTrashed()
            ->where('name', $validated['name'])
            ->first();

        if ($trashedDivision) {
            $trashedDivision->restore();
            $trashedDivision->update([
                'description' => $validated['description'] ?? null,
            ]);

            StatusHistory::create([
                'subject_type' => Division::class,
                'subject_id'   => $trashedDivision->id,
                'old_status'   => 'deleted',
                'new_status'   => 'active',
                'changed_by'   => Auth::id(),
                'reason'       => 'Divisi "' . $trashedDivision->name . '" dipulihkan',
                'created_at'   => now(),
            ]);
        } else {
            $division = Division::create($validated);

            StatusHistory::create([
                'subject_type' => Division::class,
                'subject_id'   => $division->id,
                'old_status'   => null,
                'new_status'   => 'active',
                'changed_by'   => Auth::id(),
                'reason'       => 'Divisi "' . $division->name . '" ditambahkan',
                'created_at'   => now(),
            ]);
        }

        return redirect()->route('divisions.index')->with('success', 'Divisi berhasil ditambahkan.');
    }

    public function edit(Division $division): View
    {
        Gate::authorize('update', $division);

        return view('divisions.form', compact('division'));
    }

    public function update(Request $request, Division $division): RedirectResponse
    {
        Gate::authorize('update', $division);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:100', Rule::unique('divisions', 'name')->ignore($division)],
            'description' => ['nullable', 'string'],
        ]);

        $oldName = $division->name;
        $division->update($validated);

        StatusHistory::create([
            'subject_type' => Division::class,
            'subject_id'   => $division->id,
            'old_status'   => 'active',
            'new_status'   => 'updated',
            'changed_by'   => Auth::id(),
            'reason'       => 'Divisi "' . $oldName . '" diperbarui menjadi "' . $division->name . '"',
            'created_at'   => now(),
        ]);

        return redirect()->route('divisions.index')->with('success', 'Divisi berhasil diperbarui.');
    }

    public function destroy(Division $division): RedirectResponse
    {
        Gate::authorize('delete', $division);

        if ($division->users()->exists() || $division->positions()->exists()) {
            return back()->withErrors([
                'division' => 'Divisi yang masih memiliki pengguna atau posisi aktif tidak dapat dihapus.',
            ]);
        }

        $divisionId = $division->id;
        $divisionName = $division->name;
        $division->delete();

        StatusHistory::create([
            'subject_type' => Division::class,
            'subject_id'   => $divisionId,
            'old_status'   => 'active',
            'new_status'   => 'deleted',
            'changed_by'   => Auth::id(),
            'reason'       => 'Divisi "' . $divisionName . '" dihapus',
            'created_at'   => now(),
        ]);

        return redirect()->route('divisions.index')->with('success', 'Divisi berhasil dihapus.');
    }
}