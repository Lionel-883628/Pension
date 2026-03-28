<?php

namespace App\Imports;

use Maatwebsite\Excel\Concerns\ToArray;
use Maatwebsite\Excel\Concerns\WithCalculatedFormulas;

/**
 * Generic sheet import — returns raw 2D array.
 * Used by StatementImportService for both Excel and CSV.
 */
class StatementSheetImport implements ToArray, WithCalculatedFormulas
{
    protected array $data = [];

    public function array(array $array): void
    {
        $this->data = $array;
    }

    public function getData(): array
    {
        return $this->data;
    }
}
