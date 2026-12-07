<?php

namespace App\Support;

use Closure;
use Illuminate\Database\Eloquent\Model;

/** Turns a code or name written in a CSV cell into the record's id, ignoring letter case. */
final class CsvLookup
{
    /** @var array<string, int> */
    private array $ids = [];

    /** @param  class-string<Model>  $model */
    public function __construct(string $model, private string $column)
    {
        foreach ($model::query()->pluck('id', $column) as $value => $id) {
            $this->ids[mb_strtolower((string) $value)] = (int) $id;
        }
    }

    public function id(?string $value): ?int
    {
        return $value === null ? null : ($this->ids[mb_strtolower($value)] ?? null);
    }

    /** Validation rule: the cell must name an existing record. */
    public function rule(): Closure
    {
        return function (string $attribute, mixed $value, Closure $fail): void {
            if ($this->id((string) $value) === null) {
                $fail("There is no {$attribute} with the {$this->column} \"{$value}\".");
            }
        };
    }
}
