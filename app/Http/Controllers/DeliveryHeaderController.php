<?php

namespace App\Http\Controllers;

use App\Enums\HeaderMatchRule;
use App\Http\Requests\DeliveryHeaderRequest;
use App\Models\DeliveryHeader;
use App\Models\Setting;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

/**
 * Master Header 7L: part apa saja yang ada di tiap kanban header (destination + case code + box no).
 */
class DeliveryHeaderController extends Controller
{
    public function index(Request $request): View
    {
        $search = mb_strtoupper(trim((string) $request->query('search')));

        $headers = DeliveryHeader::query()
            ->with('parts')
            ->when($search !== '', fn ($query) => $query->where(fn ($query) => $query
                ->where('box_no', 'like', "%{$search}%")
                ->orWhere('destination', 'like', "%{$search}%")
                ->orWhereHas('parts', fn ($query) => $query->where('part_no', 'like', "%{$search}%"))))
            ->orderBy('destination')
            ->orderBy('case_code')
            ->orderBy('box_no')
            ->paginate(50)
            ->withQueryString();

        return view('delivery-headers.index', [
            'headers' => $headers,
            'search' => $search,
            'minCheckSeconds' => Setting::deliveryMinCheckSeconds(),
        ]);
    }

    /**
     * Jeda minimal scan kanban child → label stok (operator wajib cek part dengan ilustrasi dulu).
     */
    public function updateSettings(Request $request): RedirectResponse
    {
        $validated = $request->validate(
            ['min_check_seconds' => ['required', 'integer', 'min:0', 'max:60']],
            ['min_check_seconds.*' => 'Jeda cek ilustrasi harus angka 0–60 detik.'],
        );

        Setting::setDeliveryMinCheckSeconds((int) $validated['min_check_seconds']);

        return redirect()->route('delivery-headers.index')->with('success', "Jeda cek ilustrasi Delivery 7L diubah jadi {$validated['min_check_seconds']} detik.");
    }

    public function create(): View
    {
        return view('delivery-headers.form', ['header' => new DeliveryHeader([
            'match_rule' => HeaderMatchRule::All,
            'is_active' => true,
        ])]);
    }

    public function store(DeliveryHeaderRequest $request): RedirectResponse
    {
        $header = DB::transaction(function () use ($request): DeliveryHeader {
            $header = DeliveryHeader::create(Arr::except($request->validated(), 'parts'));
            $header->parts()->createMany($request->validated('parts'));

            return $header;
        });

        return redirect()->route('delivery-headers.index')->with('success', "Master Header {$header->caption()} berhasil didaftarkan.");
    }

    public function edit(DeliveryHeader $deliveryHeader): View
    {
        return view('delivery-headers.form', ['header' => $deliveryHeader->load('parts')]);
    }

    public function update(DeliveryHeaderRequest $request, DeliveryHeader $deliveryHeader): RedirectResponse
    {
        DB::transaction(function () use ($request, $deliveryHeader): void {
            $deliveryHeader->update(Arr::except($request->validated(), 'parts'));
            $deliveryHeader->parts()->delete();
            $deliveryHeader->parts()->createMany($request->validated('parts'));
        });

        return redirect()->route('delivery-headers.index')->with('success', "Master Header {$deliveryHeader->caption()} berhasil diperbarui.");
    }
}
