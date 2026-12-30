<?php

namespace App\Http\Controllers;

use App\Models\ServiceQuotation;

class QuotationPrintController extends Controller
{
    public function __invoke(ServiceQuotation $quotation)
    {
        abort_unless(auth()->user()->can('view', $quotation), 403);

        if (! auth()->user()->isInternalStaff() && ! $quotation->status->isVisibleToClient()) {
            abort(404);
        }

        $quotation->load([
            'company',
            'serviceRequest',
            'deliverables',
            'milestones',
            'acceptances.user',
            'contract',
            'approver',
            'issuer',
        ]);

        return view('quotations.print', [
            'quotation' => $quotation,
        ]);
    }
}
