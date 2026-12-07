<?php

namespace App\Modules\Marriage\Http;

use App\Modules\Marriage\Enums\MarriageStatus;
use App\Modules\Marriage\Models\MarriageApplication;
use Illuminate\Contracts\View\View;

/**
 * Printable marriage application and Jamaat marriage record.
 * The record is a community record, never a government marriage certificate.
 */
class MarriagePrintController
{
    public function __invoke(MarriageApplication $marriage, string $document): View
    {
        abort_unless(in_array($document, ['application', 'record'], true), 404);

        if ($document === 'record') {
            abort_unless($marriage->record_no && in_array($marriage->status, [MarriageStatus::Completed, MarriageStatus::Archived], true), 404);
        }

        $marriage->load(['groom', 'bride', 'witnesses', 'approver']);

        return view('marriage.print.'.$document, ['m' => $marriage]);
    }
}
