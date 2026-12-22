<?php

namespace App\Http\Controllers;

use App\Models\Branch;
use App\Models\BudgetSetting;
use App\Models\User;
use App\Services\BudgetControlService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class BranchController extends Controller
{
    public function __construct(private BudgetControlService $budget)
    {
    }

    private function ensureSuperadmin(Request $request): void
    {
        if (!$request->user() || !$request->user()->isSuperadmin()) {
            abort(403, 'Akses khusus Superadmin.');
        }
    }

    private function viewScope(Request $request): ?string
    {
        return $request->header('X-Active-Branch') ?: $request->query('branch_id');
    }

    public function storeBranch(Request $request): JsonResponse
    {
        $this->ensureSuperadmin($request);

        $data = $request->validate([
            'code' => ['required', 'string', 'max:30', 'regex:/^[A-Za-z0-9_-]+$/', 'unique:branches,code'],
            'name' => ['required', 'string', 'max:120'],
            'address' => ['nullable', 'string', 'max:255'],
            'phone' => ['nullable', 'string', 'max:50'],
            'globalLimit' => ['nullable', 'numeric', 'min:0'],
            'isActive' => ['nullable', 'boolean'],
            'username' => ['required', 'string', 'max:80', 'regex:/^[A-Za-z0-9._-]+$/', 'unique:users,username'],
            'password' => ['required', 'string', 'min:6'],
            'picName' => ['nullable', 'string', 'max:120'],
        ], [
            'code.unique' => 'Kode cabang sudah digunakan.',
            'code.regex' => 'Kode cabang hanya boleh huruf, angka, garis bawah, atau strip.',
            'username.unique' => 'Username cabang sudah digunakan.',
            'username.regex' => 'Username hanya boleh huruf, angka, titik, garis bawah, atau strip (tanpa spasi).',
            'password.min' => 'Password cabang minimal 6 karakter.',
        ]);

        $branch = DB::transaction(function () use ($data) {
            $code = strtoupper(trim($data['code']));
            $name = trim($data['name']);
            $username = strtolower(trim($data['username']));

            $branch = Branch::create([
                'code' => $code,
                'name' => $name,
                'address' => trim((string) ($data['address'] ?? '')) ?: null,
                'phone' => trim((string) ($data['phone'] ?? '')) ?: null,
                'is_active' => array_key_exists('isActive', $data) ? (bool) $data['isActive'] : true,
            ]);

            BudgetSetting::forBranch($branch->id)->update([
                'global_limit' => (int) round($data['globalLimit'] ?? 50000000),
                'global_limit_mode' => 'auto_sum',
            ]);

            User::create([
                'name' => trim((string) ($data['picName'] ?? '')) ?: "Admin {$name}",
                'username' => $username,
                'email' => "{$username}@snaprint.local",
                'password' => $data['password'],
                'role' => User::ROLE_BRANCH_ADMIN,
                'branch_id' => $branch->id,
                'is_active' => true,
            ]);

            return $branch;
        });

        return response()->json([
            'message' => "Cabang {$branch->name} & akun username '" . strtolower(trim($data['username'])) . "' berhasil dibuat.",
            'branchId' => (string) $branch->id,
            'state' => $this->budget->getBootstrapStateForUser($request->user(), $this->viewScope($request)),
        ], 201);
    }

    public function updateBranch(Request $request, Branch $branch): JsonResponse
    {
        $this->ensureSuperadmin($request);

        $data = $request->validate([
            'code' => ['required', 'string', 'max:30', 'regex:/^[A-Za-z0-9_-]+$/', Rule::unique('branches', 'code')->ignore($branch->id)],
            'name' => ['required', 'string', 'max:120'],
            'address' => ['nullable', 'string', 'max:255'],
            'phone' => ['nullable', 'string', 'max:50'],
            'globalLimit' => ['nullable', 'numeric', 'min:0'],
            'isActive' => ['nullable', 'boolean'],
        ]);

        DB::transaction(function () use ($branch, $data) {
            $branch->update([
                'code' => strtoupper(trim($data['code'])),
                'name' => trim($data['name']),
                'address' => trim((string) ($data['address'] ?? '')) ?: null,
                'phone' => trim((string) ($data['phone'] ?? '')) ?: null,
                'is_active' => array_key_exists('isActive', $data) ? (bool) $data['isActive'] : $branch->is_active,
            ]);

            if (isset($data['globalLimit'])) {
                BudgetSetting::forBranch($branch->id)->update([
                    'global_limit' => (int) round($data['globalLimit']),
                ]);
            }
        });

        return response()->json([
            'message' => "Data cabang {$branch->name} berhasil diperbarui.",
            'state' => $this->budget->getBootstrapStateForUser($request->user(), $this->viewScope($request)),
        ]);
    }

    public function destroyBranch(Request $request, Branch $branch): JsonResponse
    {
        $this->ensureSuperadmin($request);

        if (Branch::count() <= 1) {
            return response()->json([
                'message' => 'Minimal harus ada 1 cabang aktif di dalam sistem.',
            ], 422);
        }

        if ($branch->transactions()->exists()) {
            return response()->json([
                'message' => 'Cabang ini masih memiliki riwayat transaksi PO sehingga tidak dapat dihapus. Nonaktifkan cabang jika sudah tidak beroperasi.',
            ], 422);
        }

        $branchName = $branch->name;
        $wasActiveView = $this->viewScope($request) === (string) $branch->id;

        DB::transaction(function () use ($branch) {
            $branch->users()->where('role', '!=', User::ROLE_SUPERADMIN)->delete();
            $branch->suppliers()->delete();
            $branch->budgetSetting()->delete();
            $branch->delete();
        });

        $nextScope = $wasActiveView ? 'ALL' : $this->viewScope($request);

        return response()->json([
            'message' => "Cabang {$branchName} berhasil dihapus.",
            'state' => $this->budget->getBootstrapStateForUser($request->user(), $nextScope),
        ]);
    }

    public function storeUser(Request $request): JsonResponse
    {
        $this->ensureSuperadmin($request);

        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'username' => ['required', 'string', 'max:80', 'regex:/^[A-Za-z0-9._-]+$/', 'unique:users,username'],
            'password' => ['required', 'string', 'min:6'],
            'role' => ['required', Rule::in([User::ROLE_SUPERADMIN, User::ROLE_BRANCH_ADMIN])],
            'branchId' => ['nullable', 'integer', 'exists:branches,id'],
            'isActive' => ['nullable', 'boolean'],
        ], [
            'username.unique' => 'Username sudah digunakan oleh akun lain.',
            'username.regex' => 'Username hanya boleh huruf, angka, titik, garis bawah, atau strip (tanpa spasi).',
            'password.min' => 'Password minimal 6 karakter.',
        ]);

        if ($data['role'] === User::ROLE_BRANCH_ADMIN && empty($data['branchId'])) {
            return response()->json([
                'message' => 'Pilih cabang untuk akun Admin Cabang.',
            ], 422);
        }

        $username = strtolower(trim($data['username']));
        $email = "{$username}@snaprint.local";
        if (User::where('email', $email)->exists()) {
            $email = "{$username}." . time() . "@snaprint.local";
        }

        User::create([
            'name' => trim($data['name']),
            'username' => $username,
            'email' => $email,
            'password' => $data['password'],
            'role' => $data['role'],
            'branch_id' => $data['role'] === User::ROLE_SUPERADMIN ? null : (int) $data['branchId'],
            'is_active' => array_key_exists('isActive', $data) ? (bool) $data['isActive'] : true,
        ]);

        return response()->json([
            'message' => "Akun username '{$username}' berhasil dibuat.",
            'state' => $this->budget->getBootstrapStateForUser($request->user(), $this->viewScope($request)),
        ], 201);
    }

    public function updateUser(Request $request, User $user): JsonResponse
    {
        $this->ensureSuperadmin($request);

        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'username' => ['required', 'string', 'max:80', 'regex:/^[A-Za-z0-9._-]+$/', Rule::unique('users', 'username')->ignore($user->id)],
            'password' => ['nullable', 'string', 'min:6'],
            'role' => ['required', Rule::in([User::ROLE_SUPERADMIN, User::ROLE_BRANCH_ADMIN])],
            'branchId' => ['nullable', 'integer', 'exists:branches,id'],
            'isActive' => ['nullable', 'boolean'],
        ], [
            'username.unique' => 'Username sudah digunakan oleh akun lain.',
            'username.regex' => 'Username hanya boleh huruf, angka, titik, garis bawah, atau strip (tanpa spasi).',
            'password.min' => 'Password baru minimal 6 karakter.',
        ]);

        $newIsActive = array_key_exists('isActive', $data) ? (bool) $data['isActive'] : $user->is_active;

        if ($user->id === $request->user()->id && !$newIsActive) {
            return response()->json(['message' => 'Anda tidak dapat menonaktifkan akun Anda sendiri.'], 422);
        }

        if ($user->isSuperadmin() && ($data['role'] !== User::ROLE_SUPERADMIN || !$newIsActive)) {
            $otherSuperadmins = User::where('role', User::ROLE_SUPERADMIN)
                ->where('is_active', true)
                ->where('id', '!=', $user->id)
                ->count();
            if ($otherSuperadmins === 0) {
                return response()->json(['message' => 'Minimal harus ada 1 akun Superadmin aktif.'], 422);
            }
        }

        if ($data['role'] === User::ROLE_BRANCH_ADMIN && empty($data['branchId'])) {
            return response()->json(['message' => 'Pilih cabang untuk akun Admin Cabang.'], 422);
        }

        $username = strtolower(trim($data['username']));
        $fields = [
            'name' => trim($data['name']),
            'username' => $username,
            'role' => $data['role'],
            'branch_id' => $data['role'] === User::ROLE_SUPERADMIN ? null : (int) $data['branchId'],
            'is_active' => $newIsActive,
        ];

        if (!empty($data['password'])) {
            $fields['password'] = $data['password'];
        }

        $user->update($fields);

        return response()->json([
            'message' => "Akun '{$username}' berhasil diperbarui.",
            'state' => $this->budget->getBootstrapStateForUser($request->user(), $this->viewScope($request)),
        ]);
    }

    public function destroyUser(Request $request, User $user): JsonResponse
    {
        $this->ensureSuperadmin($request);

        if ($user->id === $request->user()->id) {
            return response()->json(['message' => 'Anda tidak dapat menghapus akun yang sedang login.'], 422);
        }

        if ($user->isSuperadmin()) {
            $otherSuperadmins = User::where('role', User::ROLE_SUPERADMIN)
                ->where('is_active', true)
                ->where('id', '!=', $user->id)
                ->count();
            if ($otherSuperadmins === 0) {
                return response()->json(['message' => 'Minimal harus ada 1 akun Superadmin aktif.'], 422);
            }
        }

        $username = $user->username;
        $user->delete();

        return response()->json([
            'message' => "Akun '{$username}' berhasil dihapus.",
            'state' => $this->budget->getBootstrapStateForUser($request->user(), $this->viewScope($request)),
        ]);
    }
}
