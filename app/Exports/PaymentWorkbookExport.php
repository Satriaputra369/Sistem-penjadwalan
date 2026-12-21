<?php

namespace App\Exports;

use Illuminate\Database\Eloquent\Builder;
use Maatwebsite\Excel\Concerns\Export;
use Maatwebsite\Excel\Concerns\WithMultipleSheets;

class PaymentWorkbookExport implements Export, WithMultipleSheets
{
    public function __construct(private Builder $programQuery) {}

    /**
     * @return array<int, object>
     */
    public function sheets(): array
    {
        return [
            new PaymentTermsExport(clone $this->programQuery),
            new PaymentSummaryExport(clone $this->programQuery),
        ];
    }
}
