<x-layouts.app :title="$header->exists ? 'Edit Header '.$header->box_no : 'Tambah Master Header'">
    <div class="mb-5 flex items-center justify-between">
        <div>
            <h1 class="text-2xl font-bold">{{ $header->exists ? 'Edit Master Header '.$header->caption() : 'Tambah Master Header 7L' }}</h1>
            <p class="text-sm text-muted">Barcode header: 5007-1-<b>Destination</b>-lot-<b>Case</b>-<b>Box No</b>.</p>
        </div>
        <a href="{{ route('delivery-headers.index') }}" class="btn-ghost">Kembali</a>
    </div>

    @if ($errors->any())
        <div class="mb-4 rounded-md border border-ng/50 bg-ng/10 px-4 py-3 text-sm text-red-300">
            <ul class="list-inside list-disc">@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
        </div>
    @endif

    <form method="POST" action="{{ $header->exists ? route('delivery-headers.update', $header) : route('delivery-headers.store') }}" class="grid gap-5 lg:grid-cols-3">
        @csrf
        @if ($header->exists) @method('PUT') @endif

        <div class="panel space-y-4 p-5 lg:col-span-2">
            <div class="grid grid-cols-3 gap-4">
                @foreach ([['destination', 'Destination', '811C'], ['case_code', 'Case Code', 'C4'], ['box_no', 'Box No', '108']] as [$name, $caption, $placeholder])
                    <div>
                        <label class="field-label">{{ $caption }}</label>
                        <input name="{{ $name }}" value="{{ old($name, $header->$name) }}" placeholder="{{ $placeholder }}" class="input font-mono uppercase" required>
                    </div>
                @endforeach
            </div>

            <div>
                <label class="field-label">Part di dalam header</label>
                @php($partsText = $header->parts->map(fn ($part) => trim($part->part_no.' | '.$part->part_name, ' |'))->implode("\n"))
                <textarea name="parts_text" rows="6" class="input font-mono" placeholder="68945-0K060-00 | BRACKET BACK DOOR DAMPER STAY UPR">{{ old('parts_text', $partsText) }}</textarea>
                <p class="mt-1 text-xs text-muted">1 baris = 1 part: <code class="text-scan">PART NO | PART NAME</code> (nama boleh kosong). Part no dicocokkan 10 karakter pertama, jadi 82715-0K461-00 cocok dengan master part 82715-0K461.</p>
            </div>

            <div>
                <label class="field-label">Catatan</label>
                <input name="note" value="{{ old('note', $header->note) }}" class="input" placeholder="mis. sementara OR, menunggu keputusan customer">
            </div>
        </div>

        <div class="space-y-5">
            <div class="panel space-y-2 p-5">
                <p class="field-label">Rule header lengkap</p>
                @foreach (\App\Enums\HeaderMatchRule::cases() as $rule)
                    <label class="flex cursor-pointer items-start gap-2 rounded-md border border-line bg-panel-2 px-4 py-2 text-sm has-checked:border-scan has-checked:text-scan">
                        <input type="radio" name="match_rule" value="{{ $rule->value }}" class="mt-1 accent-amber-400" @checked(old('match_rule', $header->match_rule?->value) === $rule->value)>
                        <span>
                            <b>{{ $rule->label() }}</b><br>
                            <span class="text-xs text-muted">{{ $rule === \App\Enums\HeaderMatchRule::All ? 'Semua part wajib OK, masing-masing 1 kanban child.' : 'Cukup 1 kanban child dari salah satu part.' }}</span>
                        </span>
                    </label>
                @endforeach
            </div>

            <div class="panel p-5">
                <label class="flex items-center gap-2 text-sm">
                    <input type="hidden" name="is_active" value="0">
                    <input type="checkbox" name="is_active" value="1" class="size-4 accent-amber-400" @checked(old('is_active', $header->is_active))>
                    Header aktif (bisa discan)
                </label>
                <button class="btn-primary mt-4 w-full py-3">Simpan</button>
            </div>
        </div>
    </form>
</x-layouts.app>
