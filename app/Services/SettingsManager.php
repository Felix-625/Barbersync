<?php

namespace App\Services;

use App\Models\Setting;
use Illuminate\Support\Facades\DB;

class SettingsManager
{
    /**
     * The keys the settings screen owns.
     *
     * @var list<string>
     */
    public const KEYS = [
        'shop_name',
        'open_time',
        'close_time',
        'slot_minutes',
        'cancel_cutoff_hours',
        'auto_confirm',
    ];

    public function __construct(private readonly AuditLogger $audit) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public function update(array $data): void
    {
        DB::transaction(function () use ($data): void {
            $before = [];

            foreach (self::KEYS as $key) {
                $before[$key] = Setting::get($key);
            }

            foreach (self::KEYS as $key) {
                if (array_key_exists($key, $data)) {
                    Setting::set($key, $key === 'auto_confirm' ? (int) (bool) $data[$key] : $data[$key]);
                }
            }

            $after = [];

            foreach (self::KEYS as $key) {
                $after[$key] = Setting::get($key);
            }

            $this->audit->log('settings.updated', [
                'before' => $before,
                'after' => $after,
            ]);
        });
    }
}
