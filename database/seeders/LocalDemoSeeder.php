<?php

namespace Database\Seeders;

use App\Enums\UserRole;
use App\Models\Counter;
use App\Models\Issuer;
use App\Models\Service;
use App\Models\ServiceCategory;
use App\Models\User;
use Illuminate\Database\Seeder;
use RuntimeException;

class LocalDemoSeeder extends Seeder
{
    public function run(): void
    {
        if (app()->isProduction()) {
            throw new RuntimeException('LocalDemoSeeder cannot be run in production.');
        }

        $demoPassword = env('TQMS_DEMO_PASSWORD', 'ChangeMe123!');

        $opdCat = ServiceCategory::updateOrCreate(
            ['name' => 'OPD'],
            ['display_order' => 1, 'is_active' => true]
        );
        $ipdCat = ServiceCategory::updateOrCreate(
            ['name' => 'IPD'],
            ['display_order' => 2, 'is_active' => true]
        );
        $imgCat = ServiceCategory::updateOrCreate(
            ['name' => 'Imaging'],
            ['display_order' => 3, 'is_active' => true]
        );

        $reg = Service::updateOrCreate(
            ['token_prefix' => 'REG'],
            ['category_id' => $opdCat->id, 'name' => 'Registration', 'icon' => 'registration', 'display_order' => 1, 'is_active' => true]
        );
        $opd = Service::updateOrCreate(
            ['token_prefix' => 'OPD'],
            ['category_id' => $opdCat->id, 'name' => 'OPD Billing', 'icon' => 'billing', 'display_order' => 2, 'is_active' => true]
        );
        $adm = Service::updateOrCreate(
            ['token_prefix' => 'ADM'],
            ['category_id' => $ipdCat->id, 'name' => 'Admission', 'icon' => 'admission', 'display_order' => 3, 'is_active' => true]
        );
        $ipb = Service::updateOrCreate(
            ['token_prefix' => 'IPB'],
            ['category_id' => $ipdCat->id, 'name' => 'IPD Billing', 'icon' => 'billing', 'display_order' => 4, 'is_active' => true]
        );
        $xr = Service::updateOrCreate(
            ['token_prefix' => 'XR'],
            ['category_id' => $imgCat->id, 'name' => 'X-Ray', 'icon' => 'xray', 'display_order' => 5, 'is_active' => true]
        );
        $ct = Service::updateOrCreate(
            ['token_prefix' => 'CT'],
            ['category_id' => $imgCat->id, 'name' => 'CT Scan', 'icon' => 'ct', 'display_order' => 6, 'is_active' => true]
        );
        $mri = Service::updateOrCreate(
            ['token_prefix' => 'MRI'],
            ['category_id' => $imgCat->id, 'name' => 'MRI', 'icon' => 'mri', 'display_order' => 7, 'is_active' => true]
        );
        $usg = Service::updateOrCreate(
            ['token_prefix' => 'USG'],
            ['category_id' => $imgCat->id, 'name' => 'USG', 'icon' => 'ultrasound', 'display_order' => 8, 'is_active' => true]
        );

        $opdIssuer = Issuer::updateOrCreate(
            ['name' => 'OPD Issuer'],
            [
                'slug' => 'opd',
                'location' => 'Ground Floor OPD Lobby',
                'is_active' => true,
                'token_cutoff_time' => '06:00:00',
                'work_start_time' => null,
                'work_end_time' => null,
                'is_24_hours' => true,
            ]
        );
        $opdIssuer->services()->sync([$reg->id, $opd->id]);

        $ipdIssuer = Issuer::updateOrCreate(
            ['name' => 'IPD Issuer'],
            [
                'slug' => 'ipd',
                'location' => 'Admission Desk',
                'is_active' => true,
                'token_cutoff_time' => '06:00:00',
                'work_start_time' => null,
                'work_end_time' => null,
                'is_24_hours' => true,
            ]
        );
        $ipdIssuer->services()->sync([$adm->id, $ipb->id]);

        $imgIssuer = Issuer::updateOrCreate(
            ['name' => 'Imaging Issuer'],
            [
                'slug' => 'imaging',
                'location' => 'Radiology Reception',
                'is_active' => true,
                'token_cutoff_time' => '06:00:00',
                'work_start_time' => '06:00:00',
                'work_end_time' => '22:00:00',
                'is_24_hours' => false,
            ]
        );
        $imgIssuer->services()->sync([$xr->id, $ct->id, $mri->id, $usg->id]);

        $c01 = Counter::updateOrCreate(
            ['code' => 'C01'],
            ['name' => 'Counter 01', 'location' => 'OPD Hall', 'is_active' => true]
        );
        $c01->services()->sync([$reg->id]);

        $c02 = Counter::updateOrCreate(
            ['code' => 'C02'],
            ['name' => 'Counter 02', 'location' => 'OPD Hall', 'is_active' => true]
        );
        $c02->services()->sync([$reg->id, $opd->id]);

        $c03 = Counter::updateOrCreate(
            ['code' => 'C03'],
            ['name' => 'Counter 03', 'location' => 'IPD Desk', 'is_active' => true]
        );
        $c03->services()->sync([$adm->id]);

        $c04 = Counter::updateOrCreate(
            ['code' => 'C04'],
            ['name' => 'Counter 04', 'location' => 'IPD Desk', 'is_active' => true]
        );
        $c04->services()->sync([$ipb->id]);

        $c05 = Counter::updateOrCreate(
            ['code' => 'C05'],
            ['name' => 'Counter 05', 'location' => 'Imaging Wing', 'is_active' => true]
        );
        $c05->services()->sync([$xr->id]);

        $c06 = Counter::updateOrCreate(
            ['code' => 'C06'],
            ['name' => 'Counter 06', 'location' => 'Imaging Wing', 'is_active' => true]
        );
        $c06->services()->sync([$ct->id, $mri->id]);

        $c07 = Counter::updateOrCreate(
            ['code' => 'C07'],
            ['name' => 'Counter 07', 'location' => 'Imaging Wing', 'is_active' => true]
        );
        $c07->services()->sync([$usg->id]);

        User::updateOrCreate(
            ['username' => 'admin'],
            [
                'name' => 'Hospital Admin',
                'password' => $demoPassword,
                'role' => UserRole::ADMIN,
                'issuer_id' => null,
                'counter_id' => null,
                'is_active' => true,
            ]
        );

        User::updateOrCreate(
            ['username' => 'issuer.opd'],
            [
                'name' => 'OPD Issuer Operator',
                'password' => $demoPassword,
                'role' => UserRole::ISSUER,
                'issuer_id' => $opdIssuer->id,
                'counter_id' => null,
                'is_active' => true,
            ]
        );

        User::updateOrCreate(
            ['username' => 'issuer.imaging'],
            [
                'name' => 'Imaging Issuer Operator',
                'password' => $demoPassword,
                'role' => UserRole::ISSUER,
                'issuer_id' => $imgIssuer->id,
                'counter_id' => null,
                'is_active' => true,
            ]
        );

        User::updateOrCreate(
            ['username' => 'counter.c01'],
            [
                'name' => 'Counter C01 Operator',
                'password' => $demoPassword,
                'role' => UserRole::COUNTER_OPERATOR,
                'issuer_id' => null,
                'counter_id' => $c01->id,
                'is_active' => true,
            ]
        );

        User::updateOrCreate(
            ['username' => 'counter.c02'],
            [
                'name' => 'Counter C02 Operator',
                'password' => $demoPassword,
                'role' => UserRole::COUNTER_OPERATOR,
                'issuer_id' => null,
                'counter_id' => $c02->id,
                'is_active' => true,
            ]
        );

        User::updateOrCreate(
            ['username' => 'counter.c05'],
            [
                'name' => 'Counter C05 Operator',
                'password' => $demoPassword,
                'role' => UserRole::COUNTER_OPERATOR,
                'issuer_id' => null,
                'counter_id' => $c05->id,
                'is_active' => true,
            ]
        );
    }
}
