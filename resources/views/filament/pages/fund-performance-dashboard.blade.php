<x-filament-panels::page>
    <style>
        .stats-grid { display: grid; grid-template-columns: repeat(1, minmax(0, 1fr)); gap: 1rem; }
        @media (min-width: 640px) { .stats-grid { grid-template-columns: repeat(2, minmax(0, 1fr)); } }
        @media (min-width: 1024px) { .stats-grid { grid-template-columns: repeat(4, minmax(0, 1fr)); } }
        
        .chart-grid { display: grid; grid-template-columns: repeat(1, minmax(0, 1fr)); gap: 1.5rem; margin-top: 1.5rem; }
        @media (min-width: 1280px) { .chart-grid { grid-template-columns: repeat(2, minmax(0, 1fr)); } }

        .custom-card { 
            background: white; 
            padding: 1.5rem; 
            border-radius: 0.75rem; 
            border: 1px solid #e5e7eb; 
            box-shadow: 0 1px 3px 0 rgba(0, 0, 0, 0.1); 
        }
        .dark .custom-card { background: #1f2937; border-color: #374151; color: white; }
        
        .stat-label { font-size: 0.75rem; font-weight: 700; text-transform: uppercase; color: #6b7280; letter-spacing: 0.05em; }
        .stat-value { font-size: 1.875rem; font-weight: 800; margin-top: 0.25rem; }
        .stat-desc { font-size: 0.75rem; margin-top: 0.5rem; color: #9ca3af; }
    </style>

    <div class="space-y-6">
        <!-- Fund Selector -->
        <div class="custom-card">
            <form wire:submit.prevent="submit">
                <div class="flex flex-col md:flex-row gap-4 items-end">
                    <div class="flex-1">
                        {{ $this->form }}
                    </div>
                    <button type="submit" style="background-color: #4f46e5; color: white; padding: 0.5rem 1.5rem; border-radius: 0.5rem; font-weight: 600;">
                        Apply Filter
                    </button>
                </div>
            </form>
        </div>

        @if ($fund_id)
            <!-- Stats -->
            <div class="stats-grid">
                @php
                    $latestRecord = collect($records)->sortByDesc(fn($r) => $r->period_year . sprintf('%02d', $r->period_month))->first();
                    $avgAlpha = collect($records)->avg('alpha');
                    $totalNAV = $latestRecord?->fund_value ?? 0;
                    $ytd = $latestRecord?->ytd_return ?? 0;
                @endphp

                <div class="custom-card">
                    <div class="stat-label">Total Fund NAV</div>
                    <div class="stat-value" style="color: #4f46e5;">${{ number_format($totalNAV / 1000000, 2) }}M</div>
                    <div class="stat-desc">Closing position for {{ date('M Y', mktime(0,0,0, $latestRecord?->period_month ?? 1, 1, $latestRecord?->period_year ?? 2026)) }}</div>
                </div>

                <div class="custom-card">
                    <div class="stat-label">YTD Growth</div>
                    <div class="stat-value {{ $ytd >= 0 ? 'text-emerald-600' : 'text-rose-600' }}">{{ number_format($ytd, 2) }}%</div>
                    <div class="stat-desc">Year-to-date performance yield</div>
                </div>

                <div class="custom-card">
                    <div class="stat-label">Average Alpha</div>
                    <div class="stat-value" style="color: #111827;">{{ $avgAlpha > 0 ? '+' : '' }}{{ number_format($avgAlpha, 2) }}%</div>
                    <div class="stat-desc">Excess return vs benchmark avg</div>
                </div>

                <div class="custom-card">
                    <div class="stat-label">Benchmark Win Rate</div>
                    @php
                        $successCount = collect($records)->where('net_return', '>=', 'benchmark_return')->count();
                        $rate = count($records) > 0 ? ($successCount / count($records)) * 100 : 0;
                    @endphp
                    <div class="stat-value" style="color: #111827;">{{ number_format($rate, 0) }}%</div>
                    <div class="stat-desc">Beat benchmark {{ $successCount }} / {{ count($records) }} periods</div>
                </div>
            </div>

            <!-- Charts -->
            <!-- Charts -->
            <div class="chart-grid" id="performance-charts-container">
                <div class="custom-card">
                    <h3 style="font-size: 1.125rem; font-weight: 700; margin-bottom: 1rem;">Yield Performance comparison</h3>
                    <div style="height: 300px; position: relative;">
                        <canvas id="returnsChart" wire:ignore></canvas>
                    </div>
                </div>

                <div class="custom-card">
                    <h3 style="font-size: 1.125rem; font-weight: 700; margin-bottom: 1rem;">Asset Growth Trajectory (Cumulative)</h3>
                    <div style="height: 300px; position: relative;">
                        <canvas id="cumulativeChart" wire:ignore></canvas>
                    </div>
                </div>
            </div>

            <!-- Table -->
            <div class="custom-card" style="margin-top: 1.5rem; overflow: hidden;">
                <h3 style="font-size: 1.125rem; font-weight: 700; margin-bottom: 1rem;">Performance Audit Log</h3>
                <div style="overflow-x: auto;">
                    <table style="width: 100%; border-collapse: collapse; font-size: 0.875rem;">
                        <thead>
                            <tr style="background-color: #f9fafb; border-bottom: 1px solid #e5e7eb; color: #6b7280; text-align: left;">
                                <th style="padding: 0.75rem 1rem;">Period</th>
                                <th style="padding: 0.75rem 1rem;">Closing NAV</th>
                                <th style="padding: 0.75rem 1rem; text-align: center;">Net Yield</th>
                                <th style="padding: 0.75rem 1rem; text-align: center;">Benchmark</th>
                                <th style="padding: 0.75rem 1rem; text-align: center;">Alpha</th>
                                <th style="padding: 0.75rem 1rem; text-align: right;">YTD</th>
                            </tr>
                        </thead>
                        <tbody style="divide-y: 1px solid #e5e7eb;">
                            @forelse ($records as $record)
                                <tr style="border-bottom: 1px solid #f3f4f6;">
                                    <td style="padding: 1rem;">{{ date('M Y', mktime(0, 0, 0, $record->period_month, 1, $record->period_year)) }}</td>
                                    <td style="padding: 1rem; font-family: monospace;">${{ number_format($record->fund_value) }}</td>
                                    <td style="padding: 1rem; text-align: center; font-weight: 700;">{{ number_format($record->net_return, 2) }}%</td>
                                    <td style="padding: 1rem; text-align: center; color: #6b7280;">{{ number_format($record->benchmark_return, 2) }}%</td>
                                    <td style="padding: 1rem; text-align: center; font-weight: 700; color: {{ $record->alpha >= 0 ? '#059669' : '#dc2626' }};">
                                        {{ $record->alpha > 0 ? '+' : '' }}{{ number_format($record->alpha, 2) }}%
                                    </td>
                                    <td style="padding: 1rem; text-align: right; font-weight: 700;">{{ number_format($record->ytd_return, 2) }}%</td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="6" style="padding: 4rem; text-align: center; color: #9ca3af;">
                                        No performance records found for this fund or manager combination.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>

            <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
            <script>
                function initDashboardCharts() {
                    const labels = @json($labels);
                    const fundReturns = @json($fundReturns);
                    const benchmarkReturns = @json($benchmarkReturns);
                    
                    if (window.returnsChartIns) window.returnsChartIns.destroy();
                    if (window.cumulativeChartIns) window.cumulativeChartIns.destroy();

                    const canvas1 = document.getElementById('returnsChart');
                    const canvas2 = document.getElementById('cumulativeChart');

                    if (!canvas1 || !canvas2 || labels.length === 0) return;

                    window.returnsChartIns = new Chart(canvas1, {
                        type: 'line',
                        data: {
                            labels: labels,
                            datasets: [
                                {
                                    label: 'Fund Yield %',
                                    data: fundReturns,
                                    borderColor: '#4f46e5',
                                    borderWidth: 3,
                                    tension: 0.3
                                },
                                {
                                    label: 'Benchmark %',
                                    data: benchmarkReturns,
                                    borderColor: '#f43f5e',
                                    borderDash: [5, 5],
                                    tension: 0.3
                                }
                            ]
                        },
                        options: { responsive: true, maintainAspectRatio: false }
                    });

                    let fundWealth = [1000];
                    let benchmarkWealth = [1000];
                    fundReturns.forEach(r => fundWealth.push(fundWealth[fundWealth.length - 1] * (1 + (r / 100))));
                    benchmarkReturns.forEach(r => benchmarkWealth.push(benchmarkWealth[benchmarkWealth.length - 1] * (1 + (r / 100))));
                    fundWealth.shift();
                    benchmarkWealth.shift();

                    window.cumulativeChartIns = new Chart(canvas2, {
                        type: 'line',
                        data: {
                            labels: labels,
                            datasets: [
                                {
                                    label: 'Fund Growth',
                                    data: fundWealth,
                                    borderColor: '#10b981',
                                    backgroundColor: 'rgba(16, 185, 129, 0.1)',
                                    fill: true
                                },
                                {
                                    label: 'Benchmark Index',
                                    data: benchmarkWealth,
                                    borderColor: '#94a3b8',
                                    borderDash: [8, 8]
                                }
                            ]
                        },
                        options: { responsive: true, maintainAspectRatio: false }
                    });
                }

                document.addEventListener('DOMContentLoaded', initDashboardCharts);
                document.addEventListener('livewire:navigated', initDashboardCharts);
                document.addEventListener('livewire:load', initDashboardCharts);
                
                // Critical: This hook catches updates after Wire filters are applied
                document.addEventListener('livewire:initialized', () => {
                    Livewire.hook('request', ({ succeed }) => {
                        succeed(() => {
                            setTimeout(initDashboardCharts, 50);
                        });
                    });
                });
            </script>
        @else
            <div class="custom-card" style="padding: 4rem; text-align: center; border: 2px dashed #e5e7eb;">
                <h3 style="color: #9ca3af; font-size: 1.25rem;">Select a fund above to initialize the dashboard</h3>
            </div>
        @endif
    </div>
</x-filament-panels::page>
