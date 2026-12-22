<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        // Run core production-safe, idempotent seeders in order.
        // Demo/sample seeders (TourPackageSeeder, ComprehensiveTripSeeder,
        // DummyBookingsSeeder, TripSeeder, TripItinerarySeeder) are intentionally
        // excluded so re-running DatabaseSeeder never duplicates or pollutes live data.
        $this->call([
            RoleSeeder::class,
            GranularPermissionsSeeder::class,
            AdminUserSeeder::class,
            SettingSeeder::class,
            CompanySeeder::class,
            BannerSeeder::class,
            CountrySeeder::class,
            QuestionSeeder::class,
        ]);
    }
}
