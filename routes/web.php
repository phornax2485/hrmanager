<?php

use App\Http\Controllers\NotificationRedirectController;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    if (! Auth::check()) {
        return redirect('/admin/login');
    }

    return redirect(Auth::user()->isAdmin() || Auth::user()->isSupervisor() ? '/admin' : '/employee');
});

Route::middleware('auth')->get('/notifications/{notification}/open', NotificationRedirectController::class)->name('notifications.open');
