<?php

namespace App\Services;

use App\Models\Plan;
use App\Models\Product;
use App\Models\Region;
use App\Models\Setting;
use App\Support\RichText;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

/**
 * Adds or updates many plans from one Excel (or CSV) file. A plan is recognised by its name: a name that already
 * exists (in the same region) is updated, a new name is added. The products of a plan are written in one cell as
 * "SKU:quantity" pairs, e.g. "SYR-001:4, ROL-001:1".
 *
 * The rules of the plan form apply here too: a plan whose products cost more than its price is refused, and a staff
 * member limited to some regions can only add plans to those regions.
 */
class PlanImportService extends SpreadsheetImportService
{
    /** @var Collection<string, Region> the regions this staff member may use, by name and by code */
    private Collection $regions;

    /** @var Collection<string, Product> by lower-case SKU */
    private Collection $products;

    /** @var Collection<string, Plan> every plan, by slug (also those of regions this staff member cannot see) */
    private Collection $existing;

    private float $costPct;

    private int $overCostLimit = 0;

    public function columns(bool $finance): array
    {
        return [
            'name' => ['Plan Name', true, 'The name members see. A plan name is used once only, across all regions.'],
            'region' => ['Region', true, 'The name or code of the region the plan is sold in (see the list on the Instructions sheet).'],
            'price' => ['Price', true, 'The plan price before GST, without ₹.'],
            'bv' => ['BV', true, 'The Business Volume of the plan, as a number. Income is calculated from it.'],
            'products' => ['Products', false, 'What is in the bundle: SKU:quantity, separated by commas, e.g. SYR-001:4, ROL-001:1. Left empty, a plan that already exists keeps its products.'],
            'description' => ['Description', false, 'Optional. Plain text, up to 2,000 characters.'],
            'is_active' => ['Active', false, 'Yes puts the plan on sale straight away, No keeps it hidden. Left empty it means Yes.'],
        ];
    }

    public function names(): array
    {
        return ['plan', 'plans'];
    }

    public function matching(): string
    {
        return 'A plan name that already exists is updated with the values in the file. A new name is added as a new plan.';
    }

    protected function prepare(bool $finance): void
    {
        $this->regions = collect();
        foreach (Region::orderBy('sort_order')->get() as $region) {
            $this->regions[$this->key($region->name)] = $region;
            $this->regions[$this->key($region->code)] ??= $region;
        }

        $this->products = Product::get(['id', 'sku', 'cost_price'])->keyBy(fn (Product $p) => mb_strtolower((string) $p->sku));
        $this->existing = Plan::withoutGlobalScopes()->with('products')->get()->keyBy('slug');
        $this->costPct = (float) Setting::get('split_cost_pct', 40);
        $this->overCostLimit = 0;
    }

    protected function examine(array $row, array $map, int $line, bool $finance): array
    {
        $problems = $this->problems($row, [
            'name' => ['required', 'string', 'max:255'],
            'region' => ['required'],
            'price' => ['required', 'numeric', 'min:0'],
            'bv' => ['required', 'numeric', 'min:0'],
            'description' => ['nullable', 'string', 'max:2000'],
            'is_active' => self::YES_NO,
        ], $finance, ['is_active.in' => 'Active must be Yes or No']);

        $region = $this->regions[$this->key($row['region'] ?? '')] ?? null;
        if (($row['region'] ?? '') !== '' && ! $region) {
            $problems[] = "region \"{$row['region']}\" does not exist, or you do not have access to it";
        }

        // The slug is how a plan is told apart, and it is unique across all regions.
        $slug = Str::slug($row['name'] ?? '');
        if (($row['name'] ?? '') !== '' && $slug === '') {
            $problems[] = 'Plan Name must contain letters or numbers';
        }
        if ($repeat = $this->repeated($slug, $line, "plan \"{$row['name']}\"")) {
            $problems[] = $repeat;
        }

        $plan = $this->existing[$slug] ?? null;
        if ($plan && $region && (int) $plan->region_id !== (int) $region->id) {
            $problems[] = "a plan named \"{$plan->name}\" already exists in another region (a plan name can be used once only)";
        }

        [$sync, $productProblems] = $this->bundle($row['products'] ?? '');
        $problems = array_merge($problems, $productProblems);

        if ($problems !== []) {
            return [$problems, null];
        }

        // An empty Products cell leaves the bundle of an existing plan as it is, so its cost is the cost it has today.
        $cost = $sync !== null
            ? (float) collect($sync)->sum(fn (array $pivot, $productId) => $pivot['qty'] * (float) $this->products->firstWhere('id', $productId)->cost_price)
            : ($plan ? $plan->costForQty() : 0.0);
        $price = (float) $row['price'];

        if ($cost > $price) {
            return [['its products cost ₹'.number_format($cost, 2).', which is more than the plan price of ₹'.number_format($price, 2).' (raise the price or reduce the products)'], null];
        }

        if ($cost > $price * $this->costPct / 100) {
            $this->overCostLimit++;
            $this->notes = [$this->overCostLimit.' '.($this->overCostLimit === 1 ? 'plan has' : 'plans have').' products costing more than the '
                .rtrim(rtrim(number_format($this->costPct, 2), '0'), '.').'% product cost limit: please check '.($this->overCostLimit === 1 ? 'it' : 'them').' on the plans list.'];
        }

        $data = ['name' => $row['name'], 'region_id' => $region->id, 'price' => $row['price'], 'bv' => $row['bv']];

        if (isset($map['description'])) {
            $data['description'] = RichText::clean($row['description']) ?: null;
        }
        if (isset($map['is_active']) || ! $plan) {
            $data['is_active'] = $this->yes($row['is_active'] ?? '');
        }

        return [[], ['id' => $plan?->id, 'data' => $data + ($plan ? [] : ['slug' => $slug]), 'sync' => $sync]];
    }

    protected function save(mixed $item): string
    {
        if ($item['id']) {
            $plan = Plan::findOrFail($item['id']);
            $plan->update($item['data']);
        } else {
            $plan = Plan::create($item['data']);
        }

        if ($item['sync'] !== null) {
            $plan->products()->sync($item['sync']);
        }

        return $item['id'] ? 'updated' : 'created';
    }

    /**
     * Reads a Products cell ("SYR-001:4, ROL-001:1"; also "SYR-001 x 4" and one pair per line). A SKU without a
     * quantity counts as 1. Returns [what to sync (null when the cell is empty), the mistakes in words].
     *
     * @return array{0: array<int, array{qty: int}>|null, 1: list<string>}
     */
    private function bundle(string $cell): array
    {
        $parts = array_values(array_filter(array_map('trim', preg_split('/[,;\r\n]+/', $cell) ?: []), fn (string $p) => $p !== ''));

        if ($parts === []) {
            return [null, []];
        }

        $sync = [];
        $problems = [];

        foreach ($parts as $part) {
            if (preg_match('/^(.+?)\s*(?:[:=]|\s[xX×]\s)\s*(\S+)$/u', $part, $m)) {
                [$sku, $qty] = [trim($m[1]), $m[2]];
            } else {
                [$sku, $qty] = [$part, '1'];
            }

            $product = $this->products[mb_strtolower($sku)] ?? null;

            if (! $product) {
                $problems[] = "product SKU \"{$sku}\" does not exist";
            } elseif (! ctype_digit($qty) || (int) $qty < 1) {
                $problems[] = "the quantity of \"{$sku}\" must be a whole number of 1 or more";
            } elseif (isset($sync[$product->id])) {
                $problems[] = "product SKU \"{$sku}\" is listed twice in the Products cell";
            } else {
                $sync[$product->id] = ['qty' => (int) $qty];
            }
        }

        return [$sync, $problems];
    }

    protected function pickLists(bool $finance): array
    {
        return [
            'region' => ['values' => Region::orderBy('sort_order')->pluck('name')->all(), 'title' => 'Your regions (enter one of these names in the Region column)'],
            'is_active' => ['values' => ['Yes', 'No']],
        ];
    }

    protected function referenceLists(bool $finance): array
    {
        return ['Your products (use the SKU in the Products column)' => array_merge([['SKU', 'Product', 'Cost Price']],
            Product::orderBy('name')->limit(2000)->get()->map(fn (Product $p) => [(string) $p->sku, $p->name, (float) $p->cost_price])->all())];
    }

    /**
     * They use a real region and real products, so the sample uploads as it is. The price is set well above the cost
     * of the products and the BV at 40% of the price; both are only examples.
     */
    protected function examples(bool $finance): array
    {
        $region = Region::orderBy('sort_order')->value('name') ?? '(create a region first)';
        $products = Product::where('is_active', true)->where('cost_price', '>', 0)->orderBy('cost_price')->limit(3)->get();
        $rows = [];

        foreach ([['Sample Plan A', [2, 1, 1], 'Yes', 'A short description of the plan.'], ['Sample Plan B (not on sale yet)', [4, 2, 2], 'No', 'Active = No keeps it hidden until you switch it on.']] as [$name, $qtys, $active, $text]) {
            $cost = 0.0;
            $bundle = [];

            foreach ($products->values() as $i => $product) {
                $bundle[] = $product->sku.':'.$qtys[$i];
                $cost += $qtys[$i] * (float) $product->cost_price;
            }

            $price = max(1000, (int) ceil($cost * 3 / 500) * 500);
            $rows[] = ['name' => $name, 'region' => $region, 'price' => $price, 'bv' => (int) round($price * 0.4), 'products' => implode(', ', $bundle),
                'description' => $text, 'is_active' => $active];
        }

        return $rows;
    }
}
