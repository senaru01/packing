<?php

namespace App\Http\Controllers;

use App\Enums\PackingLine;
use App\Http\Requests\PartRequest;
use App\Models\Part;
use App\Services\PartImageStore;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

/**
 * Pengganti FormRegist + sheet "D40L" (ADM) / "CEVD" (TMMIN) / "Data Keypoint".
 */
class PartController extends Controller
{
    public function __construct(private PartImageStore $images) {}

    public function index(Request $request): View
    {
        $search = $request->string('search')->trim()->toString();
        $line = PackingLine::tryFrom($request->string('line')->toString()) ?? PackingLine::Adm;

        return view('parts.index', [
            'search' => $search,
            'line' => $line,
            'lineCounts' => Part::query()->selectRaw('line, count(*) as total')->groupBy('line')->pluck('total', 'line'),
            'parts' => Part::query()
                ->forLine($line)
                ->withCount('keypoints')
                ->when($search, fn ($query) => $query->where(fn ($query) => $query
                    ->where('part_no', 'like', "%{$search}%")
                    ->orWhere('kanban_code', 'like', "%{$search}%")
                    ->orWhere('part_name', 'like', "%{$search}%")
                    ->orWhere('unique_step', 'like', "%{$search}%")))
                ->orderByDesc('is_active')
                ->orderBy('part_no')
                ->paginate(25)
                ->withQueryString(),
        ]);
    }

    public function create(Request $request): View
    {
        $line = PackingLine::tryFrom($request->string('line')->toString()) ?? PackingLine::Adm;

        return view('parts.form', ['part' => new Part([
            'line' => $line, 'adm_code' => '-00-KZ', 'customer' => $line->customer(), 'unique_no' => '-',
            'is_active' => true, 'cycle_time_seconds' => 0, 'tag_count' => 0,
        ])]);
    }

    public function store(PartRequest $request): RedirectResponse
    {
        $part = DB::transaction(function () use ($request): Part {
            $part = Part::create($this->attributes($request));
            $this->syncImagesAndKeypoints($request, $part);

            return $part;
        });

        return redirect()->route('parts.index', ['line' => $part->line])->with('success', "Part {$part->part_no} berhasil didaftarkan.");
    }

    public function edit(Part $part): View
    {
        return view('parts.form', ['part' => $part->load('keypoints')]);
    }

    public function update(PartRequest $request, Part $part): RedirectResponse
    {
        DB::transaction(function () use ($request, $part): void {
            $part->update($this->attributes($request));
            $this->syncImagesAndKeypoints($request, $part);
        });

        return redirect()->route('parts.index', ['line' => $part->line])->with('success', "Part {$part->part_no} berhasil diperbarui.");
    }

    public function destroy(Part $part): RedirectResponse
    {
        $part->update(['is_active' => false]);

        return redirect()->route('parts.index', ['line' => $part->line])->with('success', "Part {$part->part_no} dinonaktifkan.");
    }

    /**
     * @return array<string, mixed>
     */
    private function attributes(PartRequest $request): array
    {
        return Arr::except($request->validated(), ['illustration_file', 'keypoints']);
    }

    private function syncImagesAndKeypoints(PartRequest $request, Part $part): void
    {
        if ($request->hasFile('illustration_file')) {
            $this->images->delete($part->illustration);
            $part->update(['illustration' => $this->images->store($request->file('illustration_file'), $part->part_no.'-A')]);
        }

        $existing = $part->keypoints()->get()->keyBy('sequence');

        foreach (array_values($request->validated('keypoints', [])) as $index => $input) {
            $sequence = $index + 1;
            $keypoint = $existing->get($sequence);
            $image = $keypoint?->image;

            if (! empty($input['remove_image'])) {
                $this->images->delete($image);
                $image = null;
            }

            if ($request->hasFile("keypoints.{$index}.image_file")) {
                $this->images->delete($image);
                $image = $this->images->store($request->file("keypoints.{$index}.image_file"), $part->part_no.'-'.chr(65 + $sequence));
            }

            $values = [
                'material' => $input['material'] ?? null,
                'packing_type' => $input['packing_type'] ?? null,
                'qty' => $input['qty'] ?? null,
                'image' => $image,
            ];

            if (blank($values['material']) && blank($values['packing_type']) && blank($values['image'])) {
                $keypoint?->delete();

                continue;
            }

            $part->keypoints()->updateOrCreate(['sequence' => $sequence], $values);
        }
    }
}
