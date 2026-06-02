<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\SkillController;
use App\Http\Controllers\Api\PartnerController;
use App\Http\Controllers\Api\RequestSessionController;
use App\Http\Controllers\Api\ChatController;
use App\Http\Controllers\Api\UserManagementController;
use App\Http\Controllers\Api\SuperadminReportController;
use App\Http\Controllers\Api\RatingController;
use App\Http\Controllers\Api\GroupController;
use App\Http\Controllers\Api\ReportController;
use App\Http\Controllers\Api\ReportTypeController;
use App\Http\Controllers\Api\AdminManagementController;
use Illuminate\Support\Facades\Route;

Route::prefix('auth')->group(function () {
    Route::post('/register', [AuthController::class, 'register']);
    Route::post('/login', [AuthController::class, 'loginUser']);
    Route::post('/login/admin', [AuthController::class, 'loginAdmin']);
    Route::post('/login/superadmin', [AuthController::class, 'loginSuperadmin']);
});

Route::middleware('auth:api')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout']);
    Route::get('/me', [AuthController::class, 'me']);

    // Master Skill Routes
    Route::get('/skills', [SkillController::class, 'index']);
    Route::post('/skills', [SkillController::class, 'store']);
    
    // User Skill Routes
    Route::get('/user/skills', [SkillController::class, 'getUserSkills']);
    Route::post('/user/skills', [SkillController::class, 'setUserSkills']);

    // Partner Search Route
    Route::get('/partners', [PartnerController::class, 'searchPartners']);

    // Request Session Routes
    Route::post('/request-sessions', [RequestSessionController::class, 'sendRequest']);
    Route::get('/request-sessions/incoming', [RequestSessionController::class, 'incomingRequests']);
    Route::get('/request-sessions/outgoing', [RequestSessionController::class, 'outgoingRequests']);
    Route::put('/request-sessions/{id}/respond', [RequestSessionController::class, 'respondRequest']);

    // Chat Routes
    Route::post('/chats', [ChatController::class, 'sendMessage']);
    Route::get('/chats/conversations', [ChatController::class, 'getConversations']);
    Route::get('/chats/{partnerId}', [ChatController::class, 'getChatsWithUser']);
    Route::put('/chats/{id}', [ChatController::class, 'updateMessage']);
    Route::delete('/chats/{id}', [ChatController::class, 'deleteMessage']);

    Route::get('/ratings/user/{userId}', [RatingController::class, 'userSummary']);
    Route::apiResource('ratings', RatingController::class)->only(['index','store','show','update','destroy']);
    
    Route::apiResource('/groups', GroupController::class)->only(['index', 'store', 'show']);
    Route::get('/groups/{id}/members', [GroupController::class, 'members']);
    Route::post('/groups/{id}/join', [GroupController::class, 'join']);
    Route::post('/groups/{id}/messages', [GroupController::class, 'sendMessage']);
    Route::get('/groups/{id}/messages', [GroupController::class, 'getMessages']);

    // Report routes (user creates, admin/superadmin manages)
    Route::get('/report-types', [ReportController::class, 'reportTypes']);
    Route::post('/reports', [ReportController::class, 'store']);
    Route::middleware(['admin'])->group(function () {
        Route::apiResource('reports', ReportController::class)->only(['index','show','update','destroy']);
    });
    // Superadmin can manage report types (user can only view via /report-types)
    Route::middleware(['superadmin'])->group(function () {
        Route::apiResource('report-types', ReportTypeController::class)->only(['store', 'update', 'destroy']);
    });
    // Superadmin can assign/report handling
    Route::middleware(['superadmin'])->post('/reports/{id}/handle', [SuperadminReportController::class, 'handle']);
    // User management (admin & superadmin)
    Route::middleware(['admin'])->group(function () {
        Route::get('/users/active/count', [UserManagementController::class, 'activeCount']);
        Route::apiResource('users', UserManagementController::class);
    });

    Route::middleware('admin')->prefix('admin')->group(function () {
        Route::get('/reports', [ReportController::class, 'adminIndex']);
        Route::put('/reports/{id}/status', [ReportController::class, 'updateStatus']);
        Route::put('/reports/{id}/assign', [ReportController::class, 'assignAdmin']);
    });

    // Superadmin manages admins
    Route::middleware(['superadmin'])->group(function () {
        Route::apiResource('admins', AdminManagementController::class);
    });

    Route::middleware('superadmin')->prefix('superadmin')->group(function () {
        // SuperAdmin only routes
    });
});
