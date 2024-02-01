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
                'name'        => 'Can Manage Finance Manager Company Configuration',
                'slug'        => 'manage.financemanager.company.configuration',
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

            [
                'name'        => 'Can Manage Finance Manager Section Configuration',
                'slug'        => 'manage.financemanager.section.configuration',
                'description' => 'Finance Manager',
                'model'       => 'Permission',
            ],

            [
                'name'        => 'Can View Finance Manager Localisation Configuration',
                'slug'        => 'view.financemanager.localisation.configuration',
                'description' => 'Finance Manager',
                'model'       => 'Permission',
            ],

            [
                'name'        => 'Can Manage Finance Manager Localisation Configuration',
                'slug'        => 'manage.financemanager.localisation.configuration',
                'description' => 'Finance Manager',
                'model'       => 'Permission',
            ],

            [
                'name'        => 'Can Create Finance Manager Currency Configuration',
                'slug'        => 'create.financemanager.currency.configuration',
                'description' => 'Finance Manager',
                'model'       => 'Permission',
            ],

            [
                'name'        => 'Can Edit Finance Manager Currency Configuration',
                'slug'        => 'edit.financemanager.currency.configuration',
                'description' => 'Finance Manager',
                'model'       => 'Permission',
            ],

            [
                'name'        => 'Can Delete Finance Manager Currency Configuration',
                'slug'        => 'delete.financemanager.currency.configuration',
                'description' => 'Finance Manager',
                'model'       => 'Permission',
            ],

            [
                'name'        => 'Can Manage Finance Manager Currency Configuration',
                'slug'        => 'manage.financemanager.currency.configuration',
                'description' => 'Finance Manager',
                'model'       => 'Permission',
            ],

            [
                'name'        => 'Can View Finance Manager Currency Configuration',
                'slug'        => 'view.financemanager.currency.configuration',
                'description' => 'Finance Manager',
                'model'       => 'Permission',
            ],

            [
                'name'        => 'Can View Finance Manager Default Settings Configuration',
                'slug'        => 'view.financemanager.defaultsettings.configuration',
                'description' => 'Finance Manager',
                'model'       => 'Permission',
            ],

            [
                'name'        => 'Can Manage Finance Manager Default Settings Configuration',
                'slug'        => 'manage.financemanager.defaultsettings.configuration',
                'description' => 'Finance Manager',
                'model'       => 'Permission',
            ],

            [
                'name'        => 'Can Create Finance Manager Taxes Configuration',
                'slug'        => 'create.financemanager.taxes.configuration',
                'description' => 'Finance Manager',
                'model'       => 'Permission',
            ],

            [
                'name'        => 'Can Edit Finance Manager Taxes Configuration',
                'slug'        => 'edit.financemanager.taxes.configuration',
                'description' => 'Finance Manager',
                'model'       => 'Permission',
            ],

            [
                'name'        => 'Can Delete Finance Manager Taxes Configuration',
                'slug'        => 'delete.financemanager.taxes.configuration',
                'description' => 'Finance Manager',
                'model'       => 'Permission',
            ],

            [
                'name'        => 'Can Manage Finance Manager Taxes Configuration',
                'slug'        => 'manage.financemanager.taxes.configuration',
                'description' => 'Finance Manager',
                'model'       => 'Permission',
            ],

            [
                'name'        => 'Can View Finance Manager Taxes Configuration',
                'slug'        => 'view.financemanager.taxes.configuration',
                'description' => 'Finance Manager',
                'model'       => 'Permission',
            ],

            [
                'name'        => 'Can View Finance Manager Invoice Configuration',
                'slug'        => 'view.financemanager.invoice.configuration',
                'description' => 'Finance Manager',
                'model'       => 'Permission',
            ],

            [
                'name'        => 'Can Manage Finance Manager Invoice Configuration',
                'slug'        => 'manage.financemanager.invoice.configuration',
                'description' => 'Finance Manager',
                'model'       => 'Permission',
            ],

            [
                'name'        => 'Can View Finance Manager Purchase Return Configuration',
                'slug'        => 'view.financemanager.purchasereturn.configuration',
                'description' => 'Finance Manager',
                'model'       => 'Permission',
            ],

            [
                'name'        => 'Can Manage Finance Manager Purchase Return Configuration',
                'slug'        => 'manage.financemanager.purchasereturn.configuration',
                'description' => 'Finance Manager',
                'model'       => 'Permission',
            ],

            [
                'name'        => 'Can View Finance Manager Sales Return Configuration',
                'slug'        => 'view.financemanager.salesreturn.configuration',
                'description' => 'Finance Manager',
                'model'       => 'Permission',
            ],

            [
                'name'        => 'Can Manage Finance Manager Sales Return Configuration',
                'slug'        => 'manage.financemanager.salesreturn.configuration',
                'description' => 'Finance Manager',
                'model'       => 'Permission',
            ],

            [
                'name'        => 'Can View Finance Manager Debit Note Configuration',
                'slug'        => 'view.financemanager.debitnote.configuration',
                'description' => 'Finance Manager',
                'model'       => 'Permission',
            ],

            [
                'name'        => 'Can Manage Finance Manager Debit Note Configuration',
                'slug'        => 'manage.financemanager.debitnote.configuration',
                'description' => 'Finance Manager',
                'model'       => 'Permission',
            ],

            [
                'name'        => 'Can View Finance Manager Credit Note Configuration',
                'slug'        => 'view.financemanager.creditnote.configuration',
                'description' => 'Finance Manager',
                'model'       => 'Permission',
            ],

            [
                'name'        => 'Can Manage Finance Manager Credit Note Configuration',
                'slug'        => 'manage.financemanager.creditnote.configuration',
                'description' => 'Finance Manager',
                'model'       => 'Permission',
            ],

            [
                'name'        => 'Can View Finance Manager Receipt Configuration',
                'slug'        => 'view.financemanager.receipt.configuration',
                'description' => 'Finance Manager',
                'model'       => 'Permission',
            ],

            [
                'name'        => 'Can Manage Finance Manager Receipt Configuration',
                'slug'        => 'manage.financemanager.receipt.configuration',
                'description' => 'Finance Manager',
                'model'       => 'Permission',
            ],

            [
                'name'        => 'Can Create Finance Manager Banks Configuration',
                'slug'        => 'create.financemanager.bank.banking',
                'description' => 'Finance Officer',
                'model'       => 'Permission',
            ],

            [
                'name'        => 'Can Edit Finance Manager Bank Configuration',
                'slug'        => 'edit.financemanager.bank.banking',
                'description' => 'Finance Officer',
                'model'       => 'Permission',
            ],

            [
                'name'        => 'Can Delete Finance Manager Bank Configuration',
                'slug'        => 'delete.financemanager.bank.banking',
                'description' => 'Finance Officer',
                'model'       => 'Permission',
            ],

            [
                'name'        => 'Can Manage Finance Manager Bank Configuration',
                'slug'        => 'manage.financemanager.bank.banking',
                'description' => 'Finance Officer',
                'model'       => 'Permission',
            ],

            [
                'name'        => 'Can View Finance Manager Bank Configuration',
                'slug'        => 'view.financemanager.bank.banking',
                'description' => 'Finance Officer',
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
                'name'        => 'Can Manage Finance Officer Company Configuration',
                'slug'        => 'manage.financeofficer.company.configuration',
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

            [
                'name'        => 'Can Manage Finance Officer Section Configuration',
                'slug'        => 'manage.financeofficer.section.configuration',
                'description' => 'Finance Officer',
                'model'       => 'Permission',
            ],

            [
                'name'        => 'Can View Finance Officer Localisation Configuration',
                'slug'        => 'view.financeofficer.localisation.configuration',
                'description' => 'Finance Officer',
                'model'       => 'Permission',
            ],

            [
                'name'        => 'Can Manage Finance Officer Localisation Configuration',
                'slug'        => 'manage.financeofficer.localisation.configuration',
                'description' => 'Finance Officer',
                'model'       => 'Permission',
            ],

            [
                'name'        => 'Can Create Finance Officer Currency Configuration',
                'slug'        => 'create.financeofficer.currency.configuration',
                'description' => 'Finance Officer',
                'model'       => 'Permission',
            ],

            [
                'name'        => 'Can Edit Finance Officer Currency Configuration',
                'slug'        => 'edit.financeofficer.currency.configuration',
                'description' => 'Finance Officer',
                'model'       => 'Permission',
            ],

            [
                'name'        => 'Can Delete Finance Officer Currency Configuration',
                'slug'        => 'delete.financeofficer.currency.configuration',
                'description' => 'Finance Officer',
                'model'       => 'Permission',
            ],

            [
                'name'        => 'Can Manage Finance Officer Currency Configuration',
                'slug'        => 'manage.financeofficer.currency.configuration',
                'description' => 'Finance Officer',
                'model'       => 'Permission',
            ],

            [
                'name'        => 'Can View Finance Officer Currency Configuration',
                'slug'        => 'view.financeofficer.currency.configuration',
                'description' => 'Finance Officer',
                'model'       => 'Permission',
            ],

            [
                'name'        => 'Can View Finance Officer Default Settings Configuration',
                'slug'        => 'view.financeofficer.defaultsettings.configuration',
                'description' => 'Finance Officer',
                'model'       => 'Permission',
            ],

            [
                'name'        => 'Can Manage Finance Officer Default Settings Configuration',
                'slug'        => 'manage.financeofficer.defaultsettings.configuration',
                'description' => 'Finance Officer',
                'model'       => 'Permission',
            ],

            [
                'name'        => 'Can Create Finance Officer Taxes Configuration',
                'slug'        => 'create.financeofficer.taxes.configuration',
                'description' => 'Finance Officer',
                'model'       => 'Permission',
            ],

            [
                'name'        => 'Can Edit Finance Officer Taxes Configuration',
                'slug'        => 'edit.financeofficer.taxes.configuration',
                'description' => 'Finance Officer',
                'model'       => 'Permission',
            ],

            [
                'name'        => 'Can Delete Finance Officer Taxes Configuration',
                'slug'        => 'delete.financeofficer.taxes.configuration',
                'description' => 'Finance Officer',
                'model'       => 'Permission',
            ],

            [
                'name'        => 'Can Manage Finance Officer Taxes Configuration',
                'slug'        => 'manage.financeofficer.taxes.configuration',
                'description' => 'Finance Officer',
                'model'       => 'Permission',
            ],

            [
                'name'        => 'Can View Finance Officer Taxes Configuration',
                'slug'        => 'view.financeofficer.taxes.configuration',
                'description' => 'Finance Officer',
                'model'       => 'Permission',
            ],

            [
                'name'        => 'Can View Finance Officer Invoice Configuration',
                'slug'        => 'view.financeofficer.invoice.configuration',
                'description' => 'Finance Officer',
                'model'       => 'Permission',
            ],

            [
                'name'        => 'Can Manage Finance Officer Invoice Configuration',
                'slug'        => 'manage.financeofficer.invoice.configuration',
                'description' => 'Finance Officer',
                'model'       => 'Permission',
            ],

            [
                'name'        => 'Can View Finance Officer Purchase Return Configuration',
                'slug'        => 'view.financeofficer.purchasereturn.configuration',
                'description' => 'Finance Officer',
                'model'       => 'Permission',
            ],

            [
                'name'        => 'Can Manage Finance Officer Purchase Return Configuration',
                'slug'        => 'manage.financeofficer.purchasereturn.configuration',
                'description' => 'Finance Officer',
                'model'       => 'Permission',
            ],

            [
                'name'        => 'Can View Finance Officer Debit Note Configuration',
                'slug'        => 'view.financeofficer.debitnote.configuration',
                'description' => 'Finance Officer',
                'model'       => 'Permission',
            ],

            [
                'name'        => 'Can Manage Finance Officer Debit Note Configuration',
                'slug'        => 'manage.financeofficer.debitnote.configuration',
                'description' => 'Finance Officer',
                'model'       => 'Permission',
            ],

            [
                'name'        => 'Can View Finance Officer Credit Note Configuration',
                'slug'        => 'view.financeofficer.creditnote.configuration',
                'description' => 'Finance Officer',
                'model'       => 'Permission',
            ],

            [
                'name'        => 'Can Manage Finance Officer Credit Note Configuration',
                'slug'        => 'manage.financeofficer.creditnote.configuration',
                'description' => 'Finance Officer',
                'model'       => 'Permission',
            ],

            [
                'name'        => 'Can View Finance Officer Sales Return Configuration',
                'slug'        => 'view.financeofficer.salesreturn.configuration',
                'description' => 'Finance Officer',
                'model'       => 'Permission',
            ],

            [
                'name'        => 'Can Manage Finance Officer Sales Return Configuration',
                'slug'        => 'manage.financeofficer.salesreturn.configuration',
                'description' => 'Finance Officer',
                'model'       => 'Permission',
            ],


            [
                'name'        => 'Can View Finance Officer Receipt Configuration',
                'slug'        => 'view.financeofficer.receipt.configuration',
                'description' => 'Finance Officer',
                'model'       => 'Permission',
            ],

            [
                'name'        => 'Can Manage Finance Officer Receipt Configuration',
                'slug'        => 'manage.financeofficer.receipt.configuration',
                'description' => 'Finance Officer',
                'model'       => 'Permission',
            ],

            [
                'name'        => 'Can Create Finance Officer Banks Configuration',
                'slug'        => 'create.financeofficer.bank.banking',
                'description' => 'Finance Officer',
                'model'       => 'Permission',
            ],

            [
                'name'        => 'Can Edit Finance Officer Bank Configuration',
                'slug'        => 'edit.financeofficer.bank.banking',
                'description' => 'Finance Officer',
                'model'       => 'Permission',
            ],

            [
                'name'        => 'Can Delete Finance Officer Bank Configuration',
                'slug'        => 'delete.financeofficer.bank.banking',
                'description' => 'Finance Officer',
                'model'       => 'Permission',
            ],

            [
                'name'        => 'Can Manage Finance Officer Bank Configuration',
                'slug'        => 'manage.financeofficer.bank.banking',
                'description' => 'Finance Officer',
                'model'       => 'Permission',
            ],

            [
                'name'        => 'Can View Finance Officer Bank Configuration',
                'slug'        => 'view.financeofficer.bank.banking',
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
