<?php

namespace App\Services;

use App\Models\Service;

class ServiceCatalogue
{
    public function __construct(private readonly AuditLogger $audit) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public function create(array $data): Service
    {
        $service = Service::query()->create([
            'name' => $data['name'],
            'description' => $data['description'] ?? null,
            'price' => $data['price'],
            'duration_minutes' => $data['duration_minutes'],
            'is_active' => (bool) ($data['is_active'] ?? true),
        ]);

        $this->audit->log('service.created', [
            'service_id' => $service->id,
            'name' => $service->name,
            'price' => $service->price,
            'duration_minutes' => $service->duration_minutes,
        ]);

        return $service;
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function update(Service $service, array $data): Service
    {
        $service->update([
            'name' => $data['name'],
            'description' => $data['description'] ?? null,
            'price' => $data['price'],
            'duration_minutes' => $data['duration_minutes'],
            'is_active' => (bool) ($data['is_active'] ?? false),
        ]);

        $this->audit->log('service.updated', [
            'service_id' => $service->id,
            'name' => $service->name,
            'price' => $service->price,
            'duration_minutes' => $service->duration_minutes,
            'is_active' => $service->is_active,
        ]);

        return $service;
    }

    public function toggle(Service $service): Service
    {
        $service->update(['is_active' => ! $service->is_active]);

        $this->audit->log('service.toggled', [
            'service_id' => $service->id,
            'name' => $service->name,
            'is_active' => $service->is_active,
        ]);

        return $service;
    }
}
