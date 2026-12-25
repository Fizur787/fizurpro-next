<?php

use Illuminate\Support\Facades\Route;
use Modules\FizurSync\Http\Controllers\SyncController;

// Every request must be signed with the shared secret; there is no log-in here.
Route::post( 'fizursync/stock', [ SyncController::class, 'stock' ] )->withoutMiddleware( [ 'auth:sanctum' ] )->middleware( 'throttle:120,1' );
