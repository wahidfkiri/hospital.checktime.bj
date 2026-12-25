<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\CheckTimeController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\AreaController;
use App\Http\Controllers\DepartmentController;
use App\Http\Controllers\EmployeeController;
use App\Http\Controllers\DeviceController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\ClientController;
use App\Http\Controllers\LeaveController;
use App\Http\Controllers\HolidayController;
use App\Http\Controllers\UserController;
use App\Http\Controllers\WorkHourController;
use App\Http\Controllers\ScheduleController;
use App\Http\Controllers\AbsenceController;
use App\Http\Controllers\DelayController;
use App\Http\Controllers\DailyAttendanceController;
use App\Http\Controllers\DailyAttendanceTestController;
use App\Http\Controllers\CheckinController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\ScheduleRotationController;
use App\Http\Controllers\ScheduleAssignmentController;
use App\Http\Controllers\EmployeeScheduleController;
use App\Http\Controllers\EmployeePermissionController;
use App\Http\Controllers\CustomReportController;
use App\Http\Controllers\ReportTemplateController;
use App\Http\Controllers\MailtrapController;
use App\Http\Controllers\SettingsController;
use App\Http\Controllers\SignataireController;
use App\Http\Controllers\BiometricController;
use App\Http\Controllers\MissionController;
use App\Http\Controllers\Admin\ClientAdminController;
use App\Http\Controllers\Employee\EmployeeSpaceController;
use App\Http\Controllers\EmployeeAccountController;

/*
|--------------------------------------------------------------------------
| Web Routes
|--------------------------------------------------------------------------
|
| Here is where you can register web routes for your application. These
| routes are loaded by the RouteServiceProvider within a group which
| contains the "web" middleware group. Now create something great!
|
*/

Route::get('/welcome', function () {
    return view('welcome');
});

Route::get('/', function () {
    return view('auth.login');
})->middleware('guest');



Route::get('/checktime/token', [CheckTimeController::class, 'testToken']);
Route::get('/checktime/devices', [CheckTimeController::class, 'getDevices']);
Route::get('/checktime/employees', [CheckTimeController::class, 'getEmployees']);
Route::post('/checktime/employees/create', [CheckTimeController::class, 'createEmployee']);
Route::get('/checktime/transactions', [CheckTimeController::class, 'getTransactions']);

Auth::routes();

// Point d'entrée après connexion et à l'ouverture de l'application mobile :
// le personnel n'a pas accès au tableau de bord, il est dirigé vers son espace.
Route::get('/home', function() { 
    return redirect()->route(auth()->user()?->hasRole('employee') ? 'espace.dashboard' : 'dashboard');
})->name('home');

Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLoginForm'])->name('login')->middleware('guest');
    Route::post('/login', [AuthController::class, 'login'])->name('login.post')->middleware('guest');
});

/*
 * La déconnexion ne demande qu'une session ouverte : ni rôle, ni client actif.
 * Placée dans le groupe métier, elle était inaccessible au super-admin n'ayant
 * pas encore choisi de client (renvoyé vers la sélection par `client.active`)
 * comme au personnel, absent de `role:super-admin|client`.
 */
Route::post('/logout', [AuthController::class, 'logout'])
    ->middleware(['web', 'auth'])
    ->name('logout');

Route::middleware(['auth','web', 'role:super-admin|client|client-user','client.active'])->group(function () {
Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');
Route::get('/dashboard/stats', [DashboardController::class, 'getStatsJson'])->name('super-admin.stats');
    Route::get('/client/{client}/details', [DashboardController::class, 'getClientDetails'])->name('client.details');
Route::get('/api/weekly-stats', [DashboardController::class, 'getWeeklyStats'])->name('api.weekly-stats');
    // L'URI /admin/clients appartient désormais à l'espace super-admin
    // (voir plus bas). La vue clients.index reste accessible via /clients.

    // Route principale pour afficher la liste (avec DataTable)
    Route::get('/clients', [ClientController::class, 'index'])
        ->name('clients.index');
    
  


Route::prefix('devices')->name('devices.')->middleware('permission:menu.devices')->group(function () {
    Route::get('/', [DeviceController::class, 'index'])->name('index');
    Route::get('/local', [DeviceController::class, 'getLocalDevices'])->name('local');
    Route::post('/sync', [DeviceController::class, 'sync'])->name('sync');
    Route::post('/force-sync', [DeviceController::class, 'forceSync'])->name('force-sync');
    Route::get('/status', [DeviceController::class, 'syncStatus'])->name('status');
    Route::post('/reset', [DeviceController::class, 'resetAndSync'])->name('reset');   
});

Route::prefix('leaves')->name('leaves.')->middleware('permission:menu.leaves')->group(function () {
    Route::get('/', [LeaveController::class, 'index'])->name('index');
    Route::post('/', [LeaveController::class, 'store'])->name('store');
    Route::put('/{id}', [LeaveController::class, 'update'])->name('update');
    Route::get('/{id}/edit', [LeaveController::class, 'edit'])->name('edit');
    Route::delete('/{id}', [LeaveController::class, 'destroy'])->name('destroy');
    Route::get('/datatable', [LeaveController::class, 'datatable'])->name('datatable');
    Route::put('/{id}/status', [LeaveController::class, 'updateStatus'])->name('status');
});

// Jours fériés (scopés client) — gestion CRUD
Route::prefix('holidays')->name('holidays.')->middleware('permission:menu.holidays')->group(function () {
    Route::get('/', [HolidayController::class, 'index'])->name('index');
    Route::get('/datatable', [HolidayController::class, 'datatable'])->name('datatable');
    Route::post('/', [HolidayController::class, 'store'])->name('store');
    Route::get('/{id}/edit', [HolidayController::class, 'edit'])->name('edit');
    Route::put('/{id}', [HolidayController::class, 'update'])->name('update');
    Route::delete('/{id}', [HolidayController::class, 'destroy'])->name('destroy');
});

// Utilisateurs (sous-comptes) du client — accès fin par permission
Route::prefix('users')->name('users.')->middleware('permission:menu.users')->group(function () {
    Route::get('/', [UserController::class, 'index'])->name('index');
    Route::post('/', [UserController::class, 'store'])->name('store');
    Route::get('/{id}', [UserController::class, 'show'])->name('show');
    Route::put('/{id}', [UserController::class, 'update'])->name('update');
    Route::delete('/{id}', [UserController::class, 'destroy'])->name('destroy');
});

    Route::get('/profile', [ProfileController::class, 'index'])->name('profile');
    Route::put('/profile/update', [ProfileController::class, 'update'])->name('profile.update');


   

// Horaires rotatifs
Route::prefix('rotations')->name('rotations.')->middleware('permission:menu.employee-schedules')->group(function () {
    Route::get('/', [ScheduleRotationController::class, 'index'])->name('index');
    Route::post('/', [ScheduleRotationController::class, 'store'])->name('store');
    Route::put('/{scheduleRotation}', [ScheduleRotationController::class, 'update'])->name('update');
    Route::delete('/{scheduleRotation}', [ScheduleRotationController::class, 'destroy'])->name('destroy');
    Route::post('/generate', [ScheduleRotationController::class, 'generateNextRotations'])->name('generate');
});



// Gestion des autorisations (Absences/Retards/Congés)
Route::prefix('authorizations')->name('authorizations.')->middleware('permission:menu.employee-permissions')->group(function () {
    // Absences
    Route::prefix('absences')->name('absences.')->group(function () {
        // [désactivé — AbsenceController inexistant] Route::get('/', [AbsenceController::class, 'index'])->name('index');
        // [désactivé — AbsenceController inexistant] Route::post('/', [AbsenceController::class, 'store'])->name('store');
        // [désactivé — AbsenceController inexistant] Route::put('/{absence}', [AbsenceController::class, 'update'])->name('update');
        // [désactivé — AbsenceController inexistant] Route::delete('/{absence}', [AbsenceController::class, 'destroy'])->name('destroy');
        // [désactivé — AbsenceController inexistant] Route::post('/{absence}/approve', [AbsenceController::class, 'approve'])->name('approve');
        // [désactivé — AbsenceController inexistant] Route::post('/{absence}/reject', [AbsenceController::class, 'reject'])->name('reject');
    });
    
    // Retards
    Route::prefix('delays')->name('delays.')->group(function () {
        Route::get('/', [DelayController::class, 'index'])->name('index');
        Route::post('/', [DelayController::class, 'store'])->name('store');
        Route::put('/{delay}', [DelayController::class, 'update'])->name('update');
        Route::delete('/{delay}', [DelayController::class, 'destroy'])->name('destroy');
    });


    // Routes supplémentaires
    Route::prefix('employee-permissions')->name('employee-permissions.')->group(function () {
        Route::get('/', [EmployeePermissionController::class, 'index'])->name('index');
        Route::post('/', [EmployeePermissionController::class, 'store'])->name('store');
        Route::get('/{employeePermission}', [EmployeePermissionController::class, 'show'])->name('show'); 
        Route::get('/{employeePermission}/edit', [EmployeePermissionController::class, 'edit'])->name('edit');
        Route::put('/{employeePermission}', [EmployeePermissionController::class, 'update'])->name('update');
        Route::delete('/{employeePermission}', [EmployeePermissionController::class, 'destroy'])->name('delete');
        Route::post('/{employeePermission}/approve', [EmployeePermissionController::class, 'approve'])->name('approve');
        Route::post('/{employeePermission}/reject', [EmployeePermissionController::class, 'reject'])->name('reject');
        Route::get('/employee/{employee}', [EmployeePermissionController::class, 'byEmployee'])->name('by-employee');
        Route::get('/client/{client}', [EmployeePermissionController::class, 'byClient'])->name('by-client');
        Route::get('/export', [EmployeePermissionController::class, 'export'])->name('export');
    });
    // Congés (existant)
    Route::resource('leaves', LeaveController::class);
});

// Gestion des présences
Route::prefix('daily-attendance')->middleware('permission:menu.daily-attendance')->group(function () {
    Route::get('/', [DailyAttendanceController::class, 'index'])->name('daily-attendance.index');
    Route::get('/data', [DailyAttendanceController::class, 'getData'])->name('daily-attendance.data');
    Route::post('/sync', [DailyAttendanceController::class, 'sync'])->name('daily-attendance.sync');
    Route::get('/sync-status', [DailyAttendanceController::class, 'syncStatus'])->name('daily-attendance.sync-status');
    Route::get('/test-api', [DailyAttendanceController::class, 'testSync'])->name('daily-attendance.test-api');
    Route::get('/debug-codes', [DailyAttendanceController::class, 'debugEmpCodes'])->name('daily-attendance.debug-codes');
     Route::get('/get-employee-by-code', [DailyAttendanceController::class, 'getEmployeeByCode'])->name('daily-attendance.get-employee-by-code');
     Route::post('/export-pdf', [DailyAttendanceController::class, 'exportPDF'])->name('daily-attendance.export-pdf');
     Route::get('/api-diagnostic', [DailyAttendanceController::class, 'apiDiagnostic'])->name('api.diagnostic');
});

// Rapports
Route::prefix('reports')->name('reports.')->middleware('permission:menu.reports')->group(function () {
    Route::get('/absences-delays', [ReportController::class, 'absencesDelays'])->name('absences-delays');
    Route::get('/attendances', [ReportController::class, 'absencesDelays'])->name('attendance');
    Route::get('/custom', [ReportController::class, 'custom'])->name('custom');
    Route::get('/export', [ReportController::class, 'export'])->name('export');
    Route::get('/automated', [ReportController::class, 'automated'])->name('automated');
    Route::get('/data', [ReportController::class, 'getData'])->name('data');
    Route::get('/debug', [ReportController::class, 'debugGetData'])->name('reports.debug');
    Route::post('/export/pdf', [ReportController::class, 'exportPdf'])->name('export.pdf');
    Route::get('/preview/pdf', [ReportController::class, 'previewPdf'])->name('preview.pdf');

    Route::post('/custom/export-pdf', [CustomReportController::class, 'exportCustomPdf'])
        ->name('reports.custom.export.pdf');
    
    // Route pour vérifier le statut
    Route::get('/custom/check-pdf-status/{request_id}', [CustomReportController::class, 'checkPdfStatus'])
        ->name('reports.custom.check-pdf-status');
    
    // Route pour télécharger
    Route::get('/custom/download-pdf/{request_id}', [CustomReportController::class, 'downloadPdf'])
        ->name('reports.custom.download-pdf');
    
    // Route synchrone (pour backup)
    Route::post('/custom/export-pdf-sync', [CustomReportController::class, 'exportCustomPdfSync'])
        ->name('reports.custom.export.pdf.sync');
});


// Paramètres
Route::prefix('settings')->middleware('permission:menu.settings')->group(function () {
    Route::get('/', [SettingsController::class, 'index'])->name('settings.index');
    Route::post('/update', [SettingsController::class, 'update'])->name('settings.update');

    // Diagnostic et essai de l'envoi par l'API Mailtrap.
    Route::get('/mailtrap/status', [MailtrapController::class, 'status'])->name('settings.mailtrap.status');
    Route::post('/mailtrap/test', [MailtrapController::class, 'sendTest'])->name('settings.mailtrap.test');
    Route::post('/test-rh', [SettingsController::class, 'testRhEmail'])->name('settings.test.rh');
    Route::post('/test-employees', [SettingsController::class, 'testEmployeesEmail'])->name('settings.test.employees');
    Route::get('/status', [SettingsController::class, 'getStatus'])->name('settings.status');

    // Signataires (cartouche de signatures des rapports)
    Route::get('/signataires', [SignataireController::class, 'index'])->name('settings.signataires.index');
    Route::post('/signataires/postes', [SignataireController::class, 'storePoste'])->name('settings.signataires.postes.store');
    Route::put('/signataires/postes/{id}', [SignataireController::class, 'updatePoste'])->name('settings.signataires.postes.update');
    Route::delete('/signataires/postes/{id}', [SignataireController::class, 'destroyPoste'])->name('settings.signataires.postes.destroy');
    Route::post('/signataires/responsables', [SignataireController::class, 'storeSignataire'])->name('settings.signataires.responsables.store');
    Route::delete('/signataires/responsables/{id}', [SignataireController::class, 'destroySignataire'])->name('settings.signataires.responsables.destroy');

    // Modèles d'édition du rapport d'assiduité et de ponctualité
    Route::prefix('modeles-rapport')->name('settings.report-templates.')->group(function () {
        Route::get('/', [ReportTemplateController::class, 'index'])->name('index');
        Route::get('/list', [ReportTemplateController::class, 'list'])->name('list');
        Route::post('/', [ReportTemplateController::class, 'store'])->name('store');
        Route::put('/{id}', [ReportTemplateController::class, 'update'])->name('update');
        Route::delete('/{id}', [ReportTemplateController::class, 'destroy'])->name('destroy');
        Route::post('/{id}/default', [ReportTemplateController::class, 'setDefault'])->name('default');
        Route::post('/{id}/duplicate', [ReportTemplateController::class, 'duplicate'])->name('duplicate');
    });
});
// Routes pour le rapport personnalisé
Route::get('/rapport/presence-ponctualite', [CustomReportController::class, 'presencePonctualite'])->middleware('permission:menu.reports')->name('reports.custom.presence');
Route::post('/rapport/presence-ponctualite/generate', [CustomReportController::class, 'generateCustomReport'])->middleware('permission:menu.reports')->name('reports.custom.generate');
Route::post('/rapport/presence-ponctualite/export-pdf', [CustomReportController::class, 'exportCustomPdf'])->name('reports.custom.export.pdf');
Route::post('/rapport/presence-ponctualite/export-dept-pdf', [CustomReportController::class, 'exportCustomPdfByDept'])->middleware('permission:menu.reports')->name('reports.export-department-pdf');

// Tableau de Suivi de la Ponctualite - grille employes x jours ouvres
Route::prefix('rapport/suivi-ponctualite')
    ->name('reports.suivi-ponctualite.')
    ->middleware('permission:menu.reports')
    ->group(function () {
        Route::get('/', [CustomReportController::class, 'suiviPonctualite'])->name('index');
        Route::get('/generate', [CustomReportController::class, 'generateSuiviPonctualite'])->name('generate');
        Route::get('/export-pdf', [CustomReportController::class, 'exportSuiviPonctualitePdf'])->name('export.pdf');
        Route::get('/export-excel', [CustomReportController::class, 'exportSuiviPonctualiteExcel'])->name('export.excel');
    });


// Accès du personnel au portail (créés par l'administrateur du client)
Route::prefix('employees/{id}/account')->name('employees.account.')->middleware('permission:menu.users')->group(function () {
    Route::post('/', [EmployeeAccountController::class, 'store'])->name('store');
    Route::delete('/', [EmployeeAccountController::class, 'destroy'])->name('destroy');
    Route::post('/reset-password', [EmployeeAccountController::class, 'resetPassword'])->name('reset');
});

Route::prefix('missions')->name('missions.')->middleware('permission:menu.missions')->group(function () {
    Route::get('/', [MissionController::class, 'index'])->name('index');
    Route::post('/', [MissionController::class, 'store'])->name('store');
    Route::get('/generate-reference', [MissionController::class, 'generateReference'])->name('generate-reference');
    Route::get('/{id}', [MissionController::class, 'show'])->name('show');
    Route::put('/{id}', [MissionController::class, 'update'])->name('update');
    Route::delete('/{id}', [MissionController::class, 'destroy'])->name('destroy');
});

});

/*
|--------------------------------------------------------------------------
| Espace super-admin
|--------------------------------------------------------------------------
| Pilotage multi-clients et sélection du contexte de travail. Ces routes ne
| passent pas par `client.active` : le super-admin y accède justement pour
| choisir son client.
*/
Route::middleware(['web', 'auth', 'role:super-admin'])
    ->prefix('admin')
    ->name('admin.')
    ->group(function () {
        Route::get('/clients', [ClientAdminController::class, 'index'])->name('clients.index');
        Route::post('/clients', [ClientAdminController::class, 'store'])->name('clients.store');
        Route::get('/clients/{id}/entrer', [ClientAdminController::class, 'select'])->name('clients.select');
        Route::get('/clients/quitter', [ClientAdminController::class, 'release'])->name('clients.release');
        Route::post('/clients/{id}/toggle-status', [ClientAdminController::class, 'toggleStatus'])->name('clients.toggle');
        Route::post('/clients/{id}/mot-de-passe', [ClientAdminController::class, 'resetPassword'])->name('clients.password');

        // Modification, suppression et vérification du jeton biométrique.
        Route::post('/clients/test-token', [ClientAdminController::class, 'testToken'])->name('clients.test-token');
        Route::get('/clients/{id}/edit', [ClientAdminController::class, 'edit'])->name('clients.edit');
        Route::put('/clients/{id}', [ClientAdminController::class, 'update'])->name('clients.update');
        Route::get('/clients/{id}/impact-suppression', [ClientAdminController::class, 'deletionImpact'])->name('clients.impact');
        Route::delete('/clients/{id}', [ClientAdminController::class, 'destroy'])->name('clients.destroy');
    });

/*
|--------------------------------------------------------------------------
| Espace du personnel
|--------------------------------------------------------------------------
| Chaque écran part de la fiche personnel liée au compte connecté : aucun
| identifiant d'employé n'est accepté depuis la requête.
*/
Route::middleware(['web', 'auth', 'role:employee'])
    ->prefix('mon-espace')
    ->name('espace.')
    ->group(function () {
        Route::get('/', [EmployeeSpaceController::class, 'dashboard'])->name('dashboard');
        Route::get('/planning', [EmployeeSpaceController::class, 'planning'])->name('planning');
        Route::get('/pointages', [EmployeeSpaceController::class, 'presence'])->name('presence');
        Route::get('/honoraires', [EmployeeSpaceController::class, 'honoraires'])->name('honoraires');
        Route::get('/honoraires/pdf', [EmployeeSpaceController::class, 'exportHonoraires'])->name('honoraires.pdf');
        Route::get('/demandes', [EmployeeSpaceController::class, 'demandes'])->name('demandes');
        Route::post('/demandes/permission', [EmployeeSpaceController::class, 'storePermission'])->name('demandes.permission');
        Route::post('/demandes/conge', [EmployeeSpaceController::class, 'storeLeave'])->name('demandes.leave');
    });

Route::middleware(['auth','web'])->group(function () {
    // Route pour les transactions
    Route::get('/api/transactions', [BiometricController::class, 'getTransactions']);
    
    // Route pour la vérification biométrique (identification par id unique de l'employé)
    Route::get('/api/biometric/{id}', [BiometricController::class, 'getBiometricVerification']);
});