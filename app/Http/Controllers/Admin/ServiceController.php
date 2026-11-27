<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\ServiceRequest;
use App\Models\Service;
use App\Services\ServiceCatalogue;
use App\Support\CaseInsensitive;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ServiceController extends Controller
{
    public function index(Request $request): View
    {
        $this->authorize('viewAny', Service::class);

        $search = trim((string) $request->query('q', ''));
        $status = (string) $request->query('status', '');

        $services = Service::query()
            ->withCount('lines')
            ->when($search !== '', function ($query) use ($search): void {
                $operator = CaseInsensitive::operator();
                $like = CaseInsensitive::contains($search);

                $query->where(function ($query) use ($operator, $like): void {
                    $query->where('name', $operator, $like)
                        ->orWhere('description', $operator, $like);
                });
            })
            ->when($status === 'active', fn ($query) => $query->where('is_active', true))
            ->when($status === 'inactive', fn ($query) => $query->where('is_active', false))
            ->orderBy('name')
            ->paginate(10)
            ->withQueryString();

        return view('admin.services.index', [
            'services' => $services,
            'search' => $search,
            'status' => $status,
            'totalCount' => Service::query()->count(),
            'activeCount' => Service::query()->where('is_active', true)->count(),
            'averagePrice' => (float) Service::query()->avg('price'),
        ]);
    }

    public function create(): View
    {
        $this->authorize('create', Service::class);

        return view('admin.services.form', [
            'service' => new Service([
                'duration_minutes' => 30,
                'is_active' => true,
            ]),
        ]);
    }

    public function store(ServiceRequest $request, ServiceCatalogue $catalogue): RedirectResponse
    {
        $service = $catalogue->create($request->validated());

        return redirect()
            ->route('admin.services.index')
            ->with('success', $service->name.' was added to the service menu.');
    }

    public function edit(Service $service): View
    {
        $this->authorize('update', $service);

        return view('admin.services.form', [
            'service' => $service,
        ]);
    }

    public function update(
        ServiceRequest $request,
        Service $service,
        ServiceCatalogue $catalogue,
    ): RedirectResponse {
        $service = $catalogue->update($service, $request->validated());

        return redirect()
            ->route('admin.services.index')
            ->with('success', $service->name.' was updated.');
    }

    public function toggle(Service $service, ServiceCatalogue $catalogue): RedirectResponse
    {
        $this->authorize('update', $service);

        $service = $catalogue->toggle($service);

        return redirect()
            ->route('admin.services.index')
            ->with('success', $service->name.' is now '.($service->is_active ? 'active' : 'inactive').'.');
    }
}
