<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\ProductType;
use App\Models\ProductTypeName;
use App\Models\Unit;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class UserSeeder extends Seeder
{
    public function run(): void
    {
        // Create Admin
        $admin = User::create([
            'name' => 'Admin User',
            'email' => 'admin@admin.com',
            'password' => Hash::make('password'),
        ]);
        $admin->assignRole('admin');

        // Create Cashier
        $cashier = User::create([
            'name' => 'Cashier User',
            'email' => 'cashier@cashier.com',
            'password' => Hash::make('password'),
        ]);
        $cashier->assignRole('cashier');

        ProductType::insert([
            ['name' => 'WHOLESALE'],
            ['name' => 'RETAIL'],
        ]);

        Unit::insert([
            ['unit_name' => 'PIECE'],
            ['unit_name' => 'DOZEN'],
            ['unit_name' => 'TRAY'],
            ['unit_name' => 'PACK'],
            ['unit_name' => 'BOX'],
            ['unit_name' => 'CARTON'],
            ['unit_name' => 'CASE'],
            ['unit_name' => 'BUNDLE'],
            ['unit_name' => 'KILOGRAM'],
            ['unit_name' => 'GRAM'],
            ['unit_name' => 'METRIC TON'],
            ['unit_name' => 'QUINTAL'],
            ['unit_name' => 'POUND'],
            ['unit_name' => 'OUNCE'],
            ['unit_name' => 'LITER'],
            ['unit_name' => 'MILLILITER'],
            ['unit_name' => 'GALLON'],
            ['unit_name' => 'DRUM'],
            ['unit_name' => 'CAN'],
            ['unit_name' => 'BOTTLE'],
            ['unit_name' => 'SACK'],
            ['unit_name' => 'BAG'],
            ['unit_name' => 'BUSHEL'],
            ['unit_name' => 'CUBIC METER'],
            ['unit_name' => 'SLAB'],
            ['unit_name' => 'FILLET'],
        ]);

        Category::insert([
            ...collect([
                // General Merchandise
                'Groceries',
                'Beverages',
                'Snacks',
                'Fresh Produce',
                'Meat & Poultry',
                'Seafood',
                'Dairy Products',
                'Bakery',
                'Frozen Foods',
                'Canned Goods',
                'Condiments & Sauces',
                'Spices & Seasonings',
                'Grains & Pasta',
                'Health & Wellness',
                'Vitamins & Supplements',

                // Household
                'Cleaning Supplies',
                'Laundry Products',
                'Paper Products',
                'Kitchen Essentials',
                'Home & Living',
                'Pet Supplies',

                // Personal Care
                'Toiletries',
                'Hair Care',
                'Skin Care',
                'Oral Care',
                'Cosmetics & Beauty',

                // Baby & Kids
                'Baby Food',
                'Diapers & Wipes',
                'Toys & Games',

                // Electronics
                'Mobile Phones',
                'Laptops & Tablets',
                'Chargers & Accessories',
                'Audio Equipment',
                'Cameras & Drones',
                'Smart Home Devices',

                // Apparel
                'Men\'s Clothing',
                'Women\'s Clothing',
                'Footwear',
                'Bags & Accessories',

                // Others
                'Books & Stationery',
                'Sports & Fitness',
                'Automotive',
                'Hardware & Tools',
                'Gardening Supplies',
            ])->map(fn ($name) => [
                'name' => strtoupper($name),
                'slug' => Str::slug($name),
                'description' => null,
                'is_active' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ])
                ->toArray()
        ]);
    }

}
