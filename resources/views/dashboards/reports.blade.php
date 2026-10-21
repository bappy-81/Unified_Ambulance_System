<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Emergency reports | UEAS</title>
    <link rel="stylesheet" href="{{ asset('css/app.css') }}">
</head>
<body>
    <nav class="navbar">
        <a class="workspace-brand" href="{{ route('admin.dashboard') }}">UEAS</a>
        <div class="workspace-nav">
            <a href="{{ route('notifications.index') }}">Notifications</a>
            <a href="{{ route('admin.dashboard') }}">Admin dashboard</a>
            <form method="POST" action="{{ route('logout') }}">@csrf<button class="link-button" type="submit">Log out</button></form>
        </div>
    </nav>
    <main class="management-page">
        <p class="tagline">OPERATIONS ANALYTICS</p>
        <h1>Emergency reports</h1>
        @if ($errors->any())<div class="validation-errors"><ul>@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>@endif
        <form method="GET" action="{{ route('admin.reports') }}" class="report-filters">
            <label>From date <input type="date" name="date_from" value="{{ $dateFrom }}" required></label>
            <label>To date <input type="date" name="date_to" value="{{ $dateTo }}" required></label>
            <button class="btn" type="submit">Run report</button>
        </form>
        <p class="form-intro">Reporting period: {{ $dateFrom }} through {{ $dateTo }}. Date ranges are limited to 366 days.</p>
        <div class="dashboard-stats dashboard-stats-compact">
            <article><span>Total requests</span><strong>{{ number_format($totalRequests) }}</strong></article>
            <article><span>Completed</span><strong>{{ number_format($completedRequests) }}</strong></article>
            <article><span>Cancelled</span><strong>{{ number_format($cancelledRequests) }}</strong></article>
        </div>
        <section class="management-section">
            <h2>Requests by status</h2>
            <div class="table-scroll"><table class="management-table">
                <thead><tr><th>Status</th><th>Requests</th></tr></thead>
                <tbody>
                    @forelse ($statusCounts as $statusCount)
                        <tr><td>{{ str_replace('_', ' ', ucfirst($statusCount->status)) }}</td><td>{{ number_format($statusCount->request_count) }}</td></tr>
                    @empty
                        <tr><td colspan="2" class="empty-state">No requests in this date range.</td></tr>
                    @endforelse
                </tbody>
            </table></div>
        </section>
        <section class="management-section">
            <h2>Daily request count</h2>
            <div class="table-scroll"><table class="management-table">
                <thead><tr><th>Date</th><th>Requests</th></tr></thead>
                <tbody>@foreach ($dateRows as $day)<tr><td>{{ $day['date'] }}</td><td>{{ number_format($day['count']) }}</td></tr>@endforeach</tbody>
            </table></div>
        </section>
        <section class="management-section">
            <h2>Hospital-wise assigned requests</h2>
            <div class="table-scroll"><table class="management-table">
                <thead><tr><th>Hospital</th><th>Requests</th></tr></thead>
                <tbody>
                    @forelse ($hospitalCounts as $hospital)
                        <tr><td>{{ $hospital->name }}</td><td>{{ number_format($hospital->request_count) }}</td></tr>
                    @empty
                        <tr><td colspan="2" class="empty-state">No assigned requests for a hospital in this date range.</td></tr>
                    @endforelse
                </tbody>
            </table></div>
        </section>
        <section class="management-section">
            <h2>Ambulance utilization · assignment count (top 50)</h2>
            <div class="table-scroll"><table class="management-table">
                <thead><tr><th>Ambulance</th><th>Assignments</th></tr></thead>
                <tbody>
                    @forelse ($ambulanceUtilization as $ambulance)
                        <tr><td>{{ $ambulance->vehicle_number }}</td><td>{{ number_format($ambulance->assignment_count) }}</td></tr>
                    @empty
                        <tr><td colspan="2" class="empty-state">No ambulance assignments in this date range.</td></tr>
                    @endforelse
                </tbody>
            </table></div>
        </section>
    </main>
</body>
</html>
