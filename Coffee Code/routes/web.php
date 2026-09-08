<?php

use App\Http\Controllers\Admin\ContactMessageController;
use App\Http\Controllers\Admin\ContentController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\MenuCategoryController;
use App\Http\Controllers\Admin\MenuItemController;
use App\Http\Controllers\Admin\OrderController as AdminOrderController;
use App\Http\Controllers\Admin\SettingsController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\ContactController;
use App\Http\Controllers\OrderController;
use App\Http\Controllers\PublicController;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\TableEntryController;
use App\Http\Controllers\CashierPosController;
use App\Http\Controllers\CashierReportController;
use App\Http\Controllers\ReceiptController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\PushSubscriptionController;
use App\Http\Controllers\GeneralQrController;
use App\Http\Controllers\Admin\CoffeeTableController;
use App\Http\Controllers\Admin\DeliveryAreaController;
use App\Http\Controllers\Admin\UserController;

Route::get('/', [PublicController::class, 'home'])->name('home');
Route::get('/menu', [PublicController::class, 'menu'])->name('menu');
Route::get('/table/{token}', TableEntryController::class)->middleware('throttle:30,1')->name('table.entry');
Route::get('/qr/menu', GeneralQrController::class)->middleware('throttle:60,1')->name('general-qr.entry');
Route::get('/our-story', [PublicController::class, 'story'])->name('story');
Route::get('/gallery', [PublicController::class, 'gallery'])->name('gallery');
Route::get('/visit-us', [PublicController::class, 'visit'])->name('visit');
Route::get('/contact', [PublicController::class, 'contact'])->name('contact');
Route::post('/contact', [ContactController::class, 'store'])->middleware('throttle:5,10')->name('contact.store');
Route::post('/orders', [OrderController::class, 'store'])->middleware('throttle:8,10')->name('orders.store');
Route::get('/sitemap.xml', function () {
    $urls = [route('home'), route('menu'), route('story'), route('gallery'), route('visit'), route('contact')];

    return response()->view('public.sitemap', compact('urls'))->header('Content-Type', 'application/xml');
})->name('sitemap');
Route::middleware('guest')->group(function () {
    Route::get('/admin/login', [AuthController::class, 'create'])->name('admin.login');
    Route::post('/admin/login', [AuthController::class, 'store'])->middleware('throttle:5,1')->name('admin.login.store');
});
Route::prefix('admin')->name('admin.')->middleware(['auth', 'admin'])->group(function () {
    Route::get('/', DashboardController::class)->name('dashboard');
    Route::post('/logout', [AuthController::class, 'destroy'])->name('logout');
    Route::resource('menu-categories', MenuCategoryController::class)->except('show');
    Route::resource('menu-items', MenuItemController::class)->except('show');
    Route::patch('/menu-items/{menuItem}/availability', [MenuItemController::class, 'availability'])->name('menu-items.availability');
    Route::resource('tables', CoffeeTableController::class)->except(['show','destroy']);
    Route::post('/tables/{table}/regenerate', [CoffeeTableController::class,'regenerate'])->name('tables.regenerate');
    Route::get('/tables/{table}/qr.png', [CoffeeTableController::class,'qr'])->name('tables.qr');
    Route::get('/tables/{table}/print', [CoffeeTableController::class,'print'])->name('tables.print');
    Route::get('/tables-print', [CoffeeTableController::class,'printAll'])->name('tables.print-all');
    Route::get('/general-qr.png',[CoffeeTableController::class,'generalQr'])->name('tables.general-qr');Route::get('/general-qr/print',[CoffeeTableController::class,'generalPrint'])->name('tables.general-print');
    Route::resource('delivery-areas', DeliveryAreaController::class)->except(['show','destroy']);
    Route::resource('users', UserController::class)->except(['show','destroy']);
    Route::get('/profile',[ProfileController::class,'edit'])->name('profile.edit');Route::put('/profile',[ProfileController::class,'update'])->name('profile.update');
    Route::get('/settings', [SettingsController::class, 'edit'])->name('settings.edit');
    Route::put('/settings', [SettingsController::class, 'update'])->name('settings.update');
    Route::patch('/feedback/{testimonial}', function (\Illuminate\Http\Request $request, \App\Models\Testimonial $testimonial) {
        $data=$request->validate(['status'=>'required|in:approved,rejected']);
        $testimonial->update($data + ['active'=>$data['status']==='approved']);
        return back()->with('success','Feedback moderation saved.');
    })->name('feedback.moderate');
    Route::get('/messages', [ContactMessageController::class, 'index'])->name('messages.index');
    Route::get('/messages/{contactMessage}', [ContactMessageController::class, 'show'])->name('messages.show');
    Route::patch('/messages/{contactMessage}', [ContactMessageController::class, 'toggle'])->name('messages.toggle');
    Route::get('/content/{type}', [ContentController::class, 'index'])->name('content.index');
    Route::get('/content/{type}/create', [ContentController::class, 'create'])->name('content.create');
    Route::post('/content/{type}', [ContentController::class, 'store'])->name('content.store');
    Route::get('/content/{type}/{id}/edit', [ContentController::class, 'edit'])->name('content.edit');
    Route::put('/content/{type}/{id}', [ContentController::class, 'update'])->name('content.update');
    Route::delete('/content/{type}/{id}', [ContentController::class, 'destroy'])->name('content.destroy');
});
Route::prefix('cashier')->name('cashier.')->middleware(['auth', 'staff'])->group(function () {
    Route::get('/', [AdminOrderController::class, 'index'])->name('orders.index');
    Route::get('/reports', CashierReportController::class)->name('reports');
    Route::get('/feed', [AdminOrderController::class, 'feed'])->name('orders.feed');
    Route::patch('/orders/{order}', [AdminOrderController::class, 'update'])->name('orders.update');
    Route::post('/logout', [AuthController::class, 'destroy'])->name('logout');
    Route::middleware('built-in-pos')->group(function(){Route::get('/pos',[CashierPosController::class,'create'])->name('pos.create');Route::post('/pos',[CashierPosController::class,'store'])->name('pos.store');Route::get('/pos/orders/{order}',[CashierPosController::class,'load'])->name('pos.load');Route::get('/orders/{order}/edit',[AdminOrderController::class,'edit'])->name('orders.edit');Route::put('/orders/{order}/details',[CashierPosController::class,'update'])->name('orders.details');Route::get('/orders/{order}/receipt',[ReceiptController::class,'show'])->name('orders.receipt');Route::patch('/orders/{order}/payment',[AdminOrderController::class,'payment'])->name('orders.payment');});Route::post('/orders/{order}/accept',[AdminOrderController::class,'accept'])->name('orders.accept');
    Route::get('/profile',[ProfileController::class,'edit'])->name('profile.edit');Route::put('/profile',[ProfileController::class,'update'])->name('profile.update');
    Route::get('/push/config',[PushSubscriptionController::class,'config'])->name('push.config');Route::post('/push/subscriptions',[PushSubscriptionController::class,'store'])->name('push.store');Route::delete('/push/subscriptions',[PushSubscriptionController::class,'destroy'])->name('push.destroy');
});
Route::prefix('admin')->name('admin.')->middleware(['auth', 'admin'])->group(function () {
    Route::get('/orders', [AdminOrderController::class, 'index'])->name('orders.index');
    Route::get('/orders/{order}', [AdminOrderController::class, 'show'])->name('orders.show');
    Route::patch('/orders/{order}', [AdminOrderController::class, 'update'])->name('orders.update');
    Route::get('/orders/{order}/edit', [AdminOrderController::class, 'edit'])->name('orders.edit');Route::put('/orders/{order}/details', [AdminOrderController::class, 'details'])->name('orders.details');
    Route::get('/orders/{order}/receipt',[ReceiptController::class,'show'])->name('orders.receipt');
    Route::patch('/orders/{order}/payment',[AdminOrderController::class,'payment'])->name('orders.payment');
});
