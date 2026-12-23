<?php

namespace App\Http\Controllers\Admin;

use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreDosenRequest;
use App\Http\Requests\Admin\UpdateDosenRequest;
use App\Models\User;
use App\Services\DefaultCategoryService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DosenController extends Controller
{
    public function __construct(
        protected DefaultCategoryService $categories
    ) {}

    public function index(Request $request): View
    {
        $search = $request->string('q')->trim()->toString() ?: null;

        $dosen = User::query()
            ->where('role', UserRole::Dosen)
            ->when($search, function ($query, string $search) {
                $query->where(function ($q) use ($search) {
                    $q->where('name', 'like', '%'.$search.'%')
                        ->orWhere('email', 'like', '%'.$search.'%');
                });
            })
            ->withCount('activities')
            ->orderBy('name')
            ->paginate(15)
            ->withQueryString();

        return view('admin.dosen.index', [
            'dosen' => $dosen,
            'search' => $search,
        ]);
    }

    public function create(): View
    {
        return view('admin.dosen.create');
    }

    public function store(StoreDosenRequest $request): RedirectResponse
    {
        $dosen = User::query()->create([
            'name' => $request->validated('name'),
            'email' => $request->validated('email'),
            'password' => $request->validated('password'),
            'role' => UserRole::Dosen,
            'is_admin' => $request->boolean('is_admin'),
            'is_active' => true,
        ]);

        $this->categories->seedFor($dosen);

        return redirect()
            ->route('admin.dosen.index')
            ->with('success', 'Akun dosen berhasil dibuat.');
    }

    public function edit(User $dosen): View
    {
        $this->ensureDosen($dosen);

        return view('admin.dosen.edit', [
            'dosen' => $dosen,
        ]);
    }

    public function update(UpdateDosenRequest $request, User $dosen): RedirectResponse
    {
        $this->ensureDosen($dosen);

        $data = [
            'name' => $request->validated('name'),
            'email' => $request->validated('email'),
            'is_active' => $request->boolean('is_active'),
            'is_admin' => $request->boolean('is_admin'),
        ];

        if (filled($request->validated('password'))) {
            $data['password'] = $request->validated('password');
        }

        $dosen->update($data);

        return redirect()
            ->route('admin.dosen.index')
            ->with('success', 'Akun dosen berhasil diperbarui.');
    }

    public function toggle(User $dosen): RedirectResponse
    {
        $this->ensureDosen($dosen);

        $dosen->update([
            'is_active' => ! $dosen->is_active,
        ]);

        $status = $dosen->is_active ? 'diaktifkan' : 'dinonaktifkan';

        return back()->with('success', "Akun dosen berhasil {$status}.");
    }

    public function destroy(User $dosen): RedirectResponse
    {
        $this->ensureDosen($dosen);

        if ($dosen->id === auth()->id()) {
            return back()->with('error', 'Anda tidak dapat menghapus akun Anda sendiri.');
        }

        $dosen->delete();

        return redirect()
            ->route('admin.dosen.index')
            ->with('success', 'Akun dosen berhasil dihapus.');
    }

    protected function ensureDosen(User $dosen): void
    {
        if (! $dosen->isDosen()) {
            abort(404);
        }
    }
}
