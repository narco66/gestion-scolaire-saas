<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class AuditLogController extends Controller
{
    public function __construct()
    {
        $this->middleware('auth');
    }

    public function index(Request $request)
    {
        if (! Auth::user()->hasAnyRole(['admin', 'direction']) && ! Auth::user()->can('audit-logs.view')) {
            throw new AuthorizationException;
        }

        $tenantId = Auth::user()->tenant_id;

        $query = AuditLog::query()
            ->where('tenant_id', $tenantId)
            ->with('user:id,name,email')
            ->orderByDesc('created_at');

        if ($request->filled('event')) {
            $query->where('event', $request->string('event')->toString());
        }

        if ($request->filled('q')) {
            $q = $request->string('q')->toString();
            $query->where(function ($sub) use ($q): void {
                $sub->where('auditable_type', 'like', "%{$q}%")
                    ->orWhere('url', 'like', "%{$q}%")
                    ->orWhereHas('user', function ($u) use ($q): void {
                        $u->where('name', 'like', "%{$q}%")
                            ->orWhere('email', 'like', "%{$q}%");
                    });
            });
        }

        $logs = $query->paginate(30);

        $events = AuditLog::query()
            ->where('tenant_id', $tenantId)
            ->distinct()
            ->orderBy('event')
            ->pluck('event');

        return view('audit-logs.index', compact('logs', 'events'));
    }
}
