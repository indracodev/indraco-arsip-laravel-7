<?php

namespace App\Http\Controllers;

use App\Models\Archive;
use App\Models\BorrowingLog;
use App\Services\BorrowingList;
use App\Support\ArchiveFileList;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

/**
 * In-place modals of the catalog and the warehouse layout (Laravel 7 catalog verify / superadmin status /
 * quick slot / dispatch modals): the SAME forms as the detail and Penarikan pages, rendered as a fragment
 * that public/js/quick-modal.js puts on the current page and opens. The forms post as usual and come back
 * to the page they were opened from (redirect_to=index / back()).
 */
class QuickActionController extends Controller
{
    /** Warehouse panel of one box: verify / reject, rack check-in, status change (show-side-gudang). */
    public function archive(Archive $archive): View
    {
        Gate::authorize('processWarehouse', Archive::class);
        $archive->load(['department', 'creator', 'location.warehouse', 'borrowingLogs']);

        return view('archives.partials.quick-archive', ['archive' => $archive, 'files' => ArchiveFileList::for($archive)]);
    }

    /** Attachments of one box in the file viewer ("Ada N" of the catalog / dashboard), everyone who may see the box. */
    public function files(Archive $archive): View
    {
        Gate::authorize('view', $archive);
        $archive->load('borrowingLogs');
        $files = ArchiveFileList::for($archive);
        abort_if($files === [], 404, 'Berkas tidak dilampirkan pada arsip ini.');

        return view('archives.partials.quick-files', ['files' => $files]);
    }

    /** "Keluarkan Arsip" of a penarikan with its request files (borrowings row-modals). */
    public function borrowing(BorrowingLog $borrowing): View
    {
        Gate::authorize('process', $borrowing);
        $borrowing->load(['archive.department', 'archive.location.warehouse', 'archive.borrowingLogs', 'borrower']);

        return view('borrowings.partials.quick-dispatch', ['log' => $borrowing, 'files' => BorrowingList::files($borrowing)]);
    }
}
