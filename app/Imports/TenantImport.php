<?php

namespace App\Imports;

use App\Models\Tenant;
use Maatwebsite\Excel\Concerns\ToModel;
use Maatwebsite\Excel\Concerns\WithHeadingRow;

class TenantImport implements ToModel, WithHeadingRow
{
    /**
    * @param array $row
    *
    * @return \Illuminate\Database\Eloquent\Model|null
    */
    public function model(array $row)
    {
        return new Tenant([
            'name'  => $row['name'],
            'document_type' => $row['document_type'],
            'document_number' => $row['document_number'],
            'email' => $row['email'],
            'phone' => $row['phone'],
        ]);
    }
}
