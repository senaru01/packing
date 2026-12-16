{{-- Sidebar Admin & Super Admin: menu dikelompokkan, bisa diciutkan jadi ikon saja (diingat di browser). --}}
@php($activeLine = request()->route('line') ?? \App\Enums\PackingLine::tryFrom((string) session(\App\Http\Controllers\PackingController::SESSION_LINE)) ?? \App\Enums\PackingLine::Adm)
@php($icons = [
    'box' => 'M20.25 7.5l-.625 10.632a2.25 2.25 0 01-2.247 2.118H6.622a2.25 2.25 0 01-2.247-2.118L3.75 7.5M10 11.25h4M3.375 7.5h17.25c.621 0 1.125-.504 1.125-1.125v-1.5c0-.621-.504-1.125-1.125-1.125H3.375c-.621 0-1.125.504-1.125 1.125v1.5c0 .621.504 1.125 1.125 1.125z',
    'stack' => 'M6.429 9.75L2.25 12l4.179 2.25m0-4.5l5.571 3 5.571-3m-11.142 0L2.25 7.5 12 2.25l9.75 5.25-4.179 2.25m0 0L21.75 12l-4.179 2.25m0 0l4.179 2.25L12 21.75 2.25 16.5l4.179-2.25m11.142 0l-5.571 3-5.571-3',
    'truck' => 'M8.25 18.75a1.5 1.5 0 01-3 0m3 0a1.5 1.5 0 00-3 0m3 0h6m-9 0H3.375a1.125 1.125 0 01-1.125-1.125V14.25m17.25 4.5a1.5 1.5 0 01-3 0m3 0a1.5 1.5 0 00-3 0m3 0h1.125c.621 0 1.129-.504 1.09-1.124a17.902 17.902 0 00-3.213-9.193 2.056 2.056 0 00-1.58-.86H14.25M16.5 18.75h-2.25m0-11.177v-.958c0-.568-.422-1.048-.987-1.106a48.554 48.554 0 00-10.026 0 1.106 1.106 0 00-.987 1.106v7.635m12-6.677v6.677m0 4.5v-4.5m0 0h-12',
    'chart' => 'M3 13.125C3 12.504 3.504 12 4.125 12h2.25c.621 0 1.125.504 1.125 1.125v6.75C7.5 20.496 6.996 21 6.375 21h-2.25A1.125 1.125 0 013 19.875v-6.75zM9.75 8.625c0-.621.504-1.125 1.125-1.125h2.25c.621 0 1.125.504 1.125 1.125v11.25c0 .621-.504 1.125-1.125 1.125h-2.25a1.125 1.125 0 01-1.125-1.125V8.625zM16.5 4.125c0-.621.504-1.125 1.125-1.125h2.25C20.496 3 21 3.504 21 4.125v15.75c0 .621-.504 1.125-1.125 1.125h-2.25a1.125 1.125 0 01-1.125-1.125V4.125z',
    'list' => 'M8.25 6.75h12M8.25 12h12m-12 5.25h12M3.75 6.75h.007v.008H3.75V6.75zm.375 0a.375.375 0 11-.75 0 .375.375 0 01.75 0zM3.75 12h.007v.008H3.75V12zm.375 0a.375.375 0 11-.75 0 .375.375 0 01.75 0zm-.375 5.25h.007v.008H3.75v-.008zm.375 0a.375.375 0 11-.75 0 .375.375 0 01.75 0z',
    'doc' => 'M19.5 14.25v-2.625a3.375 3.375 0 00-3.375-3.375h-1.5A1.125 1.125 0 0113.5 7.125v-1.5a3.375 3.375 0 00-3.375-3.375H8.25m0 12.75h7.5m-7.5 3H12M10.5 2.25H5.625c-.621 0-1.125.504-1.125 1.125v17.25c0 .621.504 1.125 1.125 1.125h12.75c.621 0 1.125-.504 1.125-1.125V11.25a9 9 0 00-9-9z',
    'archive' => 'M20.25 7.5l-.625 10.632a2.25 2.25 0 01-2.247 2.118H6.622a2.25 2.25 0 01-2.247-2.118L3.75 7.5m6 4.125l2.25 2.25m0 0l2.25 2.25M12 13.875l2.25-2.25M12 13.875l-2.25 2.25M3.375 7.5h17.25c.621 0 1.125-.504 1.125-1.125v-1.5c0-.621-.504-1.125-1.125-1.125H3.375c-.621 0-1.125.504-1.125 1.125v1.5c0 .621.504 1.125 1.125 1.125z',
    'scale' => 'M12 3v17.25m0 0c-1.472 0-2.882.265-4.185.75M12 20.25c1.472 0 2.882.265 4.185.75M18.75 4.97A48.416 48.416 0 0012 4.5c-2.291 0-4.545.16-6.75.47m13.5 0c1.01.143 2.01.317 3 .52m-3-.52l2.62 10.726c.122.499-.106 1.028-.589 1.202a5.988 5.988 0 01-2.031.352 5.988 5.988 0 01-2.031-.352c-.483-.174-.711-.703-.59-1.202L18.75 4.971zm-16.5.52c.99-.203 1.99-.377 3-.52m0 0l2.62 10.726c.122.499-.106 1.028-.589 1.202a5.989 5.989 0 01-2.031.352 5.989 5.989 0 01-2.031-.352c-.483-.174-.711-.703-.59-1.202L5.25 4.971z',
    'search' => 'M21 21l-5.197-5.197m0 0A7.5 7.5 0 105.196 5.196a7.5 7.5 0 0010.607 10.607z',
    'cog' => 'M11.42 15.17L17.25 21A2.652 2.652 0 0021 17.25l-5.877-5.877M11.42 15.17l2.496-3.03c.317-.384.74-.626 1.208-.766M11.42 15.17l-4.655 5.653a2.548 2.548 0 11-3.586-3.586l6.837-5.63m5.108-.233c.55-.164 1.163-.188 1.743-.14a4.5 4.5 0 004.486-6.336l-3.276 3.277a3.004 3.004 0 01-2.25-2.25l3.276-3.276a4.5 4.5 0 00-6.336 4.486c.091 1.076-.071 2.264-.904 2.95l-.102.085',
    'users' => 'M15 19.128a9.38 9.38 0 002.625.372 9.337 9.337 0 004.121-.952 4.125 4.125 0 00-7.533-2.493M15 19.128v-.003c0-1.113-.285-2.16-.786-3.07M15 19.128v.106A12.318 12.318 0 018.624 21c-2.331 0-4.512-.645-6.374-1.766l-.001-.109a6.375 6.375 0 0111.964-3.07M12 6.375a3.375 3.375 0 11-6.75 0 3.375 3.375 0 016.75 0zm8.25 2.25a2.625 2.625 0 11-5.25 0 2.625 2.625 0 015.25 0z',
])
@php($groups = [
    'Stasiun Kerja' => [
        [route('packing.line', \App\Enums\PackingLine::Adm), \App\Enums\PackingLine::Adm->label(), 'box', true, request()->routeIs('packing.index', 'packing.line') && $activeLine === \App\Enums\PackingLine::Adm],
        [route('packing.line', \App\Enums\PackingLine::Tmmin), \App\Enums\PackingLine::Tmmin->label(), 'box', true, request()->routeIs('packing.index', 'packing.line') && $activeLine === \App\Enums\PackingLine::Tmmin],
        [route('packing.line', \App\Enums\PackingLine::Export7l), \App\Enums\PackingLine::Export7l->label(), 'stack', true, request()->routeIs('packing.index', 'packing.line') && $activeLine === \App\Enums\PackingLine::Export7l],
        [route('delivery.index'), \App\Enums\Workstation::Delivery7l->label(), 'truck', true, request()->routeIs('delivery.*')],
        [route('weighing.index'), \App\Enums\Workstation::Weighing->label(), 'scale', true, request()->routeIs('weighing.*')],
    ],
    'Laporan' => [
        [route('summary.index'), 'Summary', 'chart', Gate::allows('view-report'), request()->routeIs('summary.*')],
        [route('report.index'), 'Report Packing', 'list', Gate::allows('view-report'), request()->routeIs('report.*')],
        [route('report-7l.index'), 'Report 7L', 'doc', Gate::allows('view-report'), request()->routeIs('report-7l.*')],
        [route('weighing-report.index'), 'Report Timbang', 'scale', Gate::allows('view-report'), request()->routeIs('weighing-report.*')],
        [route('stock.index'), 'Stok 7L', 'archive', Gate::allows('view-report'), request()->routeIs('stock.*')],
    ],
    'Tracer' => [
        [route('tracking.index'), 'History & Tracer', 'search', Gate::allows('view-report'), request()->routeIs('tracking.*')],
    ],
    'Master Data' => [
        [route('parts.index'), 'Master Part', 'cog', Gate::allows('manage-parts'), request()->routeIs('parts.*')],
        [route('weighing-parts.index'), 'Master Timbangan', 'scale', Gate::allows('manage-parts'), request()->routeIs('weighing-parts.*')],
        [route('delivery-headers.index'), 'Master Header 7L', 'truck', Gate::allows('manage-parts'), request()->routeIs('delivery-headers.*')],
        [route('operators.index'), 'User', 'users', Gate::allows('manage-users'), request()->routeIs('operators.*')],
    ],
])

<aside class="sidebar flex h-full w-60 shrink-0 flex-col border-r border-line bg-panel transition-[width] duration-200">
    <a href="{{ route('packing.index') }}" class="flex h-14 shrink-0 items-center gap-2 border-b border-line px-4">
        <span class="grid size-8 shrink-0 place-items-center rounded bg-scan font-black text-ink">PE</span>
        <span class="sidebar-text min-w-0 leading-tight">
            <span class="block text-sm font-bold">PACKING EXPORT</span>
            <span class="block truncate text-[10px] tracking-widest text-muted">PT SARI TAKAGI ELOK PRODUK</span>
        </span>
    </a>

    <nav class="min-h-0 flex-1 overflow-y-auto px-2 py-3 text-sm">
        @foreach ($groups as $group => $items)
            @php($visibleItems = array_filter($items, fn (array $item): bool => $item[3]))
            @continue($visibleItems === [])
            <p class="sidebar-text mt-3 mb-1 px-3 text-[10px] font-semibold tracking-[0.18em] text-muted uppercase first:mt-0">{{ $group }}</p>
            <div class="sidebar-divider mx-2 my-2 hidden border-t border-line"></div>
            @foreach ($visibleItems as [$url, $label, $icon, $visible, $active])
                <a href="{{ $url }}" title="{{ $label }}"
                   @class([
                       'flex items-center gap-3 rounded-md px-3 py-2 font-medium whitespace-nowrap',
                       'bg-scan/15 text-scan' => $active,
                       'text-slate-300 hover:bg-panel-2 hover:text-white' => ! $active,
                   ])>
                    <svg class="size-5 shrink-0" fill="none" stroke="currentColor" stroke-width="1.6" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="{{ $icons[$icon] }}"/></svg>
                    <span class="sidebar-text truncate">{{ $label }}</span>
                </a>
            @endforeach
        @endforeach
    </nav>

    <button type="button" id="sidebar-toggle" class="flex h-11 shrink-0 items-center gap-3 border-t border-line px-5 text-xs text-muted hover:text-white" title="Ciutkan / lebarkan menu">
        <svg class="sidebar-toggle-icon size-4 shrink-0 transition-transform" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M18.75 19.5l-7.5-7.5 7.5-7.5m-6 15L5.25 12l7.5-7.5"/></svg>
        <span class="sidebar-text">Ciutkan menu</span>
    </button>
</aside>

@push('scripts')
    <script>
        document.getElementById('sidebar-toggle').addEventListener('click', () => {
            const collapsed = document.documentElement.toggleAttribute('data-sidebar-collapsed');
            try {
                localStorage.setItem('sidebar.collapsed', collapsed ? '1' : '0');
            } catch {
                // abaikan
            }
        });
    </script>
@endpush
