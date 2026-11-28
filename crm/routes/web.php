<?php

use App\Http\Controllers\AnalyticsController;
use App\Http\Controllers\AutomationController;
use App\Http\Controllers\BotController;
use App\Http\Controllers\AvailabilityController;
use App\Http\Controllers\CampaignController;
use App\Http\Controllers\InboxController;
use App\Http\Controllers\QuoteController;
use App\Http\Controllers\ReplyTemplateController;
use App\Http\Controllers\SystemController;
use App\Http\Controllers\WhatsAppSettingsController;
use App\Http\Controllers\AttendanceController;
use App\Http\Controllers\AuditController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\ClashController;
use App\Http\Controllers\CustomerController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\LeadController;
use App\Http\Controllers\MasterController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\ProductController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\RoleController;
use App\Http\Controllers\SearchController;
use App\Http\Controllers\SettingsController;
use App\Http\Controllers\SetupController;
use App\Http\Controllers\TargetController;
use App\Http\Controllers\TaskController;
use App\Http\Controllers\UserController;
use Illuminate\Support\Facades\Route;

// First run only: the company enters its own details.
Route::get('/setup', [SetupController::class, 'show'])->name('setup.show');
Route::post('/setup', [SetupController::class, 'store'])->middleware('throttle:5,1')->name('setup.store');

Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:60,1'); // per-email lock is inside the controller
    Route::get('/login/otp', [AuthController::class, 'showOtp'])->name('login.otp');
    Route::post('/login/otp', [AuthController::class, 'verifyOtp'])->middleware('throttle:60,1');
    Route::get('/forgot-password', [\App\Http\Controllers\PasswordResetController::class, 'showForgot'])->name('password.request');
    Route::post('/forgot-password', [\App\Http\Controllers\PasswordResetController::class, 'sendLink'])->middleware('throttle:10,1')->name('password.email');
    Route::get('/reset-password/{token}', [\App\Http\Controllers\PasswordResetController::class, 'showReset'])->name('password.reset')->where('token', '[A-Za-z0-9]{20,100}');
    Route::post('/reset-password', [\App\Http\Controllers\PasswordResetController::class, 'reset'])->middleware('throttle:10,1')->name('password.update');
});

Route::middleware('auth')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');
    Route::get('/', DashboardController::class)->name('dashboard');
    Route::get('/branding/logo', [SettingsController::class, 'logo'])->name('logo');

    // Leads: everyone, but each person sees only what their role allows.
    Route::get('/leads', [LeadController::class, 'index'])->name('leads.index');
    Route::get('/leads/new', [LeadController::class, 'create'])->name('leads.create');
    Route::post('/leads', [LeadController::class, 'store'])->name('leads.store');
    Route::get('/leads/import', [LeadController::class, 'importForm'])->name('leads.import');
    Route::post('/leads/import', [LeadController::class, 'import'])->middleware('throttle:10,1')->name('leads.import.run');
    Route::get('/leads/import/template', [LeadController::class, 'template'])->name('leads.template');
    Route::get('/leads/export', [LeadController::class, 'export'])->middleware('throttle:10,1')->name('leads.export');
    Route::get('/leads/{lead}', [LeadController::class, 'show'])->name('leads.show');
    Route::get('/leads/{lead}/edit', [LeadController::class, 'edit'])->name('leads.edit');
    Route::put('/leads/{lead}', [LeadController::class, 'update'])->name('leads.update');
    Route::post('/leads/{lead}/activity', [LeadController::class, 'activity'])->name('leads.activity');
    Route::post('/leads/{lead}/call', [\App\Http\Controllers\CallController::class, 'call'])->middleware('throttle:20,1')->name('leads.call');
    Route::get('/calls/{activity}/recording', [\App\Http\Controllers\CallController::class, 'recording'])->name('calls.recording');
    // Field team (MR): daily reports, tour plan, doctors & chemists, samples
    Route::get('/dcr', [\App\Http\Controllers\Field\DailyReportController::class, 'show'])->name('dcr');
    Route::post('/dcr/{date}/visits', [\App\Http\Controllers\Field\DailyReportController::class, 'addEntry'])->where('date', '\d{4}-\d{2}-\d{2}')->middleware('throttle:60,1')->name('dcr.entry');
    Route::delete('/dcr/visits/{entry}', [\App\Http\Controllers\Field\DailyReportController::class, 'removeEntry'])->name('dcr.entry.remove');
    Route::post('/dcr/{date}', [\App\Http\Controllers\Field\DailyReportController::class, 'save'])->where('date', '\d{4}-\d{2}-\d{2}')->name('dcr.save');
    Route::get('/dcr/team', [\App\Http\Controllers\Field\DailyReportController::class, 'team'])->middleware('role:manage')->name('dcr.team');
    Route::get('/dcr/report/{report}', [\App\Http\Controllers\Field\DailyReportController::class, 'view'])->name('dcr.view');
    Route::post('/dcr/report/{report}/review', [\App\Http\Controllers\Field\DailyReportController::class, 'review'])->middleware('role:manage')->name('dcr.review');
    Route::get('/tour', [\App\Http\Controllers\Field\TourPlanController::class, 'show'])->name('tour');
    Route::post('/tour', [\App\Http\Controllers\Field\TourPlanController::class, 'save'])->name('tour.save');
    Route::get('/tour/team', [\App\Http\Controllers\Field\TourPlanController::class, 'team'])->middleware('role:manage')->name('tour.team');
    Route::get('/tour/plan/{plan}', [\App\Http\Controllers\Field\TourPlanController::class, 'view'])->name('tour.view');
    Route::post('/tour/plan/{plan}/review', [\App\Http\Controllers\Field\TourPlanController::class, 'review'])->middleware('role:manage')->name('tour.review');
    Route::get('/field/contacts', [\App\Http\Controllers\Field\FieldContactController::class, 'index'])->name('field.contacts');
    Route::get('/field/contacts/new', [\App\Http\Controllers\Field\FieldContactController::class, 'create'])->name('field.contacts.create');
    Route::post('/field/contacts', [\App\Http\Controllers\Field\FieldContactController::class, 'store'])->name('field.contacts.store');
    Route::post('/field/contacts/import', [\App\Http\Controllers\Field\FieldContactController::class, 'import'])->middleware('throttle:10,1')->name('field.contacts.import');
    Route::get('/field/contacts/{contact}/edit', [\App\Http\Controllers\Field\FieldContactController::class, 'edit'])->name('field.contacts.edit');
    Route::put('/field/contacts/{contact}', [\App\Http\Controllers\Field\FieldContactController::class, 'update'])->name('field.contacts.update');
    Route::get('/samples', [\App\Http\Controllers\Field\SampleController::class, 'index'])->name('samples');
    Route::post('/samples', [\App\Http\Controllers\Field\SampleController::class, 'move'])->middleware('role:manage')->name('samples.move');
    Route::get('/reports/field', [\App\Http\Controllers\Field\FieldReportController::class, 'index'])->middleware('role:manage')->name('reports.field');

    Route::get('/dialer', [\App\Http\Controllers\DialerController::class, 'index'])->name('dialer');
    Route::post('/dialer/{lead}/log', [\App\Http\Controllers\DialerController::class, 'log'])->name('dialer.log');
    Route::post('/dialer/{lead}/skip', [\App\Http\Controllers\DialerController::class, 'skip'])->name('dialer.skip');
    Route::post('/dialer/restart', [\App\Http\Controllers\DialerController::class, 'restart'])->name('dialer.restart');
    Route::post('/leads/{lead}/checkin', [\App\Http\Controllers\TrackingController::class, 'checkin'])->middleware('throttle:30,1')->name('leads.checkin');
    Route::post('/leads/{lead}/place/reset', [\App\Http\Controllers\TrackingController::class, 'resetPlace'])->name('leads.place.reset');
    Route::get('/reports/deals', [\App\Http\Controllers\ReportController::class, 'deals'])->name('reports.deals');
    Route::get('/reports/monthly', [\App\Http\Controllers\ReportController::class, 'monthly'])->name('reports.monthly');
    Route::get('/team', [\App\Http\Controllers\TrackingController::class, 'team'])->name('tracking.team');
    Route::get('/team/{user}', [\App\Http\Controllers\TrackingController::class, 'person'])->name('tracking.person');
    Route::post('/leads/{lead}/assign', [LeadController::class, 'assign'])->middleware('role:manage')->name('leads.assign');

    Route::get('/search', SearchController::class)->name('search');
    Route::get('/customers', [CustomerController::class, 'index'])->name('customers.index');
    Route::get('/analytics', AnalyticsController::class)->name('analytics');

    Route::get('/products', [ProductController::class, 'index'])->name('products.index');
    Route::get('/catalogue', [\App\Http\Controllers\CatalogueController::class, 'index'])->name('catalogue.index');
    Route::post('/catalogue', [\App\Http\Controllers\CatalogueController::class, 'store'])->middleware('throttle:20,1')->name('catalogue.store');
    Route::get('/catalogue/{file}/download', [\App\Http\Controllers\CatalogueController::class, 'download'])->name('catalogue.download');
    Route::post('/catalogue/{file}/replace', [\App\Http\Controllers\CatalogueController::class, 'replace'])->middleware('throttle:20,1')->name('catalogue.replace');
    Route::delete('/catalogue/{file}', [\App\Http\Controllers\CatalogueController::class, 'destroy'])->name('catalogue.destroy');
    Route::post('/catalogue/{file}/share', [\App\Http\Controllers\CatalogueController::class, 'share'])->name('catalogue.share');
    Route::post('/catalogue/{file}/unshare', [\App\Http\Controllers\CatalogueController::class, 'unshare'])->name('catalogue.unshare');
    Route::post('/catalogue/{file}/import', [\App\Http\Controllers\CatalogueController::class, 'importProducts'])->middleware('throttle:10,1')->name('catalogue.import');
    Route::post('/leads/{lead}/send-file', [\App\Http\Controllers\CatalogueController::class, 'sendToLead'])->middleware('throttle:20,1')->name('leads.send-file');
    Route::get('/share', [\App\Http\Controllers\SharingController::class, 'index'])->name('share');
    Route::post('/share', [\App\Http\Controllers\SharingController::class, 'update'])->name('share.update');
    Route::post('/leads/{lead}/share/{kind}', [\App\Http\Controllers\SharingController::class, 'send'])->middleware('throttle:30,1')->name('leads.share')->where('kind', 'profile|review');
    Route::get('/products/new', [ProductController::class, 'create'])->name('products.create');
    Route::post('/products', [ProductController::class, 'store'])->name('products.store');
    Route::get('/products/export', [ProductController::class, 'export'])->middleware('throttle:10,1')->name('products.export');
    Route::post('/products/import', [ProductController::class, 'import'])->middleware('throttle:10,1')->name('products.import');
    Route::get('/products/{product}/edit', [ProductController::class, 'edit'])->name('products.edit');
    Route::put('/products/{product}', [ProductController::class, 'update'])->name('products.update');

    Route::get('/tasks', [TaskController::class, 'index'])->name('tasks.index');
    Route::post('/tasks', [TaskController::class, 'store'])->name('tasks.store');
    Route::patch('/tasks/{task}/status', [TaskController::class, 'status'])->name('tasks.status');
    Route::delete('/tasks/{task}', [TaskController::class, 'destroy'])->name('tasks.destroy');

    Route::get('/inbox', [InboxController::class, 'index'])->name('inbox');
    Route::get('/inbox/{conversation}', [InboxController::class, 'index'])->name('inbox.show');
    Route::post('/inbox/{conversation}/send', [InboxController::class, 'send'])->middleware('throttle:30,1')->name('inbox.send');
    Route::post('/inbox/{conversation}/done', [InboxController::class, 'done'])->name('inbox.done');
    Route::post('/inbox/{conversation}/assign', [InboxController::class, 'assign'])->name('inbox.assign');
    Route::post('/inbox/{conversation}/note', [InboxController::class, 'note'])->middleware('throttle:60,1')->name('inbox.note');
    Route::post('/inbox/{conversation}/close', [InboxController::class, 'close'])->name('inbox.close');
    Route::post('/inbox/{conversation}/bot', [InboxController::class, 'bot'])->name('inbox.bot');
    Route::post('/inbox/{conversation}/draft', [InboxController::class, 'draft'])->middleware('throttle:60,1')->name('inbox.draft');
    Route::post('/inbox/{conversation}/language', [InboxController::class, 'language'])->name('inbox.language');
    Route::post('/inbox/message/{message}/translate', [InboxController::class, 'translateMessage'])->middleware('throttle:60,1')->name('inbox.translate');
    Route::post('/availability', [AvailabilityController::class, 'update'])->name('availability');
    Route::post('/availability/{user}', [AvailabilityController::class, 'update'])->name('availability.user');

    Route::get('/quotes', [QuoteController::class, 'index'])->name('quotes.index');
    Route::get('/quotes/new', [QuoteController::class, 'create'])->name('quotes.create');
    Route::post('/quotes', [QuoteController::class, 'store'])->name('quotes.store');
    Route::get('/quotes/{quote}', [QuoteController::class, 'show'])->name('quotes.show');
    Route::get('/quotes/{quote}/pdf', [QuoteController::class, 'pdf'])->middleware('throttle:30,1')->name('quotes.pdf');
    Route::patch('/quotes/{quote}/status', [QuoteController::class, 'status'])->name('quotes.status');
    Route::post('/quotes/{quote}/send', [QuoteController::class, 'send'])->middleware('throttle:10,1')->name('quotes.send');

    Route::get('/targets', [TargetController::class, 'index'])->name('targets.index');
    Route::post('/sales', [TargetController::class, 'storeSale'])->name('sales.store');

    Route::post('/attendance/punch', [AttendanceController::class, 'punch'])->middleware('throttle:10,1')->name('attendance.punch');
    Route::get('/attendance/me', [AttendanceController::class, 'mine'])->name('attendance.mine');

    // HR: everyone's own leave, claims and payslips; approvers decide for their team
    Route::get('/hr/me', [\App\Http\Controllers\Hr\HrController::class, 'me'])->name('hr.me');
    Route::post('/hr/leaves', [\App\Http\Controllers\Hr\LeaveController::class, 'store'])->middleware('throttle:20,1')->name('hr.leaves.store');
    Route::post('/hr/leaves/{leave}/cancel', [\App\Http\Controllers\Hr\LeaveController::class, 'cancel'])->name('hr.leaves.cancel');
    Route::post('/hr/leaves/{leave}/decide', [\App\Http\Controllers\Hr\LeaveController::class, 'decide'])->name('hr.leaves.decide');
    Route::post('/hr/claims', [\App\Http\Controllers\Hr\ClaimController::class, 'store'])->middleware('throttle:30,1')->name('hr.claims.store');
    Route::post('/hr/claims/{claim}/cancel', [\App\Http\Controllers\Hr\ClaimController::class, 'cancel'])->name('hr.claims.cancel');
    Route::post('/hr/claims/{claim}/decide', [\App\Http\Controllers\Hr\ClaimController::class, 'decide'])->name('hr.claims.decide');
    Route::get('/hr/claims/{claim}/receipt', [\App\Http\Controllers\Hr\ClaimController::class, 'receipt'])->name('hr.claims.receipt');
    Route::get('/hr/approvals', [\App\Http\Controllers\Hr\HrController::class, 'approvals'])->name('hr.approvals');
    Route::get('/hr/payslips/{payslip}', [\App\Http\Controllers\Hr\PayrollController::class, 'payslip'])->name('hr.payslip');

    Route::get('/notifications', [NotificationController::class, 'index'])->name('notifications');
    Route::get('/notifications/poll', [NotificationController::class, 'poll'])->middleware('throttle:10,1')->name('notifications.poll');

    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile');
    Route::post('/profile/language', [ProfileController::class, 'language'])->name('profile.language');
    Route::post('/profile/theme', [ProfileController::class, 'theme'])->name('profile.theme');
    Route::post('/profile/password', [ProfileController::class, 'password'])->name('profile.password');
    Route::post('/profile/2fa/start', [ProfileController::class, 'startTwoFactor'])->name('profile.2fa.start');
    Route::post('/profile/2fa/confirm', [ProfileController::class, 'confirmTwoFactor'])->name('profile.2fa.confirm');
    Route::post('/profile/2fa/disable', [ProfileController::class, 'disableTwoFactor'])->name('profile.2fa.disable');

    // Admin and managers.
    // Attendance of other people and the HR dashboard: admins, HR and managers (their team)
    Route::middleware('role:people')->group(function () {
        Route::get('/attendance/today', [AttendanceController::class, 'today'])->name('attendance.today');
        Route::get('/hr', [\App\Http\Controllers\Hr\HrController::class, 'dashboard'])->name('hr.dashboard');
        Route::get('/attendance/register', [AttendanceController::class, 'register'])->name('attendance.register');
        Route::get('/attendance/people/{user}', [AttendanceController::class, 'person'])->name('attendance.person');
        Route::post('/attendance/people/{user}/day', [AttendanceController::class, 'override'])->name('attendance.override');
    });

    // HR (admins and HR): employee master, holidays & rules, payroll
    Route::middleware('role:hr')->group(function () {
        Route::get('/hr/employees', [\App\Http\Controllers\Hr\EmployeeController::class, 'index'])->name('hr.employees');
        Route::get('/hr/employees/{user}', [\App\Http\Controllers\Hr\EmployeeController::class, 'edit'])->name('hr.employees.edit');
        Route::put('/hr/employees/{user}', [\App\Http\Controllers\Hr\EmployeeController::class, 'update'])->name('hr.employees.update');
        Route::post('/hr/employees/{user}/documents', [\App\Http\Controllers\Hr\EmployeeController::class, 'storeDocument'])->name('hr.documents.store');
        Route::get('/hr/documents/{document}', [\App\Http\Controllers\Hr\EmployeeController::class, 'document'])->name('hr.documents.show');
        Route::delete('/hr/documents/{document}', [\App\Http\Controllers\Hr\EmployeeController::class, 'destroyDocument'])->name('hr.documents.destroy');
        Route::get('/hr/settings', [\App\Http\Controllers\Hr\HrSettingsController::class, 'index'])->name('hr.settings');
        Route::post('/hr/settings', [\App\Http\Controllers\Hr\HrSettingsController::class, 'update'])->name('hr.settings.update');
        Route::post('/hr/holidays', [\App\Http\Controllers\Hr\HrSettingsController::class, 'storeHoliday'])->name('hr.holidays.store');
        Route::post('/hr/holidays/national', [\App\Http\Controllers\Hr\HrSettingsController::class, 'seedYear'])->name('hr.holidays.seed');
        Route::delete('/hr/holidays/{holiday}', [\App\Http\Controllers\Hr\HrSettingsController::class, 'destroyHoliday'])->name('hr.holidays.destroy');
        Route::post('/hr/leave-types', [\App\Http\Controllers\Hr\HrSettingsController::class, 'saveLeaveType'])->name('hr.leave-types.store');
        Route::put('/hr/leave-types/{type}', [\App\Http\Controllers\Hr\HrSettingsController::class, 'saveLeaveType'])->name('hr.leave-types.update');
        Route::get('/hr/payroll', [\App\Http\Controllers\Hr\PayrollController::class, 'index'])->name('hr.payroll');
        Route::post('/hr/payroll', [\App\Http\Controllers\Hr\PayrollController::class, 'store'])->name('hr.payroll.store');
        Route::get('/hr/payroll/{run}', [\App\Http\Controllers\Hr\PayrollController::class, 'show'])->name('hr.payroll.show');
        Route::post('/hr/payroll/{run}/recalculate', [\App\Http\Controllers\Hr\PayrollController::class, 'recalculate'])->name('hr.payroll.recalculate');
        Route::post('/hr/payroll/{run}/finalize', [\App\Http\Controllers\Hr\PayrollController::class, 'finalize'])->name('hr.payroll.finalize');
        Route::delete('/hr/payroll/{run}', [\App\Http\Controllers\Hr\PayrollController::class, 'destroy'])->name('hr.payroll.destroy');
        Route::post('/hr/payroll/{run}/payslips/{payslip}', [\App\Http\Controllers\Hr\PayrollController::class, 'adjust'])->name('hr.payroll.adjust');
        Route::get('/hr/payroll/{run}/export', [\App\Http\Controllers\Hr\PayrollController::class, 'export'])->name('hr.payroll.export');
    });

    Route::middleware('role:manage')->group(function () {
        Route::get('/new-leads', [\App\Http\Controllers\IncomingLeadsController::class, 'index'])->name('leads.incoming');
        Route::post('/new-leads/assign', [\App\Http\Controllers\IncomingLeadsController::class, 'assign'])->name('leads.incoming.assign');
        Route::get('/clashes', [ClashController::class, 'index'])->name('clashes.index');
        Route::get('/campaigns', [CampaignController::class, 'index'])->name('campaigns.index');
        Route::get('/campaigns/new', [CampaignController::class, 'create'])->name('campaigns.create');
        Route::post('/campaigns', [CampaignController::class, 'store'])->middleware('throttle:5,1')->name('campaigns.store');
        Route::get('/campaigns/{campaign}', [CampaignController::class, 'show'])->name('campaigns.show');
        Route::get('/followups', [\App\Http\Controllers\FollowupController::class, 'index'])->name('followups');
        Route::post('/followups', [\App\Http\Controllers\FollowupController::class, 'store'])->name('followups.store');
        Route::post('/followups/run', [\App\Http\Controllers\FollowupController::class, 'runNow'])->middleware('throttle:5,1')->name('followups.run');
        Route::put('/followups/{rule}', [\App\Http\Controllers\FollowupController::class, 'update'])->name('followups.update');
        Route::delete('/followups/{rule}', [\App\Http\Controllers\FollowupController::class, 'destroy'])->name('followups.destroy');
        Route::post('/campaigns/{campaign}/{action}', [CampaignController::class, 'control'])->where('action', 'pause|resume|cancel|retry')->name('campaigns.control');
        Route::get('/ready-replies', [ReplyTemplateController::class, 'index'])->name('replies.index');
        Route::post('/ready-replies', [ReplyTemplateController::class, 'save'])->name('replies.save');
        Route::post('/clashes/{clash}/resolve', [ClashController::class, 'resolve'])->name('clashes.resolve');
        Route::post('/targets', [TargetController::class, 'saveTargets'])->name('targets.save');
        Route::patch('/sales/{sale}', [TargetController::class, 'updateSale'])->name('sales.update');
    });

    // Admin only.
    Route::middleware('role:admin')->group(function () {
        Route::get('/users', [UserController::class, 'index'])->name('users.index');
        Route::get('/users/new', [UserController::class, 'create'])->name('users.create');
        Route::post('/users', [UserController::class, 'store'])->name('users.store');
        Route::get('/users/{user}/edit', [UserController::class, 'edit'])->name('users.edit');
        Route::put('/users/{user}', [UserController::class, 'update'])->name('users.update');
        Route::post('/users/{user}/send-reset', [\App\Http\Controllers\PasswordResetController::class, 'adminSend'])->middleware('throttle:10,1')->name('users.send-reset');
        Route::post('/settings/mail', [SettingsController::class, 'updateMail'])->name('settings.mail');
        Route::post('/settings/mail/test', [SettingsController::class, 'testMail'])->middleware('throttle:5,1')->name('settings.mail.test');
        Route::get('/settings', [SettingsController::class, 'edit'])->name('settings');
        Route::post('/settings', [SettingsController::class, 'update'])->name('settings.update');
        Route::get('/audit', AuditController::class)->name('audit');
        Route::get('/office-hours', [SettingsController::class, 'officeHours'])->name('office-hours');
        Route::post('/office-hours', [SettingsController::class, 'updateOfficeHours'])->name('office-hours.update');
        Route::get('/masters', [MasterController::class, 'index'])->name('masters.index');
        Route::post('/masters', [MasterController::class, 'store'])->name('masters.store');
        Route::put('/masters/{option}', [MasterController::class, 'update'])->name('masters.update');
        Route::get('/whatsapp', [WhatsAppSettingsController::class, 'edit'])->name('whatsapp.settings');
        Route::post('/whatsapp', [WhatsAppSettingsController::class, 'update'])->name('whatsapp.update');
        Route::post('/whatsapp/numbers', [WhatsAppSettingsController::class, 'storeNumber'])->name('whatsapp.numbers.store');
        Route::put('/whatsapp/numbers/{number}', [WhatsAppSettingsController::class, 'updateNumber'])->name('whatsapp.numbers.update');
        Route::post('/whatsapp/lead-form-token', [WhatsAppSettingsController::class, 'rotateToken'])->name('whatsapp.token');
        Route::post('/whatsapp/translation', [WhatsAppSettingsController::class, 'updateTranslation'])->name('whatsapp.translation');
        Route::post('/whatsapp/translation/test', [WhatsAppSettingsController::class, 'testTranslation'])->middleware('throttle:10,1')->name('whatsapp.translation.test');
        Route::get('/automations', [AutomationController::class, 'edit'])->name('automations');
        Route::post('/automations', [AutomationController::class, 'update'])->name('automations.update');
        Route::get('/chatbot', [BotController::class, 'index'])->name('chatbot');
        // Solvix Hub (Solvix's own install only; 404 elsewhere)
        Route::get('/hub', [\App\Http\Controllers\Hub\HubController::class, 'index'])->name('hub');
        Route::post('/hub/customers', [\App\Http\Controllers\Hub\HubController::class, 'storeCustomer'])->name('hub.customers.store');
        Route::get('/hub/licences/{licence}', [\App\Http\Controllers\Hub\HubController::class, 'licence'])->name('hub.licence');
        Route::put('/hub/licences/{licence}', [\App\Http\Controllers\Hub\HubController::class, 'updateLicence'])->name('hub.licence.update');
        Route::post('/hub/licences/{licence}/payments', [\App\Http\Controllers\Hub\HubController::class, 'recordPayment'])->name('hub.licence.payment');
        Route::post('/hub/licences/{licence}/link', [\App\Http\Controllers\Hub\HubController::class, 'paymentLink'])->middleware('throttle:10,1')->name('hub.licence.link');
        Route::post('/hub/licences/{licence}/reset-site', [\App\Http\Controllers\Hub\HubController::class, 'resetSite'])->name('hub.licence.reset');
        Route::get('/hub/plans', [\App\Http\Controllers\Hub\HubController::class, 'plans'])->name('hub.plans');
        Route::post('/hub/plans', [\App\Http\Controllers\Hub\HubController::class, 'savePlan'])->name('hub.plans.store');
        Route::put('/hub/plans/{plan}', [\App\Http\Controllers\Hub\HubController::class, 'savePlan'])->name('hub.plans.update');
        Route::post('/hub/settings', [\App\Http\Controllers\Hub\HubController::class, 'saveSettings'])->name('hub.settings');
        Route::get('/calling', [\App\Http\Controllers\CallController::class, 'settings'])->name('calling');
        Route::post('/calling', [\App\Http\Controllers\CallController::class, 'saveSettings'])->name('calling.update');
        Route::post('/calling/sms-test', [\App\Http\Controllers\CallController::class, 'testSms'])->middleware('throttle:5,1')->name('calling.sms-test');
        Route::get('/field/settings', [\App\Http\Controllers\Field\FieldReportController::class, 'settings'])->name('field.settings');
        Route::post('/field/settings', [\App\Http\Controllers\Field\FieldReportController::class, 'saveSettings'])->name('field.settings.update');
        Route::get('/licence', [\App\Http\Controllers\ProductLicenceController::class, 'show'])->name('licence.product');
        Route::post('/licence', [\App\Http\Controllers\ProductLicenceController::class, 'save'])->middleware('throttle:10,1')->name('licence.product.save');
        Route::get('/subscription', [\App\Http\Controllers\SubscriptionController::class, 'show'])->name('subscription');
        Route::post('/subscription/activate', [\App\Http\Controllers\SubscriptionController::class, 'activate'])->middleware('throttle:10,1')->name('subscription.activate');
        Route::post('/subscription/check', [\App\Http\Controllers\SubscriptionController::class, 'check'])->middleware('throttle:10,1')->name('subscription.check');
        Route::post('/subscription/pay', [\App\Http\Controllers\SubscriptionController::class, 'pay'])->middleware('throttle:10,1')->name('subscription.pay');

        Route::post('/chatbot', [BotController::class, 'update'])->name('chatbot.update');
        Route::post('/chatbot/answers', [BotController::class, 'store'])->name('chatbot.answers.store');
        Route::put('/chatbot/answers/{answer}', [BotController::class, 'updateAnswer'])->name('chatbot.answers.update');
        Route::delete('/chatbot/answers/{answer}', [BotController::class, 'destroy'])->name('chatbot.answers.destroy');
        Route::post('/chatbot/try', [BotController::class, 'test'])->middleware('throttle:20,1')->name('chatbot.try');
        Route::get('/system', SystemController::class)->name('system');
        Route::get('/integrations', [\App\Http\Controllers\IntegrationController::class, 'index'])->name('integrations.index');
        Route::post('/integrations/facebook/subscribe', [\App\Http\Controllers\IntegrationController::class, 'subscribeFacebook'])->middleware('throttle:10,1')->name('integrations.facebook');
        Route::post('/integrations/{platform}', [\App\Http\Controllers\IntegrationController::class, 'update'])->name('integrations.update')->where('platform', '[a-z_]+');
        Route::post('/integrations/{platform}/fetch', [\App\Http\Controllers\IntegrationController::class, 'fetch'])->middleware('throttle:10,1')->name('integrations.fetch')->where('platform', '[a-z_]+');
        Route::post('/integrations/{platform}/new-link', [\App\Http\Controllers\IntegrationController::class, 'rotate'])->name('integrations.rotate')->where('platform', '[a-z_]+');
        Route::get('/roles', [RoleController::class, 'edit'])->name('roles');
        Route::post('/roles', [RoleController::class, 'update'])->name('roles.update');
    });
});
