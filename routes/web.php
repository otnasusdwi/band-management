<?php

use App\Http\Controllers\ApprovalController;
use App\Http\Controllers\Auth\ForgotPasswordController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\RegisterManagementController;
use App\Http\Controllers\Auth\VerifyEmailController;
use App\Http\Controllers\BandController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\InvitationController;
use App\Http\Controllers\MemberActivationController;
use App\Http\Controllers\MemberController;
use Illuminate\Support\Facades\Route;

Route::redirect('/', '/login');

Route::middleware('guest')->group(function () {
    Route::get('/register', [RegisterManagementController::class, 'create'])->name('register');
    Route::post('/register', [RegisterManagementController::class, 'store'])
        ->middleware('throttle:5,1')->name('register.store');

    Route::get('/login', [LoginController::class, 'create'])->name('login');
    Route::post('/login', [LoginController::class, 'store'])->name('login.store');

    Route::get('/verify-email', [VerifyEmailController::class, 'notice'])->name('verification.notice');
    Route::post('/verify-email/resend', [VerifyEmailController::class, 'resend'])
        ->middleware('throttle:5,1')->name('verification.resend');
    Route::get('/verify-email/{id}/{hash}', [VerifyEmailController::class, 'verify'])
        ->middleware('signed')->name('verification.verify');

    Route::get('/invitations/{token}', [InvitationController::class, 'show'])->name('invitations.show');
    Route::post('/invitations/{token}', [InvitationController::class, 'accept'])
        ->middleware('throttle:10,1')->name('invitations.accept');
    Route::get('/pending-approval', [InvitationController::class, 'pending'])->name('invitations.pending');

    Route::get('/forgot-password', [ForgotPasswordController::class, 'create'])->name('password.request');
    Route::post('/forgot-password', [ForgotPasswordController::class, 'store'])
        ->middleware('throttle:5,1')->name('password.email');
    Route::get('/reset-password/{token}', [ForgotPasswordController::class, 'reset'])->name('password.reset');
    Route::post('/reset-password', [ForgotPasswordController::class, 'update'])
        ->middleware('throttle:10,1')->name('password.update');
});

Route::middleware('auth')->group(function () {
    Route::post('/logout', [LoginController::class, 'destroy'])->name('logout');

    Route::middleware('active.member')->group(function () {
        Route::get('/dashboard', DashboardController::class)->name('dashboard');
        Route::get('/my-schedule', DashboardController::class)->name('my-schedule');
        Route::get('/finance', DashboardController::class)->name('finance');

        Route::middleware('manager')->group(function () {
            Route::get('/members', [MemberController::class, 'index'])->name('members.index');
            Route::post('/bands', [BandController::class, 'store'])->name('bands.store');
            Route::post('/invitations', [InvitationController::class, 'store'])->name('invitations.store');
            Route::post('/invitations/{invitationId}/resend', [InvitationController::class, 'resend'])
                ->whereNumber('invitationId')->name('invitations.resend');
            Route::post('/invitations/{invitationId}/revoke', [InvitationController::class, 'revoke'])
                ->whereNumber('invitationId')->name('invitations.revoke');
            Route::post('/join-requests/{memberId}/approve', [ApprovalController::class, 'approve'])
                ->whereNumber('memberId')->name('approvals.approve');
            Route::post('/join-requests/{memberId}/reject', [ApprovalController::class, 'reject'])
                ->whereNumber('memberId')->name('approvals.reject');
            Route::post('/members/{memberId}/deactivate', [MemberActivationController::class, 'deactivate'])
                ->whereNumber('memberId')->name('members.deactivate');
            Route::post('/members/{memberId}/activate', [MemberActivationController::class, 'reactivate'])
                ->whereNumber('memberId')->name('members.reactivate');
        });
    });
});
