<?php

namespace App\Services;

use App\Models\Category;
use App\Models\Product;
use App\Support\Gst;
use App\Support\RichText;
use Illuminate\Support\Collection;

/**
 * Adds or updates many products from one Excel (or CSV) file. A product is recognised by its SKU: a SKU that already
 * exists is updated, a new SKU is added.
 */
class ProductImportService extends SpreadsheetImportService
{
    private const COLUMNS = [
        'name' => ['Product Name', true, 'The name members and staff see.'],
        'sku' => ['SKU', true, 'Your unique product code. A SKU that already exists is updated; a new one is added.'],
        'category' => ['Category', true, 'The name of a category that already exists (see the list on the Instructions sheet).'],
        'cost_price' => ['Cost Price', true, 'What the product costs the company, without ₹. Enter 0 for a free benefit.'],
        'sell_price' => ['Sell Price', true, 'The taxable retail value, without ₹.'],
        'gst_pct' => ['GST %', true, ''],   // the hint is built from Gst::RATES in columns()
        'description' => ['Description', false, 'Optional. Plain text, up to 2,000 characters.'],
        'benefit_group' => ['Benefit Group', false, 'Optional. For complimentary benefits, e.g. Health & Digital Care.'],
        'usage_limit' => ['Usage Limit', false, 'Optional. A whole number, e.g. 2.'],
        'usage_period' => ['Usage Period', false, 'Optional. One of: year, month, lifetime.'],
        'is_active' => ['Active', false, 'Yes or No. Left empty it means Yes.'],
    ];

    /** Columns only staff with Finance access may set. For everyone else they are not part of the file, as on the product form. */
    private const FINANCE_ONLY = ['cost_price', 'gst_pct'];

    /** @var Collection<string, Category> */
    private Collection $categories;

    /** @var Collection<string, int> product id by lower-case SKU */
    private Collection $existing;

    public function columns(bool $finance): array
    {
        $columns = self::COLUMNS;
        $columns['gst_pct'][2] = 'Pick the GST rate from the list: '.Gst::ratesLabel().' (18 means 18%). Enter 0 for an exempt item.';

        return $finance ? $columns : array_diff_key($columns, array_flip(self::FINANCE_ONLY));
    }

    /** 18.0 → "18", 0.25 → "0.25". */
    private function number(float $value): string
    {
        return rtrim(rtrim(number_format($value, 2, '.', ''), '0'), '.');
    }

    public function names(): array
    {
        return ['product', 'products'];
    }

    public function matching(): string
    {
        return 'A SKU that already exists is updated with the values in the file. A new SKU is added as a new product.';
    }

    protected function prepare(bool $finance): void
    {
        $this->categories = Category::all()->keyBy(fn (Category $c) => $this->key($c->name));
        $this->existing = Product::pluck('id', 'sku')->mapWithKeys(fn ($id, $sku) => [mb_strtolower((string) $sku) => $id]);
    }

    protected function examine(array $row, array $map, int $line, bool $finance): array
    {
        $money = $finance ? 'required' : 'nullable';

        // "18%" typed as text (or in a CSV) means 18.
        if (isset($row['gst_pct'])) {
            $row['gst_pct'] = trim(rtrim(trim($row['gst_pct']), '%'));
        }

        // The same rules as the product form.
        $problems = $this->problems($row, [
            'name' => ['required', 'string', 'max:255'],
            'sku' => ['required', 'string', 'max:255'],
            'category' => ['required'],
            'cost_price' => [$money, 'numeric', 'min:0'],
            'sell_price' => ['required', 'numeric', 'min:0'],
            'gst_pct' => [$money, 'numeric'],   // which numbers are allowed is checked against Gst::RATES below
            'description' => ['nullable', 'string', 'max:2000'],
            'benefit_group' => ['nullable', 'string', 'max:255'],
            'usage_limit' => ['nullable', 'integer', 'min:1'],
            'usage_period' => ['nullable', 'in:year,month,lifetime'],
            'is_active' => self::YES_NO,
        ], $finance, [
            'usage_period.in' => 'Usage Period must be year, month or lifetime',
            'is_active.in' => 'Active must be Yes or No',
        ]);

        // GST must be one of the GST slabs, written as a whole-number percentage. A fraction (0.18 for 18%) would make
        // every plan's GST about a hundred times too small, so it is refused with a pointer to what was meant.
        $gst = $row['gst_pct'] ?? '';
        if ($gst !== '' && is_numeric($gst) && ! Gst::isAllowedRate($gst)) {
            $meant = (float) $gst * 100;
            $problems[] = (float) $gst > 0 && (float) $gst < 1 && Gst::isAllowedRate($meant)
                ? "GST % is {$gst}: enter it as a percentage, {$this->number($meant)} for {$this->number($meant)}%"
                : "GST % is {$gst}: it must be one of the GST rates ".Gst::ratesLabel();
        }

        $category = $this->categories[$this->key($row['category'] ?? '')] ?? null;
        if (($row['category'] ?? '') !== '' && ! $category) {
            $problems[] = "category \"{$row['category']}\" does not exist (create it under Categories first, or correct the spelling)";
        }

        $skuKey = mb_strtolower($row['sku'] ?? '');
        if ($repeat = $this->repeated($skuKey, $line, "SKU \"{$row['sku']}\"")) {
            $problems[] = $repeat;
        }

        if ($problems !== []) {
            return [$problems, null];
        }

        $id = $this->existing[$skuKey] ?? null;

        return [[], ['id' => $id, 'data' => $this->attributes($row, $category, $map, $finance, $id !== null)]];
    }

    protected function save(mixed $item): string
    {
        if ($item['id']) {
            // The SKU is how the product was found; it stays as stored, whatever capitals the file used.
            Product::findOrFail($item['id'])->update(collect($item['data'])->except('sku')->all());

            return 'updated';
        }

        Product::create($item['data']);

        return 'created';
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
            $data['is_active'] = $this->yes($row['is_active'] ?? '');
        }

        return $data;
    }

    protected function pickLists(bool $finance): array
    {
        return [
            'category' => ['values' => Category::orderBy('name')->pluck('name')->all(), 'title' => 'Your categories (enter one of these names in the Category column)'],
            'gst_pct' => ['values' => array_map('strval', Gst::RATES), 'strict' => 'GST % must be one of the GST rates: '.Gst::ratesLabel().'.'],
            'usage_period' => ['values' => ['year', 'month', 'lifetime']],
            'is_active' => ['values' => ['Yes', 'No']],
        ];
    }

    /**
     * They use the admin's own categories, so the sample uploads as it is, and SKUs that start with SAMPLE- so a row
     * left in by mistake is easy to find afterwards.
     */
    protected function examples(bool $finance): array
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

        return $rows;
    }
}
