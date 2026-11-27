<?php

namespace App\Http\Controllers;

use App\Models\Service;
use App\Models\Setting;
use Illuminate\View\View;

class ServiceController extends Controller
{
    public function __invoke(): View
    {
        return view('services.index', [
            'services' => Service::query()->active()->orderBy('price')->get(),
            'cancelCutoffHours' => Setting::integer('cancel_cutoff_hours', 2),
        ]);
    }
}
