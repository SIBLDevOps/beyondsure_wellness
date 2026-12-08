<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\SpreadsheetImportService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

/**
 * Bulk upload from Excel: the upload page, the template and sample downloads, and the upload itself. The same for
 * products, categories and plans; each has its own small controller that says what is being uploaded.
 */
abstract class BulkImportController extends Controller
{
    /** Reads and saves the rows. */
    abstract protected function importer(): SpreadsheetImportService;

    /** The route names this upload lives under, e.g. "admin.products" (index, import, import.store, ...). */
    abstract protected function routeBase(): string;

    /** The first lines of the upload page: what this upload does. */
    abstract protected function intro(): string;

    /**
     * Lists shown beside the columns, to copy the right names from: title => values.
     *
     * @return array<string, list<string>>
     */
    protected function lists(): array
    {
        return [];
    }

    public function create(Request $request): View
    {
        [$one, $many] = $this->importer()->names();

        return view('admin.import', [
            'one' => $one,
            'many' => $many,
            'intro' => $this->intro(),
            'matching' => $this->importer()->matching(),
            'routeBase' => $this->routeBase(),
            'columns' => $this->importer()->columns($request->user()->canSeeFinance()),
            'lists' => $this->lists(),
            'maxRows' => SpreadsheetImportService::MAX_ROWS,
        ]);
    }

    public function template(Request $request): BinaryFileResponse
    {
        return $this->download($request, false);
    }

    /** The same file as the template, with a few example rows filled in. */
    public function sample(Request $request): BinaryFileResponse
    {
        return $this->download($request, true);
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
        [, $many] = $this->importer()->names();

        try {
            $result = $this->importer()->import($file->getRealPath(), $file->getClientOriginalExtension(), $request->user()->canSeeFinance());
        } catch (\Throwable $e) {
            Log::warning("Bulk upload of {$many} could not read the file: ".get_class($e).' '.$e->getMessage());

            return back()->withErrors(['file' => 'This file could not be read. Save it as an Excel workbook (.xlsx) and upload it again.']);
        }

        if (! $result['ok']) {
            return back()->with('import_errors', $result['errors']);
        }

        $parts = array_filter([
            $result['created'] ? $result['created'].' added' : null,
            $result['updated'] ? $result['updated'].' updated' : null,
        ]);

        return redirect()->route($this->routeBase().'.index')
            ->with('status', trim(ucfirst($many).' uploaded: '.implode(', ', $parts).'. '.implode(' ', $result['notes'])));
    }

    private function download(Request $request, bool $withExamples): BinaryFileResponse
    {
        [, $many] = $this->importer()->names();

        return response()->download(
            $this->importer()->template($request->user()->canSeeFinance(), $withExamples),
            $many.'-upload-'.($withExamples ? 'sample' : 'template').'.xlsx',
            ['Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet'],
        )->deleteFileAfterSend();
    }
}
