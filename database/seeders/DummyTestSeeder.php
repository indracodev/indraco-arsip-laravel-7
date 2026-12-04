<?php

namespace Database\Seeders;

use App\Models\Archive;
use App\Models\ArchiveItem;
use App\Models\Department;
use App\Models\MasterArchive;
use App\Models\SubDepartment;
use App\Models\User;
use App\Models\WarehouseEntryLog;
use App\Models\WarehouseLocation;
use App\Models\WarehouseRackSlot;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class DummyTestSeeder extends Seeder
{
    public function run(): void
    {
        DB::transaction(function (): void {
            $hcs = Department::query()->where('code', 'HCS')->firstOrFail();
            $fat = Department::query()->where('code', 'FAT')->firstOrFail();
            $picHcs = User::query()->where('department_id', $hcs->id)->first() ?? User::query()->where('role', 'admin')->firstOrFail();
            $picFat = User::query()->where('department_id', $fat->id)->first() ?? $picHcs;
            $gudang = User::query()->where('role', 'pic_gudang')->first() ?? $picHcs;

            // 1. Master Sub-Departemen & Master Berkas HCS
            $hcsSubs = [];
            foreach ([
                ['REC', 'Recruitment & Onboarding', 3],
                ['PAY', 'Payroll & Compensation', 5],
                ['IR', 'Industrial Relations & Legal', 5],
            ] as [$code, $name, $years]) {
                $hcsSubs[$code] = SubDepartment::query()->firstOrCreate(
                    ['department_id' => $hcs->id, 'code' => $code],
                    ['name' => $name, 'retention_years' => $years, 'is_active' => 1]
                );
            }

            foreach ([
                ['HCS-01', 'Kontrak Kerja PKWT/PKWTT', 'Kepegawaian', 'REC'],
                ['HCS-02', 'Slip Gaji Bulanan', 'Keuangan & Payroll', 'PAY'],
                ['HCS-03', 'Berkas BPJS Kesehatan & TK', 'Kesejahteraan', 'PAY'],
                ['HCS-04', 'Surat Peringatan (SP)', 'Hubungan Industrial', 'IR'],
                ['HCS-05', 'Absensi & Lembur', 'Operasional HR', 'PAY'],
                ['HCS-06', 'Dokumen Pelatihan Karyawan', 'Pengembangan SDM', 'REC'],
            ] as [$code, $name, $type, $subCode]) {
                MasterArchive::query()->firstOrCreate(
                    ['department_id' => $hcs->id, 'code' => $code],
                    ['sub_department_id' => $hcsSubs[$subCode]->id, 'name' => $name, 'document_type' => $type, 'is_active' => 1]
                );
            }

            // 2. Master Sub-Departemen & Master Berkas FIN (FAT)
            $fatSubs = [];
            foreach ([
                ['ACC', 'Akuntansi & Pembukuan', 5],
                ['TAX', 'Perpajakan (Tax & E-Faktur)', 10],
                ['TRS', 'Keuangan & Treasury', 5],
            ] as [$code, $name, $years]) {
                $fatSubs[$code] = SubDepartment::query()->firstOrCreate(
                    ['department_id' => $fat->id, 'code' => $code],
                    ['name' => $name, 'retention_years' => $years, 'is_active' => 1]
                );
            }

            foreach ([
                ['FAT-06', 'Faktur Pajak Keluaran', 'Perpajakan', 'TAX'],
                ['FAT-07', 'Rekonsiliasi Bank Bulanan', 'Keuangan', 'TRS'],
                ['FAT-08', 'Bukti Kas Keluar / Voucher', 'Akuntansi', 'ACC'],
                ['FAT-09', 'Laporan Neraca & Laba Rugi', 'Akuntansi', 'ACC'],
            ] as [$code, $name, $type, $subCode]) {
                MasterArchive::query()->firstOrCreate(
                    ['department_id' => $fat->id, 'code' => $code],
                    ['sub_department_id' => $fatSubs[$subCode]->id, 'name' => $name, 'document_type' => $type, 'is_active' => 1]
                );
            }

            // 3. 4 Box Dummy Siap Uji (2 in_warehouse normal, 2 H-15 jatuh tempo)
            $rack = WarehouseLocation::query()
                ->where('location_type', 'rack')
                ->where('is_active', true)
                ->whereHas('slots', fn ($q) => $q->where('status', 'empty')->whereNull('archive_id'))
                ->first();

            if (! $rack) {
                return;
            }

            $boxes = [
                [$hcs->id, $hcsSubs['PAY']->id, $picHcs->id, 'PT/HCS/2026/9001', 'Box Dummy HCS - Payroll Q1 2026', 'Keuangan & Payroll', 'Slip Gaji Bulanan', now()->addYears(2)],
                [$fat->id, $fatSubs['TAX']->id, $picFat->id, 'PT/FAT/2026/9002', 'Box Dummy FIN - Faktur Pajak Q1 2026', 'Perpajakan', 'Faktur Pajak Keluaran', now()->addYears(2)],
                [$hcs->id, $hcsSubs['REC']->id, $picHcs->id, 'PT/HCS/2026/9003', 'Box Dummy HCS - Kontrak PKWT (Jatuh Tempo H-15)', 'Kepegawaian', 'Kontrak Kerja PKWT/PKWTT', now()->addDays(15)],
                [$fat->id, $fatSubs['ACC']->id, $picFat->id, 'PT/FAT/2026/9004', 'Box Dummy FIN - Bukti Kas 2021 (Jatuh Tempo H-15)', 'Akuntansi', 'Bukti Kas Keluar / Voucher', now()->addDays(15)],
            ];

            foreach ($boxes as [$deptId, $subId, $userId, $boxNum, $title, $docType, $itemName, $expiry]) {
                if (Archive::query()->where('box_number', $boxNum)->exists()) {
                    continue;
                }
                $slot = WarehouseRackSlot::query()
                    ->where('warehouse_location_id', $rack->id)
                    ->where('status', 'empty')
                    ->whereNull('archive_id')
                    ->orderBy('id')
                    ->first();

                if (! $slot) {
                    break;
                }

                $archive = new Archive([
                    'title' => $title,
                    'sub_department_id' => $subId,
                    'document_type' => $docType,
                    'physical_condition' => 'Baik / Box Karton Standar TB 30g',
                    'periode' => '24 Bulan',
                    'periode_doc' => '24 Bulan',
                    'period_text' => '2026-01 s/d 2026-03',
                    'period_start_date' => '2026-01-01',
                    'period_end_date' => '2026-03-31',
                    'retention_years' => 2,
                    'retention_expiry_date' => $expiry->format('Y-m-d'),
                    'content_description' => "1. {$itemName} (2026-01 s/d 2026-03) - Data Dummy Uji",
                    'warehouse_location_id' => $rack->id,
                    'warehouse_rack_slot_id' => $slot->id,
                    'company_name' => 'PT INDRACO GLOBAL INDONESIA',
                    'tgl_penyerahan' => now()->format('Y-m-d'),
                ]);
                $archive->department_id = $deptId;
                $archive->created_by_user_id = $userId;
                $archive->box_number = $boxNum;
                $archive->status = 'in_warehouse';
                $archive->save();

                ArchiveItem::query()->create([
                    'archive_id' => $archive->id,
                    'item_number' => 1,
                    'document_name' => $itemName,
                    'period_start' => '2026-01',
                    'period_end' => '2026-03',
                    'period_text' => '2026-01 s/d 2026-03',
                    'notes' => 'Data Dummy Uji',
                ]);

                $slot->archive_id = $archive->id;
                $slot->status = 'filled';
                $slot->save();

                WarehouseLocation::query()->whereKey($rack->id)->increment('current_box_count');
                WarehouseEntryLog::query()->create([
                    'archive_id' => $archive->id,
                    'pic_gudang_id' => $gudang->id,
                    'location_id' => $rack->id,
                    'entry_date' => now(),
                    'notes' => 'Dummy data uji awal.',
                ]);
            }
        });
    }
}
