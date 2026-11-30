<?php

namespace App\Http\Controllers;

use App\Models\Archive;
use App\Models\Department;
use App\Models\User;
use App\Services\ArchiveFormPrint;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

/**
 * Printable "Form Pengajuan" (A4, Laravel 7 form-pengajuan-modal). PIC Departemen print it from
 * the form they are typing, sign it, scan it and upload the scan before submitting the box, so
 * the form's button posts the unsaved input into the print modal's frame (public/js/print-modal.js, nothing is saved). show() is
 * the same paper for a saved draft/submission (ArchivePolicy@view).
 */
class ArchiveFormPrintController extends Controller
{
    public function show(Request $request, Archive $archive, ArchiveFormPrint $print): View
    {
        Gate::authorize('view', $archive);
        $archive->load(['department', 'items']);
        $user = $this->user($request);

        return view('archives.form-print', ['title' => $archive->title] + $print->for($user, $archive))
            ->with('backUrl', $user->can('update', $archive) ? route('archives.edit', $archive) : route('archives.index'));
    }

    /** Route group role:pic_dept (admin passes every role check), like archives.create. */
    public function preview(Request $request, ArchiveFormPrint $print): View
    {
        $input = $request->validate([
            'department_id' => ['nullable', 'integer'],
            'sub_department_id' => ['nullable', 'string', 'max:20'],
            'tgl_penyerahan' => ['nullable', 'date'],
            'boxes' => ['nullable', 'array', 'max:100'],
        ]);
        $user = $this->user($request);
        // PIC Departemen always print their own department (same rule as ArchiveSubmissionRequest).
        $departmentId = $user->role === User::ROLE_PIC_DEPT ? $user->department_id : ($input['department_id'] ?? $user->department_id);

        return view('archives.form-print', ['title' => 'Pratinjau'] + $print->fromInput($user, Department::query()->find($departmentId), $input))
            ->with('backUrl', null);
    }

    private function user(Request $request): User
    {
        /** @var User */
        return $request->user();
    }
}
