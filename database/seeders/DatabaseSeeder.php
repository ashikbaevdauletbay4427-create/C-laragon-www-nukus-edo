<?php

namespace Database\Seeders;

use App\Models\Department;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $departments = [
            ['name' => 'O‘quv bo‘limi', 'code' => 'OB'],
            ['name' => 'Kafedralar', 'code' => 'KAF'],
            ['name' => 'Kadrlar bo‘limi', 'code' => 'KDR'],
            ['name' => 'Buxgalteriya', 'code' => 'BUX'],
            ['name' => 'Axborot-resurs markazi', 'code' => 'ARM'],
        ];

        $createdDepts = [];
        foreach ($departments as $dept) {
            $createdDepts[] = Department::firstOrCreate(['code' => $dept['code']], $dept);
        }

        User::firstOrCreate(
            ['email' => 'admin@nukus-edo.local'],
            [
                'name' => 'Ashikbaev Dauletbay Muratbaevich',
                'password' => Hash::make('Admin12345!'),
                'position' => 'Administrator',
                'role' => 'admin',
                'department_id' => $createdDepts[0]->id ?? null,
            ]
        );
    }
}