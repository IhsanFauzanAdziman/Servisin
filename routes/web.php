<?php

use App\Http\Controllers\ServisinController as C;
use Illuminate\Support\Facades\Route;

Route::get('/', [C::class, 'home'])->name('home');
Route::redirect('/home.html', '/');
Route::get('/cek-servis', [C::class, 'check'])->name('check');
Route::get('/masuk', [C::class, 'loginForm'])->name('login');
Route::post('/masuk', [C::class, 'login'])->name('login.submit');
Route::get('/daftar', [C::class, 'registerForm'])->name('register');
Route::post('/daftar', [C::class, 'register'])->name('register.submit');
Route::post('/keluar', [C::class, 'logout'])->name('logout');

Route::middleware('auth')->group(function () {
    Route::get('/dashboard', [C::class, 'dashboard'])->name('dashboard');
    Route::get('/work-orders/{order}/nota', [C::class, 'invoice'])->name('orders.invoice');

    Route::middleware('role:pelanggan')->group(function () {
        Route::post('/booking', [C::class, 'book'])->name('book');
    });

    Route::middleware('role:pelanggan,kasir,admin')->group(function () {
        Route::get('/kendaraan', [C::class, 'vehicles'])->name('vehicles');
        Route::post('/kendaraan', [C::class, 'saveVehicle'])->name('vehicles.save');
        Route::put('/kendaraan/{vehicle}', [C::class, 'updateVehicle'])->name('vehicles.update');
        Route::delete('/kendaraan/{vehicle}', [C::class, 'deleteVehicle'])->name('vehicles.delete');
    });

    Route::middleware('role:kasir,admin,mekanik')->group(function () {
        Route::get('/work-orders', [C::class, 'orders'])->name('orders');
    });

    Route::middleware('role:mekanik')->group(function () {
        Route::post('/work-orders/{order}/details', [C::class, 'saveDetails'])->name('orders.details');
    });

    Route::middleware('role:kasir,admin')->group(function () {
        Route::post('/work-orders', [C::class, 'createOrder'])->name('orders.create');
        Route::put('/work-orders/{order}', [C::class, 'updateOrder'])->name('orders.update');
        Route::delete('/work-orders/{order}', [C::class, 'deleteOrder'])->name('orders.delete');
        Route::post('/work-orders/{order}/assign', [C::class, 'assign'])->name('orders.assign');
        Route::post('/work-orders/{order}/complete', [C::class, 'complete'])->name('orders.complete');

        Route::get('/suku-cadang', [C::class, 'parts'])->name('parts');
        Route::post('/suku-cadang', [C::class, 'savePart'])->name('parts.save');
        Route::post('/suku-cadang/{part}/restock', [C::class, 'restock'])->name('parts.restock');
        Route::delete('/suku-cadang/{part}', [C::class, 'deletePart'])->name('parts.delete');

        Route::get('/mekanik', [C::class, 'staff'])->name('staff');
        Route::post('/mekanik', [C::class, 'saveStaff'])->name('staff.save');
        Route::put('/mekanik/{mechanic}', [C::class, 'updateStaff'])->name('staff.update');
        Route::delete('/mekanik/{mechanic}', [C::class, 'deleteStaff'])->name('staff.delete');
        Route::post('/mekanik/{mechanic}/akun', [C::class, 'linkStaff'])->name('staff.link');
        Route::post('/mekanik/{mechanic}/status', [C::class, 'staffStatus'])->name('staff.status');

        Route::get('/analitik', [C::class, 'analytics'])->name('analytics');
        Route::get('/prediksi', [C::class, 'forecast'])->name('forecast');
        Route::get('/laporan', [C::class, 'report'])->name('report');
        Route::get('/laporan/csv', [C::class, 'csv'])->name('report.csv');
    });
});
