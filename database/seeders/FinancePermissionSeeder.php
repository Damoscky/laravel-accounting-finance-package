<?php

namespace Damoscky\AccountingFinance\Database\Seeders;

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
                'name'        => 'Can Create Finance Manager Bank Banking',
                'slug'        => 'create.financemanager.bank.banking',
                'description' => 'Finance Manager',
                'model'       => 'Permission',
            ],

            [
                'name'        => 'Can Edit Finance Manager Bank Banking',
                'slug'        => 'edit.financemanager.bank.banking',
                'description' => 'Finance Manager',
                'model'       => 'Permission',
            ],

            [
                'name'        => 'Can Delete Finance Manager Bank Banking',
                'slug'        => 'delete.financemanager.bank.banking',
                'description' => 'Finance Manager',
                'model'       => 'Permission',
            ],

            [
                'name'        => 'Can Manage Finance Manager Bank Banking',
                'slug'        => 'manage.financemanager.bank.banking',
                'description' => 'Finance Manager',
                'model'       => 'Permission',
            ],

            [
                'name'        => 'Can View Finance Manager Bank Banking',
                'slug'        => 'view.financemanager.bank.banking',
                'description' => 'Finance Manager',
                'model'       => 'Permission',
            ],

            [
                'name'        => 'Can Create Finance Manager Banking Transaction',
                'slug'        => 'create.financemanager.bank.transactions',
                'description' => 'Finance Manager',
                'model'       => 'Permission',
            ],

            [
                'name'        => 'Can Edit Finance Manager Bank Transaction',
                'slug'        => 'edit.financemanager.bank.transactions',
                'description' => 'Finance Manager',
                'model'       => 'Permission',
            ],

            [
                'name'        => 'Can Delete Finance Manager Bank Transaction',
                'slug'        => 'delete.financemanager.bank.transactions',
                'description' => 'Finance Manager',
                'model'       => 'Permission',
            ],

            [
                'name'        => 'Can Manage Finance Manager Bank Transaction',
                'slug'        => 'manage.financemanager.bank.transactions',
                'description' => 'Finance Manager',
                'model'       => 'Permission',
            ],

            [
                'name'        => 'Can View Finance Manager Bank Transaction',
                'slug'        => 'view.financemanager.bank.transactions',
                'description' => 'Finance Manager',
                'model'       => 'Permission',
            ],


            [
                'name'        => 'Can Create Finance Manager Banking Transfer',
                'slug'        => 'create.financemanager.bank.transfer',
                'description' => 'Finance Manager',
                'model'       => 'Permission',
            ],

            [
                'name'        => 'Can Edit Finance Manager Bank Transfer',
                'slug'        => 'edit.financemanager.bank.transfer',
                'description' => 'Finance Manager',
                'model'       => 'Permission',
            ],

            [
                'name'        => 'Can Delete Finance Manager Bank Transfer',
                'slug'        => 'delete.financemanager.bank.transfer',
                'description' => 'Finance Manager',
                'model'       => 'Permission',
            ],

            [
                'name'        => 'Can Manage Finance Manager Bank Transfer',
                'slug'        => 'manage.financemanager.bank.transfer',
                'description' => 'Finance Manager',
                'model'       => 'Permission',
            ],

            [
                'name'        => 'Can View Finance Manager Bank Transfer',
                'slug'        => 'view.financemanager.bank.transfer',
                'description' => 'Finance Manager',
                'model'       => 'Permission',
            ],


            [
                'name'        => 'Can Create Finance Manager Banking Account Reconciliation',
                'slug'        => 'create.financemanager.bank.accountreconciliation',
                'description' => 'Finance Manager',
                'model'       => 'Permission',
            ],

            [
                'name'        => 'Can Edit Finance Manager Bank Account Reconciliation',
                'slug'        => 'edit.financemanager.bank.accountreconciliation',
                'description' => 'Finance Manager',
                'model'       => 'Permission',
            ],

            [
                'name'        => 'Can Delete Finance Manager Bank Account Reconciliation',
                'slug'        => 'delete.financemanager.bank.accountreconciliation',
                'description' => 'Finance Manager',
                'model'       => 'Permission',
            ],

            [
                'name'        => 'Can Manage Finance Manager Bank Account Reconciliation',
                'slug'        => 'manage.financemanager.bank.accountreconciliation',
                'description' => 'Finance Manager',
                'model'       => 'Permission',
            ],

            [
                'name'        => 'Can View Finance Manager Bank Account Reconciliation',
                'slug'        => 'view.financemanager.bank.accountreconciliation',
                'description' => 'Finance Manager',
                'model'       => 'Permission',
            ],

            [
                'name'        => 'Can View Finance Manager Inventory Transfer Goods',
                'slug'        => 'view.financemanager.inventory.transfergoods',
                'description' => 'Finance Manager',
                'model'       => 'Permission',
            ],

            [
                'name'        => 'Can View Finance Manager Inventory Stock Transfer',
                'slug'        => 'view.financemanager.inventory.stocktransfer',
                'description' => 'Finance Manager',
                'model'       => 'Permission',
            ],

            [
                'name'        => 'Can View Finance Manager Inventory Adjustment',
                'slug'        => 'view.financemanager.inventory.adjustment',
                'description' => 'Finance Manager',
                'model'       => 'Permission',
            ],

            [
                'name'        => 'Can View Finance Manager Inventory Valuation',
                'slug'        => 'view.financemanager.inventory.valuation',
                'description' => 'Finance Manager',
                'model'       => 'Permission',
            ],

            [
                'name'        => 'Can View Finance Manager Inventory Purchase Returns',
                'slug'        => 'view.financemanager.inventory.purchasereturns',
                'description' => 'Finance Manager',
                'model'       => 'Permission',
            ],

            [
                'name'        => 'Can View Finance Manager Inventory Sales Returns',
                'slug'        => 'view.financemanager.inventory.salesreturns',
                'description' => 'Finance Manager',
                'model'       => 'Permission',
            ],

            [
                'name'        => 'Can View Finance Manager Sales Customer',
                'slug'        => 'view.financemanager.sales.orders',
                'description' => 'Finance Manager',
                'model'       => 'Permission',
            ],

            [
                'name'        => 'Can View Finance Manager Sales Customer',
                'slug'        => 'view.financemanager.sales.orders',
                'description' => 'Finance Manager',
                'model'       => 'Permission',
            ],

            [
                'name'        => 'Can Create Finance Manager Sales Invoice',
                'slug'        => 'create.financemanager.sales.invoices',
                'description' => 'Finance Manager',
                'model'       => 'Permission',
            ],

            [
                'name'        => 'Can Edit Finance Manager Sales Invoice',
                'slug'        => 'edit.financemanager.sales.invoices',
                'description' => 'Finance Manager',
                'model'       => 'Permission',
            ],

            [
                'name'        => 'Can Delete Finance Manager Sales Invoice',
                'slug'        => 'delete.financemanager.sales.invoices',
                'description' => 'Finance Manager',
                'model'       => 'Permission',
            ],

            [
                'name'        => 'Can Manage Finance Manager Sales Invoice',
                'slug'        => 'manage.financemanager.sales.invoices',
                'description' => 'Finance Manager',
                'model'       => 'Permission',
            ],

            [
                'name'        => 'Can View Finance Manager Sales Invoice',
                'slug'        => 'view.financemanager.sales.invoices',
                'description' => 'Finance Manager',
                'model'       => 'Permission',
            ],

            [
                'name'        => 'Can Create Finance Manager Sales Receipt',
                'slug'        => 'create.financemanager.sales.receipts',
                'description' => 'Finance Manager',
                'model'       => 'Permission',
            ],

            [
                'name'        => 'Can Edit Finance Manager Sales Receipt',
                'slug'        => 'edit.financemanager.sales.receipts',
                'description' => 'Finance Manager',
                'model'       => 'Permission',
            ],

            [
                'name'        => 'Can Delete Finance Manager Sales Receipt',
                'slug'        => 'delete.financemanager.sales.receipts',
                'description' => 'Finance Manager',
                'model'       => 'Permission',
            ],

            [
                'name'        => 'Can Manage Finance Manager Sales Receipt',
                'slug'        => 'manage.financemanager.sales.receipts',
                'description' => 'Finance Manager',
                'model'       => 'Permission',
            ],

            [
                'name'        => 'Can View Finance Manager Sales Receipt',
                'slug'        => 'view.financemanager.sales.receipts',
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
                'name'        => 'Can Create Finance Officer Banks Banking',
                'slug'        => 'create.financeofficer.bank.banking',
                'description' => 'Finance Officer',
                'model'       => 'Permission',
            ],

            [
                'name'        => 'Can Edit Finance Officer Bank Banking',
                'slug'        => 'edit.financeofficer.bank.banking',
                'description' => 'Finance Officer',
                'model'       => 'Permission',
            ],

            [
                'name'        => 'Can Delete Finance Officer Bank Banking',
                'slug'        => 'delete.financeofficer.bank.banking',
                'description' => 'Finance Officer',
                'model'       => 'Permission',
            ],

            [
                'name'        => 'Can Manage Finance Officer Bank Banking',
                'slug'        => 'manage.financeofficer.bank.banking',
                'description' => 'Finance Officer',
                'model'       => 'Permission',
            ],

            [
                'name'        => 'Can View Finance Officer Bank Banking',
                'slug'        => 'view.financeofficer.bank.banking',
                'description' => 'Finance Officer',
                'model'       => 'Permission',
            ],


            [
                'name'        => 'Can Create Finance Officer Banks Transactions',
                'slug'        => 'create.financeofficer.bank.transactions',
                'description' => 'Finance Officer',
                'model'       => 'Permission',
            ],

            [
                'name'        => 'Can Edit Finance Officer Bank Transactions',
                'slug'        => 'edit.financeofficer.bank.transactions',
                'description' => 'Finance Officer',
                'model'       => 'Permission',
            ],

            [
                'name'        => 'Can Delete Finance Officer Bank Transactions',
                'slug'        => 'delete.financeofficer.bank.transactions',
                'description' => 'Finance Officer',
                'model'       => 'Permission',
            ],

            [
                'name'        => 'Can Manage Finance Officer Bank Transactions',
                'slug'        => 'manage.financeofficer.bank.transactions',
                'description' => 'Finance Officer',
                'model'       => 'Permission',
            ],

            [
                'name'        => 'Can View Finance Officer Bank Transactions',
                'slug'        => 'view.financeofficer.bank.transactions',
                'description' => 'Finance Officer',
                'model'       => 'Permission',
            ],


            [
                'name'        => 'Can Create Finance Officer Banks Transfer',
                'slug'        => 'create.financeofficer.bank.transfer',
                'description' => 'Finance Officer',
                'model'       => 'Permission',
            ],

            [
                'name'        => 'Can Edit Finance Officer Bank Transfer',
                'slug'        => 'edit.financeofficer.bank.transfer',
                'description' => 'Finance Officer',
                'model'       => 'Permission',
            ],

            [
                'name'        => 'Can Delete Finance Officer Bank Transfer',
                'slug'        => 'delete.financeofficer.bank.transfer',
                'description' => 'Finance Officer',
                'model'       => 'Permission',
            ],

            [
                'name'        => 'Can Manage Finance Officer Bank Transfer',
                'slug'        => 'manage.financeofficer.bank.transfer',
                'description' => 'Finance Officer',
                'model'       => 'Permission',
            ],

            [
                'name'        => 'Can View Finance Officer Bank Transfer',
                'slug'        => 'view.financeofficer.bank.transfer',
                'description' => 'Finance Officer',
                'model'       => 'Permission',
            ],

            [
                'name'        => 'Can Create Finance Officer Banks Account Reconciliation',
                'slug'        => 'create.financeofficer.bank.accountreconciliation',
                'description' => 'Finance Officer',
                'model'       => 'Permission',
            ],

            [
                'name'        => 'Can Edit Finance Officer Bank Account Reconciliation',
                'slug'        => 'edit.financeofficer.bank.accountreconciliation',
                'description' => 'Finance Officer',
                'model'       => 'Permission',
            ],

            [
                'name'        => 'Can Delete Finance Officer Bank Account Reconciliation',
                'slug'        => 'delete.financeofficer.bank.accountreconciliation',
                'description' => 'Finance Officer',
                'model'       => 'Permission',
            ],

            [
                'name'        => 'Can Manage Finance Officer Bank Account Reconciliation',
                'slug'        => 'manage.financeofficer.bank.accountreconciliation',
                'description' => 'Finance Officer',
                'model'       => 'Permission',
            ],

            [
                'name'        => 'Can View Finance Officer Bank Account Reconciliation',
                'slug'        => 'view.financeofficer.bank.accountreconciliation',
                'description' => 'Finance Officer',
                'model'       => 'Permission',
            ],

            [
                'name'        => 'Can View Finance Officer Inventory Transfer Goods',
                'slug'        => 'view.financeofficer.inventory.transfergoods',
                'description' => 'Finance Officer',
                'model'       => 'Permission',
            ],

            [
                'name'        => 'Can View Finance Officer Inventory Stock Transfer',
                'slug'        => 'view.financeofficer.inventory.stocktransfer',
                'description' => 'Finance Officer',
                'model'       => 'Permission',
            ],

            [
                'name'        => 'Can View Finance Officer Inventory Adjustment',
                'slug'        => 'view.financeofficer.inventory.adjustment',
                'description' => 'Finance Officer',
                'model'       => 'Permission',
            ],

            [
                'name'        => 'Can View Finance Officer Inventory Valuation',
                'slug'        => 'view.financeofficer.inventory.valuation',
                'description' => 'Finance Officer',
                'model'       => 'Permission',
            ],

            [
                'name'        => 'Can View Finance Officer Inventory Purchase Returns',
                'slug'        => 'view.financeofficer.inventory.purchasereturns',
                'description' => 'Finance Officer',
                'model'       => 'Permission',
            ],

            [
                'name'        => 'Can View Finance Officer Inventory Sales Returns',
                'slug'        => 'view.financeofficer.inventory.salesreturns',
                'description' => 'Finance Officer',
                'model'       => 'Permission',
            ],

            [
                'name'        => 'Can View Finance Officer Sales Customer',
                'slug'        => 'view.financeofficer.sales.customers',
                'description' => 'Finance Officer',
                'model'       => 'Permission',
            ],

            [
                'name'        => 'Can View Finance Officer Sales Customer',
                'slug'        => 'view.financeofficer.sales.orders',
                'description' => 'Finance Officer',
                'model'       => 'Permission',
            ],


            [
                'name'        => 'Can Create Finance Officer Sales Invoice',
                'slug'        => 'create.financeofficer.sales.invoices',
                'description' => 'Finance Officer',
                'model'       => 'Permission',
            ],

            [
                'name'        => 'Can Edit Finance Officer Sales Invoice',
                'slug'        => 'edit.financeofficer.sales.invoices',
                'description' => 'Finance Officer',
                'model'       => 'Permission',
            ],

            [
                'name'        => 'Can Delete Finance Officer Sales Invoice',
                'slug'        => 'delete.financeofficer.sales.invoices',
                'description' => 'Finance Officer',
                'model'       => 'Permission',
            ],

            [
                'name'        => 'Can Manage Finance Officer Sales Invoice',
                'slug'        => 'manage.financeofficer.sales.invoices',
                'description' => 'Finance Officer',
                'model'       => 'Permission',
            ],

            [
                'name'        => 'Can View Finance Officer Sales Invoice',
                'slug'        => 'view.financeofficer.sales.invoices',
                'description' => 'Finance Officer',
                'model'       => 'Permission',
            ],

            [
                'name'        => 'Can Create Finance Officer Sales Receipt',
                'slug'        => 'create.financeofficer.sales.receipts',
                'description' => 'Finance Officer',
                'model'       => 'Permission',
            ],

            [
                'name'        => 'Can Edit Finance Officer Sales Receipt',
                'slug'        => 'edit.financeofficer.sales.receipts',
                'description' => 'Finance Officer',
                'model'       => 'Permission',
            ],

            [
                'name'        => 'Can Delete Finance Officer Sales Receipt',
                'slug'        => 'delete.financeofficer.sales.receipts',
                'description' => 'Finance Officer',
                'model'       => 'Permission',
            ],

            [
                'name'        => 'Can Manage Finance Officer Sales Receipt',
                'slug'        => 'manage.financeofficer.sales.receipts',
                'description' => 'Finance Officer',
                'model'       => 'Permission',
            ],

            [
                'name'        => 'Can View Finance Officer Sales Receipt',
                'slug'        => 'view.financeofficer.sales.receipts',
                'description' => 'Finance Officer',
                'model'       => 'Permission',
            ],

            [
                'name'        => 'Can View Finance Officer Profit Center',
                'slug'        => 'view.financeofficer.profitcenter.profitcenter',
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
