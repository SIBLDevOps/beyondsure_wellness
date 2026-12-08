<?php

namespace App\Http\Controllers\Admin;

use App\Models\Category;
use App\Services\CategoryImportService;
use App\Services\SpreadsheetImportService;

/** Bulk upload: add or update many categories at once from an Excel file. */
class CategoryImportController extends BulkImportController
{
    public function __construct(private readonly CategoryImportService $imports) {}

    protected function importer(): SpreadsheetImportService
    {
        return $this->imports;
    }

    protected function routeBase(): string
    {
        return 'admin.categories';
    }

    protected function intro(): string
    {
        return 'Add or update many categories at once from an Excel file. A category is recognised by its name: a name that already exists is updated, a new name is added.';
    }

    protected function lists(): array
    {
        return ['Categories you already have' => Category::orderBy('name')->pluck('name')->all()];
    }
}
