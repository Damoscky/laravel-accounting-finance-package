<?php

namespace Damoscky\AccountingFinance\Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Str;
use Damoscky\AccountingFinance\Interfaces\UserStatusInterface;
use App\Models\User;



class FinanceUserSeeder extends Seeder
{
    /**
     * Run the database seeds.
     *
     * @return void
     */
    public function run()
    {
        $financeManagerRole = config('roles.models.role')::where('name', '=', 'Finance Manager')->first();
        $financeOfficerRole = config('roles.models.role')::where('name', '=', 'Finance Officer')->first();

        $financeManagerPermission = config('roles.models.permission')::where('description', '=', 'Finance Manager')->get();
        $financeOfficerPermission = config('roles.models.permission')::where('description', '=', 'Finance Officer')->get();
        



        if (User::where('email', '=', 'financemanager@fanerp.com')->first() === null) {
            $newUser = User::create([
                'firstname'     => 'Finance Manager',
                'lastname'     => 'Fanerp',
                'email'    => 'financemanager@fanerp.com',
                'phoneno' => '09088229593',
                'is_verified' => true,
                'is_active' => UserStatusInterface::ACTIVE,
                'can_login' => true,
                'email_verified_at' => now(),
                'password' => '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', // password
                'remember_token' => Str::random(10),
            ]);

            $newUser->attachRole($financeManagerRole);
            foreach ($financeManagerPermission as $permission) {
                $newUser->attachPermission($permission);
            }
        }
    



        if (User::where('email', '=', 'financeofficer@fanerp.com')->first() === null) {
            $newUser = User::create([
                'firstname'     => 'Finance Officer',
                'lastname'     => 'Fanerp',
                'email'    => 'financeofficer@fanerp.com',
                'phoneno' => '09058229693',
                'is_verified' => true,
                'is_active' => UserStatusInterface::ACTIVE,
                'can_login' => true,
                'email_verified_at' => now(),
                'password' => '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', // password
                'remember_token' => Str::random(10),
            ]);

            $newUser->attachRole($financeOfficerRole);
            foreach ($financeOfficerPermission as $permission) {
                $newUser->attachPermission($permission);
            }
        }
    }
}
