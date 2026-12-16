{{-- Pencapaian per operator: ringkasan periode + matriks harian (siap dijadikan grafik) --}}
@php($maxBoxes = max(1, (int) $operatorSummary->max('ok_boxes')))
@php($isSingleDay = $filters['from']->isSameDay($filters['to']))

<div class="mb-5 grid gap-5 xl:grid-cols-5">
    <div class="panel overflow-hidden xl:col-span-3">
        <div class="panel-title">
            <span>Pencapaian per Operator</span>
            <a href="{{ route('report.export-operators', request()->except('page')) }}" class="normal-case tracking-normal text-scan hover:underline">Export rekap harian (CSV)</a>
        </div>
        <div class="overflow-x-auto">
            <table class="table-grid">
                <thead>
                    <tr>
                        <th>Operator</th>
                        <th class="w-[34%]">Box OK</th>
                        <th class="text-right">Qty OK</th>
                        <th class="text-right">NG</th>
                        <th class="text-right">Blm Terdaftar</th>
                        <th class="text-right">Ganda</th>
                        <th class="text-right">Akurasi</th>
                        @if ($isSingleDay)
                            <th>Jam Scan</th>
                            <th class="text-right">Box/Jam</th>
                        @else
                            <th class="text-right">Hari Aktif</th>
                            <th class="text-right">Rata Box/Hari</th>
                        @endif
                    </tr>
                </thead>
                <tbody>
                    @forelse ($operatorSummary as $row)
                        @php($spanMinutes = $row->first_scan->diffInMinutes($row->last_scan))
                        <tr class="hover:bg-panel-2">
                            <td class="whitespace-nowrap">
                                <span class="font-semibold">{{ $row->user?->name ?? '—' }}</span>
                                <span class="block text-[11px] text-muted">NIK {{ $row->user?->nik }}</span>
                            </td>
                            <td title="{{ $row->user?->name }}: {{ $row->ok_boxes }} box OK">
                                <div class="flex items-center gap-2">
                                    <div class="h-3 flex-1 rounded-r bg-panel-2">
                                        <div class="h-full rounded-r bg-scan" style="width: {{ $row->ok_boxes / $maxBoxes * 100 }}%"></div>
                                    </div>
                                    <span class="w-10 text-right font-mono font-bold">{{ number_format($row->ok_boxes) }}</span>
                                </div>
                            </td>
                            <td class="text-right font-mono">{{ number_format($row->ok_qty) }}</td>
                            <td @class(['text-right font-mono', 'font-bold text-red-400' => $row->mismatch > 0])>{{ $row->mismatch }}</td>
                            <td class="text-right font-mono">{{ $row->unregistered }}</td>
                            <td class="text-right font-mono">{{ $row->duplicate }}</td>
                            <td @class(['text-right font-mono font-bold', 'text-green-400' => $row->accuracy >= 99, 'text-amber-400' => $row->accuracy < 99])>{{ number_format($row->accuracy, 1) }}%</td>
                            @if ($isSingleDay)
                                <td class="font-mono text-xs whitespace-nowrap text-muted">{{ $row->first_scan->format('H:i') }}–{{ $row->last_scan->format('H:i') }}</td>
                                <td class="text-right font-mono">{{ $spanMinutes >= 1 ? number_format($row->ok_boxes / ($spanMinutes / 60), 1) : '—' }}</td>
                            @else
                                <td class="text-right font-mono">{{ $row->active_days }}</td>
                                <td class="text-right font-mono font-bold">{{ number_format($row->ok_boxes / max(1, $row->active_days), 1) }}</td>
                            @endif
                        </tr>
                    @empty
                        <tr><td colspan="9" class="py-8 text-center text-muted">Belum ada scan pada periode ini.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <p class="border-t border-line px-4 py-2 text-[11px] text-muted">
            Akurasi = box OK ÷ semua scan operator.
            {{ $isSingleDay ? 'Box/jam dihitung dari scan pertama s/d terakhir hari itu.' : 'Rata box/hari = box OK ÷ hari aktif (hari yang ada scan).' }}
        </p>
    </div>

    <div class="panel overflow-hidden xl:col-span-2">
        <div class="panel-title">
            <span>Box OK Harian per Operator</span>
            <span class="normal-case tracking-normal">{{ $days->first()->format('d M') }} – {{ $days->last()->format('d M Y') }}</span>
        </div>
        <div class="overflow-x-auto p-3">
            @if ($dailyMatrix['rows']->isEmpty())
                <p class="py-8 text-center text-sm text-muted">Belum ada box OK pada periode ini.</p>
            @else
                <table class="w-full border-separate border-spacing-0.5 text-xs">
                    <thead>
                        <tr>
                            <th class="sticky left-0 bg-panel pr-2 text-left font-semibold text-muted">Operator</th>
                            @foreach ($days as $day)
                                <th @class(['min-w-8 px-1 text-center font-mono font-normal', 'text-muted' => ! $day->isWeekend(), 'text-red-400/70' => $day->isWeekend()])>
                                    {{ $day->format('d') }}<span class="block text-[9px]">{{ $day->translatedFormat('D') }}</span>
                                </th>
                            @endforeach
                            <th class="px-2 text-right font-semibold text-muted">Total</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($dailyMatrix['rows'] as $row)
                            <tr>
                                <td class="sticky left-0 bg-panel pr-2 whitespace-nowrap font-semibold">{{ $row['user']?->name ?? '—' }}</td>
                                @foreach ($days as $day)
                                    @php($boxes = $row['counts'][$day->toDateString()] ?? 0)
                                    @php($intensity = $boxes > 0 ? 0.18 + 0.72 * ($boxes / max(1, $dailyMatrix['max'])) : 0)
                                    <td title="{{ $row['user']?->name }} · {{ $day->translatedFormat('d M Y') }}: {{ $boxes }} box"
                                        class="h-8 rounded-sm text-center font-mono {{ $boxes === 0 ? 'bg-panel-2 text-slate-600' : ($intensity > 0.55 ? 'font-bold text-ink' : 'text-slate-100') }}"
                                        @if ($boxes > 0) style="background-color: rgb(245 179 1 / {{ round($intensity, 2) }})" @endif>
                                        {{ $boxes ?: '·' }}
                                    </td>
                                @endforeach
                                <td class="px-2 text-right font-mono font-bold">{{ number_format($row['total']) }}</td>
                            </tr>
                        @endforeach
                        <tr>
                            <td class="sticky left-0 bg-panel pt-1 pr-2 text-muted">Total</td>
                            @foreach ($days as $day)
                                <td class="pt-1 text-center font-mono text-muted">{{ $dailyMatrix['dayTotals'][$day->toDateString()] ?? 0 }}</td>
                            @endforeach
                            <td class="px-2 pt-1 text-right font-mono font-bold text-scan">{{ number_format(array_sum($dailyMatrix['dayTotals'])) }}</td>
                        </tr>
                    </tbody>
                </table>
                <p class="mt-2 text-[11px] text-muted">Warna makin pekat = box makin banyak. Arahkan kursor ke kotak untuk detail. Maksimal 31 hari terakhir dari periode.</p>
            @endif
        </div>
    </div>
</div>
