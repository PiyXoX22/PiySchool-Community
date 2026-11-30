<?php

namespace App\Modules\Arsip\Controllers;

use App\Http\Controllers\Controller;
use App\Core\Models\School;
use App\Modules\Arsip\Models\ArchiveCategory;
use App\Modules\Arsip\Models\ArchiveDocument;
use App\Modules\Arsip\Models\IncomingMail;
use App\Modules\Arsip\Models\OutgoingMail;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;

/**
 * Controller for the School Digital Archive (Arsip) module.
 *
 * Manages digital archive documents, incoming mail logs, outgoing mail logs
 * (including automatic mail numbering), archive categories, and secure file downloads.
 */
class ArsipController extends Controller implements HasMiddleware
{
    /**
     * Register controller middleware for role- and policy-based access control.
     *
     * @return array<int, Middleware>
     */
    public static function middleware(): array
    {
        return [
            new Middleware(function ($request, $next) {
                // Prefer Gate policy authorization when an authenticated User model is available.
                $user = $request->user() ?? auth()->user();
                if ($user) {
                    $res = \Illuminate\Support\Facades\Gate::forUser($user)->inspect('viewAny', ArchiveDocument::class);
                    if ($res->denied()) {
                        abort(403, $res->message() ?: 'Akses ditolak.');
                    }
                    return $next($request);
                }

                // Fallback to session role whitelist when using legacy session-based auth.
                $allowed = config('access_control.roles.arsip', ['Super Admin', 'Kepala Sekolah', 'Tata Usaha', 'Petugas Arsip', 'Admin', 'Owner', 'Yayasan']);
                if (!in_array(session('role'), $allowed, true)) {
                    abort(403, 'Akses ditolak.');
                }
                return $next($request);
            }),
        ];
    }

    /**
     * Gather summary statistics across all archive sections for dashboard cards.
     *
     * @return array<string, int>
     */
    private function getStats()
    {
        return [
            'total_docs' => ArchiveDocument::count(),
            'total_incoming' => IncomingMail::count(),
            'total_outgoing' => OutgoingMail::count(),
            'total_categories' => ArchiveCategory::count()
        ];
    }

    // ================= 1. DIGITAL DOCUMENTS =================

    /**
     * Display a paginated, filterable list of digital archive documents.
     *
     * @param Request $request HTTP request containing optional search, category, and date filters.
     * @return \Illuminate\View\View
     */
    public function indexDocuments(Request $request)
    {
        $categories = ArchiveCategory::orderBy('name')->get();
        $stats = $this->getStats();

        // Build query with eager-loaded category and uploader relationships.
        $docQuery = ArchiveDocument::with(['category', 'uploader']);
        if ($request->filled('doc_search')) {
            $search = $request->doc_search;
            $docQuery->where(function ($q) use ($search) {
                $q->where('title', 'like', "%{$search}%")
                    ->orWhere('tags', 'like', "%{$search}%")
                    ->orWhere('description', 'like', "%{$search}%");
            });
        }
        if ($request->filled('doc_category_id')) {
            $docQuery->where('category_id', $request->doc_category_id);
        }
        if ($request->filled('doc_start_date') && $request->filled('doc_end_date')) {
            $docQuery->whereBetween('document_date', [$request->doc_start_date, $request->doc_end_date]);
        }
        $documents = $docQuery->orderBy('document_date', 'desc')->paginate(10, ['*'], 'doc_page');

        return view('arsip::documents.index', compact('documents', 'categories', 'stats'));
    }

    /**
     * Show the form for uploading a new digital archive document.
     *
     * @return \Illuminate\View\View
     */
    public function createDocument()
    {
        $categories = ArchiveCategory::orderBy('name')->get();
        return view('arsip::documents.create', compact('categories'));
    }

    /**
     * Validate and store a newly uploaded digital archive document.
     *
     * @param Request $request HTTP request containing document metadata and uploaded file.
     * @return \Illuminate\Http\RedirectResponse
     */
    public function storeDocument(Request $request)
    {
        // Validate input fields and restrict uploaded file types up to 10 MB.
        $request->validate([
            'title' => 'required|string|max:255',
            'document_date' => 'required|date',
            'category_id' => 'required|exists:archive_categories,id',
            'file' => 'required|file|mimes:pdf,doc,docx,xls,xlsx,ppt,pptx,jpg,jpeg,png|max:10240',
            'description' => 'nullable|string',
            'tags' => 'nullable|string'
        ]);

        // V-SEC-09 SECURITY PATCH: Enforce tenant scoping on ArchiveCategory FK
        ArchiveCategory::findOrFail($request->category_id);

        // Save the uploaded file to the public storage disk under archives/docs.
        $filePath = '';
        if ($request->hasFile('file')) {
            $filePath = $request->file('file')->store('archives/docs', 'public');
        }

        // Resolve the active school ID and uploader user ID.
        $schoolId = session('school_id') ?? auth()->user()?->school_id ?? School::first()?->id;

        ArchiveDocument::create([
            'school_id' => $schoolId,
            'category_id' => $request->category_id,
            'title' => $request->title,
            'document_date' => $request->document_date,
            'file_path' => $filePath,
            'description' => $request->description,
            'tags' => $request->tags,
            'uploaded_by' => session('user_id') ?? (auth()->id() ?? 1)
        ]);

        return redirect()->route('arsip.documents.index')->with('success', 'Berkas dokumen arsip berhasil diunggah.');
    }

    /**
     * Show the edit form for an existing digital archive document.
     *
     * @param int|string $id Document ID.
     * @return \Illuminate\View\View
     */
    public function editDocument($id)
    {
        $document = ArchiveDocument::findOrFail($id);
        $categories = ArchiveCategory::orderBy('name')->get();
        return view('arsip::documents.edit', compact('document', 'categories'));
    }

    /**
     * Validate and update an existing digital archive document, replacing its file if uploaded.
     *
     * @param Request    $request HTTP request with updated metadata and optional replacement file.
     * @param int|string $id      Document ID.
     * @return \Illuminate\Http\RedirectResponse
     */
    public function updateDocument(Request $request, $id)
    {
        $request->validate([
            'title' => 'required|string|max:255',
            'document_date' => 'required|date',
            'category_id' => 'required|exists:archive_categories,id',
            'file' => 'nullable|file|mimes:pdf,doc,docx,xls,xlsx,ppt,pptx,jpg,jpeg,png|max:10240',
            'description' => 'nullable|string',
            'tags' => 'nullable|string'
        ]);

        // Ensure both the document and target category belong to the current tenant.
        $document = ArchiveDocument::findOrFail($id);
        ArchiveCategory::findOrFail($request->category_id);
        $data = $request->only(['category_id', 'title', 'document_date', 'description', 'tags']);

        // If a new file is uploaded, remove the old file from storage before saving the new one.
        if ($request->hasFile('file')) {
            if ($document->file_path && Storage::disk('public')->exists($document->file_path)) {
                Storage::disk('public')->delete($document->file_path);
            }
            $data['file_path'] = $request->file('file')->store('archives/docs', 'public');
        }

        $document->update($data);

        return redirect()->route('arsip.documents.index')->with('success', 'Berkas dokumen arsip berhasil diperbarui.');
    }

    /**
     * Delete a digital archive document and its stored file from disk.
     *
     * @param int|string $id Document ID.
     * @return \Illuminate\Http\RedirectResponse
     */
    public function destroyDocument($id)
    {
        $document = ArchiveDocument::findOrFail($id);
        // Clean up the physical file from public storage if it exists.
        if ($document->file_path && Storage::disk('public')->exists($document->file_path)) {
            Storage::disk('public')->delete($document->file_path);
        }
        $document->delete();

        return redirect()->route('arsip.documents.index')->with('success', 'Berkas dokumen arsip berhasil dihapus.');
    }

    // ================= 2. INCOMING MAIL (SURAT MASUK) =================

    /**
     * Display a paginated, filterable list of incoming mail records.
     *
     * @param Request $request HTTP request containing optional search and date range filters.
     * @return \Illuminate\View\View
     */
    public function indexIncoming(Request $request)
    {
        $stats = $this->getStats();
        $incomingQuery = IncomingMail::query();
        if ($request->filled('incoming_search')) {
            $search = $request->incoming_search;
            $incomingQuery->where(function ($q) use ($search) {
                $q->where('mail_number', 'like', "%{$search}%")
                    ->orWhere('sender', 'like', "%{$search}%")
                    ->orWhere('subject', 'like', "%{$search}%")
                    ->orWhere('description', 'like', "%{$search}%");
            });
        }
        if ($request->filled('incoming_start_date') && $request->filled('incoming_end_date')) {
            $incomingQuery->whereBetween('mail_date', [$request->incoming_start_date, $request->incoming_end_date]);
        }
        $incomingMails = $incomingQuery->orderBy('mail_date', 'desc')->paginate(10, ['*'], 'incoming_page');

        return view('arsip::incoming.index', compact('incomingMails', 'stats'));
    }

    /**
     * Show the form for recording a new incoming mail entry.
     *
     * @return \Illuminate\View\View
     */
    public function createIncoming()
    {
        return view('arsip::incoming.create');
    }

    /**
     * Validate and store a new incoming mail record along with an optional scanned attachment.
     *
     * @param Request $request HTTP request containing incoming mail details.
     * @return \Illuminate\Http\RedirectResponse
     */
    public function storeIncomingMail(Request $request)
    {
        $request->validate([
            'mail_number' => 'required|string|max:100',
            'sender' => 'required|string|max:255',
            'subject' => 'required|string|max:255',
            'mail_date' => 'required|date',
            'received_date' => 'required|date',
            'file' => 'nullable|file|mimes:pdf,doc,docx,xls,xlsx,ppt,pptx,jpg,jpeg,png|max:10240',
            'description' => 'nullable|string'
        ]);

        // Upload scanned mail file if attached.
        $filePath = null;
        if ($request->hasFile('file')) {
            $filePath = $request->file('file')->store('archives/incoming', 'public');
        }

        $schoolId = session('school_id') ?? auth()->user()?->school_id ?? School::first()?->id;

        IncomingMail::create([
            'school_id' => $schoolId,
            'mail_number' => $request->mail_number,
            'sender' => $request->sender,
            'subject' => $request->subject,
            'mail_date' => $request->mail_date,
            'received_date' => $request->received_date,
            'file_path' => $filePath,
            'description' => $request->description
        ]);

        return redirect()->route('arsip.incoming.index')->with('success', 'Catatan surat masuk berhasil disimpan.');
    }

    /**
     * Show the edit form for an existing incoming mail record.
     *
     * @param int|string $id Incoming mail ID.
     * @return \Illuminate\View\View
     */
    public function editIncoming($id)
    {
        $mail = IncomingMail::findOrFail($id);
        return view('arsip::incoming.edit', compact('mail'));
    }

    /**
     * Validate and update an incoming mail record, replacing its attachment if a new file is provided.
     *
     * @param Request    $request HTTP request containing updated incoming mail data.
     * @param int|string $id      Incoming mail ID.
     * @return \Illuminate\Http\RedirectResponse
     */
    public function updateIncomingMail(Request $request, $id)
    {
        $request->validate([
            'mail_number' => 'required|string|max:100',
            'sender' => 'required|string|max:255',
            'subject' => 'required|string|max:255',
            'mail_date' => 'required|date',
            'received_date' => 'required|date',
            'file' => 'nullable|file|mimes:pdf,doc,docx,xls,xlsx,ppt,pptx,jpg,jpeg,png|max:10240',
            'description' => 'nullable|string'
        ]);

        $mail = IncomingMail::findOrFail($id);
        $data = $request->only(['mail_number', 'sender', 'subject', 'mail_date', 'received_date', 'description']);

        // Replace existing attachment if a new file is uploaded.
        if ($request->hasFile('file')) {
            if ($mail->file_path && Storage::disk('public')->exists($mail->file_path)) {
                Storage::disk('public')->delete($mail->file_path);
            }
            $data['file_path'] = $request->file('file')->store('archives/incoming', 'public');
        }

        $mail->update($data);

        return redirect()->route('arsip.incoming.index')->with('success', 'Log surat masuk berhasil diperbarui.');
    }

    /**
     * Delete an incoming mail record and remove its attachment from storage.
     *
     * @param int|string $id Incoming mail ID.
     * @return \Illuminate\Http\RedirectResponse
     */
    public function destroyIncomingMail($id)
    {
        $mail = IncomingMail::findOrFail($id);
        if ($mail->file_path && Storage::disk('public')->exists($mail->file_path)) {
            Storage::disk('public')->delete($mail->file_path);
        }
        $mail->delete();

        return redirect()->route('arsip.incoming.index')->with('success', 'Catatan surat masuk berhasil dihapus.');
    }

    // ================= 3. OUTGOING MAIL (SURAT KELUAR) =================

    /**
     * Display a paginated, filterable list of outgoing mail records.
     *
     * @param Request $request HTTP request containing optional search and date range filters.
     * @return \Illuminate\View\View
     */
    public function indexOutgoing(Request $request)
    {
        $stats = $this->getStats();
        $outgoingQuery = OutgoingMail::query();
        if ($request->filled('outgoing_search')) {
            $search = $request->outgoing_search;
            $outgoingQuery->where(function ($q) use ($search) {
                $q->where('mail_number', 'like', "%{$search}%")
                    ->orWhere('recipient', 'like', "%{$search}%")
                    ->orWhere('subject', 'like', "%{$search}%")
                    ->orWhere('description', 'like', "%{$search}%");
            });
        }
        if ($request->filled('outgoing_start_date') && $request->filled('outgoing_end_date')) {
            $outgoingQuery->whereBetween('mail_date', [$request->outgoing_start_date, $request->outgoing_end_date]);
        }
        $outgoingMails = $outgoingQuery->orderBy('mail_date', 'desc')->paginate(10, ['*'], 'outgoing_page');

        return view('arsip::outgoing.index', compact('outgoingMails', 'stats'));
    }

    /**
     * Show the form for creating a new outgoing mail record.
     *
     * @return \Illuminate\View\View
     */
    public function createOutgoing()
    {
        return view('arsip::outgoing.create');
    }

    /**
     * Validate and store a new outgoing mail record along with an optional file attachment.
     *
     * @param Request $request HTTP request containing outgoing mail details.
     * @return \Illuminate\Http\RedirectResponse
     */
    public function storeOutgoingMail(Request $request)
    {
        $request->validate([
            'mail_number' => 'required|string|max:100',
            'recipient' => 'required|string|max:255',
            'subject' => 'required|string|max:255',
            'mail_date' => 'required|date',
            'file' => 'nullable|file|mimes:pdf,doc,docx,xls,xlsx,ppt,pptx,jpg,jpeg,png|max:10240',
            'description' => 'nullable|string'
        ]);

        // Store the scanned outgoing mail file if uploaded.
        $filePath = null;
        if ($request->hasFile('file')) {
            $filePath = $request->file('file')->store('archives/outgoing', 'public');
        }

        $schoolId = session('school_id') ?? auth()->user()?->school_id ?? School::first()?->id;

        OutgoingMail::create([
            'school_id' => $schoolId,
            'mail_number' => $request->mail_number,
            'recipient' => $request->recipient,
            'subject' => $request->subject,
            'mail_date' => $request->mail_date,
            'file_path' => $filePath,
            'description' => $request->description
        ]);

        return redirect()->route('arsip.outgoing.index')->with('success', 'Surat keluar berhasil dicatat.');
    }

    /**
     * Show the edit form for an existing outgoing mail record.
     *
     * @param int|string $id Outgoing mail ID.
     * @return \Illuminate\View\View
     */
    public function editOutgoing($id)
    {
        $mail = OutgoingMail::findOrFail($id);
        return view('arsip::outgoing.edit', compact('mail'));
    }

    /**
     * Validate and update an outgoing mail record, replacing its attachment if a new file is uploaded.
     *
     * @param Request    $request HTTP request with updated outgoing mail fields.
     * @param int|string $id      Outgoing mail ID.
     * @return \Illuminate\Http\RedirectResponse
     */
    public function updateOutgoingMail(Request $request, $id)
    {
        $request->validate([
            'mail_number' => 'required|string|max:100',
            'recipient' => 'required|string|max:255',
            'subject' => 'required|string|max:255',
            'mail_date' => 'required|date',
            'file' => 'nullable|file|mimes:pdf,doc,docx,xls,xlsx,ppt,pptx,jpg,jpeg,png|max:10240',
            'description' => 'nullable|string'
        ]);

        $mail = OutgoingMail::findOrFail($id);
        // V-SEC-09 SECURITY PATCH: Whitelist updatable fields to block school_id mass assignment
        $data = $request->only(['mail_number', 'recipient', 'subject', 'mail_date', 'description']);

        if ($request->hasFile('file')) {
            if ($mail->file_path && Storage::disk('public')->exists($mail->file_path)) {
                Storage::disk('public')->delete($mail->file_path);
            }
            $data['file_path'] = $request->file('file')->store('archives/outgoing', 'public');
        }

        $mail->update($data);

        return redirect()->route('arsip.outgoing.index')->with('success', 'Log surat keluar berhasil diperbarui.');
    }

    /**
     * Delete an outgoing mail record and remove its attachment from storage.
     *
     * @param int|string $id Outgoing mail ID.
     * @return \Illuminate\Http\RedirectResponse
     */
    public function destroyOutgoingMail($id)
    {
        $mail = OutgoingMail::findOrFail($id);
        if ($mail->file_path && Storage::disk('public')->exists($mail->file_path)) {
            Storage::disk('public')->delete($mail->file_path);
        }
        $mail->delete();

        return redirect()->route('arsip.outgoing.index')->with('success', 'Catatan surat keluar berhasil dihapus.');
    }

    /**
     * One-click auto-generator for sequential outgoing mail numbers per school and year.
     *
     * Produces formatted Indonesian official correspondence numbers such as:
     * `{classification}/{sequence}/{SCHOOL_CODE}/{ROMAN_MONTH}/{YEAR}`.
     *
     * @param Request $request HTTP request with optional `classification` and `mail_date` query params.
     * @return \Illuminate\Http\JsonResponse
     */
    public function generateNextMailNumber(Request $request)
    {
        $schoolId = session('school_id') ?? auth()->user()?->school_id ?? School::first()?->id;
        $school = $schoolId ? School::find($schoolId) : null;

        // Sanitize the classification code (defaulting to '421' for education correspondence).
        $classification = preg_replace('/[^0-9A-Za-z\.]/', '', (string) $request->query('classification', '421'));
        if ($classification === '') {
            $classification = '421';
        }
        $classification = Str::limit($classification, 15, '');

        // Parse the requested mail date or fall back to today if missing/invalid.
        try {
            $date = $request->filled('mail_date')
                ? \Carbon\Carbon::parse($request->query('mail_date'))
                : now();
        } catch (\Throwable) {
            $date = now();
        }

        $year = (int) $date->year;
        $month = (int) $date->month;
        $romanMonths = ['I', 'II', 'III', 'IV', 'V', 'VI', 'VII', 'VIII', 'IX', 'X', 'XI', 'XII'];
        $romanMonth = $romanMonths[max(0, min(11, $month - 1))];

        // Fetch existing outgoing mail numbers for this school and year to find the highest sequence.
        $existingMails = OutgoingMail::query()
            ->when($schoolId, fn ($q) => $q->where('school_id', $schoolId))
            ->whereYear('mail_date', $year)
            ->pluck('mail_number');

        $maxSeq = $existingMails->count();
        foreach ($existingMails as $num) {
            if (preg_match('/^[^\/]+\/(\d{1,5})\//', (string) $num, $m)) {
                $maxSeq = max($maxSeq, (int) $m[1]);
            }
        }
        $nextSeq = $maxSeq + 1;
        $seqPadded = str_pad((string) $nextSeq, 3, '0', STR_PAD_LEFT);

        // Derive a short uppercase school identifier from subdomain or school name.
        $rawCode = $school?->subdomain ?: ($school?->name ?: 'SEK');
        $schoolCode = strtoupper(preg_replace('/[^A-Za-z0-9]/', '', (string) $rawCode));
        $schoolCode = $schoolCode !== '' ? Str::limit($schoolCode, 8, '') : 'SEK';

        $mailNumber = "{$classification}/{$seqPadded}/{$schoolCode}/{$romanMonth}/{$year}";

        return response()->json([
            'mail_number' => $mailNumber,
            'sequence' => $nextSeq,
        ]);
    }

    // ================= 4. ARCHIVE CATEGORIES =================

    /**
     * Display all archive categories along with the number of documents in each category.
     *
     * @param Request $request HTTP request instance.
     * @return \Illuminate\View\View
     */
    public function indexCategories(Request $request)
    {
        $stats = $this->getStats();
        $categories = ArchiveCategory::withCount('documents')->orderBy('name')->get();

        return view('arsip::categories.index', compact('categories', 'stats'));
    }

    /**
     * Show the form to create a new archive category.
     *
     * @return \Illuminate\View\View
     */
    public function createCategory()
    {
        return view('arsip::categories.create');
    }

    /**
     * Validate and store a new archive category.
     *
     * @param Request $request HTTP request containing category name and optional description.
     * @return \Illuminate\Http\RedirectResponse
     */
    public function storeCategory(Request $request)
    {
        $request->validate([
            'name' => 'required|string|max:100',
            'description' => 'nullable|string'
        ]);

        $schoolId = session('school_id') ?? auth()->user()?->school_id ?? School::first()?->id;

        ArchiveCategory::create([
            'school_id' => $schoolId,
            'name' => $request->name,
            'description' => $request->description
        ]);

        return redirect()->route('arsip.categories.index')->with('success', 'Kategori arsip digital berhasil dibuat.');
    }

    /**
     * Show the edit form for an existing archive category.
     *
     * @param int|string $id Archive category ID.
     * @return \Illuminate\View\View
     */
    public function editCategory($id)
    {
        $category = ArchiveCategory::findOrFail($id);
        return view('arsip::categories.edit', compact('category'));
    }

    /**
     * Validate and update an existing archive category.
     *
     * @param Request    $request HTTP request with updated category fields.
     * @param int|string $id      Archive category ID.
     * @return \Illuminate\Http\RedirectResponse
     */
    public function updateCategory(Request $request, $id)
    {
        $request->validate([
            'name' => 'required|string|max:100',
            'description' => 'nullable|string'
        ]);

        $category = ArchiveCategory::findOrFail($id);
        $category->update([
            'name' => $request->name,
            'description' => $request->description
        ]);

        return redirect()->route('arsip.categories.index')->with('success', 'Kategori arsip berhasil diubah.');
    }

    /**
     * Delete an archive category by ID.
     *
     * @param int|string $id Archive category ID.
     * @return \Illuminate\Http\RedirectResponse
     */
    public function destroyCategory($id)
    {
        $category = ArchiveCategory::findOrFail($id);
        $category->delete();

        return redirect()->route('arsip.categories.index')->with('success', 'Kategori arsip berhasil dihapus.');
    }

    // ================= SECURE DOWNLOAD HANDLERS (NO 403 SYMLINK ISSUES) =================

    /**
     * Stream a digital archive document file download after verifying existence.
     *
     * @param int|string $id Archive document ID.
     * @return \Symfony\Component\HttpFoundation\StreamedResponse
     */
    public function downloadDocument($id)
    {
        $doc = ArchiveDocument::findOrFail($id);
        if (!$doc->file_path || !Storage::disk('public')->exists($doc->file_path)) {
            abort(404, 'Berkas dokumen arsip tidak ditemukan di server.');
        }

        // Build a clean slugged filename preserving the original extension.
        $ext = pathinfo($doc->file_path, PATHINFO_EXTENSION);
        $downloadName = Str::slug($doc->title) . '.' . $ext;

        return Storage::disk('public')->download($doc->file_path, $downloadName);
    }

    /**
     * Stream an incoming mail attachment download after verifying existence.
     *
     * @param int|string $id Incoming mail ID.
     * @return \Symfony\Component\HttpFoundation\StreamedResponse
     */
    public function downloadIncomingMail($id)
    {
        $mail = IncomingMail::findOrFail($id);
        if (!$mail->file_path || !Storage::disk('public')->exists($mail->file_path)) {
            abort(404, 'Berkas pindaian surat masuk tidak ditemukan di server.');
        }

        $ext = pathinfo($mail->file_path, PATHINFO_EXTENSION);
        $downloadName = 'Surat-Masuk-' . Str::slug($mail->mail_number) . '.' . $ext;

        return Storage::disk('public')->download($mail->file_path, $downloadName);
    }

    /**
     * Stream an outgoing mail attachment download after verifying existence.
     *
     * @param int|string $id Outgoing mail ID.
     * @return \Symfony\Component\HttpFoundation\StreamedResponse
     */
    public function downloadOutgoingMail($id)
    {
        $mail = OutgoingMail::findOrFail($id);
        if (!$mail->file_path || !Storage::disk('public')->exists($mail->file_path)) {
            abort(404, 'Berkas pindaian surat keluar tidak ditemukan di server.');
        }

        $ext = pathinfo($mail->file_path, PATHINFO_EXTENSION);
        $downloadName = 'Surat-Keluar-' . Str::slug($mail->mail_number) . '.' . $ext;

        return Storage::disk('public')->download($mail->file_path, $downloadName);
    }
}
