<?php

use App\Http\Controllers\AnnouncementController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\AcademicGroupController;
use App\Http\Controllers\CommunityController;
use App\Http\Controllers\CourseController;
use App\Http\Controllers\DiscussionController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\ResourceController;
use App\Http\Controllers\SearchController;
use App\Http\Controllers\StudentController;
use App\Http\Controllers\UniversityController;
use Illuminate\Support\Facades\Route;

Route::post('/register', [AuthController::class, 'register'])->middleware('guest');
Route::post('/login', [AuthController::class, 'login'])->middleware('guest');
Route::get('/courses', [CourseController::class, 'index']);
Route::get('/universities', [UniversityController::class, 'publicIndex']);

Route::middleware('auth:sanctum')->group(function () {
    Route::get('/user', [AuthController::class, 'user']);
    Route::put('/user', [AuthController::class, 'updateProfile']);
    Route::post('/logout', [AuthController::class, 'logout']);
    Route::get('/groups', [AcademicGroupController::class, 'index']);
    Route::get('/communities', [CommunityController::class, 'index']);
    Route::post('/communities/{community}/leave', [CommunityController::class, 'leave']);
    Route::post('/communities/{community}/join', [CommunityController::class, 'join']);
    Route::get('/resources', [ResourceController::class, 'index']);
    Route::post('/resources', [ResourceController::class, 'store']);
    Route::get('/resources/{resource}/file', [ResourceController::class, 'file']);
    Route::get('/resources/{resource}/download', [ResourceController::class, 'download']);
    Route::delete('/resources/{resource}', [ResourceController::class, 'destroy']);
    Route::get('/discussions/posts', [DiscussionController::class, 'posts']);
    Route::post('/discussions/posts', [DiscussionController::class, 'storePost']);
    Route::post('/discussions/posts/{post}/comments', [DiscussionController::class, 'storeComment']);
    Route::get('/discussions/messages', [DiscussionController::class, 'messages']);
    Route::get('/discussions/unread-counts', [DiscussionController::class, 'unreadCounts']);
    Route::post('/discussions/mark-read', [DiscussionController::class, 'markGroupRead']);
    Route::post('/discussions/messages', [DiscussionController::class, 'storeMessage']);
    Route::delete('/discussions/messages/{message}', [DiscussionController::class, 'destroyMessage']);
    Route::get('/announcements', [AnnouncementController::class, 'index']);
    Route::get('/search', [SearchController::class, 'index']);
    Route::get('/notifications', [NotificationController::class, 'index']);
    Route::get('/notifications/unread-count', [NotificationController::class, 'unreadCount']);
    Route::post('/notifications/read-all', [NotificationController::class, 'markAllRead']);
    Route::post('/notifications/{notification}/read', [NotificationController::class, 'markRead']);
    Route::get('/admin/dashboard-summary', [ReportController::class, 'adminSummary']);
    Route::get('/admin/reports', [ReportController::class, 'reports']);
    Route::get('/admin/reports/engagement', [ReportController::class, 'engagement']);
    Route::post('/admin/announcements', [AnnouncementController::class, 'store']);
    Route::delete('/admin/announcements/{announcement}', [AnnouncementController::class, 'destroy']);
    Route::put('/admin/resources/{resource}', [ResourceController::class, 'update']);
    Route::post('/admin/courses', [CourseController::class, 'store']);
    Route::put('/admin/courses/{course}', [CourseController::class, 'update']);
    Route::delete('/admin/courses/{course}', [CourseController::class, 'destroy']);
    Route::post('/admin/groups', [AcademicGroupController::class, 'store']);
    Route::put('/admin/groups/{group}', [AcademicGroupController::class, 'update']);
    Route::delete('/admin/groups/{group}', [AcademicGroupController::class, 'destroy']);
    Route::post('/admin/communities', [CommunityController::class, 'store']);
    Route::put('/admin/communities/{community}', [CommunityController::class, 'update']);
    Route::delete('/admin/communities/{community}', [CommunityController::class, 'destroy']);
    Route::post('/admin/communities/{community}/groups', [CommunityController::class, 'assignGroup']);
    Route::delete('/admin/communities/{community}/groups/{classGroup}', [CommunityController::class, 'unassignGroup']);
    Route::get('/admin/students', [StudentController::class, 'index']);
    Route::put('/admin/students/{student}', [StudentController::class, 'update']);

    // Platform-wide university management (Super Admin only).
    Route::middleware('super.admin')->group(function () {
        Route::get('/admin/universities', [UniversityController::class, 'index']);
        Route::post('/admin/universities', [UniversityController::class, 'store']);
        Route::put('/admin/universities/{university}', [UniversityController::class, 'update']);
        Route::delete('/admin/universities/{university}', [UniversityController::class, 'destroy']);
        Route::get('/admin/university-admins', [UniversityController::class, 'admins']);
        Route::post('/admin/universities/{university}/admins', [UniversityController::class, 'storeAdmin']);
    });
});
