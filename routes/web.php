<?php

use App\Http\Controllers\AuditLogController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\CascadeController;
use App\Http\Controllers\CompanyController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\FinanceModuleController;
use App\Http\Controllers\ImportController;
use App\Http\Controllers\MasterDataController;
use App\Http\Controllers\MessagingController;
use App\Http\Controllers\NoticeController;
use App\Http\Controllers\ProcurementProcessController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\SettingController;
use App\Http\Controllers\UserController;
use Illuminate\Support\Facades\Route;

// Public Authentication
Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->name('login.submit');
});

Route::post('/logout', [AuthController::class, 'logout'])->middleware('auth')->name('logout');

Route::middleware('auth')->group(function () {
    Route::get('/', fn () => redirect()->route('dashboard'));

    // 1. Dashboard
    Route::get('/dashboard', [DashboardController::class, 'index'])
        ->middleware('permission:dashboard,view')
        ->name('dashboard');

    // Meu Perfíl & Troka Password (asesível ba Superadmin, Admin no Uzuáriu hotu)
    Route::prefix('perfil')->name('profile.')->group(function () {
        Route::get('/', [ProfileController::class, 'edit'])->name('edit');
        Route::put('/', [ProfileController::class, 'updateProfile'])->name('update');
        Route::put('/password', [ProfileController::class, 'updatePassword'])->name('password');
        Route::get('/foto/{user}', [ProfileController::class, 'photo'])->name('photo');
    });

    // Cascading Dropdown & Vendor API
    Route::prefix('api/cascade')->name('api.cascade.')->group(function () {
        Route::get('/divisions/{directionId}', [CascadeController::class, 'divisions'])->name('divisions');
        Route::get('/sub-programs/{programId}', [CascadeController::class, 'subPrograms'])->name('sub_programs');
        Route::get('/activities/{subProgramId}', [CascadeController::class, 'activities'])->name('activities');
        Route::get('/rubrics/{budgetCategoryId}', [CascadeController::class, 'rubrics'])->name('rubrics');
        Route::get('/sub-rubrics/{rubricId}', [CascadeController::class, 'subRubrics'])->name('sub_rubrics');
        Route::get('/company/{companyId}', [CascadeController::class, 'companyDetails'])->name('company');
    });

    // 2. Aprovisionamento
    Route::prefix('aprovisionamento')->name('processes.')->group(function () {
        Route::get('/', [ProcurementProcessController::class, 'index'])
            ->middleware('permission:aprovisionamento,view')
            ->name('index');
        Route::get('/estado/{scope}', [ProcurementProcessController::class, 'index'])
            ->whereIn('scope', ['em-curso', 'concluidos', 'pendentes', 'cancelados'])
            ->middleware('permission:aprovisionamento,view')
            ->name('scope');

        Route::get('/novo', [ProcurementProcessController::class, 'create'])
            ->middleware('permission:aprovisionamento,create')
            ->name('create');
        Route::post('/', [ProcurementProcessController::class, 'store'])
            ->middleware('permission:aprovisionamento,create')
            ->name('store');

        Route::get('/export/excel/{scope?}', [ProcurementProcessController::class, 'exportExcel'])
            ->middleware('permission:aprovisionamento,export')
            ->name('export.excel');
        Route::get('/export/pdf/{scope?}', [ProcurementProcessController::class, 'exportPdf'])
            ->middleware('permission:aprovisionamento,export')
            ->name('export.pdf');

        Route::get('/{process}', [ProcurementProcessController::class, 'show'])
            ->middleware('permission:aprovisionamento,view')
            ->name('show');
        Route::get('/{process}/editar', [ProcurementProcessController::class, 'edit'])
            ->middleware('permission:aprovisionamento,edit')
            ->name('edit');
        Route::put('/{process}', [ProcurementProcessController::class, 'update'])
            ->middleware('permission:aprovisionamento,edit')
            ->name('update');
        Route::delete('/{process}', [ProcurementProcessController::class, 'destroy'])
            ->middleware('permission:aprovisionamento,delete')
            ->name('destroy');

        Route::post('/{process}/status', [ProcurementProcessController::class, 'changeStatus'])
            ->middleware('permission:aprovisionamento,edit')
            ->name('status');
        Route::post('/{process}/aprovar', [ProcurementProcessController::class, 'approve'])
            ->middleware('permission:aprovisionamento,approve')
            ->name('approve');
        Route::post('/{process}/cancelar', [ProcurementProcessController::class, 'cancel'])
            ->middleware('permission:aprovisionamento,edit')
            ->name('cancel');
        Route::post('/{process}/anexos', [ProcurementProcessController::class, 'uploadAttachment'])
            ->middleware('permission:aprovisionamento,edit')
            ->name('attachments.upload');
        Route::get('/{process}/imprimir', [ProcurementProcessController::class, 'printProcess'])
            ->middleware('permission:aprovisionamento,view')
            ->name('print');
    });

    Route::get('/anexos/{attachment}/download', [ProcurementProcessController::class, 'downloadAttachment'])
        ->middleware('permission:aprovisionamento,view')
        ->name('attachments.download');

    // 3. Orçamento e Execução Financeira
    Route::get('/orcamento/{section?}', [FinanceModuleController::class, 'budgetExecution'])
        ->middleware('permission:orcamento,view')
        ->name('budget.index');

    // 4. Contratos
    Route::get('/contratos/{section?}', [FinanceModuleController::class, 'contracts'])
        ->middleware('permission:contratos,view')
        ->name('contracts.index');

    // 5. Adiantamento
    Route::get('/adiantamentos/{section?}', [FinanceModuleController::class, 'advances'])
        ->middleware('permission:adiantamento,view')
        ->name('advances.index');

    // 6. Retenção
    Route::get('/retencoes/{section?}', [FinanceModuleController::class, 'retentions'])
        ->middleware('permission:retencao,view')
        ->name('retentions.index');

    // 7. Fornecedores (Vendor)
    Route::prefix('fornecedores')->name('companies.')->group(function () {
        Route::get('/', [CompanyController::class, 'index'])
            ->middleware('permission:fornecedores,view')
            ->name('index');
        Route::post('/', [CompanyController::class, 'store'])
            ->middleware('permission:fornecedores,create')
            ->name('store');
        Route::put('/{company}', [CompanyController::class, 'update'])
            ->middleware('permission:fornecedores,edit')
            ->name('update');
        Route::delete('/{company}', [CompanyController::class, 'destroy'])
            ->middleware('permission:fornecedores,delete')
            ->name('destroy');
    });

    // 8. Relatórios
    Route::prefix('relatorios')->name('reports.')->group(function () {
        Route::get('/{type?}', [ReportController::class, 'index'])
            ->middleware('permission:relatorios,view')
            ->name('index');
        Route::get('/{type}/excel', [ReportController::class, 'exportExcel'])
            ->middleware('permission:relatorios,export')
            ->name('export.excel');
        Route::get('/{type}/pdf', [ReportController::class, 'exportPdf'])
            ->middleware('permission:relatorios,export')
            ->name('export.pdf');
    });

    // 9. Master Data
    Route::prefix('master-data')->name('master_data.')->group(function () {
        Route::post('/import/preview', [MasterDataController::class, 'previewImport'])
            ->middleware('permission:master_data,create')
            ->name('import.preview');
        Route::post('/import/confirm', [MasterDataController::class, 'confirmImport'])
            ->middleware('permission:master_data,create')
            ->name('import.confirm');

        Route::get('/{entity?}', [MasterDataController::class, 'index'])
            ->middleware('permission:master_data,view')
            ->name('index');
        Route::post('/{entity}', [MasterDataController::class, 'store'])
            ->middleware('permission:master_data,create')
            ->name('store');
        Route::put('/{entity}/{id}', [MasterDataController::class, 'update'])
            ->middleware('permission:master_data,edit')
            ->name('update');
        Route::delete('/{entity}/{id}', [MasterDataController::class, 'destroy'])
            ->middleware('permission:master_data,delete')
            ->name('destroy');
    });

    // 10. Gestão de Utilizadores
    Route::prefix('utilizadores')->name('users.')->group(function () {
        Route::get('/', [UserController::class, 'index'])
            ->middleware('permission:utilizadores,view')
            ->name('index');
        Route::post('/', [UserController::class, 'store'])
            ->middleware('permission:utilizadores,create')
            ->name('store');
        Route::put('/{user}', [UserController::class, 'update'])
            ->middleware('permission:utilizadores,edit')
            ->name('update');
        Route::post('/{user}/toggle', [UserController::class, 'toggleActive'])
            ->middleware('permission:utilizadores,edit')
            ->name('toggle');
        Route::post('/roles/{role}/permissions', [UserController::class, 'updateRolePermissions'])
            ->middleware('permission:utilizadores,edit')
            ->name('roles.permissions');
    });

    // 11. Audit Trail
    Route::get('/audit-trail', [AuditLogController::class, 'index'])
        ->middleware('permission:audit_trail,view')
        ->name('audit.index');

    // 12. Configurações & Importação Excel INPUT_DATA
    Route::prefix('configuracoes')->name('settings.')->group(function () {
        Route::get('/', [SettingController::class, 'index'])
            ->middleware('permission:configuracoes,view')
            ->name('index');
        Route::post('/', [SettingController::class, 'update'])
            ->middleware('permission:configuracoes,edit')
            ->name('update');
        Route::get('/backup', [SettingController::class, 'backupDatabase'])
            ->middleware('permission:configuracoes,export')
            ->name('backup');
    });

    Route::prefix('importacao')->name('import.')->group(function () {
        Route::get('/', [ImportController::class, 'index'])
            ->middleware('permission:importacao,view')
            ->name('index');
        Route::post('/preview', [ImportController::class, 'preview'])
            ->middleware('permission:importacao,create')
            ->name('preview');
        Route::post('/confirm', [ImportController::class, 'confirm'])
            ->middleware('permission:importacao,create')
            ->name('confirm');
    });

    // 13. Mensajen Internu (Internal Messaging System)
    Route::prefix('mensajen')->name('messages.')->group(function () {
        Route::get('/', [MessagingController::class, 'index'])
            ->middleware('permission:mensajen,view')
            ->name('index');
        Route::get('/api/state', [MessagingController::class, 'state'])
            ->middleware('permission:mensajen,view')
            ->name('state');
        Route::get('/api/unread-summary', [MessagingController::class, 'unreadSummary'])
            ->middleware('permission:mensajen,view')
            ->name('unread_summary');
        Route::post('/api/direct', [MessagingController::class, 'openDirect'])
            ->middleware('permission:mensajen,create')
            ->name('direct');
        Route::post('/api/groups', [MessagingController::class, 'createGroup'])
            ->middleware('permission:mensajen,create')
            ->name('groups.create');
        Route::post('/api/groups/{conversation}/update', [MessagingController::class, 'updateGroup'])
            ->middleware('permission:mensajen,edit')
            ->name('groups.update');
        Route::post('/api/groups/{conversation}/members', [MessagingController::class, 'addGroupMembers'])
            ->middleware('permission:mensajen,edit')
            ->name('groups.members.add');
        Route::delete('/api/groups/{conversation}/members/{user}', [MessagingController::class, 'removeGroupMember'])
            ->middleware('permission:mensajen,edit')
            ->name('groups.members.remove');
        Route::get('/grupu/{conversation}/avatar', [MessagingController::class, 'groupAvatar'])
            ->middleware('permission:mensajen,view')
            ->name('group.avatar');

        Route::get('/api/conversations/{conversation}/messages', [MessagingController::class, 'messages'])
            ->middleware('permission:mensajen,view')
            ->name('conversation.messages');
        Route::post('/api/conversations/{conversation}/messages', [MessagingController::class, 'sendMessage'])
            ->middleware('permission:mensajen,create')
            ->name('conversation.send');
        Route::post('/api/conversations/{conversation}/typing', [MessagingController::class, 'typing'])
            ->middleware('permission:mensajen,view')
            ->name('conversation.typing');
        Route::post('/api/conversations/{conversation}/mute', [MessagingController::class, 'toggleMute'])
            ->middleware('permission:mensajen,view')
            ->name('conversation.mute');
        Route::post('/api/conversations/{conversation}/archive', [MessagingController::class, 'toggleArchive'])
            ->middleware('permission:mensajen,view')
            ->name('conversation.archive');
        Route::post('/api/conversations/{conversation}/favorite', [MessagingController::class, 'toggleFavorite'])
            ->middleware('permission:mensajen,view')
            ->name('conversation.favorite');

        Route::post('/api/messages/{message}/forward', [MessagingController::class, 'forwardMessage'])
            ->middleware('permission:mensajen,create')
            ->name('message.forward');
        Route::put('/api/messages/{message}', [MessagingController::class, 'editMessage'])
            ->middleware('permission:mensajen,edit')
            ->name('message.edit');
        Route::delete('/api/messages/{message}', [MessagingController::class, 'deleteMessage'])
            ->middleware('permission:mensajen,delete')
            ->name('message.delete');
        Route::post('/api/messages/{message}/react', [MessagingController::class, 'toggleReaction'])
            ->middleware('permission:mensajen,view')
            ->name('message.react');
        Route::post('/api/messages/{message}/star', [MessagingController::class, 'toggleStar'])
            ->middleware('permission:mensajen,view')
            ->name('message.star');

        Route::get('/arkivu/{attachment}/download', [MessagingController::class, 'downloadAttachment'])
            ->middleware('permission:mensajen,view')
            ->name('attachments.download');
        Route::get('/arkivu/{attachment}/preview', [MessagingController::class, 'previewAttachment'])
            ->middleware('permission:mensajen,view')
            ->name('attachments.preview');

        Route::post('/api/presence', [MessagingController::class, 'updatePresence'])
            ->middleware('permission:mensajen,view')
            ->name('presence.update');
    });

    // 14. Papan Informasaun Digital (Digital Notice Board)
    Route::prefix('papan-informasaun')->name('notices.')->group(function () {
        Route::get('/', [NoticeController::class, 'index'])
            ->middleware('permission:papan_informasaun,view')
            ->name('index');
        Route::get('/api/unread-summary', [NoticeController::class, 'unreadSummary'])
            ->middleware('permission:papan_informasaun,view')
            ->name('unread_summary');
        Route::get('/kria', [NoticeController::class, 'create'])
            ->middleware('permission:papan_informasaun,create')
            ->name('create');
        Route::post('/', [NoticeController::class, 'store'])
            ->middleware('permission:papan_informasaun,create')
            ->name('store');
        Route::get('/anexu/{attachment}/download', [NoticeController::class, 'downloadAttachment'])
            ->middleware('permission:papan_informasaun,view')
            ->name('attachments.download');
        Route::get('/anexu/{attachment}/preview', [NoticeController::class, 'previewAttachment'])
            ->middleware('permission:papan_informasaun,view')
            ->name('attachments.preview');
        Route::delete('/anexu/{attachment}', [NoticeController::class, 'deleteAttachment'])
            ->middleware('permission:papan_informasaun,edit')
            ->name('attachments.delete');

        Route::get('/{notice}', [NoticeController::class, 'show'])
            ->middleware('permission:papan_informasaun,view')
            ->name('show');
        Route::get('/{notice}/imajen', [NoticeController::class, 'image'])
            ->middleware('permission:papan_informasaun,view')
            ->name('image');
        Route::get('/{notice}/edita', [NoticeController::class, 'edit'])
            ->middleware('permission:papan_informasaun,edit')
            ->name('edit');
        Route::put('/{notice}', [NoticeController::class, 'update'])
            ->middleware('permission:papan_informasaun,edit')
            ->name('update');
        Route::post('/{notice}/aprova', [NoticeController::class, 'approve'])
            ->middleware('permission:papan_informasaun,approve')
            ->name('approve');
        Route::post('/{notice}/arkiva', [NoticeController::class, 'archive'])
            ->middleware('permission:papan_informasaun,edit')
            ->name('archive');
        Route::post('/{notice}/kansela', [NoticeController::class, 'cancel'])
            ->middleware('permission:papan_informasaun,edit')
            ->name('cancel');
        Route::delete('/{notice}', [NoticeController::class, 'destroy'])
            ->middleware('permission:papan_informasaun,delete')
            ->name('destroy');
    });
});
