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

            [
                'name'        => 'Can View Finance Manager Company Configuration',
                'slug'        => 'view.financemanager.company.configuration',
                'description' => 'Finance Manager',
                'model'       => 'Permission',
            ],

            [
                'name'        => 'Can Create Finance Manager Company Configuration',
                'slug'        => 'create.financemanager.company.configuration',
                'description' => 'Finance Manager',
                'model'       => 'Permission',
            ],

            [
                'name'        => 'Can Edit Finance Manager Company Configuration',
                'slug'        => 'edit.financemanager.company.configuration',
                'description' => 'Finance Manager',
                'model'       => 'Permission',
            ],

            [
                'name'        => 'Can Delete Finance Manager Company Configuration',
                'slug'        => 'delete.financemanager.company.configuration',
                'description' => 'Finance Manager',
                'model'       => 'Permission',
            ],

            [
                'name'        => 'Can View Finance Manager Section Configuration',
                'slug'        => 'view.financemanager.section.configuration',
                'description' => 'Finance Manager',
                'model'       => 'Permission',
            ],

            [
                'name'        => 'Can Create Finance Manager Section Configuration',
                'slug'        => 'create.financemanager.section.configuration',
                'description' => 'Finance Manager',
                'model'       => 'Permission',
            ],

            [
                'name'        => 'Can Edit Finance Manager Section Configuration',
                'slug'        => 'edit.financemanager.section.configuration',
                'description' => 'Finance Manager',
                'model'       => 'Permission',
            ],

            [
                'name'        => 'Can Delete Finance Manager Section Configuration',
                'slug'        => 'delete.financemanager.section.configuration',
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

            [
                'name'        => 'Can View Finance Officer Company Configuration',
                'slug'        => 'view.financeofficer.company.configuration',
                'description' => 'Finance Officer',
                'model'       => 'Permission',
            ],

            [
                'name'        => 'Can Create Finance Officer Company Configuration',
                'slug'        => 'create.financeofficer.company.configuration',
                'description' => 'Finance Officer',
                'model'       => 'Permission',
            ],

            [
                'name'        => 'Can Edit Finance Officer Company Configuration',
                'slug'        => 'edit.financeofficer.company.configuration',
                'description' => 'Finance Officer',
                'model'       => 'Permission',
            ],

            [
                'name'        => 'Can Delete Finance Officer Company Configuration',
                'slug'        => 'delete.financeofficer.company.configuration',
                'description' => 'Finance Officer',
                'model'       => 'Permission',
            ],

            [
                'name'        => 'Can View Finance Officer Section Configuration',
                'slug'        => 'view.financeofficer.section.configuration',
                'description' => 'Finance Officer',
                'model'       => 'Permission',
            ],

            [
                'name'        => 'Can Create Finance Officer Section Configuration',
                'slug'        => 'create.financeofficer.section.configuration',
                'description' => 'Finance Officer',
                'model'       => 'Permission',
            ],

            [
                'name'        => 'Can Edit Finance Officer Section Configuration',
                'slug'        => 'edit.financeofficer.section.configuration',
                'description' => 'Finance Officer',
                'model'       => 'Permission',
            ],

            [
                'name'        => 'Can Delete Finance Officer Section Configuration',
                'slug'        => 'delete.financeofficer.section.configuration',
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
