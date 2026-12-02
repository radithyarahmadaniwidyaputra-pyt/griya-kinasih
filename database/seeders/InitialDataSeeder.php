<?php

namespace Database\Seeders;

use App\Enums\Role;
use App\Models\Facility;
use App\Models\User;
use Illuminate\Database\Seeder;

class InitialDataSeeder extends Seeder
{
    public function run(): void
    {
        User::updateOrCreate(
            ['email' => 'admin@griyakinasih.com'],
            [
                'name' => 'Admin Griya Kinasih',
                'phone_number' => '081234567890',
                'phone_verified_at' => now(),
                'password' => 'password',
                'role' => Role::ADMIN,
            ]
        );

        User::updateOrCreate(
            ['email' => 'penyewa@griyakinasih.com'],
            [
                'name' => 'Penyewa Griya Kinasih',
                'phone_number' => '081298765432',
                'phone_verified_at' => now(),
                'password' => 'password',
                'role' => Role::USER,
            ]
        );

        $queestt = User::where('email', 'accqueestt@gmail.com')->first();
        if ($queestt) {
            $queestt->update(['role' => Role::ADMIN]);
        } else {
            User::create([
                'name' => 'Queestt Acc',
                'email' => 'accqueestt@gmail.com',
                'password' => 'password',
                'role' => Role::ADMIN,
            ]);
        }

        $facilities = [
            'Wi-Fi',
            'AC',
            'Kamar Mandi Dalam',
            'Kasur',
            'Lemari',
            'Parkir Motor',
            'Parkir Mobil',
            'Dapur Bersama',
            'CCTV 24 Jam',
            'Listrik Token',
        ];

        foreach ($facilities as $name) {
            Facility::firstOrCreate(['name' => $name]);
        }
    }
}
