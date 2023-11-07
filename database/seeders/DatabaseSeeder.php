<?php

namespace SbscPackage\Finance\Database\Seeders;

// use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use SbscPackage\Finance\Database\Seeders\FinancePermissionSeeder;
use SbscPackage\Finance\Database\Seeders\FinanceRoleSeeder;
use SbscPackage\Finance\Database\Seeders\FinanceUserSeeder;
use SbscPackage\Finance\Database\Seeders\FinanceSeeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $this->call([
            FinancePermissionSeeder::class,
            FinanceRoleSeeder::class,
            FinanceUserSeeder::class,
            FinanceSeeder::class,
        ]);
    }
}
