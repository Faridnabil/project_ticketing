<?php

use App\Http\Controllers\Helpdesk\TicketHelpdeskController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\CategoryController;
use App\Http\Controllers\PriorityController;
use App\Http\Controllers\StatusController;
use App\Http\Controllers\CityOrRegencyController;
use App\Http\Controllers\ProvinceController;

use App\Http\Controllers\Admin\PermissionController;
use App\Http\Controllers\Admin\UserController;
use App\Http\Controllers\Admin\RoleController;
use App\Http\Controllers\Admin\HomeAdminController;
use App\Http\Controllers\Admin\TicketController;
use App\Http\Controllers\Admin\RequestAssignmentController;
use App\Http\Controllers\Admin\RequestApprovalTicketController;
use App\Http\Controllers\ActivityLogController;

use App\Http\Controllers\Helpdesk\AttendanceHelpdeskController;
use App\Http\Controllers\Helpdesk\HomeHelpdeskController;
use App\Http\Controllers\Koordinator\HomeKoordinatorController;
use App\Http\Controllers\Koordinator\TicketKoordinatorController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\Pejabat\HomePejabatController;
use App\Http\Controllers\Pejabat\TicketPejabatController;
use App\Http\Controllers\Helpdesk\ReportController;
use App\Http\Controllers\Helpdesk\SolutionTechnicalController;
use App\Http\Controllers\SiakDev\HomeSiakDevController;
use App\Http\Controllers\SiakDev\TicketSiakDevController;
use App\Http\Controllers\StaffSubdit\HomeStaffSubditController;
use App\Http\Controllers\StaffSubdit\TicketStaffSubditController;
use App\Http\Controllers\TeknisiHardware\DeviceAssetsController;
use App\Http\Controllers\TeknisiHardware\HomeTeknisiHardwareController;
use App\Http\Controllers\FaqChatController;
use App\Http\Controllers\HelpdeskChatController;
use App\Http\Controllers\Admin\FaqManagementController;
use App\Http\Controllers\Admin\FaqAnalyticsController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Web Routes
|--------------------------------------------------------------------------
|
| Here is where you can register web routes for your application. These
| routes are loaded by the RouteServiceProvider and all of them will
| be assigned to the "web" middleware group. Make something great!
|
*/

//Notifikasi
Route::get('/notification', [NotificationController::class, 'sendnotification']);
Route::patch('/notifications/{notification}', [NotificationController::class, 'markAsRead'])->name('notifications.mark-as-read');
Route::post('/notifications/mark-all-as-read', [NotificationController::class, 'markAllAsRead'])->name('notifications.mark-all-as-read');

Route::view('/error-403', 'errors.403')->name('error-403');
Route::view('/error-404', 'errors.404')->name('error-404');
Route::view('/error-500', 'errors.500')->name('error-500');


Route::get('/', function () {
    return redirect()->route('login'); // Mengarahkan ke halaman login
});

require __DIR__ . '/auth.php';

Route::middleware(['verified', 'auth', 'role:Admin|Helpdesk|Koordinator|Staff Subdit|SIAK Dev|Pejabat|Teknisi Hardware'])->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
    Route::patch('profile/{id}/update_foto', [ProfileController::class, 'updateFoto'])->name('profile.update_foto');
});

//ADMIN, HELPDESK, KOORDINATOR, STAFF SUBDIT, SIAK DEV, PEJABAT
Route::middleware(['verified', 'auth', 'role:Admin|Helpdesk|Koordinator|Staff Subdit|SIAK Dev|Pejabat'])->group(function () {
    Route::resources([
        '/province' => ProvinceController::class,
        '/cityOrRegency' => CityOrRegencyController::class,
        '/priority' => PriorityController::class,
        '/status' => StatusController::class,
        '/category' => CategoryController::class,
    ]);

    Route::get('get-cities/{provinceId}', [TicketHelpdeskController::class, 'getCities']);

    Route::get('/province-export-format', [ProvinceController::class, 'exportFormat'])->name('province.exportFormat');
    Route::get('/province-export', [ProvinceController::class, 'export'])->name('province.export');
    Route::post('/province-import', [ProvinceController::class, 'import'])->name('province.import');

    Route::get('/city-or-regency-export-format', [CityOrRegencyController::class, 'exportFormat'])->name('cityOrRegency.exportFormat');
    Route::get('/city-or-regency-export', [CityOrRegencyController::class, 'export'])->name('cityOrRegency.export');
    Route::post('/city-or-regency-import', [CityOrRegencyController::class, 'import'])->name('cityOrRegency.import');

    Route::get('/helpdesk/tickets/yearlySummary', [HomeHelpdeskController::class, 'yearlySummary'])->name('tickets.yearlySummary');
    Route::get('/dashboard-problem/export-pdf', [HomeHelpdeskController::class, 'exportProblemPdf'])->name('dashboard.problem.exportPdf');

    // Role-aware Ticket Create Redirect (Handles Admin, Helpdesk, Koordinator, etc.)
    Route::get('/ticket-create', function() {
        $user = auth()->user();
        if ($user && $user->hasRole('Helpdesk')) {
            return redirect()->route('helpdesk.ticket.create');
        } elseif ($user && $user->hasRole('Koordinator')) {
            return redirect()->route('koordinator.ticket.create');
        } elseif ($user && $user->hasRole('Staff Subdit')) {
            return redirect()->route('staffSubdit.ticket.create');
        } elseif ($user && $user->hasRole('SIAK Dev')) {
            return redirect()->route('siakDev.ticket.create');
        } elseif ($user && $user->hasRole('Pejabat')) {
            return redirect()->route('pejabat.ticket.create');
        } else {
            return redirect()->route('admin.ticket.create');
        }
    })->name('ticket.create.redirect');

    // Role-aware Ticket Show Redirect (Redirects to correct show route for Admin, Helpdesk, Koordinator, Staff Subdit, SIAK Dev, Pejabat)
    Route::get('/ticket-redirect/{id}', function($id) {
        if (!Auth::check()) {
            return redirect()->route('login');
        }
        $user = Auth::user();
        if ($user->hasRole('Helpdesk')) {
            return redirect()->route('helpdesk.ticket.show', $id);
        } elseif ($user->hasRole('Koordinator')) {
            return redirect()->route('koordinator.ticket.show', $id);
        } elseif ($user->hasRole('Staff Subdit')) {
            return redirect()->route('staffSubdit.ticket.show', $id);
        } elseif ($user->hasRole('SIAK Dev')) {
            return redirect()->route('siakDev.ticket.show', $id);
        } elseif ($user->hasRole('Pejabat')) {
            return redirect()->route('pejabat.ticket.show', $id);
        }
        return redirect()->route('admin.ticket.show', $id);
    })->name('ticket.show.redirect');

    // FAQ Management & Analytics (Admin & Helpdesk)
    Route::get('/admin/faqs', [FaqManagementController::class, 'index'])->name('admin.faq.index');
    Route::post('/admin/faqs', [FaqManagementController::class, 'store'])->name('admin.faq.store');
    Route::put('/admin/faqs/{id}', [FaqManagementController::class, 'update'])->name('admin.faq.update');
    Route::delete('/admin/faqs/{id}', [FaqManagementController::class, 'destroy'])->name('admin.faq.destroy');
    Route::patch('/admin/faqs/{id}/toggle', [FaqManagementController::class, 'toggleActive'])->name('admin.faq.toggle');
    Route::get('/admin/faqs/template', [FaqManagementController::class, 'downloadTemplate'])->name('admin.faq.template');
    Route::get('/admin/faqs/export', [FaqManagementController::class, 'export'])->name('admin.faq.export');
    Route::post('/admin/faqs/import', [FaqManagementController::class, 'import'])->name('admin.faq.import');
    Route::post('/admin/faqs/convert-unanswered', [FaqManagementController::class, 'convertUnanswered'])->name('admin.faq.convert');
    Route::post('/admin/faqs/convert', [FaqManagementController::class, 'convertUnanswered'])->name('admin.faq.convert_unanswered');
    Route::delete('/admin/faqs/unanswered/{id}', [FaqManagementController::class, 'deleteUnanswered'])->name('admin.faq.delete_unanswered');
    Route::get('/admin/faqs/analytics', [FaqAnalyticsController::class, 'index'])->name('admin.faq.analytics');
    Route::post('/admin/faqs/toggle-ai', [FaqAnalyticsController::class, 'toggleAiStatus'])->name('admin.faq.toggle_ai');
    Route::post('/admin/faqs/update-api-key', [FaqAnalyticsController::class, 'updateApiKey'])->name('admin.faq.update_api_key');
    Route::post('/admin/faqs/switch-api-key', [FaqAnalyticsController::class, 'switchApiKey'])->name('admin.faq.switch_api_key');
    Route::post('/admin/faqs/test-api-key', [FaqAnalyticsController::class, 'testApiKey'])->name('admin.faq.test_api_key');
    Route::match(['DELETE', 'POST'], '/admin/faqs/delete-api-key/{id}', [FaqAnalyticsController::class, 'deleteApiKey'])->name('admin.faq.delete_api_key');
    Route::post('/admin/faqs/evaluation/{id}/reviewed', [FaqAnalyticsController::class, 'markReviewed'])->name('admin.faq.mark_reviewed');

    // FAQ Handover & Per-User Conversation Log Monitoring
    Route::get('/admin/faqs/handovers', [FaqManagementController::class, 'handovers'])->name('admin.faq.handovers');
    Route::match(['GET', 'POST'], '/admin/faqs/handovers/{id}/toggle-status', [FaqManagementController::class, 'toggleHandoverStatus'])->name('admin.faq.handovers.toggle');
    Route::get('/admin/faqs/handovers/{id}/conversation', [FaqManagementController::class, 'getHandoverConversation'])->name('admin.faq.handovers.conversation');
    Route::get('/admin/faqs/conversations/detail', [FaqManagementController::class, 'getConversationDetail'])->name('admin.faq.conversation.detail');
});

// FAQ Chat Assistant & In-App Live Chat Helpdesk (Seluruh Role Pengguna Terautentikasi)
Route::middleware(['verified', 'auth', 'role:Admin|Helpdesk|Koordinator|Staff Subdit|SIAK Dev|Pejabat|Teknisi Hardware'])->group(function () {
    Route::get('/faq-chat', [FaqChatController::class, 'index'])->name('faq.chat.index');
    Route::get('/faq-chat/history', [FaqChatController::class, 'history'])->name('faq.chat.history');
    Route::post('/faq-chat/ask', [FaqChatController::class, 'ask'])->name('faq.chat.ask');
    Route::post('/faq-chat/feedback', [FaqChatController::class, 'feedback'])->name('faq.chat.feedback');
    Route::post('/faq-chat/action', [FaqChatController::class, 'action'])->name('faq.chat.action');
    Route::post('/faq-chat/reset', [FaqChatController::class, 'reset'])->name('faq.chat.reset');
    Route::get('/faq-chat/popular', [FaqChatController::class, 'popular'])->name('faq.chat.popular');
    Route::get('/faq-chat/detail/{id}', [FaqChatController::class, 'show'])->name('faq.chat.detail');

    Route::get('/helpdesk-chat', [HelpdeskChatController::class, 'index'])->name('helpdesk.chat.index');
    Route::post('/helpdesk-chat/start', [HelpdeskChatController::class, 'start'])->name('helpdesk.chat.start');
    Route::get('/helpdesk-chat/unread-count', [HelpdeskChatController::class, 'unreadCount'])->name('helpdesk.chat.unread');
    Route::post('/helpdesk-chat/{chat}/claim', [HelpdeskChatController::class, 'claim'])->name('helpdesk.chat.claim');
    Route::post('/helpdesk-chat/{chat}/close', [HelpdeskChatController::class, 'close'])->name('helpdesk.chat.close');
    Route::get('/helpdesk-chat/{chat}/messages', [HelpdeskChatController::class, 'fetchMessages'])->name('helpdesk.chat.messages');
    Route::post('/helpdesk-chat/{chat}/messages', [HelpdeskChatController::class, 'sendMessage'])->name('helpdesk.chat.send');
});

//ADMIN
Route::middleware(['verified', 'auth', 'role:Admin'])->name('admin.')->group(function () {
    Route::get('/admin/dashboard', [HomeAdminController::class, 'index'])->name('dashboard.index');
    Route::get('/admin/dashboardAll', [HomeAdminController::class, 'indexAll'])->name('dashboard.indexAll');
    Route::get('/admin/dashboardProblem', [HomeAdminController::class, 'indexProblem'])->name('dashboard.indexProblem');
    Route::get('/admin/tickets/chart', [HomeAdminController::class, 'getTicketChartData']);
    Route::get('/admin/tickets/dailyChart', [HomeAdminController::class, 'getDailyTicketChartData']);
    Route::get('/admin/tickets/todaydailychart', [HomeAdminController::class, 'todaygetTicketChartData'])->name('tickets.todaydailychart');

    Route::resources([
        '/admin/role' => RoleController::class,
        '/admin/permission' => PermissionController::class,
        '/admin/user' => UserController::class,
        '/admin/ticket' => TicketController::class,
    ]);
    Route::post('/admin/role/{id}/toggle-chatbot', [RoleController::class, 'toggleChatbot'])->name('role.toggleChatbot');


    Route::post('/admin/TicketStore', [TicketController::class, 'store_comment'])->name('tickets.store');
    Route::put('/admin/TicketUpdate/{id}', [TicketController::class, 'update_comment'])->name('tickets.update');

    Route::put('/admin/sendtTicket/{id}', [TicketController::class, 'send_ticket'])->name('tickets.send');
    Route::post('/admin/status-ticket/{id}', [TicketController::class, 'status_ticket'])->name('tickets.statusTicket');

    Route::get('/admin/approve-assignment', [RequestAssignmentController::class, 'index'])->name('requestAssignment.index');
    Route::post('/admin/approve-assignment/{requestAssignment}', [TicketController::class, 'approve_assignment'])->name('ticket.approveAssignment');
    Route::put('/ticket/{id}/update-approval', [RequestApprovalTicketController::class, 'update_ticket_approval'])->name('ticket.update_approval');

    Route::get('/admin/activity-log', [ActivityLogController::class, 'index'])->name('activityLog.index');
    Route::get('/admin/activity-log/shift', [ActivityLogController::class, 'shiftMonitoring'])->name('activityLog.shift');
});

// HELPDESK
Route::middleware(['verified', 'auth', 'role:Helpdesk|Admin'])->name('helpdesk.')->group(function () {
    Route::get('/helpdesk/dashboard', [HomeHelpdeskController::class, 'index'])->name('dashboard.index');
    Route::get('/helpdesk/dashboardAll', [HomeHelpdeskController::class, 'indexAll'])->name('dashboard.indexAll');
    Route::get('/helpdesk/dashboardProblem', [HomeHelpdeskController::class, 'indexProblem'])->name(name: 'dashboard.indexProblem');
    Route::get('/helpdesk/tickets/chart', [HomeHelpdeskController::class, 'getTicketChartData']);
    Route::get('/helpdesk/tickets/dailyChart', [HomeHelpdeskController::class, 'getDailyTicketChartData']);
    Route::get('/helpdesk/tickets/todaydailychart', [HomeHelpdeskController::class, 'todaygetTicketChartData'])->name('tickets.todaydailychart');
    Route::get('/helpdesk/tickets/cities/{province}', [HomeHelpdeskController::class, 'getCities'])
        ->name('tickets.getCitiesProblems');
    Route::resources([
        '/helpdesk/ticket' => TicketHelpdeskController::class,
        '/helpdesk/attendance' => AttendanceHelpdeskController::class,
        // '/helpdesk/report' => ReportController::class,
    ]);

    web:
    // Form untuk lupa absen
    Route::post('/helpdesk/attendance/forgot', [AttendanceHelpdeskController::class, 'storeForgotAttendance'])->name('attendance.storeForgot');

    Route::get('/helpdesk/confirm/{ticket}', [TicketHelpdeskController::class, 'confirm'])->name('tickets.confirm');

    Route::post('/helpdesk/TicketStore', [TicketHelpdeskController::class, 'store_comment'])->name('tickets.store');
    Route::put('/helpdesk/TicketUpdate/{id}', [TicketHelpdeskController::class, 'update_comment'])->name('tickets.update');
    Route::put('/helpdesk/sendTicket/{id}', [TicketHelpdeskController::class, 'send_ticket'])->name('tickets.send');

    Route::post('/helpdesk/status-ticket/{id}', [TicketHelpdeskController::class, 'status_ticket'])->name('tickets.statusTicket');

    Route::get('/helpdesk/newTicket', [TicketHelpdeskController::class, 'newTicket'])->name('newTickets.index');
    Route::get('/helpdesk/today', [TicketHelpdeskController::class, 'indexToday'])->name('tickets.indexToday');

    // Report Routes
    Route::get('/helpdesk/report', [ReportController::class, 'index'])->name('report.index');
    Route::post('/helpdesk/report/filter', [ReportController::class, 'index'])->name('report.filter');
    Route::get('/helpdesk/report/export', [ReportController::class, 'export_ticket'])->name('report.export');
    Route::get('/helpdesk/report/export-pdf', [ReportController::class, 'export_ticket_pdf'])->name('report.export_pdf');
    Route::get('helpdesk/report/preview_pdf', [ReportController::class, 'preview_ticket_pdf'])->name('report.preview_pdf');
    Route::get('/helpdesk/reportNoted/export', [ReportController::class, 'export_noted_ticket'])->name('reportNoted.export');

    //Solution
    Route::get('/helpdesk/solution', [SolutionTechnicalController::class, 'index'])->name('solution.index');
    Route::get('/helpdesk/solution/{ticket}/edit', [SolutionTechnicalController::class, 'edit'])->name('solution.edit');
    Route::put('/helpdeks/solution/{id}', [SolutionTechnicalController::class, 'update'])->name('solution.update');
    Route::get('/helpdesk/solution/{ticket}', [SolutionTechnicalController::class, 'confirm'])->name('tickets.solution');

});


//KOORDINATOR
Route::middleware(['verified', 'auth', 'role:Koordinator'])->name('koordinator.')->group(function () {
    Route::get('/koordinator/dashboard', [HomeKoordinatorController::class, 'index'])->name('dashboard.index');
    Route::get('/koordinator/dashboardAll', [HomeKoordinatorController::class, 'indexAll'])->name('dashboard.indexAll');
    Route::get('/koordinator/dashboardProblem', [HomeKoordinatorController::class, 'indexProblem'])->name('dashboard.indexProblem');
    Route::get('/koordinator/tickets/chart', [HomeKoordinatorController::class, 'getTicketChartData']);
    Route::get('/koordinator/tickets/dailyChart', [HomeKoordinatorController::class, 'getDailyTicketChartData']);
    Route::get('/koordinator/tickets/todaydailychart', [HomekoordinatorController::class, 'todaygetTicketChartData'])->name('tickets.todaydailychart');

    Route::resources([
        '/koordinator/ticket' => TicketKoordinatorController::class,
    ]);

    Route::get('/koordinator/confirm/{ticket}', [TicketKoordinatorController::class, 'confirm'])->name('tickets.confirm');

    Route::post('/koordinator/TicketStore', [TicketKoordinatorController::class, 'store_comment'])->name('tickets.store');
    Route::put('/koordinator/TicketUpdate/{id}', [TicketKoordinatorController::class, 'update_comment'])->name('tickets.update');

    Route::put('/koordinator/sendtTicket/{id}', [TicketKoordinatorController::class, 'send_ticket'])->name('tickets.send');
    Route::post('/koordinator/status-ticket/{id}', [TicketKoordinatorController::class, 'status_ticket'])->name('tickets.statusTicket');
});


//STAFF SUBDIT
Route::middleware(['verified', 'auth', 'role:Staff Subdit'])->name('staffSubdit.')->group(function () {
    Route::get('/staff-subdit/dashboard', [HomeStaffSubditController::class, 'index'])->name('dashboard.index');
    Route::get('/staff-subdit/dashboardAll', [HomeStaffSubditController::class, 'indexAll'])->name('dashboard.indexAll');
    Route::get('/staff-subdit/dashboardProblem', [HomeStaffSubditController::class, 'indexProblem'])->name('dashboard.indexProblem');
    Route::get('/staff-subdit/tickets/chart', [HomeStaffSubditController::class, 'getTicketChartData']);
    Route::get('/staff-subdit/tickets/dailyChart', [HomeStaffSubditController::class, 'getDailyTicketChartData']);
    Route::get('/staff-subdit/tickets/todaydailychart', [HomeStaffSubditController::class, 'todaygetTicketChartData'])->name('tickets.todaydailychart');


    Route::resources([
        '/staff-subdit/ticket' => TicketStaffSubditController::class,
    ]);

    Route::get('/staff-subdit/confirm/{ticket}', [TicketStaffSubditController::class, 'confirm'])->name('tickets.confirm');
    Route::post('/staff-subdit/TicketStore', [TicketStaffSubditController::class, 'store_comment'])->name('tickets.store');
    Route::put('/staff-subdit/TicketUpdate/{id}', [TicketStaffSubditController::class, 'update_comment'])->name('tickets.update');
    Route::put('/staff-subdit/sendtTicket/{id}', [TicketStaffSubditController::class, 'send_ticket'])->name('tickets.send');
    Route::post('/staff-subdit/status-ticket/{id}', [TicketStaffSubditController::class, 'status_ticket'])->name('tickets.statusTicket');
});


//SIAK DEV
Route::middleware(['verified', 'auth', 'role:SIAK Dev'])->name('siakDev.')->group(function () {
    Route::get('/siak-dev/dashboard', [HomeSiakDevController::class, 'index'])->name('dashboard.index');
    Route::get('/siak-dev/dashboardAll', [HomeSiakDevController::class, 'indexAll'])->name('dashboard.indexAll');
    Route::get('/siak-dev/dashboardProblem', [HomeSiakDevController::class, 'indexProblem'])->name('dashboard.indexProblem');
    Route::get('/siak-dev/tickets/chart', [HomeSiakDevController::class, 'getTicketChartData']);
    Route::get('/siak-dev/tickets/dailyChart', [HomeSiakDevController::class, 'getDailyTicketChartData']);
    Route::get('/siak-dev/tickets/todaydailychart', [HomeSiakDevController::class, 'todaygetTicketChartData'])->name('tickets.todaydailychart');

    Route::resources([
        '/siak-dev/ticket' => TicketSiakDevController::class,
    ]);
    Route::get('/siak-dev/confirm/{ticket}', [TicketSiakDevController::class, 'confirm'])->name('tickets.confirm');

    Route::post('/siak-dev/TicketStore', [TicketSiakDevController::class, 'store_comment'])->name('tickets.store');
    Route::put('/siak-dev/TicketUpdate/{id}', [TicketSiakDevController::class, 'update_comment'])->name('tickets.update');
    Route::put('/siak-dev/sendtTicket/{id}', [TicketSiakDevController::class, 'send_ticket'])->name('tickets.send');
    Route::post('/siak-dev/status-ticket/{id}', [TicketSiakDevController::class, 'status_ticket'])->name('tickets.statusTicket');
});


//PEJABAT
Route::middleware(['verified', 'auth', 'role:Pejabat'])->name('pejabat.')->group(function () {
    Route::get('/pejabat/dashboard', [HomePejabatController::class, 'index'])->name('dashboard.index');
    Route::get('/pejabat/dashboardAll', [HomePejabatController::class, 'indexAll'])->name('dashboard.indexAll');
    Route::get('/pejabat/dashboardProblem', [HomePejabatController::class, 'indexProblem'])->name('dashboard.indexProblem');
    Route::get('/pejabat/tickets/chart', [HomePejabatController::class, 'getTicketChartData']);
    Route::get('/pejabat/tickets/dailyChart', [HomePejabatController::class, 'getDailyTicketChartData']);
    Route::get('/pejabat/tickets/todaydailychart', [HomePejabatController::class, 'todaygetTicketChartData'])->name('tickets.todaydailychart');

    Route::resources([
        '/pejabat/ticket' => TicketPejabatController::class,
    ]);
    Route::post('/pejabat/TicketStore', [TicketPejabatController::class, 'store_comment'])->name('tickets.store');
    Route::put('/pejabat/TicketUpdate/{id}', [TicketPejabatController::class, 'update_comment'])->name('tickets.update');
    Route::put('/pejabat/sendtTicket/{id}', [TicketPejabatController::class, 'send_ticket'])->name('tickets.send');
    Route::post('/pejabat/status-ticket/{id}', [TicketPejabatController::class, 'status_ticket'])->name('tickets.statusTicket');
});

//TEKNISI HARDWARE
Route::middleware(['verified', 'auth', 'role:Teknisi Hardware'])->name('teknisiHardware.')->group(function () {
    Route::get('/teknisi-hardware/dashboard', [HomeTeknisiHardwareController::class, 'index'])->name('dashboard.index');
    Route::get('/teknisi-hardware/tickets/chart', [HomeTeknisiHardwareController::class, 'getTicketChartData']);
    Route::get('/teknisi-hardware/tickets/dailyChart', [HomeTeknisiHardwareController::class, 'getDailyTicketChartData']);
    Route::resources([
        '/teknisi-hardware/deviceAssets' => DeviceAssetsController::class,
    ]);
});
