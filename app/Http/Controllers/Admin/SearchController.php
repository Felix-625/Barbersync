<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\SearchService;
use Illuminate\Http\Request;
use Illuminate\View\View;

class SearchController extends Controller
{
    public function index(Request $request, SearchService $search): View
    {
        $this->authorize('viewAny', User::class);

        $query = trim((string) $request->query('q', ''));
        $results = $search->search($query);

        return view('admin.search.index', [
            'query' => $query,
            'customers' => $results['customers'],
            'appointments' => $results['appointments'],
            'payments' => $results['payments'],
            'totalResults' => $results['customers']->count()
                + $results['appointments']->count()
                + $results['payments']->count(),
        ]);
    }
}
