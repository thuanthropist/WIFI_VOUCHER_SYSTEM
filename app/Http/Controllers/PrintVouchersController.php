<?php

namespace App\Http\Controllers;

use App\Models\Voucher;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** Printable voucher cards with QR codes, for a business admin or the control center managing that business. */
class PrintVouchersController extends Controller
{
    public function __invoke(Request $request): View
    {
        $codes = array_slice(array_filter(explode(',', strtoupper((string) $request->query('codes')))), 0, 100);

        return view('admin.vouchers-print', [
            'vouchers' => Voucher::with(['plan', 'site'])->whereIn('code', $codes)->orderBy('id')->get(),
        ]);
    }
}
