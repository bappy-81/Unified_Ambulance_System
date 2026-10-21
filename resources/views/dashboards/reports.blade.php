@extends('layouts.app')

@section('title')
Emergency reports | UEAS
@endsection

@section('content')
<main class="management-page">
        <p class="tagline">OPERATIONS ANALYTICS</p>
        <h1>Emergency reports</h1>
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
            <h2>Daily request trend</h2>
            @php($dailyRequestMaximum = max($dateRows->max('count'), 1))
            <div class="request-chart-scroll">
                <div class="request-chart request-chart-wide" role="img" aria-label="Daily emergency request counts for the selected reporting period">
                    @foreach ($dateRows as $day)
                        <div class="request-chart-day" title="{{ $day['date'] }}: {{ $day['count'] }} requests">
                            <span>{{ number_format($day['count']) }}</span>
                            <div class="request-chart-track"><div class="request-chart-bar" style="height: {{ $day['count'] ? max(8, (int) round($day['count'] / $dailyRequestMaximum * 100)) : 0 }}%"></div></div>
                            <time datetime="{{ $day['date'] }}">{{ \Illuminate\Support\Carbon::parse($day['date'])->format('M j') }}</time>
                        </div>
                    @endforeach
                </div>
            </div>
        </section>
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
@endsection
