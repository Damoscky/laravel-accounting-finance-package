<?php

namespace Damoscky\AccountingFinance\Database\Seeders;

// use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Damoscky\AccountingFinance\Database\Seeders\FinancePermissionSeeder;
use Damoscky\AccountingFinance\Database\Seeders\FinanceRoleSeeder;
use Damoscky\AccountingFinance\Database\Seeders\FinanceUserSeeder;
use Damoscky\AccountingFinance\Database\Seeders\FinanceSeeder;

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
