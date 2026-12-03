<?php

namespace App\Http\Controllers;

use App\Models\ApplicationNotification;
use App\Models\JobPosting;
use App\Models\Requisition;
use App\Models\StatusHistory;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class JobPostingController extends Controller
{
    public function indexReview(): View
    {
        Gate::authorize('viewAny', Requisition::class);

        $requisitions = Requisition::query()
            ->with(['position.division', 'requester'])
            ->where('status', 'submitted')
            ->latest()
            ->get();

        return view('job_postings.review', compact('requisitions'));
    }

    public function processReview(Request $request, Requisition $requisition): RedirectResponse
    {
        Gate::authorize('viewAny', Requisition::class);

        $decision = $request->validate([
            'action' => ['required', 'in:approve,reject'],
        ]);

        if ($decision['action'] === 'reject') {
            $review = $request->validate([
                'review_note' => ['required', 'string', 'max:10000'],
            ]);
        } else {
            $review = $request->validate([
                'title' => ['nullable', 'string', 'max:150'],
                'description' => ['required', 'string', 'max:10000'],
                'requirements' => ['nullable', 'string', 'max:10000'],
                'deadline' => ['required', 'date_format:Y-m-d', 'after_or_equal:today'],
                'review_note' => ['nullable', 'string', 'max:10000'],
            ]);
        }

        $result = DB::transaction(function () use ($decision, $review, $requisition): string {
            $lockedRequisition = Requisition::query()
                ->with('position')
                ->lockForUpdate()
                ->findOrFail($requisition->id);

            if ($lockedRequisition->status !== 'submitted') {
                return 'already_reviewed';
            }

            $oldStatus = $lockedRequisition->status;
            $positionName = $lockedRequisition->position->name ?? 'Posisi Baru';

            if ($decision['action'] === 'reject') {
                $lockedRequisition->update([
                    'status' => 'rejected',
                    'reviewed_by' => Auth::id(),
                    'review_note' => $review['review_note'],
                    'reviewed_at' => now(),
                ]);

                StatusHistory::create([
                    'subject_type' => Requisition::class,
                    'subject_id'   => $lockedRequisition->id,
                    'old_status'   => $oldStatus,
                    'new_status'   => 'rejected',
                    'changed_by'   => Auth::id(),
                    'reason'       => $review['review_note'],
                    'created_at'   => now(),
                ]);

                if ($lockedRequisition->requested_by) {
                    ApplicationNotification::create([
                        'user_id' => $lockedRequisition->requested_by,
                        'type' => 'requisition_rejected',
                        'data' => [
                            'requisition_id' => $lockedRequisition->id,
                            'job_title' => $positionName,
                            'status' => 'rejected',
                            'reason' => $review['review_note'],
                            'message' => "Pengajuan staf untuk posisi {$positionName} ({$lockedRequisition->quantity} orang) ditolak oleh HRD.",
                        ],
                        'created_at' => now(),
                    ]);
                }

                return 'rejected';
            }

            if ($lockedRequisition->jobPosting()->withTrashed()->exists()) {
                return 'posting_exists';
            }

            $lockedRequisition->update([
                'status' => 'approved',
                'reviewed_by' => Auth::id(),
                'review_note' => $review['review_note'] ?? null,
                'reviewed_at' => now(),
            ]);

            StatusHistory::create([
                'subject_type' => Requisition::class,
                'subject_id'   => $lockedRequisition->id,
                'old_status'   => $oldStatus,
                'new_status'   => 'approved',
                'changed_by'   => Auth::id(),
                'reason'       => $review['review_note'] ?? 'Disetujui oleh HRD',
                'created_at'   => now(),
            ]);

            $jobPosting = $lockedRequisition->jobPosting()->create([
                'created_by' => Auth::id(),
                'title' => ($review['title'] ?? null) ?: $positionName,
                'description' => $review['description'],
                'requirements' => $review['requirements'] ?? null,
                'quota' => $lockedRequisition->quantity,
                'deadline' => $review['deadline'],
                'status' => 'open',
            ]);

            StatusHistory::create([
                'subject_type' => JobPosting::class,
                'subject_id'   => $jobPosting->id,
                'old_status'   => null,
                'new_status'   => 'open',
                'changed_by'   => Auth::id(),
                'reason'       => 'Lowongan pekerjaan diterbitkan dari pengajuan #' . $lockedRequisition->id,
                'created_at'   => now(),
            ]);

            if ($lockedRequisition->requested_by) {
                ApplicationNotification::create([
                    'user_id' => $lockedRequisition->requested_by,
                    'type' => 'requisition_approved',
                    'data' => [
                        'requisition_id' => $lockedRequisition->id,
                        'job_title' => $positionName,
                        'status' => 'approved',
                        'note' => $review['review_note'] ?? null,
                        'message' => "Pengajuan staf untuk posisi {$positionName} ({$lockedRequisition->quantity} orang) telah disetujui HRD dan lowongan resmi dipublikasikan.",
                    ],
                    'created_at' => now(),
                ]);
            }

            return 'approved';
        });

        return match ($result) {
            'approved' => redirect()->route('job_postings.review')->with('success', 'Pengajuan disetujui dan lowongan pekerjaan berhasil dipublikasikan.'),
            'rejected' => redirect()->route('job_postings.review')->with('success', 'Pengajuan kebutuhan staf telah ditolak.'),
            'posting_exists' => back()->withErrors(['requisition' => 'Lowongan pekerjaan untuk pengajuan ini sudah pernah dibuat.']),
            default => back()->withErrors(['requisition' => 'Pengajuan ini sudah ditinjau sebelumnya.']),
        };
    }

    public function index(): View
    {
        Gate::authorize('viewAny', JobPosting::class);

        $jobPostings = JobPosting::query()
            ->with(['requisition.position.division', 'creator'])
            ->latest()
            ->get();

        return view('job_postings.index', compact('jobPostings'));
    }

    public function edit(JobPosting $jobPosting): View
    {
        Gate::authorize('update', $jobPosting);

        return view('job_postings.edit', compact('jobPosting'));
    }

    public function update(Request $request, JobPosting $jobPosting): RedirectResponse
    {
        Gate::authorize('update', $jobPosting);

        if ($jobPosting->status === 'closed') {
            return back()->with('error', 'Lowongan yang sudah ditutup tidak dapat diubah.');
        }

        if ($request->has('close_job')) {
            $request->validate(['close_job' => ['accepted']]);
            $oldStatus = $jobPosting->status;
            $jobPosting->update(['status' => 'closed']);

            StatusHistory::create([
                'subject_type' => JobPosting::class,
                'subject_id'   => $jobPosting->id,
                'old_status'   => $oldStatus,
                'new_status'   => 'closed',
                'changed_by'   => Auth::id(),
                'reason'       => 'Lowongan ditutup oleh HRD',
                'created_at'   => now(),
            ]);

            return redirect()->route('job-postings.index')->with('success', 'Lowongan pekerjaan berhasil ditutup.');
        }

        $validated = $request->validate([
            'title' => ['required', 'string', 'max:150'],
            'description' => ['required', 'string', 'max:10000'],
            'requirements' => ['nullable', 'string', 'max:10000'],
            'deadline' => ['required', 'date_format:Y-m-d', 'after_or_equal:today'],
        ]);

        $jobPosting->update($validated);

        return redirect()->route('job-postings.index')->with('success', 'Lowongan pekerjaan berhasil diperbarui.');
    }

    public function destroy(JobPosting $jobPosting): RedirectResponse
    {
        Gate::authorize('delete', $jobPosting);

        if ($jobPosting->applications()->exists()) {
            return back()->with('error', 'Lowongan yang sudah memiliki pelamar tidak dapat dihapus; silakan tutup lowongan tersebut.');
        }

        $jobPosting->delete();

        return redirect()->route('job-postings.index')->with('success', 'Lowongan pekerjaan berhasil dihapus.');
    }
}