<?php

/**
 * Web routes for the Library module.
 *
 * All routes in this file are protected by the `web` middleware group
 * (sessions, CSRF protection, cookies) and `AuthSession` middleware
 * to ensure only authenticated users can access library features.
 */

use Illuminate\Support\Facades\Route;
use App\Modules\Library\Controllers\LibraryController;

Route::middleware(['web', App\Http\Middleware\AuthSession::class])->group(function () {
    // Default library landing page and overdue status synchronization endpoint.
    Route::get('library', [LibraryController::class, 'indexBooks'])->name('library.index');
    Route::post('library/sync-overdue', [LibraryController::class, 'syncOverdue'])->name('library.sync-overdue');

    // 1. Books (Book Catalog & Shelf Management)
    Route::get('library/books', [LibraryController::class, 'indexBooks'])->name('library.books.index');
    Route::get('library/books/create', [LibraryController::class, 'createBook'])->name('library.books.create');
    Route::post('library/books', [LibraryController::class, 'storeBook'])->name('library.books.store');
    Route::get('library/books/{id}/edit', [LibraryController::class, 'editBook'])->name('library.books.edit');
    Route::put('library/books/{id}', [LibraryController::class, 'updateBook'])->name('library.books.update');
    Route::delete('library/books/{id}', [LibraryController::class, 'destroyBook'])->name('library.books.destroy');

    // 2. Borrowings (Book Borrowing & Return Transactions)
    Route::get('library/borrowings', [LibraryController::class, 'indexBorrowings'])->name('library.borrowings.index');
    Route::get('library/borrowings/create', [LibraryController::class, 'createBorrowing'])->name('library.borrowings.create');
    Route::post('library/borrowings', [LibraryController::class, 'storeBorrowing'])->name('library.borrowings.store');
    Route::get('library/borrowings/{id}/return', [LibraryController::class, 'showReturnForm'])->name('library.borrowings.return-form');
    Route::post('library/borrowings/{id}/return', [LibraryController::class, 'returnBook'])->name('library.borrowings.return');

    // 3. Categories (Book Category Management)
    Route::get('library/categories', [LibraryController::class, 'indexCategories'])->name('library.categories.index');
    Route::get('library/categories/create', [LibraryController::class, 'createCategory'])->name('library.categories.create');
    Route::post('library/categories', [LibraryController::class, 'storeCategory'])->name('library.categories.store');
    Route::get('library/categories/{id}/edit', [LibraryController::class, 'editCategory'])->name('library.categories.edit');
    Route::put('library/categories/{id}', [LibraryController::class, 'updateCategory'])->name('library.categories.update');
    Route::delete('library/categories/{id}', [LibraryController::class, 'destroyCategory'])->name('library.categories.destroy');
});
