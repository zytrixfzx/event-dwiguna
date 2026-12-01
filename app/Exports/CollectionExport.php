<?php

namespace App\Exports;

use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithStyles;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

/**
 * @template TValue of array<string, mixed>
 */
final class CollectionExport implements FromCollection, WithHeadings, WithStyles
{
    /**
     * @param  Collection<int, TValue>  $collection
     * @param  array<int, string>  $headings
     */
    public function __construct(
        private Collection $collection,
        private array $headings,
    ) {}

    /**
     * @return Collection<int, TValue>
     */
    public function collection(): Collection
    {
        return $this->collection;
    }

    /**
     * @return array<int, string>
     */
    public function headings(): array
    {
        return $this->headings;
    }

    public function styles(Worksheet $sheet): array
    {
        return [1 => ['font' => ['bold' => true]]];
    }
}
