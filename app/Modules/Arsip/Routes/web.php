<?php

/**
 * Web routes for the School Digital Archive (Arsip) module.
 *
 * All routes run inside the `web` and `AuthSession` middleware group,
 * covering Digital Documents, Incoming Mail, Outgoing Mail, and Categories.
 */

use Illuminate\Support\Facades\Route;
use App\Modules\Arsip\Controllers\ArsipController;

Route::middleware(['web', App\Http\Middleware\AuthSession::class])->group(function () {
    // Module landing route: renders the digital archive documents index.
    Route::get('arsip', [ArsipController::class, 'indexDocuments'])->name('arsip.index');

    // 1. Digital Archive Documents (CRUD + secure file download)
    Route::get('arsip/documents', [ArsipController::class, 'indexDocuments'])->name('arsip.documents.index');
    Route::get('arsip/documents/create', [ArsipController::class, 'createDocument'])->name('arsip.documents.create');
    Route::post('arsip/documents', [ArsipController::class, 'storeDocument'])->name('arsip.documents.store');
    Route::get('arsip/documents/{id}/edit', [ArsipController::class, 'editDocument'])->name('arsip.documents.edit');
    Route::put('arsip/documents/{id}', [ArsipController::class, 'updateDocument'])->name('arsip.documents.update');
    Route::delete('arsip/documents/{id}', [ArsipController::class, 'destroyDocument'])->name('arsip.documents.destroy');
    Route::get('arsip/documents/{id}/download', [ArsipController::class, 'downloadDocument'])->name('arsip.documents.download');

    // 2. Incoming Mail / Surat Masuk (CRUD + scanned file download)
    Route::get('arsip/incoming', [ArsipController::class, 'indexIncoming'])->name('arsip.incoming.index');
    Route::get('arsip/incoming/create', [ArsipController::class, 'createIncoming'])->name('arsip.incoming.create');
    Route::post('arsip/incoming', [ArsipController::class, 'storeIncomingMail'])->name('arsip.incoming.store');
    Route::get('arsip/incoming/{id}/edit', [ArsipController::class, 'editIncoming'])->name('arsip.incoming.edit');
    Route::put('arsip/incoming/{id}', [ArsipController::class, 'updateIncomingMail'])->name('arsip.incoming.update');
    Route::delete('arsip/incoming/{id}', [ArsipController::class, 'destroyIncomingMail'])->name('arsip.incoming.destroy');
    Route::get('arsip/incoming/{id}/download', [ArsipController::class, 'downloadIncomingMail'])->name('arsip.incoming.download');

    // 3. Outgoing Mail / Surat Keluar (CRUD + auto mail number JSON endpoint + download)
    Route::get('arsip/outgoing', [ArsipController::class, 'indexOutgoing'])->name('arsip.outgoing.index');
    Route::get('arsip/outgoing/create', [ArsipController::class, 'createOutgoing'])->name('arsip.outgoing.create');
    Route::get('arsip/outgoing/next-number', [ArsipController::class, 'generateNextMailNumber'])->name('arsip.outgoing.next-number');
    Route::post('arsip/outgoing', [ArsipController::class, 'storeOutgoingMail'])->name('arsip.outgoing.store');
    Route::get('arsip/outgoing/{id}/edit', [ArsipController::class, 'editOutgoing'])->name('arsip.outgoing.edit');
    Route::put('arsip/outgoing/{id}', [ArsipController::class, 'updateOutgoingMail'])->name('arsip.outgoing.update');
    Route::delete('arsip/outgoing/{id}', [ArsipController::class, 'destroyOutgoingMail'])->name('arsip.outgoing.destroy');
    Route::get('arsip/outgoing/{id}/download', [ArsipController::class, 'downloadOutgoingMail'])->name('arsip.outgoing.download');

    // 4. Archive Categories (CRUD)
    Route::get('arsip/categories', [ArsipController::class, 'indexCategories'])->name('arsip.categories.index');
    Route::get('arsip/categories/create', [ArsipController::class, 'createCategory'])->name('arsip.categories.create');
    Route::post('arsip/categories', [ArsipController::class, 'storeCategory'])->name('arsip.categories.store');
    Route::get('arsip/categories/{id}/edit', [ArsipController::class, 'editCategory'])->name('arsip.categories.edit');
    Route::put('arsip/categories/{id}', [ArsipController::class, 'updateCategory'])->name('arsip.categories.update');
    Route::delete('arsip/categories/{id}', [ArsipController::class, 'destroyCategory'])->name('arsip.categories.destroy');
});
