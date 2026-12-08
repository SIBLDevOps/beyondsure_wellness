@extends('layouts.admin')

@section('title', 'Bulk upload '.$many)

{{-- The bulk upload page, shared by products, categories and plans (see BulkImportController). --}}
@section('content')
    <div class="d-flex align-items-start justify-content-between gap-3 mb-4 flex-wrap">
        <p class="text-secondary mb-0" style="max-width: 640px;">{{ $intro }}</p>
        <a href="{{ route($routeBase.'.index') }}" class="btn btn-outline-secondary flex-shrink-0">
            <i class="bi bi-arrow-left me-1"></i>Back to {{ $many }}
        </a>
    </div>

    @if (session('import_errors'))
        @php $importErrors = session('import_errors'); @endphp
        <div class="alert alert-danger" role="alert">
            <div class="fw-semibold mb-1">
                <i class="bi bi-exclamation-triangle-fill me-1"></i>Nothing was saved. Correct
                {{ count($importErrors) === 1 ? 'this problem' : 'these '.count($importErrors).' problems' }} in your file and upload it again.
            </div>
            <ul class="mb-0 ps-3 small">
                @foreach (array_slice($importErrors, 0, 50) as $problem)
                    <li>{{ $problem }}</li>
                @endforeach
            </ul>
            @if (count($importErrors) > 50)
                <div class="small mt-1">…and {{ count($importErrors) - 50 }} more.</div>
            @endif
        </div>
    @endif

    <div class="row g-4">
        <div class="col-lg-5">
            <div class="card border h-100">
                <div class="card-header bg-light-subtle border-bottom py-3">
                    <h2 class="h6 mb-0 fw-semibold"><i class="bi bi-1-circle me-2 text-primary"></i>Download the template</h2>
                </div>
                <div class="card-body">
                    <p class="small text-secondary">
                        The template has the right headings, pick-lists for the values that must match, and an Instructions sheet with an example.
                    </p>
                    <div class="d-flex gap-2 flex-wrap">
                        <a href="{{ route($routeBase.'.import.template') }}" class="btn btn-outline-primary">
                            <i class="bi bi-download me-1"></i>Download Excel template
                        </a>
                        <a href="{{ route($routeBase.'.import.sample') }}" class="btn btn-outline-secondary">
                            <i class="bi bi-file-earmark-spreadsheet me-1"></i>Download sample file
                        </a>
                    </div>
                    <div class="form-text">The sample file is the same template with a few example rows filled in. Replace or delete them before you upload: any row left in is added as a {{ $one }}.</div>
                </div>

                <div class="card-header bg-light-subtle border-top border-bottom py-3">
                    <h2 class="h6 mb-0 fw-semibold"><i class="bi bi-2-circle me-2 text-primary"></i>Upload the filled-in file</h2>
                </div>
                <div class="card-body">
                    <form method="POST" action="{{ route($routeBase.'.import.store') }}" enctype="multipart/form-data">
                        @csrf
                        <label class="form-label small fw-semibold" for="file">Excel file <span class="text-danger">*</span></label>
                        <input id="file" type="file" name="file" required accept=".xlsx,.xls,.csv"
                            class="form-control @error('file') is-invalid @enderror">
                        @error('file') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        <div class="form-text">.xlsx, .xls or .csv · up to 2 MB · up to {{ number_format($maxRows) }} {{ $many }} per file.</div>

                        <button class="btn btn-success mt-3">
                            <i class="bi bi-upload me-1"></i>Upload {{ $many }}
                        </button>
                    </form>
                    <div class="small text-secondary mt-3">
                        <i class="bi bi-arrow-repeat me-1 text-primary"></i>{{ $matching }}
                    </div>
                    <div class="small text-secondary mt-2">
                        <i class="bi bi-shield-check me-1 text-success"></i>The whole file is checked first. If any row has a mistake, nothing is saved and the rows to correct are listed here.
                    </div>
                </div>
            </div>
        </div>

        <div class="col-lg-7">
            <div class="card border h-100">
                <div class="card-header bg-light-subtle border-bottom py-3">
                    <h2 class="h6 mb-0 fw-semibold"><i class="bi bi-table me-2 text-primary"></i>Columns in the file</h2>
                    <div class="text-body-tertiary small">Keep these headings in the first row. One {{ $one }} per row from row 2.</div>
                </div>
                <div class="table-responsive">
                    <table class="table table-sm align-middle mb-0">
                        <thead class="table-light text-secondary small">
                            <tr>
                                <th class="ps-3">Column</th>
                                <th>Required</th>
                                <th class="pe-3">What to enter</th>
                            </tr>
                        </thead>
                        <tbody class="small">
                            @foreach ($columns as [$heading, $required, $hint])
                                <tr>
                                    <td class="ps-3 fw-semibold text-nowrap">{{ $heading }}</td>
                                    <td>
                                        @if ($required)
                                            <span class="badge bg-danger-subtle text-danger-emphasis border border-danger-subtle">Required</span>
                                        @else
                                            <span class="badge bg-light text-secondary border">Optional</span>
                                        @endif
                                    </td>
                                    <td class="pe-3 text-secondary">{{ $hint }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                @foreach ($lists as $listTitle => $values)
                    <div class="card-body border-top">
                        <div class="small fw-semibold mb-1">{{ $listTitle }}</div>
                        @forelse ($values as $value)
                            <span class="badge bg-primary-subtle text-primary me-1 mb-1">{{ $value }}</span>
                        @empty
                            <span class="small text-warning-emphasis">None yet.</span>
                        @endforelse
                    </div>
                @endforeach
            </div>
        </div>
    </div>
@endsection
