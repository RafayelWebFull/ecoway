<?php

namespace App\Exports;

use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithEvents;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Events\AfterSheet;

final class UserWalletExport implements FromCollection, WithEvents, WithHeadings
{
    protected array $data;

    public function __construct(array $data)
    {
        $this->data = $data;
    }

    public function collection(): Collection
    {
        $validatedData = array_filter($this->data, fn ($item) => is_array($item));

        return collect($validatedData);
    }

    public function headings(): array
    {
        return [
            'PARTNER',
            'PARTNER NAME',
            'REGION',
            'GENERAL WALLET',
            'BONUS WALLET',
            'TRAVEL WALLET',
        ];
    }

    public function registerEvents(): array
    {
        return [
            AfterSheet::class => function (AfterSheet $event) {
                $sheet = $event->sheet->getDelegate();

                $columns = range('A', 'F');

                foreach ($columns as $column) {
                    $sheet->getColumnDimension($column)->setAutoSize(true);
                }
            },
        ];
    }
}
