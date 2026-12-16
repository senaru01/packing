<?php

namespace App\Http\Controllers;

use App\Enums\Role;
use App\Http\Requests\OperatorRequest;
use App\Models\User;
use App\Services\PartImageStore;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Arr;
use Illuminate\View\View;

class OperatorController extends Controller
{
    public function __construct(private PartImageStore $images) {}

    public function index(): View
    {
        return view('operators.index', [
            'operators' => User::query()->orderBy('name')->get(),
        ]);
    }

    public function create(): View
    {
        return view('operators.form', ['operator' => new User(['role' => Role::Operator, 'is_active' => true]), 'roles' => Role::cases()]);
    }

    public function store(OperatorRequest $request): RedirectResponse
    {
        $operator = User::create($this->attributes($request));

        return redirect()->route('operators.index')->with('success', "Operator {$operator->name} ditambahkan.");
    }

    public function edit(User $operator): View
    {
        return view('operators.form', ['operator' => $operator, 'roles' => Role::cases()]);
    }

    public function update(OperatorRequest $request, User $operator): RedirectResponse
    {
        $attributes = $this->attributes($request, $operator);
        $operator->update($attributes);

        return redirect()->route('operators.index')->with('success', "Operator {$operator->name} diperbarui.");
    }

    /**
     * @return array<string, mixed>
     */
    private function attributes(OperatorRequest $request, ?User $operator = null): array
    {
        $attributes = Arr::except($request->validated(), ['photo_file', 'pin']);

        if (filled($request->validated('pin'))) {
            $attributes['pin'] = $request->validated('pin');
        }

        if ($attributes['role'] === Role::Operator->value) {
            $attributes['pin'] = null;
        }

        if ($request->hasFile('photo_file')) {
            $this->images->delete($operator?->photo);
            $attributes['photo'] = $this->images->store($request->file('photo_file'), 'operator-'.$attributes['nik']);
        }

        return $attributes;
    }
}
