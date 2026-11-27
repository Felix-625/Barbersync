<?php

namespace Tests\Feature\Admin;

use App\Enums\UserRole;
use App\Exports\ReportExport;
use App\Models\Barber;
use App\Models\Payment;
use App\Models\User;
use App\Services\ReportService;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Maatwebsite\Excel\Facades\Excel;
use Tests\TestCase;

class ReportTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_only_admin_can_access_reports_and_exports(): void
    {
        $admin = User::query()->where('role', UserRole::Admin)->firstOrFail();
        $staff = User::factory()->staff()->create();
        $barber = Barber::query()->firstOrFail()->user;
        $customer = User::query()->where('role', UserRole::Customer)->firstOrFail();

        $this->actingAs($admin)->get(route('admin.reports.index'))->assertOk()->assertSee('REPORTS');

        foreach ([$staff, $barber, $customer] as $user) {
            $this->actingAs($user)->get(route('admin.reports.index'))->assertForbidden();
            $this->actingAs($user)->get(route('admin.reports.pdf'))->assertForbidden();
            $this->actingAs($user)->get(route('admin.reports.excel'))->assertForbidden();
        }
    }

    public function test_sales_report_totals_and_sorting_match_database(): void
    {
        $admin = User::query()->where('role', UserRole::Admin)->firstOrFail();
        $from = today()->subDays(4);
        $to = today();

        $payments = Payment::query()
            ->whereBetween('paid_at', [$from->copy()->startOfDay(), $to->copy()->endOfDay()])
            ->get();

        $expectedSales = round((float) $payments->sum('amount'), 2);
        $expectedCommission = round((float) $payments->sum('commission_amount'), 2);
        $expectedNet = round($expectedSales - $expectedCommission, 2);

        $report = app(ReportService::class)->generate('sales', $from, $to);

        $this->assertEquals($payments->count(), $report['totals']['transactions']);
        $this->assertEquals($expectedSales, $report['totals']['sales']);
        $this->assertEquals($expectedCommission, $report['totals']['commission']);
        $this->assertEquals($expectedNet, $report['totals']['net']);

        // Table rows newest date first; chart oldest date first
        $dates = array_column($report['rows'], 'date');
        $sortedDesc = $dates;
        rsort($sortedDesc);
        $this->assertEquals($sortedDesc, $dates);

        $this->assertEquals(
            array_reverse(array_column($report['rows'], 'date_label')),
            $report['chart']['labels'],
        );

        $response = $this->actingAs($admin)->get(route('admin.reports.index', [
            'type' => 'sales',
            'from' => $from->toDateString(),
            'to' => $to->toDateString(),
        ]));

        $response->assertOk()
            ->assertSee('TOTAL SALES')
            ->assertSee('BARBER COMMISSION')
            ->assertSee('NET TO SHOP')
            ->assertSee('SALES VS COMMISSION')
            ->assertSee($payments->count() . ' transactions');
    }

    public function test_all_four_report_types_render_successfully(): void
    {
        $admin = User::query()->where('role', UserRole::Admin)->firstOrFail();
        $params = [
            'from' => today()->subDays(4)->toDateString(),
            'to' => today()->toDateString(),
        ];

        $this->actingAs($admin)
            ->get(route('admin.reports.index', $params + ['type' => 'sales']))
            ->assertOk()
            ->assertSee('SALES VS COMMISSION');

        $this->actingAs($admin)
            ->get(route('admin.reports.index', $params + ['type' => 'appointments']))
            ->assertOk()
            ->assertSee('TOTAL APPOINTMENTS')
            ->assertSee('CANCELLED & NO-SHOW');

        $this->actingAs($admin)
            ->get(route('admin.reports.index', $params + ['type' => 'barbers']))
            ->assertOk()
            ->assertSee('Mark')
            ->assertSee('Leo')
            ->assertSee('Ryan');

        $this->actingAs($admin)
            ->get(route('admin.reports.index', $params + ['type' => 'customers']))
            ->assertOk()
            ->assertSee('Juan Santos');
    }

    public function test_invalid_date_range_is_rejected(): void
    {
        $admin = User::query()->where('role', UserRole::Admin)->firstOrFail();

        $this->actingAs($admin)
            ->get(route('admin.reports.index', [
                'type' => 'sales',
                'from' => today()->toDateString(),
                'to' => today()->subDays(3)->toDateString(),
            ]))
            ->assertSessionHasErrors('to');
    }

    public function test_excel_export_matches_on_screen_totals_and_downloads(): void
    {
        $admin = User::query()->where('role', UserRole::Admin)->firstOrFail();
        $from = today()->subDays(4);
        $to = today();

        $report = app(ReportService::class)->generate('sales', $from, $to);
        $export = new ReportExport($report);
        $exportedRows = $export->array();
        $totalRow = end($exportedRows);

        $this->assertEquals('Total', $totalRow[0]);
        $this->assertEquals($report['totals']['transactions'], $totalRow[1]);
        $this->assertEquals(number_format($report['totals']['sales'], 2, '.', ''), $totalRow[2]);
        $this->assertEquals(number_format($report['totals']['commission'], 2, '.', ''), $totalRow[3]);
        $this->assertEquals(number_format($report['totals']['net'], 2, '.', ''), $totalRow[4]);

        $expectedFilename = sprintf('barbersync-sales-%s-to-%s.xlsx', $from->format('Ymd'), $to->format('Ymd'));

        Excel::shouldReceive('download')
            ->once()
            ->withArgs(function (ReportExport $argExport, string $filename) use ($expectedFilename, $report): bool {
                $rows = $argExport->array();
                $lastRow = end($rows);

                return $filename === $expectedFilename
                    && $lastRow[1] === $report['totals']['transactions']
                    && $lastRow[2] === number_format($report['totals']['sales'], 2, '.', '');
            })
            ->andReturn(response('', 200));

        $this->actingAs($admin)
            ->get(route('admin.reports.excel', [
                'type' => 'sales',
                'from' => $from->toDateString(),
                'to' => $to->toDateString(),
            ]))
            ->assertOk();
    }

    public function test_pdf_export_downloads_successfully_for_all_types(): void
    {
        $admin = User::query()->where('role', UserRole::Admin)->firstOrFail();
        $from = today()->subDays(4)->toDateString();
        $to = today()->toDateString();

        foreach (array_keys(ReportService::TYPES) as $type) {
            $response = $this->actingAs($admin)->get(route('admin.reports.pdf', [
                'type' => $type,
                'from' => $from,
                'to' => $to,
            ]));

            $response->assertOk();
            $this->assertStringContainsString('application/pdf', (string) $response->headers->get('content-type'));
        }
    }
}
