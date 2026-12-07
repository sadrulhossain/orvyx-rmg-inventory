<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Support\Facades\DB;

/** Unique ignoring letter case, so "FAB-01" and "fab-01" are the same code. */
final class UniqueInsensitive implements ValidationRule
{
    public function __construct(private string $table, private string $column, private ?int $ignore = null) {}

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        $taken = DB::table($this->table)
            ->whereRaw("lower({$this->column}) = ?", [mb_strtolower((string) $value)])
            ->when($this->ignore, fn ($q, $id) => $q->where('id', '!=', $id))
            ->exists();

        if ($taken) {
            $fail('The :attribute has already been taken.');
        }
    }
}
