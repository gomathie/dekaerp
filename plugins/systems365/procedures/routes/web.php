<?php

use Illuminate\Support\Facades\Route;
use Systems365\Procedure\Http\Controllers\AttachmentController;
use Systems365\Procedure\Http\Controllers\NotePhotoController;

/*
 * Procedure attachments (plan 14 Task 3, D-SOP-10): downloads for signed-in
 * staff only.
 *
 * The middleware is declared here: PackageServiceProvider loads plugin web
 * route files with a plain loadRoutesFrom(), which applies no group. "web"
 * gives the session the panel signs in with; "auth:web" names the guard,
 * because the default guard can be Sanctum's. Deliberately outside /admin:
 * the refused-page redirect there would turn this route's 404 into a
 * redirect that tells a caller the id exists.
 */
Route::middleware(['web', 'auth:web'])
    ->get('procedures/attachments/{attachment}', AttachmentController::class)
    ->where('attachment', '[0-9]{1,18}')
    ->name('procedures.attachment');

// Field-note photos (Task 7): same middleware and the same single 404.
Route::middleware(['web', 'auth:web'])
    ->get('procedures/notes/{note}/photo', NotePhotoController::class)
    ->where('note', '[0-9]{1,18}')
    ->name('procedures.note-photo');
