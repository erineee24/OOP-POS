<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class AuditLogController extends Controller
{
    public function index(Request $request): View
    {
        Gate::authorize('view-audit');

        $logs = AuditLog::query()->with('user')
            ->when($request->filled('action'), fn ($q) => $q->where('action', 'like', $request->query('action') . '%'))
            ->when($request->filled('user'), fn ($q) => $q->where('user_id', $request->query('user')))
            ->when($request->filled('q'), fn ($q) => $q->where('description', 'like', '%' . addcslashes((string) $request->query('q'), '%_\\') . '%'))
            ->when($request->filled('from'), fn ($q) => $q->whereDate('created_at', '>=', $request->query('from')))
            ->when($request->filled('to'), fn ($q) => $q->whereDate('created_at', '<=', $request->query('to')))
            ->latest('id')->paginate(20)->withQueryString();

        return view('audit.index', [
            'logs' => $logs,
            'users' => User::orderBy('name')->get(),
            'groups' => ['auth', 'sale', 'product', 'category', 'stock', 'user', 'operator'],
        ]);
    }
}
