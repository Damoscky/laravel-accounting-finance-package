<?php

namespace SbscPackage\Finance\Database\Seeders;

// use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class FinancePermissionSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        /*
         * Permission Types
         *
         */
        $Permissionitems = [
           


            /***
             * Finance Manager
             */


            //Finance Manager Dashboard
            [
                'name'        => 'Can View Finance Manager Dashboard',
                'slug'        => 'view.financemanagerdashboard',
                'description' => 'Finance Manager',
                'model'       => 'Permission',
            ],


             /***
             * Finance Officer
             */


            //Finance Officer Dashboard
            [
                'name'        => 'Can View Finance Officer Dashboard',
                'slug'        => 'view.financeofficerdashboard',
                'description' => 'Finance Officer',
                'model'       => 'Permission',
            ],

        ];

        /*
         * Add Permission Items
         *
         */
        foreach ($Permissionitems as $Permissionitem) {
            $newPermissionitem = config('roles.models.permission')::where('slug', '=', $Permissionitem['slug'])->first();
            if ($newPermissionitem === null) {
                $newPermissionitem = config('roles.models.permission')::create([
                    'name'          => $Permissionitem['name'],
                    'slug'          => $Permissionitem['slug'],
                    'description'   => $Permissionitem['description'],
                    'model'         => $Permissionitem['model'],
                ]);
            }
        }
    }
}
