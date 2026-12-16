<?php

namespace App\Http\Controllers;

use App\Http\Requests\WeighingPartRequest;
use App\Models\WeighingPart;
use App\Services\PartImageStore;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\View\View;

/**
 * Master Timbangan TMMIN (pengganti sheet "Database" Form Timbangan Ekport): standar berat per kode kanban.
 */
class WeighingPartController extends Controller
{
    public function __construct(private PartImageStore $images) {}

    public function index(Request $request): View
    {
        $search = $request->string('search')->trim()->toString();

        return view('weighing-parts.index', [
            'search' => $search,
            'parts' => WeighingPart::query()
                ->when($search, fn ($query) => $query->where(fn ($query) => $query
                    ->where('part_no', 'like', "%{$search}%")
                    ->orWhere('kanban_code', 'like', "%{$search}%")
                    ->orWhere('part_name', 'like', "%{$search}%")))
                ->orderByDesc('is_active')
                ->orderBy('part_no')
                ->paginate(50)
                ->withQueryString(),
        ]);
    }

    public function create(): View
    {
        return view('weighing-parts.form', ['part' => new WeighingPart(['is_active' => true])]);
    }

    public function store(WeighingPartRequest $request): RedirectResponse
    {
        $part = WeighingPart::create($this->attributes($request));
        $this->syncImage($request, $part);

        return redirect()->route('weighing-parts.index')->with('success', "Standar timbang {$part->part_no} ({$part->kanban_code}) berhasil didaftarkan.");
    }

    public function edit(WeighingPart $weighingPart): View
    {
        return view('weighing-parts.form', ['part' => $weighingPart]);
    }

    public function update(WeighingPartRequest $request, WeighingPart $weighingPart): RedirectResponse
    {
        $weighingPart->update($this->attributes($request));
        $this->syncImage($request, $weighingPart);

        return redirect()->route('weighing-parts.index')->with('success', "Standar timbang {$weighingPart->part_no} berhasil diperbarui.");
    }

    /**
     * @return array<string, mixed>
     */
    private function attributes(WeighingPartRequest $request): array
    {
        return Arr::except($request->validated(), ['image_file', 'remove_image']);
    }

    private function syncImage(WeighingPartRequest $request, WeighingPart $part): void
    {
        if ($request->boolean('remove_image') || $request->hasFile('image_file')) {
            $this->images->delete($part->image);
            $part->update(['image' => null]);
        }

        if ($request->hasFile('image_file')) {
            $part->update(['image' => $this->images->store($request->file('image_file'), 'timbang-'.$part->part_no)]);
        }
    }
}
