<?php

namespace App\Http\Controllers;

use App\Models\Application;
use App\Models\ApplicationNotification;
use App\Models\Interview;
use App\Models\JobPosting;
use App\Models\StatusHistory;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class InterviewController extends Controller
{
    private const EVALUATION_THRESHOLD = 78;

    public function index(Request $request): View
    {
        Gate::authorize('viewAny', Interview::class);

        $selectedJobPostingId = $request->integer('job_posting_id') ?: null;
        $onlyThreshold = $request->boolean('top_score');
        $threshold = self::EVALUATION_THRESHOLD;

        $interviews = Interview::query()
            ->with(['application.applicant', 'application.jobPosting', 'interviewer'])
            ->when(
                $selectedJobPostingId,
                fn ($query) => $query->whereHas('application', fn ($q) => $q->where('job_posting_id', $selectedJobPostingId))
            )
            ->when(
                $onlyThreshold,
                fn ($query) => $query
                    ->where('status', 'completed')
                    ->where('score', '>=', $threshold)
                    ->orderBy(
                        Application::query()
                            ->join('job_postings', 'job_postings.id', '=', 'applications.job_posting_id')
                            ->whereColumn('applications.id', 'interviews.application_id')
                            ->select('job_postings.title')
                            ->limit(1)
                    )
                    ->orderByDesc('score')
            )
            ->orderBy('scheduled_at')
            ->get();

        $jobPostings = JobPosting::query()->orderBy('title')->get(['id', 'title']);

        return view('hrd.interviews.index', compact('interviews', 'jobPostings', 'selectedJobPostingId', 'onlyThreshold', 'threshold'));
    }

    public function store(Request $request, Application $application): RedirectResponse
    {
        Gate::authorize('create', Interview::class);

        $validated = $request->validate([
            'interviewer_id' => [
                'required',
                'integer',
                Rule::exists('users', 'id')->where('role', 'hrd'),
            ],
            'scheduled_at' => ['required', 'date_format:Y-m-d\TH:i', 'after:now'],
        ]);

        DB::transaction(function () use ($application, $validated): void {
            $lockedApplication = Application::query()
                ->lockForUpdate()
                ->findOrFail($application->id);

            if (! in_array($lockedApplication->status, ['screening_passed', 'interview'], true)) {
                throw ValidationException::withMessages([
                    'application' => 'Hanya pelamar yang lolos seleksi administrasi yang dapat dijadwalkan wawancara.',
                ]);
            }

            $interviewer = User::query()->findOrFail($validated['interviewer_id']);
            if ($interviewer->role !== 'hrd') {
                throw ValidationException::withMessages([
                    'interviewer_id' => 'Pewawancara harus merupakan akun HRD.',
                ]);
            }

            $scheduledAt = Carbon::createFromFormat(
                'Y-m-d\TH:i',
                $validated['scheduled_at'],
                config('app.timezone')
            );

            $interview = $lockedApplication->interviews()->create([
                'interviewer_id' => $interviewer->id,
                'scheduled_at' => $scheduledAt,
                'status' => 'scheduled',
            ]);
            $interview->statusHistories()->create([
                'old_status' => null,
                'new_status' => 'scheduled',
                'changed_by' => Auth::id(),
                'reason' => 'Jadwal wawancara ditetapkan.',
                'created_at' => now(),
            ]);

            if ($lockedApplication->status === 'screening_passed') {
                $lockedApplication->update(['status' => 'interview']);
                $lockedApplication->statusHistories()->create([
                    'old_status' => 'screening_passed',
                    'new_status' => 'interview',
                    'changed_by' => Auth::id(),
                    'reason' => 'Jadwal wawancara ditetapkan.',
                    'created_at' => now(),
                ]);
            }

            $lockedApplication->loadMissing('jobPosting');
            $formattedDate = $scheduledAt->timezone('Asia/Jakarta')->locale('id')->translatedFormat('d M Y, H:i');

            ApplicationNotification::create([
                'user_id' => $lockedApplication->applicant_id,
                'type' => 'interview_scheduled',
                'data' => [
                    'application_id' => $lockedApplication->id,
                    'interview_id' => $interview->id,
                    'job_title' => $lockedApplication->jobPosting->title,
                    'status' => 'interview',
                    'scheduled_at' => $formattedDate,
                    'message' => "Jadwal wawancara Anda untuk posisi {$lockedApplication->jobPosting->title} telah ditetapkan pada {$formattedDate} WIB.",
                ],
                'created_at' => now(),
            ]);
        });

        return redirect()->route('hrd.interviews.index')->with('success', 'Jadwal wawancara berhasil disimpan.');
    }

    public function evaluate(Request $request, Interview $interview): RedirectResponse
    {
        Gate::authorize('evaluate', $interview);

        $validated = $request->validate([
            'score' => ['required', 'integer', 'between:0,100'],
            'evaluation_notes' => ['required', 'string', 'max:10000'],
        ]);

        DB::transaction(function () use ($interview, $validated): void {
            $lockedInterview = Interview::query()
                ->lockForUpdate()
                ->findOrFail($interview->id);

            Gate::authorize('evaluate', $lockedInterview);

            $lockedInterview->update([
                'score' => $validated['score'],
                'evaluation_notes' => $validated['evaluation_notes'],
                'status' => 'completed',
                'completed_at' => now(),
            ]);
            $lockedInterview->statusHistories()->create([
                'old_status' => 'scheduled',
                'new_status' => 'completed',
                'changed_by' => Auth::id(),
                'reason' => $validated['evaluation_notes'],
                'created_at' => now(),
            ]);
        });

        return redirect()->route('hrd.interviews.index')->with('success', 'Hasil evaluasi wawancara berhasil disimpan.');
    }
}