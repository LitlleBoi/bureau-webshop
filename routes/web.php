<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\ProductController;
use App\Http\Controllers\CartController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\PageController;
use App\Http\Controllers\AdminController;
use App\Http\Controllers\AdminAuthController;
use App\Http\Controllers\AdminMailController;
use App\Http\Controllers\PasswordResetController;
use App\Models\MailTemplate;

// ─── Publieke & Medewerker Pagina's ──────────────────────────────────────────
Route::get('/', [ProductController::class, 'home'])->name('home');
Route::get('/producten', [ProductController::class, 'index'])->name('products.index');
Route::get('/producten/{id}', [ProductController::class, 'show'])->name('products.show');

Route::get('/winkelwagen', [CartController::class, 'index'])->name('cart.index');
Route::post('/winkelwagen/toevoegen', [CartController::class, 'add'])->name('cart.add');
Route::post('/winkelwagen/verwijderen', [CartController::class, 'remove'])->name('cart.remove');
Route::post('/winkelwagen/claimen', [CartController::class, 'claim'])->name('cart.claim');
Route::get('/winkelwagen/bevestiging/{claimId}', [CartController::class, 'success'])->name('cart.success');

Route::get('/over', [PageController::class, 'about'])->name('about');
Route::get('/contact', [PageController::class, 'contact'])->name('contact');
Route::post('/contact', [PageController::class, 'sendContact'])->middleware('throttle:5,1,contact')->name('contact.send');

// ─── Authenticatie ────────────────────────────────────────────────────────────
Route::get('/inloggen', [AuthController::class, 'showLogin'])->name('login');
Route::post('/inloggen', [AuthController::class, 'login'])->name('login.post');
Route::get('/aanmelden', [AuthController::class, 'showRegister'])->name('register');
Route::post('/aanmelden', [AuthController::class, 'register'])->middleware('throttle:30,1,register')->name('register.post');
Route::post('/uitloggen', [AuthController::class, 'logout'])->name('logout');

Route::middleware('guest')->group(function () {
    Route::get('/wachtwoord-vergeten', [PasswordResetController::class, 'request'])->name('password.request');
    Route::post('/wachtwoord-vergeten', [PasswordResetController::class, 'email'])->middleware('throttle:30,1,forgot')->name('password.email');
    Route::get('/wachtwoord-herstellen/{token}', [PasswordResetController::class, 'edit'])->name('password.reset');
    Route::post('/wachtwoord-herstellen', [PasswordResetController::class, 'update'])->middleware('throttle:30,1,reset')->name('password.update');
});

// ─── Ingelogde Medewerkers ────────────────────────────────────────────────────
Route::middleware('auth')->group(function () {
    Route::get('/account', [AuthController::class, 'account'])->name('account');
    Route::post('/account', [AuthController::class, 'updateAccount'])->name('account.update');
});

// ─── Admin Beheer (alleen via /admin, IP-beperkt, niet gelinkt vanuit de webshop) ──
// /admin toont het dashboard voor ingelogde beheerders, anders de aparte admin-login.
Route::middleware('admin.ip')->prefix('admin')->name('admin.')->group(function () {
    Route::get('/', [AdminAuthController::class, 'index'])->name('dashboard');
    Route::post('/', [AdminAuthController::class, 'login'])->middleware('throttle:5,1')->name('login.post');
    Route::post('/uitloggen', [AdminAuthController::class, 'logout'])->name('logout');
});

// Beheerders én bewerkers: bestellingen bekijken en status aanpassen
Route::middleware(['admin.ip', 'staff'])->prefix('admin')->name('admin.')->group(function () {
    Route::post('/bestelling-status/{orderRef}', [AdminController::class, 'updateOrderStatus'])->name('orders.status');
    Route::get('/bestelling-mail/{orderRef}', [AdminController::class, 'editOrderMail'])->name('orders.mail');
    Route::post('/bestelling-mail/{orderRef}/voorbeeld', [AdminController::class, 'previewOrderMail'])->name('orders.mail.preview');
});

// Alleen beheerders
Route::middleware(['admin.ip', 'admin'])->prefix('admin')->name('admin.')->group(function () {
    // Producten beheren
    Route::get('/producten', [AdminController::class, 'products'])->name('products.index');
    Route::get('/product-aanmaken', [AdminController::class, 'createProduct'])->name('products.create');
    Route::post('/product-aanmaken', [AdminController::class, 'storeProduct'])->name('products.store');
    Route::get('/product-bewerken/{id}', [AdminController::class, 'editProduct'])->name('products.edit');
    Route::post('/product-bewerken/{id}', [AdminController::class, 'updateProduct'])->name('products.update');
    Route::post('/product-verwijderen/{id}', [AdminController::class, 'deleteProduct'])->name('products.delete');
    Route::get('/product-voorraad/{id}', [AdminController::class, 'editStock'])->name('products.stock.edit');
    Route::post('/product-voorraad/{id}', [AdminController::class, 'updateStock'])->name('products.stock');
    
    // Codes beheren
    Route::get('/codes', [AdminController::class, 'codes'])->name('codes.index');
    Route::post('/codes', [AdminController::class, 'storeCode'])->name('codes.store');
    Route::post('/codes-bulk', [AdminController::class, 'storeBulkCodes'])->name('codes.bulk');
    Route::post('/codes-verwijderen/{id}', [AdminController::class, 'deleteCode'])->name('codes.delete');

    // Teksten van de mails bewerken (alleen de vaste mails uit MailTemplate)
    Route::get('/mails', [AdminMailController::class, 'index'])->name('mails.index');
    Route::prefix('mails/{key}')->whereIn('key', array_keys(MailTemplate::TEMPLATES))->name('mails.')->group(function () {
        Route::get('/', [AdminMailController::class, 'edit'])->name('edit');
        Route::post('/', [AdminMailController::class, 'update'])->name('update');
        Route::post('/voorbeeld', [AdminMailController::class, 'preview'])->name('preview');
        Route::post('/herstellen', [AdminMailController::class, 'reset'])->name('reset');
    });
});
