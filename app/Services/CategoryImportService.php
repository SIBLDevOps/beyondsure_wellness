<?php

namespace App\Services;

use App\Models\Category;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

/**
 * Adds or updates many categories from one Excel (or CSV) file. A category is recognised by its name: a name that
 * already exists is updated, a new name is added.
 */
class CategoryImportService extends SpreadsheetImportService
{
    /** @var Collection<string, int> category id by slug */
    private Collection $existing;

    public function columns(bool $finance): array
    {
        return [
            'name' => ['Category Name', true, 'The name of the category, e.g. Wellness Syrup.'],
            'is_free' => ['Free', false, 'Yes for a category of complimentary benefits, No for paid goods. Left empty it means No.'],
        ];
    }

    public function names(): array
    {
        return ['category', 'categories'];
    }

    public function matching(): string
    {
        return 'A category name that already exists is updated with the values in the file. A new name is added as a new category.';
    }

    protected function prepare(bool $finance): void
    {
        $this->existing = Category::pluck('id', 'slug');
    }

    protected function examine(array $row, array $map, int $line, bool $finance): array
    {
        $problems = $this->problems($row, [
            'name' => ['required', 'string', 'max:255'],
            'is_free' => self::YES_NO,
        ], $finance, ['is_free.in' => 'Free must be Yes or No']);

        // The slug is how a category is told apart: "Herbal Tea" and "herbal tea" are the same category.
        $slug = Str::slug($row['name'] ?? '');

        if (($row['name'] ?? '') !== '' && $slug === '') {
            $problems[] = 'Category Name must contain letters or numbers';
        }

        if ($repeat = $this->repeated($slug, $line, "category \"{$row['name']}\"")) {
            $problems[] = $repeat;
        }

        if ($problems !== []) {
            return [$problems, null];
        }

        $id = $this->existing[$slug] ?? null;
        $data = ['name' => $row['name']];

        // A file without the Free column leaves an existing category as it is; a new one is a paid category.
        if (isset($map['is_free']) || $id === null) {
            $data['is_free'] = $this->yes($row['is_free'] ?? '', false);
        }

        return [[], ['id' => $id, 'data' => $data + ($id === null ? ['slug' => $slug] : [])]];
    }

    protected function save(mixed $item): string
    {
        if ($item['id']) {
            Category::findOrFail($item['id'])->update($item['data']);

            return 'updated';
        }

        Category::create($item['data']);

        return 'created';
    }

    protected function pickLists(bool $finance): array
    {
        return ['is_free' => ['values' => ['Yes', 'No']]];
    }

    protected function referenceLists(bool $finance): array
    {
        return ['Categories you already have' => Category::orderBy('name')->get()->map(fn (Category $c) => [$c->name, $c->is_free ? 'Free' : 'Paid'])->all()];
    }

    protected function examples(bool $finance): array
    {
        return [
            ['name' => 'Sample Category (paid goods)', 'is_free' => 'No'],
            ['name' => 'Sample Category (free benefits)', 'is_free' => 'Yes'],
        ];
    }
}
