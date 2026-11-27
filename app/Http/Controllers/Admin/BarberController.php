<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\BarberRequest;
use App\Models\Barber;
use App\Services\BarberManager;
use App\Support\CaseInsensitive;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class BarberController extends Controller
{
    public function index(Request $request): View
    {
        $this->authorize('viewAny', Barber::class);

        $search = trim((string) $request->query('q', ''));
        $status = (string) $request->query('status', '');

        $barbers = Barber::query()
            ->select('barbers.*')
            ->with('user')
            ->withCount(['schedules', 'appointments'])
            ->join('users', 'users.id', '=', 'barbers.user_id')
            ->when($search !== '', function ($query) use ($search): void {
                $operator = CaseInsensitive::operator();
                $like = CaseInsensitive::contains($search);

                $query->where(function ($query) use ($operator, $like): void {
                    $query->where('users.name', $operator, $like)
                        ->orWhere('users.email', $operator, $like)
                        ->orWhere('users.phone', $operator, $like)
                        ->orWhere('barbers.specialty', $operator, $like);
                });
            })
            ->when($status === 'active', fn ($query) => $query->where('barbers.is_active', true))
            ->when($status === 'inactive', fn ($query) => $query->where('barbers.is_active', false))
            ->orderBy('users.name')
            ->paginate(10)
            ->withQueryString();

        $barbers->getCollection()->load('schedules');

        return view('admin.barbers.index', [
            'barbers' => $barbers,
            'search' => $search,
            'status' => $status,
            'totalCount' => Barber::query()->count(),
            'activeCount' => Barber::query()->where('is_active', true)->count(),
        ]);
    }

    public function create(): View
    {
        $this->authorize('create', Barber::class);

        return view('admin.barbers.form', [
            'barber' => new Barber(['commission_rate' => 40, 'is_active' => true]),
            'scheduleRows' => $this->scheduleRows(null),
            'breakRows' => [],
        ]);
    }

    public function store(BarberRequest $request, BarberManager $manager): RedirectResponse
    {
        $barber = $manager->create($request->validated());

        return redirect()
            ->route('admin.barbers.index')
            ->with('success', $barber->user->name.' was added to the team.');
    }

    public function edit(Barber $barber): View
    {
        $this->authorize('update', $barber);

        $barber->load(['user', 'schedules', 'breaks']);

        return view('admin.barbers.form', [
            'barber' => $barber,
            'scheduleRows' => $this->scheduleRows($barber),
            'breakRows' => $barber->breaks
                ->sortBy(['day_of_week', 'start_time'])
                ->map(fn ($break) => [
                    'day_of_week' => $break->day_of_week,
                    'start_time' => substr((string) $break->start_time, 0, 5),
                    'end_time' => substr((string) $break->end_time, 0, 5),
                ])
                ->values()
                ->all(),
        ]);
    }

    public function update(
        BarberRequest $request,
        Barber $barber,
        BarberManager $manager,
    ): RedirectResponse {
        $barber = $manager->update($barber, $request->validated());

        return redirect()
            ->route('admin.barbers.index')
            ->with('success', $barber->user->name.' was updated.');
    }

    public function toggle(Barber $barber, BarberManager $manager): RedirectResponse
    {
        $this->authorize('update', $barber);

        $barber = $manager->toggle($barber);

        return redirect()
            ->route('admin.barbers.index')
            ->with('success', $barber->user->name.' is now '.($barber->is_active ? 'active' : 'inactive').'.');
    }

    /**
     * Build a full Monday-Sunday schedule grid for the form.
     *
     * @return array<int, array{enabled: bool, start_time: string, end_time: string}>
     */
    private function scheduleRows(?Barber $barber): array
    {
        $schedules = $barber?->schedules->keyBy('day_of_week') ?? collect();
        $rows = [];

        foreach (range(0, 6) as $day) {
            $schedule = $schedules->get($day);

            $rows[$day] = [
                'enabled' => $schedule !== null || ($barber === null && $day !== 0),
                'start_time' => $schedule !== null ? substr((string) $schedule->start_time, 0, 5) : '09:00',
                'end_time' => $schedule !== null ? substr((string) $schedule->end_time, 0, 5) : '19:00',
            ];
        }

        return $rows;
    }
}
