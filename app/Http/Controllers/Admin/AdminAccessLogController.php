<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AdminAccessLog;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AdminAccessLogController extends Controller
{
    public function index(Request $request): View
    {
        $role = (string) $request->get('role', 'all');
        $search = trim((string) $request->get('q', ''));

        $logs = AdminAccessLog::query()
            ->when($role !== 'all', fn($q) => $q->where('actor_role', $role))
            ->when($search !== '', function ($q) use ($search) {
                $like = '%' . $search . '%';
                $q->where(function ($inner) use ($like) {
                    $inner->where('actor_name', 'like', $like)
                        ->orWhere('action', 'like', $like)
                        ->orWhere('summary', 'like', $like)
                        ->orWhere('path', 'like', $like)
                        ->orWhere('ip_address', 'like', $like);
                });
            })
            ->latest('created_at')
            ->latest('id')
            ->paginate(25)
            ->withQueryString();

        return view('admin.logs.index', [
            'logs'       => $logs,
            'activeRole' => $role,
            'search'     => $search,
            'storeName'  => config('catalog.store_name'),
        ]);
    }
}
