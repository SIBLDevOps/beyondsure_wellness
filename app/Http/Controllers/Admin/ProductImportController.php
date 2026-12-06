<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Services\ProductImportService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

/** Bulk upload: add or update many products at once from an Excel file. */
class ProductImportController extends Controller
{
    public function __construct(private readonly ProductImportService $imports) {}

    public function create(Request $request): View
    {
        $finance = $request->user()->canSeeFinance();

        return view('admin.products.import', [
            // Cost price and GST are money-flow figures: without Finance access they are not part of the file.
            'columns' => collect(ProductImportService::COLUMNS)->reject(fn ($c, $field) => ! $finance && in_array($field, ['cost_price', 'gst_pct'], true)),
            'categories' => Category::orderBy('name')->pluck('name'),
            'maxRows' => ProductImportService::MAX_ROWS,
        ]);
    }

    public function template(Request $request): BinaryFileResponse
    {
        return response()->download($this->imports->template($request->user()->canSeeFinance()), 'products-upload-template.xlsx', [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ])->deleteFileAfterSend();
    }

    /** The same file as the template, with a few example rows filled in. */
    public function sample(Request $request): BinaryFileResponse
    {
        return response()->download($this->imports->template($request->user()->canSeeFinance(), true), 'products-upload-sample.xlsx', [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ])->deleteFileAfterSend();
    }

    public function store(Request $request): RedirectResponse
    {
        $request->validate([
            'file' => ['required', 'file', 'max:2048', 'extensions:xlsx,xls,csv'],
        ], [
            'file.required' => 'Choose the Excel file to upload.',
            'file.file' => 'The file could not be uploaded. Please try again.',
            'file.max' => 'The file is larger than 2 MB. Split it into smaller files.',
            'file.extensions' => 'Upload an Excel file (.xlsx or .xls) or a .csv file.',
        ]);

        $file = $request->file('file');

        try {
            $result = $this->imports->import($file->getRealPath(), $file->getClientOriginalExtension(), $request->user()->canSeeFinance());
        } catch (\Throwable $e) {
            Log::warning('Product bulk upload could not read the file: '.get_class($e).' '.$e->getMessage());

            return back()->withErrors(['file' => 'This file could not be read. Save it as an Excel workbook (.xlsx) and upload it again.']);
        }

        if (! $result['ok']) {
            return back()->with('import_errors', $result['errors']);
        }

        $parts = array_filter([
            $result['created'] ? $result['created'].' added' : null,
            $result['updated'] ? $result['updated'].' updated' : null,
        ]);

        return redirect()->route('admin.products.index')->with('status', 'Products uploaded: '.implode(', ', $parts).'.');
    }
}
