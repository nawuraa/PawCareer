<?php

namespace App\Http\Controllers;

use App\Models\Application;
use App\Models\ApplicationNotification;
use App\Models\Interview;
use App\Models\JobPosting;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ApplicationController extends Controller
{
    private const ACTIVE_STATUSES = ['submitted', 'screening_passed', 'interview'];
    private const EVALUATION_THRESHOLD = 78;

    public function index(Request $request): View
    {
        Gate::authorize('viewAny', Application::class);

        $isHrd = Auth::user()->role === 'hrd';
        $selectedJobPostingId = $isHrd ? ($request->integer('job_posting_id') ?: null) : null;
        $onlyThreshold = $isHrd && $request->boolean('top_score');
        $threshold = self::EVALUATION_THRESHOLD;

        $applicationsQuery = Application::query()
            ->with([
                'jobPosting.requisition.position.division',
                'applicant',
                'statusHistories.changer',
                'interviews.interviewer',
                'hiringDecision.decisionMaker',
            ])
            ->when(
                ! $isHrd,
                fn ($query) => $query->where('applicant_id', Auth::id())
            )
            ->when(
                $isHrd && $selectedJobPostingId,
                fn ($query) => $query->where('job_posting_id', $selectedJobPostingId)
            )
            ->when(
                $isHrd && $onlyThreshold,
                fn ($query) => $query
                    ->whereHas('interviews', fn ($q) => $q
                        ->where('status', 'completed')
                        ->where('score', '>=', $threshold))
                    ->orderBy(
                        JobPosting::withTrashed()
                            ->select('title')
                            ->whereColumn('job_postings.id', 'applications.job_posting_id')
                            ->limit(1)
                    )
                    ->orderByDesc(
                        Interview::query()
                            ->selectRaw('MAX(score)')
                            ->whereColumn('interviews.application_id', 'applications.id')
                            ->where('status', 'completed')
                    )
            )
            ->latest('submitted_at');

        $applications = $applicationsQuery->get();

        $interviewers = $isHrd
            ? User::query()->where('role', 'hrd')->orderBy('name')->get()
            : collect();

        $jobPostings = $isHrd
            ? JobPosting::query()->orderBy('title')->get(['id', 'title'])
            : collect();

        return view(
            $isHrd ? 'hrd.applications.index' : 'applicant.applications.index',
            compact('applications', 'interviewers', 'jobPostings', 'selectedJobPostingId', 'onlyThreshold', 'threshold')
        );
    }

    public function store(Request $request, JobPosting $jobPosting): RedirectResponse
    {
        Gate::authorize('create', Application::class);

        $validated = $request->validate([
            'cv' => ['required', 'file', 'mimes:pdf,doc,docx', 'max:5120'],
        ]);

        $user = Auth::user();
        DB::transaction(function () use ($jobPosting, $user, $validated): void {
            User::query()->whereKey($user->id)->lockForUpdate()->firstOrFail();

            $profile = $user->applicantProfile()->first();
            if (! $profile || blank($profile->phone) || blank($profile->education)) {
                throw ValidationException::withMessages([
                    'profile' => 'Lengkapi nomor telepon dan pendidikan Anda sebelum melamar.',
                ]);
            }

            $posting = JobPosting::query()->lockForUpdate()->findOrFail($jobPosting->id);
            if ($posting->status !== 'open' || $posting->deadline->toDateString() < now()->toDateString()) {
                abort(404);
            }

            if (Application::query()
                ->where('applicant_id', $user->id)
                ->where('job_posting_id', $posting->id)
                ->exists()) {
                throw ValidationException::withMessages([
                    'application' => 'Anda sudah melamar lowongan ini.',
                ]);
            }

            $activeCount = Application::query()
                ->where('applicant_id', $user->id)
                ->whereIn('status', self::ACTIVE_STATUSES)
                ->count();

            if ($activeCount >= 3) {
                throw ValidationException::withMessages([
                    'application_limit' => 'Anda hanya dapat memiliki maksimal tiga lamaran aktif pada satu waktu.',
                ]);
            }

            $file = $validated['cv'];
            $originalName = $file->getClientOriginalName();
            
            $path = $file->storeAs("applications/{$user->id}", $originalName, $originalName = 'local');
            // $path = $validated['cv']->store("applications/{$user->id}", 'local');
            if ($path === false) {
                throw new \RuntimeException('Berkas CV tidak dapat disimpan.');
            }

            $application = Application::create([
                'job_posting_id' => $posting->id,
                'applicant_id' => $user->id,
                'cv_path' => $path,
                'status' => 'submitted',
                'submitted_at' => now(),
            ]);

            $application->statusHistories()->create([
                'old_status' => null,
                'new_status' => 'submitted',
                'changed_by' => $user->id,
                'reason' => 'Lamaran dikirim.',
                'created_at' => now(),
            ]);

            ApplicationNotification::create([
                'user_id' => $user->id,
                'type' => 'application_submitted',
                'data' => [
                    'application_id' => $application->id,
                    'job_title' => $posting->title,
                    'status' => 'submitted',
                    'message' => "Lamaran Anda untuk {$posting->title} telah dikirim.",
                ],
                'created_at' => now(),
            ]);

            // Kirim notifikasi terpisah ke semua akun HRD
            $hrdUsers = User::where('role', 'hrd')->get();
            foreach ($hrdUsers as $hrd) {
                ApplicationNotification::create([
                    'user_id' => $hrd->id,
                    'type'    => 'new_application_received',
                    'data'    => [
                        'application_id' => $application->id,
                        'job_title'      => $posting->title,
                        'status'         => 'submitted',
                        'message'        => "Lamaran baru masuk dari {$user->name} untuk posisi {$posting->title}.",
                    ],
                    'created_at' => now(),
                ]);
            }
        });

        return redirect()->route('applications.index')->with('success', 'Lamaran Anda berhasil dikirim.');
    }

    public function downloadCv(Application $application): StreamedResponse
    {
        Gate::authorize('view', $application);

        abort_unless(Storage::disk('local')->exists($application->cv_path), 404);

        $namaFile = basename($application->cv_path);

        return Storage::disk('local')->download($application->cv_path);
    }
}