<?php

namespace Database\Seeders;

use Domain\Auth\Database\Seeders\UserSeeder;
use Domain\Employees\Database\Seeders\CertificateSeeder;
use Domain\Employees\Database\Seeders\EmployeeLocationSeeder;
use Domain\Employees\Database\Seeders\EmployeeRoleSeeder;
use Domain\Employees\Database\Seeders\EmployeeSeeder;
use Domain\Employees\Database\Seeders\SkillSeeder;
use Illuminate\Database\Seeder;

class DemoSeeder extends Seeder
{
    public function run(): void
    {
        if (app()->environment('production')) {
            $this->command?->warn('DemoSeeder slaat productie over.');

            return;
        }

        $this->call([
            PermissionSeeder::class,
            SuperAdminRoleSeeder::class,
            EmployeeLocationSeeder::class,
            SkillSeeder::class,
            CertificateSeeder::class,
            EmployeeRoleSeeder::class,
            DemoOrganizationSeeder::class,
            EmployeeSeeder::class,
            DemoAccessSeeder::class,
            UserSeeder::class,
            CustomerPortalDemoSeeder::class,
            DemoAccountSeeder::class,
            FieldServiceDummySeeder::class,
            DemoTodaySeeder::class,
            KnowledgeDemoSeeder::class,
            HelpGuideSeeder::class,
        ]);

        $this->command?->info('Demo-data is klaar. Wachtwoord voor de demo-accounts: HanabDemo2026');
        $this->command?->table(
            ['Rol', 'Account'],
            [
                ['Beheerder Field Service / Smoelenboek', 'admin@hanab.test'],
                ['Monteur', 'medewerker@hanab.test'],
                ['Planner', 'planner@hanab.test'],
                ['Super-admin', 'agent@hanab.test'],
                ['Klantbeheerder Rivierenstad', 'klantbeheerder@rivierenstad.example.test'],
                ['Melder Westpoort', 'melder.westpoort@rivierenstad.example.test'],
                ['Melder Rijnpark', 'melder.rijnpark@rivierenstad.example.test'],
                ['Klantbeheerder Havenstad', 'klantbeheerder@havenstad.example.test'],
                ['Melder Maasvlakte', 'melder.maasvlakte@havenstad.example.test'],
            ],
        );
    }
}
