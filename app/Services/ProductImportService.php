<?php

namespace App\Services;

use App\Models\Category;
use App\Models\Product;
use App\Support\RichText;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use PhpOffice\PhpSpreadsheet\Cell\DataValidation;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

/**
 * Adds or updates many products from one Excel (or CSV) file. A product is recognised by its SKU: a SKU that already
 * exists is updated, a new SKU is added. The whole file is checked first and nothing is saved while any row has a
 * mistake, so a file can be corrected and uploaded again without leaving half of it behind.
 */
class ProductImportService
{
    /** The most product rows one file may hold. */
    public const MAX_ROWS = 1000;

    /**
     * The columns of the sheet, in template order: field => [heading, required, what to enter]. Headings are matched
     * without regard to case, spaces or symbols, so "Sell Price", "sell_price" and "SELL PRICE *" are the same column.
     *
     * @var array<string, array{0: string, 1: bool, 2: string}>
     */
    public const COLUMNS = [
        'name' => ['Product Name', true, 'The name members and staff see.'],
        'sku' => ['SKU', true, 'Your unique product code. A SKU that already exists is updated; a new one is added.'],
        'category' => ['Category', true, 'The name of a category that already exists (see the list on the Instructions sheet).'],
        'cost_price' => ['Cost Price', true, 'What the product costs the company, without ₹. Enter 0 for a free benefit.'],
        'sell_price' => ['Sell Price', true, 'The taxable retail value, without ₹.'],
        'gst_pct' => ['GST %', true, 'The GST rate as a number: 0, 5, 12, 18 or 28.'],
        'description' => ['Description', false, 'Optional. Plain text, up to 2,000 characters.'],
        'benefit_group' => ['Benefit Group', false, 'Optional. For complimentary benefits, e.g. Health & Digital Care.'],
        'usage_limit' => ['Usage Limit', false, 'Optional. A whole number, e.g. 2.'],
        'usage_period' => ['Usage Period', false, 'Optional. One of: year, month, lifetime.'],
        'is_active' => ['Active', false, 'Yes or No. Left empty it means Yes.'],
    ];

    /** Columns only staff with Finance access may set. For everyone else they are ignored, as on the product form. */
    private const FINANCE_ONLY = ['cost_price', 'gst_pct'];

    /**
     * @return array{ok: bool, created: int, updated: int, errors: list<string>}
     */
    public function import(string $path, string $extension, bool $finance): array
    {
        $rows = $this->read($path, $extension);
        $result = ['ok' => false, 'created' => 0, 'updated' => 0, 'errors' => []];

        $headerRow = array_shift($rows) ?? [];
        $map = $this->mapHeader($headerRow);

        foreach (self::COLUMNS as $field => [$heading, $required]) {
            $needed = $required && ($finance || ! in_array($field, self::FINANCE_ONLY, true));

            if ($needed && ! isset($map[$field])) {
                $result['errors'][] = "The file has no \"{$heading}\" column. Download the template and keep its headings in the first row.";
            }
        }

        if ($result['errors'] !== []) {
            return $result;
        }

        $categories = Category::all()->keyBy(fn (Category $c) => $this->key($c->name));
        $existing = Product::pluck('id', 'sku')->mapWithKeys(fn ($id, $sku) => [mb_strtolower((string) $sku) => $id]);
        $seen = [];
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

            if (++$filled > self::MAX_ROWS) {
                $result['errors'][] = 'The file has more than '.number_format(self::MAX_ROWS).' products. Split it into smaller files.';

                break;
            }

            $problems = $this->check($row, $finance);

            $category = $categories[$this->key($row['category'] ?? '')] ?? null;
            if (($row['category'] ?? '') !== '' && ! $category) {
                $problems[] = "category \"{$row['category']}\" does not exist (create it under Categories first, or correct the spelling)";
            }

            $skuKey = mb_strtolower($row['sku'] ?? '');
            if ($skuKey !== '' && isset($seen[$skuKey])) {
                $problems[] = "SKU \"{$row['sku']}\" is also on row {$seen[$skuKey]} of this file";
            } elseif ($skuKey !== '') {
                $seen[$skuKey] = $line;
            }

            if ($problems !== []) {
                $result['errors'][] = "Row {$line}: ".implode('; ', $problems).'.';

                continue;
            }

            $ready[] = ['id' => $existing[$skuKey] ?? null, 'data' => $this->attributes($row, $category, $map, $finance, isset($existing[$skuKey]))];
        }

        if ($result['errors'] === [] && $ready === []) {
            $result['errors'][] = 'The file has no product rows. Enter your products below the headings and upload it again.';
        }

        if ($result['errors'] !== []) {
            return $result;
        }

        DB::transaction(function () use ($ready, &$result) {
            foreach ($ready as $item) {
                if ($item['id']) {
                    // The SKU is how the product was found; it stays as stored, whatever capitals the file used.
                    Product::findOrFail($item['id'])->update(collect($item['data'])->except('sku')->all());
                    $result['updated']++;
                } else {
                    Product::create($item['data']);
                    $result['created']++;
                }
            }
        });

        $result['ok'] = true;

        return $result;
    }

    /**
     * The Excel file to fill in: a Products sheet with the headings, and an Instructions sheet. With $withExamples the
     * Products sheet also carries a few example rows (the "sample file"), to show what a filled-in file looks like.
     */
    public function template(bool $finance, bool $withExamples = false): string
    {
        $columns = collect(self::COLUMNS)->reject(fn ($c, $field) => ! $finance && in_array($field, self::FINANCE_ONLY, true));
        $book = new Spreadsheet;

        $sheet = $book->getActiveSheet()->setTitle('Products');
        $sheet->fromArray([$columns->map(fn ($c) => $c[0].($c[1] ? ' *' : ''))->values()->all()]);
        $last = $sheet->getHighestColumn();
        $sheet->getStyle("A1:{$last}1")->getFont()->setBold(true);
        $sheet->freezePane('A2');
        foreach (range('A', $last) as $letter) {
            $sheet->getColumnDimension($letter)->setWidth(20);
        }

        $help = $book->createSheet()->setTitle('Instructions');
        $help->fromArray([
            ['How to use this file'],
            ['1. Enter one product per row on the "Products" sheet, starting at row 2. Do not change the headings in row 1.'],
            ['2. Columns marked * must be filled in.'],
            ['3. A SKU that already exists is updated with the values in the file. A new SKU is added as a new product.'],
            ['4. If any row has a mistake nothing is saved: correct the rows that are listed and upload the file again.'],
            [],
            ['Column', 'Required', 'What to enter'],
        ]);
        $help->fromArray($columns->map(fn ($c) => [$c[0], $c[1] ? 'Yes' : 'No', $c[2]])->values()->all(), null, 'A8');

        $exampleRow = 8 + $columns->count() + 1;
        $example = ['name' => 'Immunity Wellness Syrup 200ml', 'sku' => 'SYR-001', 'category' => 'Wellness Syrup', 'cost_price' => 150, 'sell_price' => 300,
            'gst_pct' => 12, 'description' => 'Daily immunity support.', 'benefit_group' => '', 'usage_limit' => '', 'usage_period' => '', 'is_active' => 'Yes'];
        $help->fromArray([['Example row'], $columns->map(fn ($c) => $c[0])->values()->all(), $columns->keys()->map(fn ($field) => $example[$field])->all()], null, "A{$exampleRow}");

        $listRow = $exampleRow + 4;
        $names = Category::orderBy('name')->pluck('name')->all();
        $help->fromArray(array_merge([['Your categories (enter one of these names in the Category column)']], array_map(fn ($name) => [$name], $names)), null, "A{$listRow}");

        foreach ([1, 7, $exampleRow, $exampleRow + 1, $listRow] as $boldRow) {
            $help->getStyle("A{$boldRow}:K{$boldRow}")->getFont()->setBold(true);
        }
        $help->getColumnDimension('A')->setWidth(34);
        $help->getColumnDimension('B')->setWidth(12);
        $help->getColumnDimension('C')->setWidth(90);

        // Pick-lists on the Products sheet, so the values that must match are chosen instead of typed.
        $letters = array_combine($columns->keys()->all(), array_slice(range('A', 'Z'), 0, $columns->count()));
        $lists = [
            'usage_period' => '"year,month,lifetime"',
            'is_active' => '"Yes,No"',
        ];
        if ($names !== []) {
            $lists['category'] = 'Instructions!$A$'.($listRow + 1).':$A$'.($listRow + count($names));
        }

        foreach ($lists as $field => $formula) {
            $validation = new DataValidation;
            $validation->setType(DataValidation::TYPE_LIST)->setAllowBlank(true)->setShowDropDown(true)->setFormula1($formula);
            $sheet->setDataValidation($letters[$field].'2:'.$letters[$field].(self::MAX_ROWS + 1), $validation);
        }

        if ($withExamples) {
            $sheet->fromArray($this->exampleRows($columns->keys()->all()), null, 'A2', true);
            $sheet->getColumnDimension('A')->setWidth(30);
        }

        $book->setActiveSheetIndex(0);

        $file = tempnam(sys_get_temp_dir(), 'products-template-');
        (new Xlsx($book))->save($file);
        $book->disconnectWorksheets();

        return $file;
    }

    /**
     * Example rows for the sample file, one per column list given. They use the admin's own categories, so the sample
     * uploads as it is, and SKUs that start with SAMPLE- so a row left in by mistake is easy to find afterwards.
     *
     * @param  list<string>  $fields
     * @return list<list<mixed>>
     */
    private function exampleRows(array $fields): array
    {
        $paid = Category::where('is_free', false)->orderBy('name')->pluck('name')->all();
        $free = Category::where('is_free', true)->orderBy('name')->value('name');
        $paid = $paid !== [] ? $paid : ['(create a category first)'];

        $rows = [
            ['name' => 'Sample Product A', 'sku' => 'SAMPLE-001', 'category' => $paid[0], 'cost_price' => 150, 'sell_price' => 300, 'gst_pct' => 12,
                'description' => 'A short description of the product.', 'is_active' => 'Yes'],
            ['name' => 'Sample Product B', 'sku' => 'SAMPLE-002', 'category' => $paid[1 % count($paid)], 'cost_price' => 80, 'sell_price' => 200, 'gst_pct' => 5,
                'is_active' => 'Yes'],
            ['name' => 'Sample Product C (not on sale yet)', 'sku' => 'SAMPLE-003', 'category' => $paid[2 % count($paid)], 'cost_price' => 400, 'sell_price' => 900, 'gst_pct' => 18,
                'description' => 'Active = No keeps it hidden until you switch it on.', 'is_active' => 'No'],
        ];

        if ($free) {
            $rows[] = ['name' => 'Sample Free Benefit', 'sku' => 'SAMPLE-004', 'category' => $free, 'cost_price' => 0, 'sell_price' => 0, 'gst_pct' => 0,
                'description' => 'A complimentary service that comes with a plan.', 'benefit_group' => 'Health & Digital Care', 'usage_limit' => 2, 'usage_period' => 'year', 'is_active' => 'Yes'];
        }

        return array_map(fn (array $row) => array_map(fn (string $field) => $row[$field] ?? '', $fields), $rows);
    }

    /**
     * Every row of the first sheet as plain values (the heading row first).
     *
     * @return list<array<int, mixed>>
     */
    private function read(string $path, string $extension): array
    {
        $reader = IOFactory::createReader(['xlsx' => 'Xlsx', 'xls' => 'Xls', 'csv' => 'Csv'][strtolower($extension)] ?? 'Xlsx');
        $reader->setReadDataOnly(true);
        $book = $reader->load($path);
        $rows = $book->getSheet(0)->toArray(null, true, false, false);
        $book->disconnectWorksheets();

        return $rows;
    }

    /**
     * Which sheet column holds which field.
     *
     * @param  array<int, mixed>  $headerRow
     * @return array<string, int>
     */
    private function mapHeader(array $headerRow): array
    {
        $known = [];
        foreach (self::COLUMNS as $field => [$heading]) {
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

    /**
     * The same rules as the product form, in words that fit a list of rows.
     *
     * @param  array<string, string>  $row
     * @return list<string>
     */
    private function check(array $row, bool $finance): array
    {
        $row = array_map(fn (string $v) => $v === '' ? null : $v, $row);
        foreach (['usage_period', 'is_active'] as $choice) {
            $row[$choice] = isset($row[$choice]) ? strtolower($row[$choice]) : null;
        }
        $money = $finance ? 'required' : 'nullable';

        $validator = Validator::make($row, [
            'name' => ['required', 'string', 'max:255'],
            'sku' => ['required', 'string', 'max:255'],
            'category' => ['required'],
            'cost_price' => [$money, 'numeric', 'min:0'],
            'sell_price' => ['required', 'numeric', 'min:0'],
            'gst_pct' => [$money, 'numeric', 'min:0', 'max:100'],
            'description' => ['nullable', 'string', 'max:2000'],
            'benefit_group' => ['nullable', 'string', 'max:255'],
            'usage_limit' => ['nullable', 'integer', 'min:1'],
            'usage_period' => ['nullable', 'in:year,month,lifetime'],
            'is_active' => ['nullable', 'in:yes,no,y,n,1,0,true,false,active,inactive'],
        ], [
            'required' => ':attribute is missing',
            'numeric' => ':attribute must be a number',
            'integer' => ':attribute must be a whole number',
            'min' => ['numeric' => ':attribute cannot be less than :min'],
            'max' => ['numeric' => ':attribute cannot be more than :max', 'string' => ':attribute is too long (:max characters at most)'],
            'usage_period.in' => 'Usage Period must be year, month or lifetime',
            'is_active.in' => 'Active must be Yes or No',
        ], collect(self::COLUMNS)->map(fn ($c) => $c[0])->all());

        return $validator->errors()->all();
    }

    /**
     * What is saved for one row. A column the file does not have is left alone on a product that already exists.
     *
     * @param  array<string, string>  $row
     * @param  array<string, int>  $map
     * @return array<string, mixed>
     */
    private function attributes(array $row, Category $category, array $map, bool $finance, bool $exists): array
    {
        $data = ['category_id' => $category->id, 'name' => $row['name'], 'sku' => $row['sku'], 'sell_price' => $row['sell_price']];

        if ($finance) {
            $data['cost_price'] = $row['cost_price'];
            $data['gst_pct'] = $row['gst_pct'];
        } elseif (! $exists) {
            $data['cost_price'] = 0;   // as on the form: a new product starts at cost 0 until Finance fills it in
        }

        if (isset($map['description'])) {
            $data['description'] = RichText::clean($row['description']) ?: null;
        }
        if (isset($map['benefit_group'])) {
            $data['benefit_group'] = $row['benefit_group'] !== '' ? $row['benefit_group'] : null;
        }
        if (isset($map['usage_limit'])) {
            $data['usage_limit'] = $row['usage_limit'] !== '' ? (int) $row['usage_limit'] : null;
        }
        if (isset($map['usage_period'])) {
            $data['usage_period'] = $row['usage_period'] !== '' ? strtolower($row['usage_period']) : null;
        }
        if (isset($map['is_active']) || ! $exists) {
            $data['is_active'] = ! in_array(strtolower($row['is_active'] ?? ''), ['no', 'n', '0', 'false', 'inactive'], true);
        }

        return $data;
    }

    /** A cell as trimmed text. Excel hands whole numbers back as 1001.0; a SKU typed as 1001 must stay "1001". */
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

    /** A heading or name reduced to letters and digits, for matching without regard to case, spaces or symbols. */
    private function key(string $value): string
    {
        return Str::lower((string) preg_replace('/[^\pL\pN]+/u', '', $value));
    }
}
