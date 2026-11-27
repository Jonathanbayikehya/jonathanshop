<?php

namespace App\Http\Controllers;

use App\Models\SaleEdit;
use Illuminate\View\View;

class SaleEditAuditController extends Controller
{
    public function index(): View
    {
        return view('sales.edits', [
            'edits' => SaleEdit::with(['sale', 'user'])->latest()->paginate(30),
        ]);
    }
}
