<?php

namespace SbscPackage\Finance\Database\Seeders;

use SbscPackage\Finance\Models\FinanceCategory;
use SbscPackage\Finance\Models\FinanceMeasurement;
use SbscPackage\Finance\Models\FinanceSubCategory;
use SbscPackage\Finance\Models\FinanceProduct;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class FinanceSeeder extends Seeder
{
    /**
     * Run the database seeds.
     *
     * @return void
     */
    public function run()
    {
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





        dump("Running Finance category table seeder");
        foreach ($categories as $category) {
            $newcategory = FinanceCategory::where('name', '=', $category['name'])->first();
            if ($newcategory === null) {
                $newcategory = FinanceCategory::create([
                    'name'          => $category['name'],
                    'created_by'    => $category['created_by']
                ]);
            }
        }
        dump("Finance category table seeder ran successfully");



        dump("Running Finance subcategory table seeder");
        foreach ($subcategories as $subcategory) {
            $newsubcategory = FinanceSubCategory::where('name', '=', $subcategory['name'])->first();
            if ($newsubcategory === null) {
                $newsubcategory = FinanceSubCategory::create([
                    'Finance_category_id'          => $subcategory['Finance_category_id'],
                    'name'          => $subcategory['name'],
                    'file_path'          => $subcategory['file_path'],
                    'created_by'      => $subcategory['created_by']
                ]);
            }
        }
        dump("Finance Subcategory table seeder ran successfully");


        
    }
}
