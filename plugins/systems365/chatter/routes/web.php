<?php

use Illuminate\Support\Facades\Route;
use Systems365\Chatter\Http\Controllers\AttachmentController;

/*
 * Chatter attachments (UF-049a, upstream #1948): served only to someone who
 * may view the record they are attached to.
 *
 * PackageServiceProvider loads plugin route files with a plain
 * loadRoutesFrom(), so the middleware is declared here: "web" for the panel's
 * session, "auth:web" because the default guard can be Sanctum's. Outside
 * /admin, as procedures.attachment: the refused-page redirect there would
 * turn this route's 404 into a redirect that tells a caller the id exists.
 */
Route::middleware(['web', 'auth:web'])
    ->get('chatter/attachments/{attachment}', AttachmentController::class)
    ->where('attachment', '[0-9]{1,18}')
    ->name('chatter.attachment');
