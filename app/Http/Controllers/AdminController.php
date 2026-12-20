<?php

namespace App\Http\Controllers;

use App\Models\Department;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

class AdminController extends Controller
{
    public function index()
    {
        $departments = Department::withCount('users')->orderBy('name')->get();
        $users = User::with('department')->latest()->get();

        return view('admin.users', compact('departments', 'users'));
    }

    public function storeDepartment(Request $request)
    {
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

    public function storeUser(Request $request)
    {
        $data = $request->validate([
            'name' => 'required|string|max:150',
            'email' => 'required|email|unique:users,email',
            'password' => 'required|string|min:6',
            'department_id' => 'required|exists:departments,id',
            'role' => 'required|in:admin,director,head,staff',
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
}