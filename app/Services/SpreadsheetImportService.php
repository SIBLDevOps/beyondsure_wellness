<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use PhpOffice\PhpSpreadsheet\Cell\DataValidation;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

/**
 * The shared part of every "bulk upload from Excel": reading the file, matching the headings, checking each row and
 * building the template. What a row means (a product, a category, a plan) is decided by the class that extends this.
 *
 * The whole file is checked first and nothing is saved while any row has a mistake, so a file can be corrected and
 * uploaded again without leaving half of it behind.
 */
abstract class SpreadsheetImportService
{
    /** The most rows one file may hold. */
    public const MAX_ROWS = 1000;

    /** First-seen row of every key in the file being read, to report a value that is entered twice. */
    private array $seen = [];

    /** Extra remarks for the "saved" message (things worth a look that did not stop the upload). */
    protected array $notes = [];

    /**
     * The columns of the sheet, in template order: field => [heading, required, what to enter]. Headings are matched
     * without regard to case, spaces or symbols, so "Sell Price", "sell_price" and "SELL PRICE *" are the same column.
     *
     * @return array<string, array{0: string, 1: bool, 2: string}>
     */
    abstract public function columns(bool $finance): array;

    /** What one row is, singular and plural: ['product', 'products']. */
    abstract public function names(): array;

    /** One sentence for the Instructions sheet and the upload page: how a row is matched to what already exists. */
    abstract public function matching(): string;

    /** Loads whatever the rows are checked against (existing records, lists to choose from). Called once per file. */
    abstract protected function prepare(bool $finance): void;

    /**
     * Checks one row. Returns [problems, item]: the mistakes in words (empty when the row is fine) and whatever
     * save() needs to store the row.
     *
     * @param  array<string, string>  $row  the cells of the row, by field (only the columns the file has)
     * @param  array<string, int>  $map  which columns the file has
     * @return array{0: list<string>, 1: mixed}
     */
    abstract protected function examine(array $row, array $map, int $line, bool $finance): array;

    /** Stores one checked row. Returns "created" or "updated". */
    abstract protected function save(mixed $item): string;

    /**
     * Example rows for the sample file: a list of rows, each field => value. They should upload as they are.
     *
     * @return list<array<string, mixed>>
     */
    abstract protected function examples(bool $finance): array;

    /**
     * Pick-lists for the template: field => ['values' => [...], 'title' => heading on the Instructions sheet]. A list
     * with a title is written out on the Instructions sheet (and can be as long as needed); one without is short and
     * fixed, like Yes / No. A list with 'strict' (the message to show) makes Excel refuse any value not on it.
     *
     * @return array<string, array{values: list<string>, title?: string, strict?: string}>
     */
    protected function pickLists(bool $finance): array
    {
        return [];
    }

    /**
     * Other lists worth having next to the sheet (nothing is picked from them): title => rows.
     *
     * @return array<string, list<list<mixed>>>
     */
    protected function referenceLists(bool $finance): array
    {
        return [];
    }

    /**
     * @return array{ok: bool, created: int, updated: int, errors: list<string>, notes: list<string>}
     */
    public function import(string $path, string $extension, bool $finance): array
    {
        [$one, $many] = $this->names();
        $columns = $this->columns($finance);
        $this->seen = [];
        $this->notes = [];
        $result = ['ok' => false, 'created' => 0, 'updated' => 0, 'errors' => [], 'notes' => []];

        $rows = $this->read($path, $extension);
        $map = $this->mapHeader(array_shift($rows) ?? [], $columns);

        foreach ($columns as $field => [$heading, $required]) {
            if ($required && ! isset($map[$field])) {
                $result['errors'][] = "The file has no \"{$heading}\" column. Download the template and keep its headings in the first row.";
            }
        }

        if ($result['errors'] !== []) {
            return $result;
        }

        $this->prepare($finance);
        $ready = [];
        $filled = 0;

        foreach ($rows as $index => $cells) {
            $line = $index + 2;   // the heading is row 1 of the sheet
            $row = [];

            foreach ($map as $field => $column) {
                $row[$field] = $this->text($cells[$column] ?? null);
            }

            if (implode('', $row) === '') {
                continue;   // an empty line in the sheet
            }

            if (++$filled > static::MAX_ROWS) {
                $result['errors'][] = 'The file has more than '.number_format(static::MAX_ROWS)." {$many}. Split it into smaller files.";

                break;
            }

            [$problems, $item] = $this->examine($row, $map, $line, $finance);

            if ($problems !== []) {
                $result['errors'][] = "Row {$line}: ".implode('; ', $problems).'.';

                continue;
            }

            $ready[] = $item;
        }

        if ($result['errors'] === [] && $ready === []) {
            $result['errors'][] = "The file has no {$one} rows. Enter your {$many} below the headings and upload it again.";
        }

        if ($result['errors'] !== []) {
            return $result;
        }

        DB::transaction(function () use ($ready, &$result) {
            foreach ($ready as $item) {
                $result[$this->save($item)]++;
            }
        });

        $result['ok'] = true;
        $result['notes'] = $this->notes;

        return $result;
    }

    /**
     * The Excel file to fill in: a sheet with the headings, and an Instructions sheet. With $withExamples the first
     * sheet also carries a few example rows (the "sample file"), to show what a filled-in file looks like.
     */
    public function template(bool $finance, bool $withExamples = false): string
    {
        [$one, $many] = $this->names();
        $columns = $this->columns($finance);
        $fields = array_keys($columns);
        $examples = array_map(fn (array $row) => array_map(fn (string $field) => $row[$field] ?? '', $fields), $this->examples($finance));
        $book = new Spreadsheet;

        $sheet = $book->getActiveSheet()->setTitle(ucfirst($many));
        $sheet->fromArray([array_map(fn (array $c) => $c[0].($c[1] ? ' *' : ''), array_values($columns))]);
        $last = $sheet->getHighestColumn();
        $sheet->getStyle("A1:{$last}1")->getFont()->setBold(true);
        $sheet->freezePane('A2');
        foreach (range('A', $last) as $letter) {
            $sheet->getColumnDimension($letter)->setWidth(22);
        }

        $help = $book->createSheet()->setTitle('Instructions');
        $bold = [1, 7];
        $help->fromArray([
            ['How to use this file'],
            ["1. Enter one {$one} per row on the \"".ucfirst($many).'" sheet, starting at row 2. Do not change the headings in row 1.'],
            ['2. Columns marked * must be filled in.'],
            ['3. '.$this->matching()],
            ['4. If any row has a mistake nothing is saved: correct the rows that are listed and upload the file again.'],
            [],
            ['Column', 'Required', 'What to enter'],
        ]);
        $help->fromArray(array_map(fn (array $c) => [$c[0], $c[1] ? 'Yes' : 'No', $c[2]], array_values($columns)), null, 'A8');
        $next = 8 + count($columns) + 1;

        if ($examples !== []) {
            $help->fromArray([['Example row'], array_map(fn (array $c) => $c[0], array_values($columns)), $examples[0]], null, "A{$next}", true);
            array_push($bold, $next, $next + 1);
            $next += 4;
        }

        // Pick-lists on the first sheet, so the values that must match are chosen instead of typed.
        $letters = array_combine($fields, array_slice(range('A', 'Z'), 0, count($fields)));

        foreach ($this->pickLists($finance) as $field => $list) {
            if (! isset($letters[$field]) || $list['values'] === []) {
                continue;
            }

            if (isset($list['title'])) {
                $help->fromArray(array_merge([[$list['title']]], array_map(fn ($value) => [$value], $list['values'])), null, "A{$next}", true);
                $formula = 'Instructions!$A$'.($next + 1).':$A$'.($next + count($list['values']));
                $bold[] = $next;
                $next += count($list['values']) + 2;
            } else {
                $formula = '"'.implode(',', $list['values']).'"';
            }

            $validation = new DataValidation;
            $validation->setType(DataValidation::TYPE_LIST)->setAllowBlank(true)->setShowDropDown(true)->setFormula1($formula);

            // A strict list: Excel itself refuses any other value as it is typed, with this message.
            if (isset($list['strict'])) {
                $validation->setShowErrorMessage(true)->setErrorStyle(DataValidation::STYLE_STOP)
                    ->setErrorTitle('Not allowed')->setError($list['strict']);
            }
            $sheet->setDataValidation($letters[$field].'2:'.$letters[$field].(static::MAX_ROWS + 1), $validation);
        }

        foreach ($this->referenceLists($finance) as $title => $rows) {
            if ($rows === []) {
                continue;
            }

            $help->fromArray(array_merge([[$title]], $rows), null, "A{$next}", true);
            $bold[] = $next;
            $next += count($rows) + 2;
        }

        foreach ($bold as $row) {
            $help->getStyle("A{$row}:K{$row}")->getFont()->setBold(true);
        }
        $help->getColumnDimension('A')->setWidth(34);
        $help->getColumnDimension('B')->setWidth(30);
        $help->getColumnDimension('C')->setWidth(90);

        if ($withExamples && $examples !== []) {
            $sheet->fromArray($examples, null, 'A2', true);
            $sheet->getColumnDimension('A')->setWidth(34);
        }

        $book->setActiveSheetIndex(0);

        $file = tempnam(sys_get_temp_dir(), 'upload-template-');
        (new Xlsx($book))->save($file);
        $book->disconnectWorksheets();

        return $file;
    }

    /**
     * The rules of a row, checked in words that fit a list of rows ("Sell Price must be a number").
     *
     * @param  array<string, string>  $row
     * @param  array<string, list<mixed>>  $rules
     * @param  array<string, string>  $messages
     * @return list<string>
     */
    protected function problems(array $row, array $rules, bool $finance, array $messages = []): array
    {
        $row = array_map(fn (string $v) => $v === '' ? null : $v, $row);

        // A cell that must be one of a few words (Yes / No, year / month) may be typed in any capitals.
        foreach ($rules as $field => $fieldRules) {
            if (isset($row[$field]) && collect($fieldRules)->contains(fn ($rule) => is_string($rule) && str_starts_with($rule, 'in:'))) {
                $row[$field] = strtolower($row[$field]);
            }
        }

        return Validator::make($row, $rules, $messages + [
            'required' => ':attribute is missing',
            'numeric' => ':attribute must be a number',
            'integer' => ':attribute must be a whole number',
            'min' => ['numeric' => ':attribute cannot be less than :min'],
            'max' => ['numeric' => ':attribute cannot be more than :max', 'string' => ':attribute is too long (:max characters at most)'],
        ], array_map(fn (array $c) => $c[0], $this->columns($finance)))->errors()->all();
    }

    /** The mistake, in words, when this key was already used on an earlier row of the file; null the first time. */
    protected function repeated(string $key, int $line, string $what): ?string
    {
        if ($key === '') {
            return null;
        }

        if (isset($this->seen[$key])) {
            return "{$what} is also on row {$this->seen[$key]} of this file";
        }

        $this->seen[$key] = $line;

        return null;
    }

    /** A Yes / No cell. Empty means $default. */
    protected function yes(string $value, bool $default = true): bool
    {
        $value = strtolower(trim($value));

        return $value === '' ? $default : ! in_array($value, ['no', 'n', '0', 'false', 'inactive'], true);
    }

    /** The rule for a Yes / No cell. */
    protected const YES_NO = ['nullable', 'in:yes,no,y,n,1,0,true,false,active,inactive'];

    /** A heading or name reduced to letters and digits, for matching without regard to case, spaces or symbols. */
    protected function key(string $value): string
    {
        return Str::lower((string) preg_replace('/[^\pL\pN]+/u', '', $value));
    }

    /** A cell as trimmed text. Excel hands whole numbers back as 1001.0; a code typed as 1001 must stay "1001". */
    private function text(mixed $value): string
    {
        if (is_bool($value)) {
            return $value ? 'yes' : 'no';
        }

        if (is_float($value) && floor($value) === $value && abs($value) < 1e15) {
            return (string) (int) $value;
        }

        return trim((string) ($value ?? ''));
    }

    /**
     * Every row of the first sheet as plain values (the heading row first).
     *
     * A cell formatted as a percentage holds a fraction: Excel shows "18%" but stores 0.18. Such a cell is read as the
     * number shown (18), because every "%" column in these uploads expects the rate as a whole number.
     *
     * @return list<array<int, mixed>>
     */
    private function read(string $path, string $extension): array
    {
        $reader = IOFactory::createReader(['xlsx' => 'Xlsx', 'xls' => 'Xls', 'csv' => 'Csv'][strtolower($extension)] ?? 'Xlsx');
        $book = $reader->load($path);   // not data-only: the number format is needed to spot percentage cells
        $sheet = $book->getSheet(0);
        $rows = $sheet->toArray(null, true, false, true);   // keyed by row number and column letter

        foreach ($sheet->getRowIterator() as $sheetRow) {
            $cells = $sheetRow->getCellIterator();
            $cells->setIterateOnlyExistingCells(true);

            foreach ($cells as $cell) {
                $r = $sheetRow->getRowIndex();
                $c = $cell->getColumn();
                $value = $rows[$r][$c] ?? null;

                if ((is_int($value) || is_float($value)) && str_contains($cell->getStyle()->getNumberFormat()->getFormatCode(), '%')) {
                    $rows[$r][$c] = round($value * 100, 6);
                }
            }
        }

        $book->disconnectWorksheets();

        return array_values(array_map('array_values', $rows));
    }

    /**
     * Which sheet column holds which field.
     *
     * @param  array<int, mixed>  $headerRow
     * @param  array<string, array{0: string, 1: bool, 2: string}>  $columns
     * @return array<string, int>
     */
    private function mapHeader(array $headerRow, array $columns): array
    {
        $known = [];
        foreach ($columns as $field => [$heading]) {
            $known[$this->key($heading)] = $field;
            $known[$this->key($field)] = $field;
        }

        $map = [];
        foreach ($headerRow as $column => $heading) {
            $field = $known[$this->key($this->text($heading))] ?? null;

            if ($field && ! isset($map[$field])) {
                $map[$field] = $column;
            }
        }

        return $map;
    }
}
