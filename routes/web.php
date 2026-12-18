<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\CaaOperationController;
use App\Http\Controllers\CampaignController;
use App\Http\Controllers\CampaignLocationController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\DepartmentController;
use App\Http\Controllers\DepartmentParameterController;
use App\Http\Controllers\FactSheetController;
use App\Http\Controllers\GrievanceController;
use App\Http\Controllers\MeetingResolutionController;
use App\Http\Controllers\OfficeLoginController;
use App\Http\Controllers\PendingTaskController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\ProgressReportController;
use App\Http\Controllers\PublicGrievanceController;
use App\Http\Controllers\WhatsappBroadcastController;
use App\Http\Controllers\WhatsappMessageController;
use App\Http\Controllers\WhatsappSettingController;
use Illuminate\Support\Facades\Route;

Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLoginForm'])->name('login');
    Route::post('/login', [AuthController::class, 'login']);
});

Route::post('/logout', [AuthController::class, 'logout'])
    ->middleware('auth')
    ->name('logout');

// Public grievance support (no auth required)
Route::get('/public-grievance/support', [PublicGrievanceController::class, 'create'])->name('public-grievance.support');
Route::get('/public-gravience/support', [PublicGrievanceController::class, 'create']);
Route::post('/public-grievance/support', [PublicGrievanceController::class, 'store'])->name('public-grievance.store');
Route::post('/public-gravience/support', [PublicGrievanceController::class, 'store']);
Route::get('/public-grievance/success/{ticketNumber}', [PublicGrievanceController::class, 'success'])->name('public-grievance.success');
Route::get('/public-grievance/track', [PublicGrievanceController::class, 'trackForm'])->name('public-grievance.track');
Route::post('/public-grievance/track', [PublicGrievanceController::class, 'track'])->name('public-grievance.track.submit');

Route::middleware(['auth', 'restrict.additional_account'])->group(function () {
    Route::redirect('/', '/dashboard');

    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

    Route::get('/profile', [ProfileController::class, 'show'])->name('profile.show');
    Route::put('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::put('/profile/password', [ProfileController::class, 'updatePassword'])->name('profile.password');

    Route::get('/fact-sheets', [FactSheetController::class, 'index'])->name('fact-sheets.index');
    Route::get('/fact-sheets/create', [FactSheetController::class, 'create'])->name('fact-sheets.create');
    Route::post('/fact-sheets', [FactSheetController::class, 'store'])->name('fact-sheets.store');
    Route::get('/fact-sheets/{factSheet}/edit', [FactSheetController::class, 'edit'])->name('fact-sheets.edit');
    Route::put('/fact-sheets/{factSheet}', [FactSheetController::class, 'update'])->name('fact-sheets.update');
    Route::delete('/fact-sheets/{factSheet}', [FactSheetController::class, 'destroy'])->name('fact-sheets.destroy');

    Route::get('/progress-reports', [ProgressReportController::class, 'index'])->name('progress-reports.index');
    Route::get('/progress-reports/create', [ProgressReportController::class, 'create'])->name('progress-reports.create');
    Route::get('/progress-reports/export/pdf', [ProgressReportController::class, 'exportPdf'])->name('progress-reports.export-pdf');
    Route::post('/progress-reports', [ProgressReportController::class, 'store'])->name('progress-reports.store');
    Route::get('/progress-reports/{progressReport}', [ProgressReportController::class, 'show'])->name('progress-reports.show');
    Route::get('/progress-reports/{progressReport}/pdf', [ProgressReportController::class, 'downloadPdf'])->name('progress-reports.pdf');
    Route::get('/progress-reports/{progressReport}/edit', [ProgressReportController::class, 'edit'])->name('progress-reports.edit');
    Route::put('/progress-reports/{progressReport}', [ProgressReportController::class, 'update'])->name('progress-reports.update');
    Route::delete('/progress-reports/{progressReport}', [ProgressReportController::class, 'destroy'])->name('progress-reports.destroy');

    Route::get('/meeting-resolutions', [MeetingResolutionController::class, 'index'])->name('meeting-resolutions.index');
    Route::get('/meeting-resolutions/create', [MeetingResolutionController::class, 'create'])->name('meeting-resolutions.create');
    Route::post('/meeting-resolutions', [MeetingResolutionController::class, 'store'])->name('meeting-resolutions.store');
    Route::get('/meeting-resolutions/{meetingResolution}', [MeetingResolutionController::class, 'show'])->name('meeting-resolutions.show');
    Route::get('/meeting-resolutions/{meetingResolution}/edit', [MeetingResolutionController::class, 'edit'])->name('meeting-resolutions.edit');
    Route::put('/meeting-resolutions/{meetingResolution}', [MeetingResolutionController::class, 'update'])->name('meeting-resolutions.update');
    Route::post('/meeting-resolutions/{meetingResolution}/generate', [MeetingResolutionController::class, 'generate'])->name('meeting-resolutions.generate');
    Route::delete('/meeting-resolutions/{meetingResolution}', [MeetingResolutionController::class, 'destroy'])->name('meeting-resolutions.destroy');

    Route::get('/pending-tasks', [PendingTaskController::class, 'index'])->name('pending-tasks.index');
    Route::get('/pending-tasks/create', [PendingTaskController::class, 'create'])->name('pending-tasks.create');
    Route::post('/pending-tasks', [PendingTaskController::class, 'store'])->name('pending-tasks.store');
    Route::get('/pending-tasks/{pendingTask}', [PendingTaskController::class, 'show'])->name('pending-tasks.show');
    Route::get('/pending-tasks/{pendingTask}/edit', [PendingTaskController::class, 'edit'])->name('pending-tasks.edit');
    Route::put('/pending-tasks/{pendingTask}', [PendingTaskController::class, 'update'])->name('pending-tasks.update');
    Route::post('/pending-tasks/{pendingTask}/toggle', [PendingTaskController::class, 'toggle'])->name('pending-tasks.toggle');
    Route::delete('/pending-tasks/{pendingTask}', [PendingTaskController::class, 'destroy'])->name('pending-tasks.destroy');

    Route::get('/grievances', [GrievanceController::class, 'index'])->name('grievances.index');
    Route::get('/grievances/export', [GrievanceController::class, 'export'])->name('grievances.export');
    Route::get('/grievances/{grievance}', [GrievanceController::class, 'show'])->name('grievances.show');
    Route::put('/grievances/{grievance}', [GrievanceController::class, 'update'])->name('grievances.update');

    Route::get('/caa-operations/dashboard', [CaaOperationController::class, 'dashboard'])->name('caa-operations.dashboard');
    Route::get('/caa-operations', [CaaOperationController::class, 'index'])->name('caa-operations.index');
    Route::get('/caa-operations/export', [CaaOperationController::class, 'export'])->name('caa-operations.export');
    Route::get('/caa-operations/officers', [CaaOperationController::class, 'officers'])->name('caa-operations.officers');
    Route::post('/caa-operations/officers', [CaaOperationController::class, 'storeOfficer'])->name('caa-operations.officers.store');
    Route::put('/caa-operations/officers/{officer}', [CaaOperationController::class, 'updateOfficer'])->name('caa-operations.officers.update');
    Route::delete('/caa-operations/officers/{officer}', [CaaOperationController::class, 'destroyOfficer'])->name('caa-operations.officers.destroy');
    Route::post('/caa-operations/import', [CaaOperationController::class, 'import'])->name('caa-operations.import');
    Route::put('/caa-operations/bulk-status', [CaaOperationController::class, 'bulkUpdateStatus'])->name('caa-operations.bulk-status');
    Route::delete('/caa-operations/bulk-destroy', [CaaOperationController::class, 'bulkDestroy'])->name('caa-operations.bulk-destroy');
    Route::delete('/caa-operations/{caaOperation}', [CaaOperationController::class, 'destroy'])->name('caa-operations.destroy');

    Route::get('/campaigns', [CampaignController::class, 'index'])->name('campaigns.index');
    Route::get('/campaigns/create', [CampaignController::class, 'create'])->name('campaigns.create');
    Route::post('/campaigns', [CampaignController::class, 'store'])->name('campaigns.store');
    Route::get('/campaigns/{campaign}/edit', [CampaignController::class, 'edit'])->name('campaigns.edit');
    Route::put('/campaigns/{campaign}', [CampaignController::class, 'update'])->name('campaigns.update');
    Route::delete('/campaigns/{campaign}', [CampaignController::class, 'destroy'])->name('campaigns.destroy');
    Route::post('/campaigns/{campaign}/activate', [CampaignController::class, 'activate'])->name('campaigns.activate');
    Route::post('/campaigns/{campaign}/deactivate', [CampaignController::class, 'deactivate'])->name('campaigns.deactivate');

    Route::get('/campaigns/{campaign}/locations', [CampaignLocationController::class, 'index'])->name('campaigns.locations.index');
    Route::post('/campaigns/{campaign}/locations', [CampaignLocationController::class, 'store'])->name('campaigns.locations.store');
    Route::put('/campaigns/{campaign}/locations/{location}', [CampaignLocationController::class, 'update'])->name('campaigns.locations.update');
    Route::delete('/campaigns/{campaign}/locations/{location}', [CampaignLocationController::class, 'destroy'])->name('campaigns.locations.destroy');
    Route::post('/campaigns/{campaign}/locations/import', [CampaignLocationController::class, 'import'])->name('campaigns.locations.import');
    Route::get('/campaigns/{campaign}/locations/export', [CampaignLocationController::class, 'export'])->name('campaigns.locations.export');

    Route::get('/whatsapp-settings', [WhatsappSettingController::class, 'show'])->name('whatsapp-settings.show');
    Route::post('/whatsapp-settings', [WhatsappSettingController::class, 'store'])->name('whatsapp-settings.store');
    Route::post('/whatsapp-settings/test', [WhatsappSettingController::class, 'test'])->name('whatsapp-settings.test');

    Route::get('/whatsapp-logs', [WhatsappMessageController::class, 'index'])->name('whatsapp-logs.index');
    Route::delete('/whatsapp-logs/clear', [WhatsappMessageController::class, 'clearOld'])->name('whatsapp-logs.clear');

    Route::get('/whatsapp-broadcast', [WhatsappBroadcastController::class, 'index'])->name('whatsapp-broadcast.index');
    Route::post('/whatsapp-broadcast', [WhatsappBroadcastController::class, 'store'])->name('whatsapp-broadcast.store');

    Route::get('/departments', [DepartmentController::class, 'index'])->name('departments.index');
    Route::get('/departments/create', [DepartmentController::class, 'create'])->name('departments.create');
    Route::post('/departments', [DepartmentController::class, 'store'])->name('departments.store');
    Route::get('/departments/{department}/edit', [DepartmentController::class, 'edit'])->name('departments.edit');
    Route::put('/departments/{department}', [DepartmentController::class, 'update'])->name('departments.update');
    Route::delete('/departments/{department}', [DepartmentController::class, 'destroy'])->name('departments.destroy');

    Route::get('/departments/{department}/parameters', [DepartmentParameterController::class, 'index'])->name('departments.parameters.index');
    Route::post('/departments/{department}/parameters', [DepartmentParameterController::class, 'store'])->name('departments.parameters.store');
    Route::put('/departments/{department}/parameters/{parameter}', [DepartmentParameterController::class, 'update'])->name('departments.parameters.update');
    Route::delete('/departments/{department}/parameters/{parameter}', [DepartmentParameterController::class, 'destroy'])->name('departments.parameters.destroy');

    Route::get('/office-logins', [OfficeLoginController::class, 'index'])->name('office-logins.index');
    Route::get('/office-logins/create', [OfficeLoginController::class, 'create'])->name('office-logins.create');
    Route::post('/office-logins', [OfficeLoginController::class, 'store'])->name('office-logins.store');
    Route::get('/office-logins/{user}/edit', [OfficeLoginController::class, 'edit'])->name('office-logins.edit');
    Route::put('/office-logins/{user}', [OfficeLoginController::class, 'update'])->name('office-logins.update');
    Route::patch('/office-logins/{user}/status', [OfficeLoginController::class, 'updateStatus'])->name('office-logins.status');
    Route::delete('/office-logins/{user}', [OfficeLoginController::class, 'destroy'])->name('office-logins.destroy');
});
