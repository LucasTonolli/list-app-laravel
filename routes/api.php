<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::get('/user', function (Request $request) {
    return $request->user();
})->middleware('auth:sanctum');

Route::prefix('v1')->group(function () {
    Route::apiResource('lists.invitations', App\Http\Controllers\V1\ListInvitationsController::class)
        ->scoped(['invitation' => 'token'])
        ->only(['index', 'store', 'show', 'destroy']);

    Route::middleware(['auth:sanctum', 'throttle:api'])->group(function () {
        Route::get('lists/{list}/members', [App\Http\Controllers\V1\ListMemberController::class, 'index'])
            ->name('lists.members.index');

        Route::delete('lists/{list}/members/{member}', [App\Http\Controllers\V1\ListMemberController::class, 'destroy'])
            ->name('lists.members.destroy');

        Route::post('lists/{list}/leave', [App\Http\Controllers\V1\ListMemberController::class, 'leave'])
            ->name('lists.leave');
    });

    Route::scopeBindings()->group(function () {
        Route::post('lists/{list}/invitations/{invitation:token}/accept', [App\Http\Controllers\V1\ListInvitationsController::class, 'accept'])
            ->middleware(['auth:sanctum', 'throttle:accept_invite'])
            ->name('lists.invitations.accept');

        Route::patch('lists/{list}/items/{item}/toggle', [App\Http\Controllers\V1\ListItemController::class, 'toggle'])
            ->middleware(['auth:sanctum', 'throttle:api'])
            ->name('lists.items.toggle');

        Route::post('lists/{list}/items/bulk', [App\Http\Controllers\V1\ListItemController::class, 'bulkStore'])
            ->middleware(['auth:sanctum', 'throttle:api'])
            ->name('lists.items.bulkStore');

        Route::post('lists/{list}/items/uncheck-all', [App\Http\Controllers\V1\ListItemController::class, 'uncheckAll'])
            ->middleware(['auth:sanctum', 'throttle:api'])
            ->name('lists.items.uncheckAll');

        // Precisa vir antes do apiResource('lists.items'): senão "completed" seria lido como {item}.
        Route::delete('lists/{list}/items/completed', [App\Http\Controllers\V1\ListItemController::class, 'destroyCompleted'])
            ->middleware(['auth:sanctum', 'throttle:api'])
            ->name('lists.items.destroyCompleted');
    });

    Route::apiResource('lists.items', App\Http\Controllers\V1\ListItemController::class)
        ->scoped(['item' => 'uuid'])
        ->only(['store', 'update', 'destroy'])
        ->middleware(['auth:sanctum', 'throttle:api']);

    Route::apiResource('lists', App\Http\Controllers\V1\CustomListController::class)
        ->middleware(['auth:sanctum', 'throttle:api']);

    Route::post('/identities', App\Http\Controllers\V1\IdentityController::class)
        ->middleware('throttle:identities')
        ->name('identities.store');

    Route::patch('/me', [App\Http\Controllers\V1\ProfileController::class, 'update'])
        ->middleware(['auth:sanctum', 'throttle:api'])
        ->name('me.update');

    Route::post('/identities/pairing-codes', [App\Http\Controllers\V1\PairingController::class, 'store'])
        ->middleware(['auth:sanctum', 'throttle:pairing_codes'])
        ->name('identities.pairing-codes.store');

    Route::post('/identities/pair', [App\Http\Controllers\V1\PairingController::class, 'pair'])
        ->middleware('throttle:pair')
        ->name('identities.pair');
});
