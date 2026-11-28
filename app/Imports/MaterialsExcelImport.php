<?php

namespace App\Imports;

use Maatwebsite\Excel\Concerns\ToArray;
use Maatwebsite\Excel\Concerns\WithCalculatedFormulas;

class MaterialsExcelImport implements ToArray, WithCalculatedFormulas
{
    /**
     * @param  array<array-key, mixed>  $array
     */
    public function array(array $array): void
    {
        // Handled via Excel::toArray().
    }
}
