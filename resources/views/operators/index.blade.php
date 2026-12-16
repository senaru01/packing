<x-layouts.app title="User">
    <div class="mb-5 flex items-end justify-between">
        <div>
            <h1 class="text-2xl font-bold">User</h1>
            <p class="text-sm text-muted">Login cukup NIK. Admin / Super Admin punya PIN untuk membuka kunci abnormal.</p>
        </div>
        <a href="{{ route('operators.create') }}" class="btn-primary">+ Tambah User</a>
    </div>

    <div class="panel overflow-hidden">
        <table class="table-grid">
            <thead><tr><th>User</th><th>Level</th><th>PIN</th><th>Login Terakhir</th><th>Status</th><th></th></tr></thead>
            <tbody>
                @foreach ($operators as $operator)
                    <tr class="hover:bg-panel-2">
                        <td><x-operator-chip :user="$operator" /></td>
                        <td>{{ $operator->role->label() }}</td>
                        <td class="text-xs text-muted">{{ $operator->pin ? 'Sudah diset' : '—' }}</td>
                        <td class="font-mono text-xs">{{ $operator->last_login_at?->format('d/m/Y H:i') ?? '—' }}</td>
                        <td><span @class(['badge', 'status-ok' => $operator->is_active, 'status-mismatch' => ! $operator->is_active])>{{ $operator->is_active ? 'Aktif' : 'Nonaktif' }}</span></td>
                        <td><a href="{{ route('operators.edit', $operator) }}" class="text-sm font-semibold text-scan hover:underline">Edit</a></td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</x-layouts.app>
