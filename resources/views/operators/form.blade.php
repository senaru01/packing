<x-layouts.app :title="$operator->exists ? 'Edit User' : 'Tambah User'">
    <div class="mx-auto max-w-xl">
        <div class="mb-5 flex items-center justify-between">
            <h1 class="text-2xl font-bold">{{ $operator->exists ? 'Edit '.$operator->name : 'Tambah User' }}</h1>
            <a href="{{ route('operators.index') }}" class="btn-ghost">Kembali</a>
        </div>

        <form method="POST" enctype="multipart/form-data"
              action="{{ $operator->exists ? route('operators.update', $operator) : route('operators.store') }}" class="panel space-y-4 p-5">
            @csrf
            @if ($operator->exists) @method('PUT') @endif

            <div class="grid grid-cols-3 gap-4">
                <div>
                    <label class="field-label">NIK</label>
                    <input name="nik" value="{{ old('nik', $operator->nik) }}" class="input font-mono" required>
                    @error('nik')<p class="mt-1 text-xs text-red-400">{{ $message }}</p>@enderror
                </div>
                <div class="col-span-2">
                    <label class="field-label">Nama (tercetak di label)</label>
                    <input name="name" value="{{ old('name', $operator->name) }}" class="input" required>
                    @error('name')<p class="mt-1 text-xs text-red-400">{{ $message }}</p>@enderror
                </div>
            </div>

            <div class="grid grid-cols-2 gap-4">
                <div>
                    <label class="field-label">Level Akses</label>
                    <select name="role" class="input">
                        @foreach ($roles as $role)
                            <option value="{{ $role->value }}" @selected(old('role', $operator->role?->value) === $role->value)>{{ $role->label() }}</option>
                        @endforeach
                    </select>
                    @error('role')<p class="mt-1 text-xs text-red-400">{{ $message }}</p>@enderror
                </div>
                <div>
                    <label class="field-label">PIN (Admin / Super Admin)</label>
                    <input name="pin" type="password" inputmode="numeric" class="input font-mono" placeholder="{{ $operator->pin ? 'Kosongkan jika tidak diubah' : '4–8 digit' }}">
                    @error('pin')<p class="mt-1 text-xs text-red-400">{{ $message }}</p>@enderror
                </div>
            </div>

            <div class="rounded-md border border-line bg-ink/50 p-3 text-xs text-muted">
                <p><b class="text-slate-200">Operator</b> — menu Packing saja.</p>
                <p><b class="text-slate-200">Admin</b> — Packing, Master Part, Report, buka kunci abnormal.</p>
                <p><b class="text-slate-200">Super Admin</b> — semua menu termasuk kelola User.</p>
            </div>

            <div>
                <label class="field-label">Foto</label>
                <div class="flex items-center gap-3">
                    <x-operator-chip :user="$operator" size="lg" class="{{ $operator->exists ? '' : 'hidden' }}" />
                    <input type="file" name="photo_file" accept="image/*" class="text-sm file:mr-2 file:rounded file:border-0 file:bg-panel-2 file:px-3 file:py-1.5 file:text-slate-200">
                </div>
            </div>

            <label class="flex items-center gap-2 text-sm">
                <input type="hidden" name="is_active" value="0">
                <input type="checkbox" name="is_active" value="1" class="size-4 accent-amber-400" @checked(old('is_active', $operator->is_active))>
                @error('is_active')<span class="text-xs text-red-400">{{ $message }}</span>@enderror
                Aktif (bisa login)
            </label>

            <button class="btn-primary w-full py-3">Simpan</button>
        </form>
    </div>
</x-layouts.app>
