<?php

namespace Damoscky\AccountingFinance\Database\Seeders;

use Damoscky\AccountingFinance\Models\FinanceCategory;
use Damoscky\AccountingFinance\Models\FinanceMeasurement;
use Damoscky\AccountingFinance\Models\FinanceSubCategory;
use Damoscky\AccountingFinance\Models\FinanceProduct;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;
use Damoscky\AccountingFinance\Models\Configuration\FinCompany;
use Damoscky\AccountingFinance\Models\Configuration\FinSection;

class FinanceSeeder extends Seeder
{
    /**
     * Run the database seeds.
     *
     * @return void
     */
    public function run()
    {
        $companies = [
            [
                'companyID' => 'COM0001',
                'name' => 'Packaging',
                'slug' => 'packaging',
                'email' => 'packaging@fanerp.com',
            ],
            [
                'companyID' => 'COM0002',
                'name' => 'Renewable',
                'slug' => 'renewable',
                'email' => 'renewable@fanerp.com',
            ],
            [
                'companyID' => 'COM0003',
                'name' => 'Aluminium City',
                'slug' => 'aluminium_city',
                'email' => 'aluminium_city@fanerp.com',
            ],
        ];

        $sections = [
            [
                'companyName' => 'Packaging',
                'sectionID' => 'SEC0001',
                'name' => 'Aluminium',
                'slug' => 'aluminium',
            ],
            [
                'companyName' => 'Packaging',
                'sectionID' => 'SEC0002',
                'name' => 'Seamless',
                'slug' => 'seamless',
            ],
            [
                'companyName' => 'Packaging',
                'sectionID' => 'SEC0003',
                'name' => 'Laminate',
                'slug' => 'laminate',
            ],
            [
                'companyName' => 'Renewable',
                'sectionID' => 'SEC0004',
                'name' => 'Plastic',
                'slug' => 'plastic',
            ],
            [
                'companyName' => 'Renewable',
                'sectionID' => 'SEC0006',
                'name' => 'Others',
                'slug' => 'others',
            ],
            [
                'companyName' => 'Aluminium City',
                'sectionID' => 'SEC0006',
                'name' => 'All',
                'slug' => 'all',
            ],
        ];

        $categories = [
            [
                'name' => 'Buildings & Land',
                'file_path' => '',
                'created_by' => 1,
            ],
            [
                'name' => 'Machines & Tools',
                'file_path' => '',
                'created_by' => 1,
            ],
            [
                'name' => 'Power & Electricity',
                'file_path' => '',
                'created_by' => 1,
            ],
            [
                'name' => 'Raw Material',
                'file_path' => '',
                'created_by' => 1,
            ],
            [
                'name' => 'Research & Development',
                'file_path' => '',
                'created_by' => 1,
            ],
            [
                'name' => 'Technology',
                'file_path' => '',
                'created_by' => 1,
            ],
            [
                'name' => 'Vehicles',
                'file_path' => '',
                'created_by' => 1,
            ],
            [
                'name' => 'Buildings & Land',
                'file_path' => '',
                'created_by' => 1,
            ],
        ];

        $subcategories = [
            [
                'Finance_category_id' => 7,
                'name' => 'Accessories & Parts',
                'file_path' => '',
                'created_by' => 1,
            ],
            [
                'Finance_category_id' => 3,
                'name' => 'Assembly Line',
                'file_path' => '',
                'created_by' => 1,
            ],
            [
                'Finance_category_id' => 2,
                'name' => 'Machinery',
                'file_path' => '',
                'created_by' => 1,
            ],
        ];

        


        dump("Running Finance company table seeder");
        foreach ($companies as $company) {
            $newcompany = FinCompany::where('name', '=', $company['name'])->first();
            if ($newcompany === null) {
                $newcompany = FinCompany::create([
                    'companyID'          => $company['companyID'],
                    'name'          => $company['name'],
                    'slug'          => $company['slug'],
                    'email'          => $company['email'],
                ]);
            }
        }
        dump("Finance company table seeder ran successfully");


        dump("Running Finance section table seeder");
        foreach ($sections as $section) {
            $newsection = FinSection::where('name', '=', $section['name'])->first();
            if ($newsection === null) {
                $company = FinCompany::where("name", $section['companyName'])->first();
                $newsection = FinSection::create([
                    'company_id'          => $company->id,
                    'sectionID'          => $section['sectionID'],
                    'name'          => $section['name'],
                    'slug'          => $section['slug'],
                ]);
            }
        }
        dump("Finance section table seeder ran successfully");





        // dump("Running Finance category table seeder");
        // foreach ($categories as $category) {
        //     $newcategory = FinanceCategory::where('name', '=', $category['name'])->first();
        //     if ($newcategory === null) {
        //         $newcategory = FinanceCategory::create([
        //             'name'          => $category['name'],
        //             'created_by'    => $category['created_by']
        //         ]);
        //     }
        // }
        // dump("Finance category table seeder ran successfully");



        // dump("Running Finance subcategory table seeder");
        // foreach ($subcategories as $subcategory) {
        //     $newsubcategory = FinanceSubCategory::where('name', '=', $subcategory['name'])->first();
        //     if ($newsubcategory === null) {
        //         $newsubcategory = FinanceSubCategory::create([
        //             'Finance_category_id'          => $subcategory['Finance_category_id'],
        //             'name'          => $subcategory['name'],
        //             'file_path'          => $subcategory['file_path'],
        //             'created_by'      => $subcategory['created_by']
        //         ]);
        //     }
        // }
        // dump("Finance Subcategory table seeder ran successfully");


        
    }
}
