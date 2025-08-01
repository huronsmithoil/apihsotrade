<?php

use App\Http\Controllers\AreasController;
use App\Http\Controllers\Auth\EmailAuthController;
use App\Http\Controllers\LoginAuthController;
use App\Http\Controllers\PricesController;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Auth\MicrosoftAuthController;
use App\Http\Controllers\Auth\PasswordResetController;
use App\Http\Controllers\BetaRegistrationController;
use App\Http\Controllers\WidgetsController;
use App\Http\Controllers\WorkspacesController;
use App\Http\Middleware\CheckWorkSpaces;
use PhpParser\Node\Arg;
use App\Http\Controllers\ArgusPriceController;
use App\Http\Controllers\PlaidController;
use App\Http\Controllers\DueController;

// Route::get('/user', function (Request $request) {
//     return $request->user();
// })->middleware('auth:sanctum');

//Endpoint Auth/register
//Route::post('/auth/register/email', [EmailAuthController::class, 'store']);

//Endpoint Auth/verify-email
// Route::get('/verify-email/{token}', [EmailAuthController::class, 'verifyEmail'])
//   ->name('verification.verify'); // Añade un nombre a la ruta

// //Endpoint Auth/microsoft
// Route::prefix('auth/microsoft')->group(function () {
//   Route::get('redirect', [MicrosoftAuthController::class, 'redirectToProvider']);
//   Route::get('callback', [MicrosoftAuthController::class, 'handleProviderCallback']);
// });

//Endpoint Auth/login
Route::post('/auth/login/email', [LoginAuthController::class, 'login']);

// //access beta 
// Route::post('/registerbeta', [BetaRegistrationController::class, 'register']);
// Route::get('/approve-user/{userId}', [BetaRegistrationController::class, 'approveUser']);

//Endpoint for prices
//Route::get('/prices/average', [PricesController::class, 'average'])->middleware('auth:sanctum');
//Route::get('/prices/filter', [PricesController::class, 'filter'])->middleware('auth:sanctum'); <- endpoint para la api de iea 
Route::get('/prices/filter', [ArgusPriceController::class, 'filter'])->middleware('auth:sanctum');

//Endpoint for areas
// Route::get('/areas/all', [AreasController::class, 'index'])->middleware('auth:sanctum');

//recovery password
Route::post('/forgot-password', [PasswordResetController::class, 'sendResetLink'])->name('password.email');
Route::get('/reset-password/{token}', [PasswordResetController::class, 'showResetForm'])->name('password.reset');
Route::post('/reset-password', [PasswordResetController::class, 'reset'])->name('password.update');

//workspaces
Route::post('/workspaces', [WorkspacesController::class, 'create'])->middleware(['auth:sanctum', 'workspace.limit']);
Route::get('/workspaces/{id}', [WorkspacesController::class, 'index'])->middleware('auth:sanctum');
Route::put('/workspaces/{id}', [WorkspacesController::class, 'edit'])->middleware('auth:sanctum');
Route::delete('/workspaces/{id}', [WorkspacesController::class, 'destroy'])->middleware('auth:sanctum');

//workspaces_widgets
Route::get('/workspaces/{id}/widgets', [WidgetsController::class, 'index'])->middleware('auth:sanctum');
Route::post('/workspaces/{id}/widgets', [WidgetsController::class, 'store'])->middleware('auth:sanctum');
Route::put('/widgets/{id}', [WidgetsController::class, 'update'])->middleware('auth:sanctum');
Route::delete('/widgets/{id}', [WidgetsController::class, 'destroy'])->middleware('auth:sanctum');

Route::get('/plaid', [PlaidController::class, 'plaid']);
//Route::get('/due', [DueController::class, 'sendRequest']);

use App\Http\Controllers\WebhookController;

Route::post('/webhook-request', [WebhookController::class, 'sendData']);
