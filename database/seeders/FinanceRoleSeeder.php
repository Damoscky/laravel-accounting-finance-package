<?php

namespace Damoscky\AccountingFinance\Database\Seeders;

use Illuminate\Database\Seeder;



class FinanceRoleSeeder extends Seeder
{
    /**
     * Run the database seeds.
     *
     * @return void
     */
    public function run()
    {

        $RoleItems = [
            [
                'slug' => 'financemanager',
                'name' => 'Finance Manager',
                'description' => 'Finance Manager Role',
                'level' => 1
            ],
            [
                'slug' => 'financeofficer',
                'name' => 'Finance Officer',
                'description' => 'Finance Officer Role',
                'level' => 2
            ],
            
        ];


/*
         * Add Role Items
         *
         */
        foreach ($RoleItems as $RoleItem) {
            $newRoleItem = config('roles.models.role')::where('slug', '=', $RoleItem['slug'])->first();
            if ($newRoleItem === null) {
                $newRoleItem = config('roles.models.role')::create([
                    'name'          => $RoleItem['name'],
                    'slug'          => $RoleItem['slug'],
                    'description'   => $RoleItem['description'],
                    'level'         => $RoleItem['level'],
                ]);
            }
        }
    }
}
