<?php
namespace App\Observers;

use App\Models\Invoice;
use Illuminate\Support\Facades\{DB, Schema};

class InvoiceObserver
{
    public function created(Invoice $inv): void
    {
        try {
            $ic = Schema::getColumnListing('invoices');
            $fill = [];
            if (in_array('issued_by',$ic,true) && !$inv->issued_by && auth()->id())
                $fill['issued_by'] = auth()->id();
            if (in_array('issued_at',$ic,true) && !$inv->issued_at)
                $fill['issued_at'] = $inv->created_at ?? now();
            if ($fill) DB::table('invoices')->where('id',$inv->id)->update($fill);
        } catch (\Throwable $e) {
            report($e);
        }
    }
}
