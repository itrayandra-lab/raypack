<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\SampleRequest;
use App\Models\Customer;
use App\Models\Brand;
use App\Models\ProductCategory;
use App\Models\User;

class SampleRequestSeeder extends Seeder
{
    public function run()
    {
        $customers = Customer::all();
        $brands = Brand::all();
        $categories = ProductCategory::all();
        $users = User::all();

        if ($customers->isEmpty() || $brands->isEmpty() || $categories->isEmpty() || $users->isEmpty()) {
            $this->command->warn('Pastikan data Customer, Brand, ProductCategory, dan User sudah ada sebelum menjalankan seeder ini.');
            return;
        }

        $sampleRequests = [
            [
                'no_request' => 'LRY26-S001',
                'customer_id' => $customers->first()->id,
                'brand_id' => $brands->first()->id,
                'product_name' => 'Serum Vitamin C Brightening',
                'type_request' => 'New Product',
                'product_purpose' => 'Serum untuk mencerahkan kulit dan mengurangi dark spot dengan kandungan Vitamin C 15%',
                'category_id' => $categories->where('category_name', 'like', '%Serum%')->first()->id ?? $categories->first()->id,
                'benchmark' => 'The Ordinary Vitamin C Suspension 23%, Skinceuticals CE Ferulic',
                'target_price' => 150000,
                'distribution_channel' => 'BPOM, Online, Klinik',
                'launching_schedule' => '2026-06-01',
                'skin_type' => 'All Skin Types',
                'product_application' => 'Face',
                'claim' => 'Mencerahkan kulit, mengurangi dark spot, antioksidan tinggi',
                'how_to_use' => 'Gunakan 2-3 tetes pada wajah yang telah dibersihkan, pagi dan malam hari',
                'color' => 'Clear to Light Yellow',
                'fragrance' => 'Fragrance Free',
                'formulation' => 'Serum',
                'netto_value' => 30,
                'active_ingredients' => 'Vitamin C (L-Ascorbic Acid) 15%, Vitamin E, Ferulic Acid',
                'note_marketing' => 'Target market: millennials dan gen Z yang concern dengan skincare. Price point premium tapi affordable.',
                'status' => 'new',
                'created_by' => $users->first()->id,
            ],
            [
                'no_request' => 'LRY26-S002',
                'customer_id' => $customers->skip(1)->first()->id ?? $customers->first()->id,
                'brand_id' => $brands->skip(1)->first()->id ?? $brands->first()->id,
                'product_name' => 'Moisturizer Hyaluronic Acid',
                'type_request' => 'Reformulation',
                'product_purpose' => 'Pelembab wajah dengan kandungan Hyaluronic Acid untuk hidrasi optimal',
                'category_id' => $categories->where('category_name', 'like', '%Moisturizer%')->first()->id ?? $categories->first()->id,
                'benchmark' => 'Neutrogena Hydro Boost, Hada Labo Gokujyun',
                'target_price' => 85000,
                'distribution_channel' => 'BPOM, Online, Retail',
                'launching_schedule' => '2026-04-15',
                'skin_type' => 'Dry to Normal',
                'product_application' => 'Face',
                'claim' => 'Hidrasi 24 jam, plumping effect, non-comedogenic',
                'how_to_use' => 'Aplikasikan pada wajah dan leher setelah serum, pagi dan malam',
                'color' => 'White',
                'fragrance' => 'Light Fresh',
                'formulation' => 'Gel Cream',
                'netto_value' => 50,
                'active_ingredients' => 'Hyaluronic Acid, Ceramide, Niacinamide',
                'note_marketing' => 'Reformulasi produk existing untuk improve texture dan absorption',
                'status' => 'pending',
                'created_by' => $users->skip(1)->first()->id ?? $users->first()->id,
            ],
            [
                'no_request' => 'LRY26-S003',
                'customer_id' => $customers->first()->id,
                'brand_id' => $brands->first()->id,
                'product_name' => 'Sunscreen SPF 50 PA+++',
                'type_request' => 'New Product',
                'product_purpose' => 'Tabir surya dengan perlindungan tinggi untuk aktivitas outdoor',
                'category_id' => $categories->where('category_name', 'like', '%Sunscreen%')->first()->id ?? $categories->first()->id,
                'benchmark' => 'Biore UV Aqua Rich, La Roche Posay Anthelios',
                'target_price' => 65000,
                'distribution_channel' => 'BPOM, Online, Pharmacy',
                'launching_schedule' => '2026-03-01',
                'skin_type' => 'All Skin Types',
                'product_application' => 'Face & Body',
                'claim' => 'SPF 50 PA+++, water resistant, non-greasy',
                'how_to_use' => 'Aplikasikan 15 menit sebelum terpapar sinar matahari, reapply setiap 2 jam',
                'color' => 'White',
                'fragrance' => 'Fresh Ocean',
                'formulation' => 'Lotion',
                'netto_value' => 60,
                'active_ingredients' => 'Zinc Oxide, Titanium Dioxide, Octinoxate',
                'note_marketing' => 'Target untuk segmen mass market dengan kualitas premium',
                'note_rnd' => 'Perlu testing water resistance dan non-comedogenic claim',
                'status' => 'release',
                'created_by' => $users->first()->id,
                'updated_by' => $users->skip(2)->first()->id ?? $users->first()->id,
            ]
        ];

        foreach ($sampleRequests as $request) {
            SampleRequest::create($request);
        }

        $this->command->info('Sample Request seeder berhasil dijalankan!');
    }
}