<?php

namespace App\Http\Controllers;

use App\Models\Archive;
use App\Models\BorrowingLog;
use App\Services\BorrowingList;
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
        $archive->load(['department', 'location.warehouse']);

        return view('archives.partials.quick-archive', ['archive' => $archive]);
    }

    /** "Keluarkan Arsip" of a penarikan with its request files (borrowings row-modals). */
    public function borrowing(BorrowingLog $borrowing): View
    {
        Gate::authorize('process', $borrowing);
        $borrowing->load(['archive.department', 'archive.location.warehouse', 'archive.borrowingLogs', 'borrower']);

        return view('borrowings.partials.quick-dispatch', ['log' => $borrowing, 'files' => BorrowingList::files($borrowing)]);
    }
}
