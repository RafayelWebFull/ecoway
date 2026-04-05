<?php

namespace Database\Seeders;

use App\Enums\InvoiceTypeEnum;
use App\Models\InvoiceType;
use Illuminate\Database\Seeder;

final class InvoiceTypeSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $invoiceTypes = [
            InvoiceTypeEnum::MOTHERS_DAY->value,
            InvoiceTypeEnum::RAMADAN->value,
            InvoiceTypeEnum::EID_AL_ADHA->value,
        ];

        foreach ($invoiceTypes as $invoiceType) {
            InvoiceType::query()->updateOrCreate(
                ['type' => $invoiceType],
                [
                    'type' => $invoiceType,
                ]
            );
        }
    }
}
