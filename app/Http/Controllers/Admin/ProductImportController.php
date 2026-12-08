<?php

namespace App\Http\Controllers\Admin;

use App\Models\Category;
use App\Services\ProductImportService;
use App\Services\SpreadsheetImportService;

/** Bulk upload: add or update many products at once from an Excel file. */
class ProductImportController extends BulkImportController
{
    public function __construct(private readonly ProductImportService $imports) {}

    protected function importer(): SpreadsheetImportService
    {
        return $this->imports;
    }

    protected function routeBase(): string
    {
        return 'admin.products';
    }

    protected function intro(): string
    {
        return 'Add or update many products at once from an Excel file. A product is recognised by its SKU: a SKU that already exists is updated, a new SKU is added.';
    }

    protected function lists(): array
    {
        return ['Your categories' => Category::orderBy('name')->pluck('name')->all()];
    }
}
