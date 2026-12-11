<?php

use App\Http\Controllers\Admin\CategoryController;
use App\Http\Controllers\Admin\UserController;
use App\Http\Controllers\AgendaController;
use App\Http\Controllers\AgendaDocumentController;
use App\Http\Controllers\AgendaPhotoController;
use App\Http\Controllers\AgendaVacancyFlyerController;
use App\Http\Controllers\AiAgendaController;
use App\Http\Controllers\Auth\AuthenticatedSessionController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\PushSubscriptionController;
use Illuminate\Support\Facades\Route;

// Halaman root: arahkan ke dashboard (auth) atau login
Route::get('/', function () {
    return auth()->check()
        ? redirect()->route('dashboard')
        : redirect()->route('login');
})->name('home');

// Autentikasi (registrasi publik dinonaktifkan sesuai PRD 4.1 & AC-01)
Route::middleware('guest')->group(function (): void {
    Route::get('/login', [AuthenticatedSessionController::class, 'create'])->name('login');
    Route::post('/login', [AuthenticatedSessionController::class, 'store'])->name('login.store');
});

Route::middleware(['auth', 'active'])->group(function (): void {
    Route::post('/logout', [AuthenticatedSessionController::class, 'destroy'])->name('logout');

    // Dashboard Harian
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

    // Profil & ubah password sendiri
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::put('/profile/password', [ProfileController::class, 'updatePassword'])->name('profile.password.update');

    // Buat Agenda dengan AI (Groq) — daftarkan sebelum resource agendas
    Route::get('/agendas/ai', [AiAgendaController::class, 'create'])->name('agendas.ai.create');
    Route::post('/agendas/ai', [AiAgendaController::class, 'store'])->name('agendas.ai.store');
    Route::get('/agendas/ai/{aiRequest}', [AiAgendaController::class, 'show'])->name('agendas.ai.show');
    Route::get('/agendas/ai/{aiRequest}/status', [AiAgendaController::class, 'status'])->name('agendas.ai.status');
    Route::patch('/agendas/{agenda}/confirm-ai', [AiAgendaController::class, 'confirm'])->name('agendas.ai.confirm');

    // Resource Agenda
    Route::resource('agendas', AgendaController::class);

    // Notifikasi dalam aplikasi & langganan Web Push
    Route::get('/notifications', [NotificationController::class, 'index'])->name('notifications.index');
    Route::post('/notifications/read-all', [NotificationController::class, 'readAll'])->name('notifications.read-all');
    Route::post('/notifications/{id}/read', [NotificationController::class, 'read'])->name('notifications.read');
    Route::post('/push/subscribe', [PushSubscriptionController::class, 'store'])->name('push.subscribe');
    Route::delete('/push/subscribe', [PushSubscriptionController::class, 'destroy'])->name('push.unsubscribe');

    // Dokumentasi Foto
    Route::post('/agendas/{agenda}/photos', [AgendaPhotoController::class, 'store'])->name('agendas.photos.store');
    Route::delete('/photos/{photo}', [AgendaPhotoController::class, 'destroy'])->name('photos.destroy');

    // Lampiran Dokumen
    Route::post('/agendas/{agenda}/documents', [AgendaDocumentController::class, 'store'])->name('agendas.documents.store');
    Route::get('/documents/{document}', [AgendaDocumentController::class, 'download'])->name('documents.download');
    Route::delete('/documents/{document}', [AgendaDocumentController::class, 'destroy'])->name('documents.destroy');

    // Foto Flyer Lowongan Kerja
    Route::post('/agendas/{agenda}/vacancy-flyers', [AgendaVacancyFlyerController::class, 'store'])->name('agendas.vacancy-flyers.store');
    Route::delete('/vacancy-flyers/{flyer}', [AgendaVacancyFlyerController::class, 'destroy'])->name('vacancy-flyers.destroy');

    // Administrasi (Admin saja)
    Route::prefix('admin')
        ->name('admin.')
        ->middleware('role:admin')
        ->group(function (): void {
            Route::resource('users', UserController::class)->except(['show', 'destroy']);
            Route::patch('/users/{user}/toggle-active', [UserController::class, 'toggleActive'])
                ->name('users.toggle-active');
            Route::patch('/users/{user}/reset-password', [UserController::class, 'resetPassword'])
                ->name('users.reset-password');

            Route::resource('categories', CategoryController::class)->except(['show']);
        });
});
