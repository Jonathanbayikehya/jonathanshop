<?php

namespace App\Http\Controllers;

use App\Models\OperationAudit;
use Illuminate\View\View;

class OperationAuditController extends Controller
{
    public function index(): View
    {
        return view('operations.audit', [
            'operations' => OperationAudit::with('user')->latest('created_at')->latest('id')->paginate(30),
        ]);
    }
}
