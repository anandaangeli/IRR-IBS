<?php

namespace Database\Seeders;

use App\Models\ApprovalConfig;
use App\Models\MasterPermit;
use App\Models\MasterSite;
use App\Models\User;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $users = [
            ['111001', 'br@ibs.id', 'Budi BR', 'BR', 'INITIATOR'],
            ['111002', 'cf@ibs.id', 'Citra Corp Finance', 'CORPORATE_FINANCE', 'CHECKER1'],
            ['111003', 'budget@ibs.id', 'Bayu Budget', 'BUDGET', 'CHECKER2'],
            ['111004', 'approver1@ibs.id', 'Lilis S.', 'MANAGEMENT', 'APPROVER'],
            ['111005', 'approver2@ibs.id', 'Gaga', 'MANAGEMENT', 'APPROVER'],
            ['111006', 'approver3@ibs.id', 'Nelson F.H.', 'MANAGEMENT', 'APPROVER'],
            ['111007', 'approver4@ibs.id', 'Anni S', 'MANAGEMENT', 'APPROVER'],
            ['111008', 'approver5@ibs.id', 'Makmur J', 'MANAGEMENT', 'APPROVER'],
            ['111009', 'cc@ibs.id', 'Penerima CC', 'MANAGEMENT', 'APPROVER'], // hanya menerima salinan email
            ['111000', 'admin@ibs.id', 'Admin System', 'IT', 'ADMIN'],
        ];
        foreach ($users as [$nik, $email, $name, $dept, $role]) {
            User::updateOrCreate(['nik' => $nik], compact('email', 'name', 'role') + ['department' => $dept, 'password' => 'password']);
        }

        foreach ([
            ['JKT001', 'Menara IBS', 'Jakarta', 'Jl. Jenderal Sudirman, Jakarta', 20, 1],
            ['JKT002', 'World Capital Tower', 'DKI Jakarta', 'Jl. Mega Kuningan Barat No. 3, Kuningan, Jakarta', 69, 1],
        ] as [$id, $name, $region, $addr, $floors, $towers]) {
            MasterSite::updateOrCreate(['site_id' => $id], ['site_name' => $name, 'region' => $region, 'building_type' => 'Office', 'address' => $addr, 'total_floor' => $floors, 'building_tower_count' => $towers]);
        }

        foreach ([['IBC', 'In-Building Coverage', 1], ['OPN', 'Open Net', 2], ['CMP', 'Composite (IBC + Open Net)', 1]] as [$code, $desc, $type]) {
            MasterPermit::updateOrCreate(['permit_id' => $code], ['permit_desc' => $desc, 'product_code' => $code, 'type_workflow' => $type]);
            foreach ([['CHECKER1', 1, '111002', 'cf@ibs.id'], ['CHECKER2', 1, '111003', 'budget@ibs.id'], ...array_map(fn ($i) => ['APPROVAL', $i, (string) (111003 + $i), "approver{$i}@ibs.id"], range(1, 5)), ['CC', 1, '111009', 'cc@ibs.id']] as [$type_, $lvl, $nik, $email]) {
                ApprovalConfig::updateOrCreate(['permit_id' => $code, 'type' => $type_, 'lvl_approval' => $lvl, 'nik' => $nik], ['email_approval' => $email]);
            }
        }
    }
}
