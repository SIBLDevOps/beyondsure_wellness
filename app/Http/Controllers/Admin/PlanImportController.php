<?php

namespace App\Http\Controllers\Admin;

use App\Models\Product;
use App\Models\Region;
use App\Services\PlanImportService;
use App\Services\SpreadsheetImportService;

/** Bulk upload: add or update many plans at once from an Excel file. */
class PlanImportController extends BulkImportController
{
    public function __construct(private readonly PlanImportService $imports) {}

    protected function importer(): SpreadsheetImportService
    {
        return $this->imports;
    }

    protected function routeBase(): string
    {
        return 'admin.plans';
    }

    protected function intro(): string
    {
        return 'Add or update many plans at once from an Excel file. A plan is recognised by its name: a name that already exists is updated, a new name is added. '
            .'The products of a plan go in one cell, as SKU:quantity pairs.';
    }

    protected function lists(): array
    {
        return [
            'Your regions' => Region::orderBy('sort_order')->pluck('name')->all(),
            'Your product SKUs' => Product::orderBy('sku')->limit(60)->pluck('sku')->map(fn ($sku) => (string) $sku)->all(),
        ];
    }
}
