<?php

namespace Database\Seeders;

use App\Models\CustomerAddress;
use App\Models\User;
use App\Models\Vendor;
use App\Models\VendorShippingSetting;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's accounts and vendors, then the product catalog.
     */
    public function run(): void
    {
        // 1. USERS
        $superAdmin = User::updateOrCreate(
            ['email' => 'admin@tendaku.com'],
            [
                'name' => 'Super Administrator Tendaku',
                'password' => Hash::make('password'),
                'role' => 'super_admin',
                'email_verified_at' => now(),
            ]
        );

        // Pelanggan 1 & 2
        $customer1 = User::updateOrCreate(
            ['email' => 'test@example.com'],
            [
                'name' => 'Test Customer',
                'password' => Hash::make('password'),
                'role' => 'customer',
                'phone' => '081234567800',
                'email_verified_at' => now(),
            ]
        );

        $customer2 = User::updateOrCreate(
            ['email' => 'byan@example.com'],
            [
                'name' => 'Byan Customer',
                'password' => Hash::make('password'),
                'role' => 'customer',
                'phone' => '089876543210',
                'email_verified_at' => now(),
            ]
        );

        CustomerAddress::updateOrCreate(
            ['user_id' => $customer1->id, 'label' => 'Rumah'],
            [
                'recipient_name' => $customer1->name,
                'phone_number' => '081234567800',
                'full_address' => 'Jl. Candi Panggung Barat No. 18',
                'province' => 'Jawa Timur',
                'city' => 'Malang',
                'district' => 'Lowokwaru',
                'village' => 'Mojolangu',
                'postal_code' => '65142',
                'latitude' => -7.9406,
                'longitude' => 112.6121,
                'notes' => 'Rumah pagar hitam dekat pertigaan.',
                'is_default' => true,
            ]
        );

        CustomerAddress::updateOrCreate(
            ['user_id' => $customer2->id, 'label' => 'Rumah'],
            [
                'recipient_name' => $customer2->name,
                'phone_number' => '089876543210',
                'full_address' => 'Jl. Agus Salim No. 23',
                'province' => 'Jawa Timur',
                'city' => 'Batu',
                'district' => 'Batu',
                'village' => 'Sisir',
                'postal_code' => '65314',
                'latitude' => -7.8712,
                'longitude' => 112.5249,
                'notes' => 'Rumah berada di sisi utara jalan.',
                'is_default' => true,
            ]
        );

        // -------------------------------------------------------------
        // 2. VENDOR 1 (Tendaku Central Camp - Malang)
        // -------------------------------------------------------------
        $vendor1 = Vendor::updateOrCreate(
            ['slug' => 'tendaku-store-central'],
            [
                'name' => 'Tendaku Store Central',
                'description' => 'Penyedia utama alat camping dan outdoor gear terlengkap di Malang.',
                'phone' => '081234567890',
                'email' => 'store@tendaku.com',
                'address' => 'Jl. Outdoor Adventure No. 45, Lowokwaru',
                'city' => 'Malang',
                'latitude' => -7.9562,
                'longitude' => 112.6143,
                'logo_url' => 'https://images.unsplash.com/photo-1504280390367-361c6d9f38f4?auto=format&fit=crop&w=400&q=80',
                'status' => 'active',
                'commission_rate' => 0.0500,
                'approved_at' => now(),
                'approved_by' => $superAdmin->id,
            ]
        );

        // Owner Vendor 1
        $owner1 = User::updateOrCreate(
            ['email' => 'owner@tendaku.com'],
            [
                'name' => 'Arsya Owner Tendaku',
                'password' => Hash::make('password'),
                'role' => 'vendor_owner',
                'vendor_id' => $vendor1->id,
                'phone' => '081122334455',
                'email_verified_at' => now(),
            ]
        );

        // Admin / Kasir Vendor 1
        $kasir1 = User::updateOrCreate(
            ['email' => 'kasir@tendaku.com'],
            [
                'name' => 'Kasir Tendaku',
                'password' => Hash::make('password'),
                'role' => 'vendor_admin',
                'vendor_id' => $vendor1->id,
                'phone' => '081122334466',
                'email_verified_at' => now(),
            ]
        );

        // Akun Vendor bawaan develop (agar rekan tim yang login pakai vendor@tendaku.com tetap bisa masuk)
        User::updateOrCreate(
            ['email' => 'vendor@tendaku.com'],
            [
                'name' => 'Vendor Admin',
                'password' => Hash::make('password'),
                'role' => 'vendor_owner',
                'vendor_id' => $vendor1->id,
                'email_verified_at' => now(),
            ]
        );

        // -------------------------------------------------------------
        // 3. VENDOR 2 (Mountaineer Outdoor Gear - Batu)
        // -------------------------------------------------------------
        $vendor2 = Vendor::updateOrCreate(
            ['slug' => 'mountaineer-outdoor-gear'],
            [
                'name' => 'Mountaineer Outdoor Gear',
                'description' => 'Spesialis sewa perlengkapan pendakian gunung dan ekspedisi di Kota Batu.',
                'phone' => '082233445566',
                'email' => 'contact@mountaineer.id',
                'address' => 'Jl. Panglima Sudirman No. 88',
                'city' => 'Batu',
                'latitude' => -7.8726,
                'longitude' => 112.5234,
                'logo_url' => 'https://images.unsplash.com/photo-1510312305653-8ed496efae75?auto=format&fit=crop&w=400&q=80',
                'status' => 'active',
                'commission_rate' => 0.0500,
                'approved_at' => now(),
                'approved_by' => $superAdmin->id,
            ]
        );

        // Owner Vendor 2
        $owner2 = User::updateOrCreate(
            ['email' => 'owner2@tendaku.com'],
            [
                'name' => 'Boby Owner Mountaineer',
                'password' => Hash::make('password'),
                'role' => 'vendor_owner',
                'vendor_id' => $vendor2->id,
                'phone' => '082233445577',
                'email_verified_at' => now(),
            ]
        );

        // Kasir Vendor 2
        User::updateOrCreate(
            ['email' => 'kasir2@tendaku.com'],
            [
                'name' => 'Kasir Mountaineer',
                'password' => Hash::make('password'),
                'role' => 'vendor_admin',
                'vendor_id' => $vendor2->id,
                'phone' => '082233445588',
                'email_verified_at' => now(),
            ]
        );

        // -------------------------------------------------------------
        // 3b. VENDOR 3 (Bromo Camp Adventure - Status Pending Approval)
        // -------------------------------------------------------------
        $vendor3 = Vendor::updateOrCreate(
            ['slug' => 'bromo-camp-adventure'],
            [
                'name' => 'Bromo Camp Adventure',
                'description' => 'Penyedia tenda kemping kawasan Taman Nasional Bromo Tengger Semeru.',
                'phone' => '083344556677',
                'email' => 'bromo@campadventure.id',
                'address' => 'Jl. Raya Bromo No. 12, Sukapura',
                'city' => 'Probolinggo',
                'latitude' => -7.9220,
                'longitude' => 112.9580,
                'status' => 'pending',
                'commission_rate' => 0.0500,
                'approved_at' => null,
                'approved_by' => null,
            ]
        );

        foreach ([
            $vendor1->id => ['rate_per_km' => 2000, 'weight_threshold_kg' => 10, 'extra_weight_fee_per_kg' => 1000],
            $vendor2->id => ['rate_per_km' => 2500, 'weight_threshold_kg' => 10, 'extra_weight_fee_per_kg' => 1250],
            $vendor3->id => ['rate_per_km' => 3000, 'weight_threshold_kg' => 8, 'extra_weight_fee_per_kg' => 1500],
        ] as $vendorId => $shippingSetting) {
            VendorShippingSetting::updateOrCreate(
                ['vendor_id' => $vendorId],
                $shippingSetting
            );
        }

        User::updateOrCreate(
            ['email' => 'owner3@tendaku.com'],
            [
                'name' => 'Owner Bromo Camp',
                'password' => Hash::make('password'),
                'role' => 'vendor_owner',
                'vendor_id' => $vendor3->id,
                'phone' => '083344556688',
                'email_verified_at' => now(),
            ]
        );

        // -------------------------------------------------------------
        // 4. KATALOG PRODUK (tanpa menyentuh akun)
        // -------------------------------------------------------------
        $this->call(ProductCatalogSeeder::class);
    }
}
