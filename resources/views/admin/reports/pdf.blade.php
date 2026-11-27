<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>{{ $report['title'] }} — BarberSync</title>
    <style>
        body { font-family: DejaVu Sans, Arial, sans-serif; font-size: 11px; color: #111111; margin: 24px; }
        h1 { font-size: 20px; text-transform: uppercase; margin: 0 0 4px; letter-spacing: 0.04em; }
        .meta { color: #666666; font-size: 10px; margin-bottom: 18px; }
        .cards { width: 100%; border-collapse: separate; border-spacing: 8px 0; margin: 0 -8px 18px; }
        .card { border: 1px solid #E3E0D0; border-radius: 8px; padding: 10px 12px; width: 33%; vertical-align: top; }
        .card-dark { background: #000000; color: #FFFFFF; border-color: #000000; }
        .card-label { font-size: 9px; text-transform: uppercase; letter-spacing: 0.1em; opacity: 0.7; margin-bottom: 4px; }
        .card-val { font-size: 16px; font-weight: bold; }
        table.data { width: 100%; border-collapse: collapse; margin-top: 8px; }
        table.data th { background: #E6E2D1; text-align: left; padding: 8px 10px; font-size: 9px; text-transform: uppercase; letter-spacing: 0.08em; border-bottom: 1px solid #D5D0BC; }
        table.data td { padding: 8px 10px; border-bottom: 1px solid #EDEDED; }
        table.data tfoot td { background: #E6E2D1; font-weight: bold; border-top: 1px solid #D5D0BC; }
        .num { text-align: right; }
        .footer { margin-top: 24px; font-size: 9px; color: #7A7A7A; text-align: right; }
    </style>
</head>
<body>
    <h1>BARBERSYNC — {{ $report['title'] }}</h1>
    <div class="meta">
        Period: {{ $report['from']->format('M j, Y') }} to {{ $report['to']->format('M j, Y') }}
        &nbsp;·&nbsp; Generated {{ now()->format('M j, Y g:i A') }}
    </div>

    @if ($report['type'] === 'sales')
        <table class="cards">
            <tr>
                <td class="card card-dark">
                    <div class="card-label">Total Sales</div>
                    <div class="card-val">{{ \App\Support\Money::format($report['totals']['sales']) }}</div>
                    <div class="meta" style="color:#ccc;margin:4px 0 0;">{{ $report['totals']['transactions'] }} transactions</div>
                </td>
                <td class="card">
                    <div class="card-label">Barber Commission</div>
                    <div class="card-val">{{ \App\Support\Money::format($report['totals']['commission']) }}</div>
                    <div class="meta" style="margin:4px 0 0;">{{ $report['totals']['commission_percent'] }}% of total sales</div>
                </td>
                <td class="card">
                    <div class="card-label">Net to Shop</div>
                    <div class="card-val">{{ \App\Support\Money::format($report['totals']['net']) }}</div>
                    <div class="meta" style="margin:4px 0 0;">After commissions</div>
                </td>
            </tr>
        </table>

        <table class="data">
            <thead>
                <tr>
                    <th>Date</th>
                    <th class="num">Transactions</th>
                    <th class="num">Total Sales</th>
                    <th class="num">Commission</th>
                    <th class="num">Net</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($report['rows'] as $row)
                    <tr>
                        <td>{{ $row['date_label'] }}</td>
                        <td class="num">{{ $row['transactions'] }}</td>
                        <td class="num">{{ \App\Support\Money::format($row['sales']) }}</td>
                        <td class="num">{{ \App\Support\Money::format($row['commission']) }}</td>
                        <td class="num">{{ \App\Support\Money::format($row['net']) }}</td>
                    </tr>
                @endforeach
            </tbody>
            <tfoot>
                <tr>
                    <td>Total</td>
                    <td class="num">{{ $report['totals']['transactions'] }}</td>
                    <td class="num">{{ \App\Support\Money::format($report['totals']['sales']) }}</td>
                    <td class="num">{{ \App\Support\Money::format($report['totals']['commission']) }}</td>
                    <td class="num">{{ \App\Support\Money::format($report['totals']['net']) }}</td>
                </tr>
            </tfoot>
        </table>
    @elseif ($report['type'] === 'appointments')
        <table class="data">
            <thead>
                <tr>
                    <th>Date</th>
                    <th class="num">Total</th>
                    <th class="num">Pending</th>
                    <th class="num">Confirmed</th>
                    <th class="num">In Progress</th>
                    <th class="num">Completed</th>
                    <th class="num">Cancelled</th>
                    <th class="num">No-Show</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($report['rows'] as $row)
                    <tr>
                        <td>{{ $row['date_label'] }}</td>
                        <td class="num">{{ $row['total'] }}</td>
                        <td class="num">{{ $row['pending'] }}</td>
                        <td class="num">{{ $row['confirmed'] }}</td>
                        <td class="num">{{ $row['in_progress'] }}</td>
                        <td class="num">{{ $row['completed'] }}</td>
                        <td class="num">{{ $row['cancelled'] }}</td>
                        <td class="num">{{ $row['no_show'] }}</td>
                    </tr>
                @endforeach
            </tbody>
            <tfoot>
                <tr>
                    <td>Total</td>
                    <td class="num">{{ $report['totals']['total'] }}</td>
                    <td class="num">{{ $report['totals']['pending'] }}</td>
                    <td class="num">{{ $report['totals']['confirmed'] }}</td>
                    <td class="num">{{ $report['totals']['in_progress'] }}</td>
                    <td class="num">{{ $report['totals']['completed'] }}</td>
                    <td class="num">{{ $report['totals']['cancelled'] }}</td>
                    <td class="num">{{ $report['totals']['no_show'] }}</td>
                </tr>
            </tfoot>
        </table>
    @elseif ($report['type'] === 'barbers')
        <table class="data">
            <thead>
                <tr>
                    <th>Barber</th>
                    <th class="num">Bookings</th>
                    <th class="num">Completed</th>
                    <th class="num">Rate</th>
                    <th class="num">Total Sales</th>
                    <th class="num">Commission</th>
                    <th class="num">Net to Shop</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($report['rows'] as $row)
                    <tr>
                        <td>{{ $row['name'] }}</td>
                        <td class="num">{{ $row['bookings'] }}</td>
                        <td class="num">{{ $row['completed'] }}</td>
                        <td class="num">{{ number_format($row['commission_rate'], 0) }}%</td>
                        <td class="num">{{ \App\Support\Money::format($row['sales']) }}</td>
                        <td class="num">{{ \App\Support\Money::format($row['commission']) }}</td>
                        <td class="num">{{ \App\Support\Money::format($row['net']) }}</td>
                    </tr>
                @endforeach
            </tbody>
            <tfoot>
                <tr>
                    <td>Total</td>
                    <td class="num">{{ $report['totals']['bookings'] }}</td>
                    <td class="num">{{ $report['totals']['completed'] }}</td>
                    <td class="num">—</td>
                    <td class="num">{{ \App\Support\Money::format($report['totals']['sales']) }}</td>
                    <td class="num">{{ \App\Support\Money::format($report['totals']['commission']) }}</td>
                    <td class="num">{{ \App\Support\Money::format($report['totals']['net']) }}</td>
                </tr>
            </tfoot>
        </table>
    @else
        <table class="data">
            <thead>
                <tr>
                    <th>Customer</th>
                    <th>Mobile</th>
                    <th>Email</th>
                    <th class="num">Visits</th>
                    <th class="num">Completed</th>
                    <th class="num">Total Spent</th>
                    <th class="num">Last Visit</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($report['rows'] as $row)
                    <tr>
                        <td>{{ $row['name'] }}</td>
                        <td>{{ $row['phone'] }}</td>
                        <td>{{ $row['email'] }}</td>
                        <td class="num">{{ $row['visits'] }}</td>
                        <td class="num">{{ $row['completed'] }}</td>
                        <td class="num">{{ \App\Support\Money::format($row['spent']) }}</td>
                        <td class="num">{{ $row['last_visit'] }}</td>
                    </tr>
                @endforeach
            </tbody>
            <tfoot>
                <tr>
                    <td>Total ({{ $report['totals']['customers'] }})</td>
                    <td></td>
                    <td></td>
                    <td class="num">{{ $report['totals']['visits'] }}</td>
                    <td class="num">{{ $report['totals']['completed'] }}</td>
                    <td class="num">{{ \App\Support\Money::format($report['totals']['spent']) }}</td>
                    <td></td>
                </tr>
            </tfoot>
        </table>
    @endif

    <div class="footer">BarberSync Management System</div>
</body>
</html>
