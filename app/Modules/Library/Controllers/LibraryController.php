<?php

namespace App\Modules\Library\Controllers;

use App\Http\Controllers\Controller;
use App\Core\Models\User;
use App\Core\Models\School;
use App\Modules\Library\Models\LibraryBookCategory;
use App\Modules\Library\Models\LibraryBook;
use App\Modules\Library\Models\LibraryBorrowing;
use App\Services\WhatsAppService;
use Illuminate\Http\Request;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;
use Carbon\Carbon;
use Illuminate\Support\Facades\Log;

/**
 * Controller for the School Library (Perpustakaan) module.
 *
 * Manages book catalog and rack inventory, borrowing and return workflows,
 * automatic overdue detection with WhatsApp reminder notifications, and book categories.
 */
class LibraryController extends Controller implements HasMiddleware
{
    /**
     * Register controller middleware restricting library access to authorized staff roles.
     *
     * @return array<int, Middleware>
     */
    public static function middleware(): array
    {
        return [
            new Middleware(function ($request, $next) {
                // Only allow library staff and school administrators to access library routes.
                if (!in_array(session('role'), ['Super Admin', 'Kepala Sekolah', 'Tata Usaha', 'Pustakawan', 'Admin', 'Owner', 'Yayasan'])) {
                    abort(403, 'Akses ditolak.');
                }
                return $next($request);
            }),
        ];
    }

    /**
     * Compute aggregate library statistics for dashboard summary cards.
     *
     * @return array<string, int|float|string>
     */
    private function getStats()
    {
        $categoriesCount = LibraryBookCategory::count();
        $racksCount = LibraryBook::whereNotNull('location_rack')->where('location_rack', '!=', '')->distinct()->count('location_rack');

        return [
            'total_titles' => LibraryBook::count(),
            'total_copies' => LibraryBook::sum('total_copies'),
            'available_copies' => LibraryBook::sum('available_copies'),
            'active_borrowings' => LibraryBorrowing::where('status', 'borrowed')->count(),
            'overdue_borrowings' => LibraryBorrowing::where('status', 'overdue')->count(),
            'total_fines' => LibraryBorrowing::where('status', 'overdue')->sum('fine_amount'),
            'total_categories' => $categoriesCount,
            'total_racks' => $racksCount
        ];
    }

    /**
     * Check active borrowings past their due date, mark them as overdue, calculate fines,
     * and dispatch WhatsApp reminder notifications to borrowers.
     *
     * @return int Number of borrowing records transitioned to `overdue`.
     */
    public function checkAndSyncOverdueBorrowings(): int
    {
        $today = Carbon::today()->toDateString();
        // Find all currently borrowed books whose due_date is strictly before today.
        $overdueBorrowings = LibraryBorrowing::with(['book', 'member'])
            ->where('status', 'borrowed')
            ->where('due_date', '<', $today)
            ->get();

        $count = 0;
        $waService = app(WhatsAppService::class);
        $schoolId = session('school_id') ?? auth()->user()?->school_id;
        $school = $schoolId ? School::find($schoolId) : School::first();
        $schoolName = $school?->name ?? 'Perpustakaan Sekolah';

        foreach ($overdueBorrowings as $borrow) {
            // Calculate total days late and apply a fine of Rp 1,000 per day.
            $dueDate = Carbon::parse($borrow->due_date);
            $daysLate = abs(Carbon::today()->diffInDays($dueDate, false));
            $fine = $daysLate * 1000.00; // Fine rate: Rp 1,000 per day

            // Update borrowing status and accumulated fine amount.
            $borrow->update([
                'status' => 'overdue',
                'fine_amount' => $fine
            ]);
            $count++;

            // Look up the borrower's phone/WhatsApp number and send a reminder if available.
            $phone = $borrow->member?->phone ?? $borrow->member?->no_hp ?? $borrow->member?->whatsapp;
            if ($phone) {
                try {
                    $waService->sendLibraryOverdueNotice(
                        to: $phone,
                        borrowerName: $borrow->member->name,
                        bookTitle: $borrow->book?->title ?? 'Buku Perpustakaan',
                        dueDate: $dueDate->translatedFormat('d F Y'),
                        daysLate: $daysLate,
                        fineAmount: $fine,
                        schoolName: $schoolName
                    );
                } catch (\Throwable $e) {
                    // Log notification failures without interrupting the overdue sync loop.
                    Log::warning("Gagal mengirim WA keterlambatan buku ke {$phone}: " . $e->getMessage());
                }
            }
        }

        return $count;
    }

    /**
     * Trigger manual synchronization of overdue borrowings and flash the result summary.
     *
     * @param Request $request HTTP request instance.
     * @return \Illuminate\Http\RedirectResponse
     */
    public function syncOverdue(Request $request)
    {
        $count = $this->checkAndSyncOverdueBorrowings();
        if ($count > 0) {
            return back()->with('success', "Berhasil menyinkronkan {$count} transaksi pinjaman yang jatuh tempo. Status otomatis menjadi 'Terlambat (Overdue)' dan notifikasi WhatsApp pengingat telah dikirimkan.");
        }
        return back()->with('success', "Pemeriksaan selesai. Seluruh transaksi peminjaman buku sudah sinkron.");
    }

    // ================= 1. BOOKS & RACKS (CATALOG) =================

    /**
     * Display a paginated, filterable list of books in the library catalog.
     *
     * @param Request $request HTTP request containing optional search, category, and rack filters.
     * @return \Illuminate\View\View
     */
    public function indexBooks(Request $request)
    {
        // Keep overdue statuses synchronized whenever the catalog is opened.
        $this->checkAndSyncOverdueBorrowings();

        $stats = $this->getStats();
        $categories = LibraryBookCategory::orderBy('name')->get();
        $racks = LibraryBook::whereNotNull('location_rack')->where('location_rack', '!=', '')->distinct()->orderBy('location_rack')->pluck('location_rack');

        // Build filtered query across title, author, ISBN, publisher, and rack location.
        $bookQuery = LibraryBook::with('category');
        if ($request->filled('book_search') || $request->filled('search')) {
            $search = $request->book_search ?? $request->search;
            $bookQuery->where(function ($q) use ($search) {
                $q->where('title', 'like', "%{$search}%")
                    ->orWhere('author', 'like', "%{$search}%")
                    ->orWhere('isbn', 'like', "%{$search}%")
                    ->orWhere('publisher', 'like', "%{$search}%")
                    ->orWhere('location_rack', 'like', "%{$search}%");
            });
        }
        if ($request->filled('book_category_id')) {
            $bookQuery->where('category_id', $request->book_category_id);
        }
        if ($request->filled('book_rack')) {
            $bookQuery->where('location_rack', $request->book_rack);
        }
        $books = $bookQuery->orderBy('title')->paginate(10, ['*'], 'book_page');

        return view('library::books.index', compact('books', 'categories', 'racks', 'stats'));
    }

    /**
     * Show the form for adding a new book to the library catalog.
     *
     * @return \Illuminate\View\View
     */
    public function createBook()
    {
        $categories = LibraryBookCategory::orderBy('name')->get();
        $racks = LibraryBook::whereNotNull('location_rack')->where('location_rack', '!=', '')->distinct()->orderBy('location_rack')->pluck('location_rack');
        return view('library::books.create', compact('categories', 'racks'));
    }

    /**
     * Validate and store a new book record in the library catalog.
     *
     * @param Request $request HTTP request containing book metadata and copy count.
     * @return \Illuminate\Http\RedirectResponse
     */
    public function storeBook(Request $request)
    {
        $request->validate([
            'title' => 'required|string|max:255',
            'category_id' => 'required|exists:library_categories,id',
            'author' => 'required|string|max:150',
            'publisher' => 'nullable|string|max:150',
            'publish_year' => 'nullable|integer',
            'isbn' => 'nullable|string|max:50',
            'barcode' => 'nullable|string|max:50',
            'total_copies' => 'required|integer|min:0',
            'location_rack' => 'nullable|string|max:100'
        ]);

        // V-SEC-09 SECURITY PATCH: Enforce tenant scoping on category FK and prevent mass assignment of school_id
        LibraryBookCategory::findOrFail($request->category_id);

        // Whitelist input fields and initialize available copies to total copies.
        $data = $request->only([
            'title', 'category_id', 'author', 'publisher',
            'publish_year', 'isbn', 'barcode', 'total_copies', 'location_rack'
        ]);
        $data['school_id'] = session('school_id') ?? auth()->user()?->school_id ?? School::first()?->id;
        $data['available_copies'] = $request->total_copies;
        $data['status'] = 'available';

        LibraryBook::create($data);
        return redirect()->route('library.books.index')->with('success', 'Buku baru berhasil didaftarkan ke katalog perpustakaan.');
    }

    /**
     * Show the edit form for an existing library book.
     *
     * @param int|string $id Book ID.
     * @return \Illuminate\View\View
     */
    public function editBook($id)
    {
        $book = LibraryBook::findOrFail($id);
        $categories = LibraryBookCategory::orderBy('name')->get();
        $racks = LibraryBook::whereNotNull('location_rack')->where('location_rack', '!=', '')->distinct()->orderBy('location_rack')->pluck('location_rack');
        return view('library::books.edit', compact('book', 'categories', 'racks'));
    }

    /**
     * Validate and update a library book, adjusting `available_copies` based on copy count changes.
     *
     * @param Request    $request HTTP request with updated book attributes.
     * @param int|string $id      Book ID.
     * @return \Illuminate\Http\RedirectResponse
     */
    public function updateBook(Request $request, $id)
    {
        $request->validate([
            'title' => 'required|string|max:255',
            'category_id' => 'required|exists:library_categories,id',
            'author' => 'required|string|max:150',
            'publisher' => 'nullable|string|max:150',
            'publish_year' => 'nullable|integer',
            'isbn' => 'nullable|string|max:50',
            'barcode' => 'nullable|string|max:50',
            'total_copies' => 'required|integer|min:0',
            'location_rack' => 'nullable|string|max:100',
            'status' => 'required|string'
        ]);

        // Verify both the book and selected category exist within the active tenant.
        $book = LibraryBook::findOrFail($id);
        LibraryBookCategory::findOrFail($request->category_id);

        // Apply the change in total copies to available copies, clamping at zero.
        $diff = $request->total_copies - $book->total_copies;

        $data = $request->only(['title', 'category_id', 'author', 'publisher', 'publish_year', 'isbn', 'barcode', 'total_copies', 'location_rack', 'status']);
        $data['available_copies'] = max(0, $book->available_copies + $diff);

        $book->update($data);
        return redirect()->route('library.books.index')->with('success', 'Data buku perpustakaan berhasil diperbarui.');
    }

    /**
     * Delete a book record from the library catalog.
     *
     * @param int|string $id Book ID.
     * @return \Illuminate\Http\RedirectResponse
     */
    public function destroyBook($id)
    {
        $book = LibraryBook::findOrFail($id);
        $book->delete();
        return redirect()->route('library.books.index')->with('success', 'Buku berhasil dihapus dari sistem perpustakaan.');
    }

    // ================= 2. BORROWING TRANSACTIONS =================

    /**
     * Display a paginated, filterable list of book borrowing transactions.
     *
     * @param Request $request HTTP request containing optional search and status filters.
     * @return \Illuminate\View\View
     */
    public function indexBorrowings(Request $request)
    {
        // Refresh overdue borrowing statuses before rendering the transaction list.
        $this->checkAndSyncOverdueBorrowings();

        $stats = $this->getStats();
        $borrowQuery = LibraryBorrowing::with(['book', 'member']);
        if ($request->filled('borrow_search')) {
            $search = $request->borrow_search;
            $borrowQuery->where(function ($q) use ($search) {
                $q->whereHas('book', function ($sq) use ($search) {
                    $sq->where('title', 'like', "%{$search}%");
                })->orWhereHas('member', function ($sq) use ($search) {
                    $sq->where('name', 'like', "%{$search}%");
                });
            });
        }
        if ($request->filled('borrow_status')) {
            $borrowQuery->where('status', $request->borrow_status);
        }
        $borrowings = $borrowQuery->orderBy('borrow_date', 'desc')->paginate(10, ['*'], 'borrow_page');

        return view('library::borrowings.index', compact('borrowings', 'stats'));
    }

    /**
     * Show the form for recording a new book borrowing transaction.
     *
     * @return \Illuminate\View\View
     */
    public function createBorrowing()
    {
        // Only list books that have stock remaining and are not marked as 'lost'.
        $availableBooks = LibraryBook::where('available_copies', '>', 0)
            ->where(function ($q) {
                $q->whereNull('status')->orWhere('status', '!=', 'lost');
            })
            ->orderBy('title')
            ->get(['id', 'title', 'author', 'available_copies', 'location_rack']);

        $members = User::orderBy('name')->get(['id', 'name', 'email', 'phone']);

        return view('library::borrowings.create', compact('availableBooks', 'members'));
    }

    /**
     * Validate and create a new book borrowing record, decrementing available stock.
     *
     * @param Request $request HTTP request containing book_id, member_id, borrow_date, and due_date.
     * @return \Illuminate\Http\RedirectResponse
     */
    public function storeBorrowing(Request $request)
    {
        $request->validate([
            'book_id' => 'required|exists:library_books,id',
            'member_id' => 'required|exists:users,id',
            'borrow_date' => 'required|date',
            'due_date' => 'required|date|after_or_equal:borrow_date'
        ]);

        $schoolId = session('school_id') ?? auth()->user()?->school_id ?? School::first()?->id;

        // Enforce tenant scoping on both the selected book and borrowing member.
        $book = LibraryBook::when(session('role') !== 'Super Admin', fn($q) => $q->where('school_id', $schoolId))
            ->findOrFail($request->book_id);

        User::when(session('role') !== 'Super Admin', fn($q) => $q->where('school_id', $schoolId))
            ->findOrFail($request->member_id);

        // Guard against borrowing a book with zero available copies.
        if ($book->available_copies <= 0) {
            return back()->withErrors(['book_id' => 'Stok buku habis / sedang dipinjam seluruhnya.']);
        }

        // Create the borrowing record with initial status 'borrowed' and zero fine.
        LibraryBorrowing::create([
            'school_id' => $schoolId,
            'book_id' => $request->book_id,
            'member_id' => $request->member_id,
            'borrow_date' => $request->borrow_date,
            'due_date' => $request->due_date,
            'status' => 'borrowed',
            'fine_amount' => 0.00
        ]);

        // Reduce available stock count by 1.
        $book->decrement('available_copies');

        return redirect()->route('library.borrowings.index')->with('success', 'Peminjaman buku berhasil dicatat.');
    }

    /**
     * Display the book return confirmation form for an active borrowing.
     *
     * @param int|string $id Borrowing transaction ID.
     * @return \Illuminate\View\View|\Illuminate\Http\RedirectResponse
     */
    public function showReturnForm($id)
    {
        $borrow = LibraryBorrowing::with(['book', 'member'])->findOrFail($id);
        if ($borrow->status === 'returned') {
            return redirect()->route('library.borrowings.index')->with('success', 'Buku sudah dikembalikan sebelumnya.');
        }
        $stats = $this->getStats();
        return view('library::borrowings.return', compact('borrow', 'stats'));
    }

    /**
     * Process a book return, compute late fines if past due date, and restore available stock.
     *
     * @param Request    $request HTTP request with optional `return_date`.
     * @param int|string $id      Borrowing transaction ID.
     * @return \Illuminate\Http\RedirectResponse
     */
    public function returnBook(Request $request, $id)
    {
        $borrow = LibraryBorrowing::findOrFail($id);
        // Prevent double-processing if already returned.
        if ($borrow->status === 'returned') {
            return redirect()->route('library.borrowings.index')->with('success', 'Buku sudah dikembalikan sebelumnya.');
        }

        $returnDate = Carbon::parse($request->get('return_date', Carbon::today()->toDateString()));
        $dueDate = Carbon::parse($borrow->due_date);

        // Calculate late fee (Rp 1,000 per day late) if returned after the due date.
        $fine = 0.00;
        $status = 'returned';
        if ($returnDate->greaterThan($dueDate)) {
            $days = abs($returnDate->diffInDays($dueDate, false));
            $fine = $days * 1000.00; // Fine rate: Rp 1,000 per day
            $status = 'overdue';
        }

        // Persist return date, final status, and fine amount.
        $borrow->update([
            'return_date' => $returnDate->toDateString(),
            'status' => $status,
            'fine_amount' => $fine
        ]);

        // Restore the returned copy back into available stock.
        $borrow->book->increment('available_copies');

        $fineMsg = $fine > 0 ? " Denda keterlambatan: Rp " . number_format($fine, 0, ',', '.') : '';
        return redirect()->route('library.borrowings.index')->with('success', "Pengembalian buku berhasil dicatat.{$fineMsg}");
    }

    // ================= 3. BOOK CATEGORIES =================

    /**
     * Display all library book categories with their associated book counts.
     *
     * @param Request $request HTTP request instance.
     * @return \Illuminate\View\View
     */
    public function indexCategories(Request $request)
    {
        $stats = $this->getStats();
        $categories = LibraryBookCategory::withCount('books')->orderBy('name')->get();

        return view('library::categories.index', compact('categories', 'stats'));
    }

    /**
     * Show the form for creating a new book category.
     *
     * @return \Illuminate\View\View
     */
    public function createCategory()
    {
        return view('library::categories.create');
    }

    /**
     * Validate and store a new library book category.
     *
     * @param Request $request HTTP request containing category name and description.
     * @return \Illuminate\Http\RedirectResponse
     */
    public function storeCategory(Request $request)
    {
        $request->validate([
            'name' => 'required|string|max:100',
            'description' => 'nullable|string'
        ]);

        $schoolId = session('school_id') ?? auth()->user()?->school_id ?? School::first()?->id;

        LibraryBookCategory::create([
            'school_id' => $schoolId,
            'name' => $request->name,
            'description' => $request->description
        ]);

        return redirect()->route('library.categories.index')->with('success', 'Kategori buku perpustakaan berhasil ditambahkan.');
    }

    /**
     * Show the edit form for an existing library book category.
     *
     * @param int|string $id Book category ID.
     * @return \Illuminate\View\View
     */
    public function editCategory($id)
    {
        $category = LibraryBookCategory::findOrFail($id);
        return view('library::categories.edit', compact('category'));
    }

    /**
     * Validate and update an existing library book category.
     *
     * @param Request    $request HTTP request with updated category fields.
     * @param int|string $id      Book category ID.
     * @return \Illuminate\Http\RedirectResponse
     */
    public function updateCategory(Request $request, $id)
    {
        $request->validate([
            'name' => 'required|string|max:100',
            'description' => 'nullable|string'
        ]);

        $category = LibraryBookCategory::findOrFail($id);
        $category->update([
            'name' => $request->name,
            'description' => $request->description
        ]);

        return redirect()->route('library.categories.index')->with('success', 'Kategori buku berhasil diperbarui.');
    }

    /**
     * Delete a library book category by ID.
     *
     * @param int|string $id Book category ID.
     * @return \Illuminate\Http\RedirectResponse
     */
    public function destroyCategory($id)
    {
        $category = LibraryBookCategory::findOrFail($id);
        $category->delete();
        return redirect()->route('library.categories.index')->with('success', 'Kategori buku berhasil dihapus.');
    }
}
