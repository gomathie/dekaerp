<?php

use Illuminate\Support\Facades\Route;
use Systems365\PluginManager\Package;
use Systems365\Procedure\Http\Controllers\AttachmentController;
use Systems365\Procedure\Http\Controllers\NotePhotoController;

/*
 * Procedure attachments (plan 12 Task 3, D-SOP-10): downloads for signed-in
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

// Letters moved from Settings into Procedures (owner, 2026-12-26). Old links
// and bookmarks keep working with a 301. Plain segments only, so this can only
// send someone to another page under /admin/procedures/letters. Registered only
// while Procedures is installed: without it the letters stay in Settings.
if (Package::isPluginInstalled('procedures')) {
    Route::middleware('web')
        ->get('/admin/settings/letters/{path?}', function (?string $path = null) {
            $query = request()->getQueryString();

            return redirect('/admin/procedures/letters'.($path ? '/'.$path : '').($query ? '?'.$query : ''), 301);
        })
        ->where('path', '[A-Za-z0-9/_-]*');
}
