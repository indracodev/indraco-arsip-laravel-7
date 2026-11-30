<?php

namespace Tests\Feature\Shell;

use Illuminate\Support\Facades\File;
use Tests\TestCase;

/**
 * The single-window desktop client (DMS-Indraco-Client.exe, WebView2) has no tabs: printing and other
 * helper pages open in the print modal of the current page (public/js/print-modal.js), never in a new
 * tab or window (Laravel 7 window.dmsPrint / print portal; audit 2026-11-30).
 */
class DesktopClientTest extends TestCase
{
    public function test_no_view_or_script_opens_a_new_tab_or_window(): void
    {
        $offenders = [];
        foreach ([...File::allFiles(resource_path('views')), ...File::files(public_path('js')), ...File::files(public_path('js/pages'))] as $file) {
            $code = $file->getContents();
            if (preg_match('/target=["\']_blank|formtarget=["\']_blank|window\.open\(/', $code)) {
                $offenders[] = $file->getRelativePathname() ?: $file->getFilename();
            }
        }

        $this->assertSame([], $offenders, 'Use data-print-modal / window.dmsPrintModal.open() instead of a new tab.');
    }

    public function test_every_printable_page_closes_the_print_modal_with_its_back_button(): void
    {
        foreach (['archives/form-print', 'archives/labels', 'destructions/bap', 'destructions/extend-print', 'reports/print'] as $view) {
            $blade = File::get(resource_path("views/{$view}.blade.php"));
            $this->assertStringContainsString('js/print-frame.js', $blade, $view);
            $this->assertStringContainsString('data-print-back', $blade, $view);
        }
        $this->assertStringContainsString('js/print-modal.js', File::get(resource_path('views/layouts/partials/head-assets.blade.php')));
    }
}
