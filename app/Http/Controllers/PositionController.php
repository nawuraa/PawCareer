<?php

namespace App\Http\Controllers;

use App\Models\Position;
use App\Models\StatusHistory;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class PositionController extends Controller
{
    public function index(Request $request): View
    {
        Gate::authorize('viewAny', Position::class);

        $user = $request->user();
        $positions = Position::query()
            ->with('division')
            ->when($user->role === 'division_manager', fn ($query) => $query->where('division_id', $user->division_id))
            ->orderBy('name')
            ->get();

        return view('positions.index', compact('positions'));
    }

    public function create(Request $request): View
    {
        Gate::authorize('create', Position::class);

        return view('positions.form', [
            'position' => new Position(),
            'division' => $request->user()->division,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        Gate::authorize('create', Position::class);

        $divisionId = (int) $request->user()->division_id;
        $validated = $this->validatePosition($request, $divisionId);

        $position = Position::create([
            ...$validated,
            'division_id' => $divisionId,
        ]);

        StatusHistory::create([
            'subject_type' => Position::class,
            'subject_id'   => $position->id,
            'old_status'   => null,
            'new_status'   => 'active',
            'changed_by'   => Auth::id(),
            'reason'       => 'Posisi "' . $position->name . '" ditambahkan',
            'created_at'   => now(),
        ]);

        return redirect()->route('positions.index')->with('success', 'Posisi berhasil ditambahkan.');
    }

    public function edit(Request $request, Position $position): View
    {
        Gate::authorize('update', $position);

        return view('positions.form', [
            'position' => $position,
            'division' => $request->user()->division,
        ]);
    }

    public function update(Request $request, Position $position): RedirectResponse
    {
        Gate::authorize('update', $position);

        $divisionId = (int) $request->user()->division_id;
        $validated = $this->validatePosition($request, $divisionId, $position);

        $oldName = $position->name;
        $position->update([
            ...$validated,
            'division_id' => $divisionId,
        ]);

        StatusHistory::create([
            'subject_type' => Position::class,
            'subject_id'   => $position->id,
            'old_status'   => 'active',
            'new_status'   => 'updated',
            'changed_by'   => Auth::id(),
            'reason'       => 'Posisi "' . $oldName . '" diperbarui menjadi "' . $position->name . '"',
            'created_at'   => now(),
        ]);

        return redirect()->route('positions.index')->with('success', 'Posisi berhasil diperbarui.');
    }

    public function destroy(Position $position): RedirectResponse
    {
        Gate::authorize('delete', $position);

        $positionId = $position->id;
        $positionName = $position->name;
        $position->delete();

        StatusHistory::create([
            'subject_type' => Position::class,
            'subject_id'   => $positionId,
            'old_status'   => 'active',
            'new_status'   => 'deleted',
            'changed_by'   => Auth::id(),
            'reason'       => 'Posisi "' . $positionName . '" dihapus',
            'created_at'   => now(),
        ]);

        return redirect()->route('positions.index')->with('success', 'Posisi berhasil dihapus.');
    }

    /**
     * @return array{name: string, description: ?string}
     */
    private function validatePosition(Request $request, int $divisionId, ?Position $position = null): array
    {
        return $request->validate([
            'name' => [
                'required',
                'string',
                'max:100',
                Rule::unique('positions', 'name')
                    ->where(fn ($query) => $query->where('division_id', $divisionId))
                    ->ignore($position),
            ],
            'description' => ['nullable', 'string'],
        ]);
    }
}