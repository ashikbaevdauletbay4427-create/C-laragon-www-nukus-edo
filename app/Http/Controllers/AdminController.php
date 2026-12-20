<?php

namespace App\Http\Controllers;

use App\Models\Department;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;

class AdminController extends Controller
{
    private function ensureAdmin(): void
    {
        abort_unless(auth()->user()?->role === 'admin', 403, 'Bu bo‘limga faqat administrator kira oladi.');
    }

    public function index()
    {
        $this->ensureAdmin();

        $departments = Department::withCount('users')->orderBy('name')->get();
        $users = User::with('department')->latest()->get();

        return view('admin.users', compact('departments', 'users'));
    }

    public function storeDepartment(Request $request)
    {
        $this->ensureAdmin();

        $data = $request->validate([
            'name' => 'required|string|max:180|unique:departments,name',
            'code' => 'nullable|string|max:32',
        ]);

        Department::create([
            'name' => $data['name'],
            'code' => $data['code'] ?? strtoupper(substr(preg_replace('/[^A-Za-z]/', '', $data['name']), 0, 4)),
            'is_active' => true,
        ]);

        return back()->with('success', 'Yangi bo‘lim yaratildi.');
    }

    public function updateDepartment(Request $request, Department $department)
    {
        $this->ensureAdmin();

        $data = $request->validate([
            'name' => ['required', 'string', 'max:180', Rule::unique('departments', 'name')->ignore($department->id)],
            'code' => ['nullable', 'string', 'max:32'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        $department->update([
            'name' => $data['name'],
            'code' => $data['code'] ?? $department->code,
            'is_active' => $request->boolean('is_active', true),
        ]);

        return back()->with('success', 'Bo‘lim yangilandi.');
    }

    public function destroyDepartment(Department $department)
    {
        $this->ensureAdmin();

        if ($department->users()->exists()) {
            return back()->withErrors(['department' => 'Avval ushbu bo‘limdagi xodimlarni boshqa bo‘limga o‘tkazing.']);
        }

        $department->delete();

        return back()->with('success', 'Bo‘lim o‘chirildi.');
    }

    public function storeUser(Request $request)
    {
        $this->ensureAdmin();

        $data = $request->validate([
            'name' => 'required|string|max:150',
            'email' => 'required|email|unique:users,email',
            'password' => 'required|string|min:6',
            'department_id' => 'required|exists:departments,id',
            'role' => 'required|in:admin,director,deputy_director,head,staff',
            'position' => 'nullable|string|max:150',
        ]);

        User::create([
            'name' => $data['name'],
            'email' => $data['email'],
            'password' => Hash::make($data['password']),
            'department_id' => $data['department_id'],
            'role' => $data['role'],
            'position' => $data['position'] ?? 'Mutaxassis',
        ]);

        return back()->with('success', 'Xodim uchun login va parol yaratildi.');
    }

    public function updateUser(Request $request, User $user)
    {
        $this->ensureAdmin();

        $data = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'email' => ['required', 'email', Rule::unique('users', 'email')->ignore($user->id)],
            'password' => ['nullable', 'string', 'min:6'],
            'department_id' => ['required', 'exists:departments,id'],
            'role' => ['required', 'in:admin,director,deputy_director,head,staff'],
            'position' => ['nullable', 'string', 'max:150'],
        ]);

        $payload = [
            'name' => $data['name'],
            'email' => $data['email'],
            'department_id' => $data['department_id'],
            'role' => $data['role'],
            'position' => $data['position'] ?? $user->position,
        ];

        if (!empty($data['password'])) {
            $payload['password'] = Hash::make($data['password']);
        }

        $user->update($payload);

        return back()->with('success', 'Xodim ma’lumotlari yangilandi.');
    }

    public function destroyUser(User $user)
    {
        $this->ensureAdmin();

        if (auth()->id() === $user->id) {
            return back()->withErrors(['user' => 'O‘zingizning joriy hisobingizni o‘chira olmaysiz.']);
        }

        $user->delete();

        return back()->with('success', 'Xodim o‘chirildi.');
    }
}