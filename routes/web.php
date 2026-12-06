<?php

use App\Http\Controllers\Auth\AuthController;
use App\Http\Controllers\Auth\PasswordResetController;
use App\Http\Controllers\ApplicantJobPostingController;
use App\Http\Controllers\ApplicantNotificationController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\TrashController;
use App\Http\Controllers\ApplicantProfileController;
use App\Http\Controllers\ApplicationController;
use App\Http\Controllers\ApplicationScreeningController;
use App\Http\Controllers\DivisionController;
use App\Http\Controllers\EmployeeController;
use App\Http\Controllers\InterviewController;
use App\Http\Controllers\HiringDecisionController;
use App\Http\Controllers\HrdUserController;
use App\Http\Controllers\JobPostingController;
use App\Http\Controllers\PositionController;
use App\Http\Controllers\RequisitionController;
use App\Http\Controllers\SuperAdminPasswordResetController;
use App\Http\Controllers\SuperAdminUserController;
use App\Models\JobPosting;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::get('/', function (Request $request) {
    if (! $request->user()) {
        try {
            $jobPostings = JobPosting::with(['division', 'position'])->latest()->get();
        } catch (\Throwable $e) {
            $jobPostings = collect();
        }

        return view('welcome', compact('jobPostings'));
    }

    return match ($request->user()->role) {
        'super_admin' => redirect()->route('dashboard.super_admin'),
        'hrd' => redirect()->route('dashboard.hrd'),
        'division_manager' => redirect()->route('dashboard.manager'),
        default => redirect()->route('dashboard.applicant'),
    };
})->name('home');

Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLoginForm'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->name('login.post');
    Route::get('/register', [AuthController::class, 'showRegistrationForm'])->name('register');
    Route::post('/register', [AuthController::class, 'register'])->name('register.post');

    Route::get('/forgot-password', [PasswordResetController::class, 'showLinkRequestForm'])->name('password.request');
    Route::post('/forgot-password', [PasswordResetController::class, 'sendResetLink'])->middleware('throttle:5,1')->name('password.email');
    Route::get('/forgot-password/verify-phone', [PasswordResetController::class, 'showVerifyPhoneForm'])->name('password.verify_phone');
    Route::post('/forgot-password/verify-phone', [PasswordResetController::class, 'verifyPhone'])->middleware('throttle:5,1')->name('password.verify_phone.post');
    Route::get('/reset-password/{token}', [PasswordResetController::class, 'showResetForm'])->name('password.reset');
    Route::post('/reset-password', [PasswordResetController::class, 'reset'])->name('password.update');
});

Route::middleware(['auth', 'prevent-back-history'])->group(function () {
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

    Route::middleware('role:super_admin')->prefix('super-admin')->group(function () {
        Route::get('/dashboard', [DashboardController::class, 'superAdmin'])->name('dashboard.super_admin');
        Route::get('/users', [SuperAdminUserController::class, 'index'])->name('super_admin.users.index');
        Route::get('/users/create', [SuperAdminUserController::class, 'create'])->name('super_admin.users.create');
        Route::post('/users', [SuperAdminUserController::class, 'store'])->name('super_admin.users.store');
        Route::get('/users/{user}/edit', [SuperAdminUserController::class, 'edit'])->name('super_admin.users.edit');
        Route::put('/users/{user}', [SuperAdminUserController::class, 'update'])->name('super_admin.users.update');
        Route::patch('/users/{user}/reset-password', [SuperAdminUserController::class, 'resetPassword'])->name('super_admin.users.reset-password');
        Route::patch('/users/{user}/toggle-status', [SuperAdminUserController::class, 'toggleStatus'])->name('super_admin.users.toggle-status');
        Route::get('/password-resets', [SuperAdminPasswordResetController::class, 'index'])->name('super_admin.password_resets.index');
        Route::post('/password-resets/{passwordResetRequest}/approve', [SuperAdminPasswordResetController::class, 'approve'])->name('super_admin.password_resets.approve');
        Route::post('/password-resets/{passwordResetRequest}/reject', [SuperAdminPasswordResetController::class, 'reject'])->name('super_admin.password_resets.reject');
        Route::get('/audit', [DashboardController::class, 'superAdminAudit'])->name('super_admin.audit.index');
    });

    // ================= HRD =================
    Route::middleware('role:hrd')->group(function () {
        Route::get('/hrd', function () {
            return response()->json(['message' => 'hrd ok']);
        });
        Route::get('/hrd/dashboard', [DashboardController::class, 'hrd'])->name('dashboard.hrd');
        Route::get('/hrd/employees', [DashboardController::class, 'hrdEmployees'])->name('hrd.employees.index');
        Route::get('/hrd/users', [HrdUserController::class, 'index'])->name('hrd.users.index');
        Route::get('/hrd/users/create', [HrdUserController::class, 'create'])->name('hrd.users.create');
        Route::post('/hrd/users', [HrdUserController::class, 'store'])->name('hrd.users.store');
        Route::get('/hrd/users/{user}/edit', [HrdUserController::class, 'edit'])->name('hrd.users.edit');
        Route::put('/hrd/users/{user}', [HrdUserController::class, 'update'])->name('hrd.users.update');
        Route::patch('/hrd/users/{user}/reset-password', [HrdUserController::class, 'resetPassword'])->name('hrd.users.reset-password');
        Route::patch('/hrd/users/{user}/toggle-status', [HrdUserController::class, 'toggleStatus'])->name('hrd.users.toggle-status');
        Route::get('/hrd/status-histories', [DashboardController::class, 'hrdStatusHistories'])->name('hrd.status_histories.index');
        Route::get('/hrd/reports', [DashboardController::class, 'hrdReports'])->name('hrd.reports.index');
        Route::get('/hrd/reports/export', [DashboardController::class, 'hrdReportsExport'])->name('hrd.reports.export');
        Route::get('/hrd/trash', [DashboardController::class, 'hrdTrash'])->name('hrd.trash.index');

        Route::resource('divisions', DivisionController::class)->except(['show']);
        Route::get('/hrd/positions', [PositionController::class, 'index'])->name('hrd.positions.index');

        Route::get('/job-postings/review', [JobPostingController::class, 'indexReview'])->name('job_postings.review');
        Route::post('/job-postings/review/{requisition}', [JobPostingController::class, 'processReview'])->name('job_postings.process_review');
        Route::resource('job-postings', JobPostingController::class)->except(['create', 'store', 'show']);

        Route::get('/hrd/applications', [ApplicationController::class, 'index'])->name('hrd.applications.index');
        Route::put('/hrd/applications/{application}/screening', [ApplicationScreeningController::class, 'update'])
            ->name('hrd.applications.screening.update');
        Route::post('/hrd/applications/{application}/hiring-decision', [HiringDecisionController::class, 'store'])
            ->name('hrd.applications.hiring-decision.store');
        Route::get('/hrd/interviews', [InterviewController::class, 'index'])->name('hrd.interviews.index');
        Route::post('/hrd/applications/{application}/interviews', [InterviewController::class, 'store'])
            ->name('hrd.applications.interviews.store');
        Route::put('/hrd/interviews/{interview}/evaluation', [InterviewController::class, 'evaluate'])
            ->name('hrd.interviews.evaluation.update');
    });

    // ================= Umum (semua user login) =================
    Route::get('/applications/{application}/cv', [ApplicationController::class, 'downloadCv'])->name('applications.cv');
    Route::get('/portal/notifications', [DashboardController::class, 'notifications'])->name('portal.notifications.index');
    Route::patch('/portal/notifications/{notification}/read', [ApplicantNotificationController::class, 'markAsRead'])->name('portal.notifications.read');
    Route::post('/portal/notifications/read-all', [ApplicantNotificationController::class, 'markAllAsRead'])->name('portal.notifications.read_all');

    // ================= Division Manager =================
    Route::middleware('role:division_manager')->group(function () {
        Route::get('/manager/dashboard', [DashboardController::class, 'manager'])->name('dashboard.manager');
        Route::get('/manager/trash', [TrashController::class, 'index'])->name('trash.index');
        Route::post('/trash/requisitions/{id}/restore', [TrashController::class, 'restoreRequisition'])->name('trash.requisitions.restore');

        Route::prefix('manager')->group(function () {
            Route::resource('positions', PositionController::class)->except(['show']);
            Route::resource('requisitions', RequisitionController::class)->except(['show']);
        });

        Route::get('manager/employees', [EmployeeController::class, 'index'])->name('employees.index');
    });

    // ================= Applicant =================
    Route::middleware('role:applicant')->group(function () {
        Route::get('/applicant/dashboard', [DashboardController::class, 'applicant'])->name('dashboard.applicant');
        Route::get('/jobs', [ApplicantJobPostingController::class, 'index'])->name('applicant.jobs.index');
        Route::get('/jobs/{jobPosting}', [ApplicantJobPostingController::class, 'show'])->name('applicant.jobs.show');
        Route::post('/jobs/{jobPosting}/applications', [ApplicationController::class, 'store'])->name('applications.store');
        Route::get('/applications', [ApplicationController::class, 'index'])->name('applications.index');
        Route::get('/profile', [ApplicantProfileController::class, 'edit'])->name('applicant.profile.edit');
        Route::put('/profile', [ApplicantProfileController::class, 'update'])->name('applicant.profile.update');
        Route::put('/profile/password', [ApplicantProfileController::class, 'updatePassword'])->name('applicant.profile.password.update');
        Route::get('/notifications', [ApplicantNotificationController::class, 'index'])->name('applicant.notifications.index');
        Route::patch('/notifications/{notification}/read', [ApplicantNotificationController::class, 'markAsRead'])->name('applicant.notifications.read');
        Route::post('/notifications/read-all', [ApplicantNotificationController::class, 'markAllAsRead'])->name('applicant.notifications.read_all');
    });
});
