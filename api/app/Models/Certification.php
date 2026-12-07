<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

#[Fillable(['name', 'active', 'key'])]
class Certification extends Model
{
    use Auditable;

    /** A stable key for a certification the factory adds. */
    public static function keyFor(string $name): string
    {
        $base = Str::slug($name, '_') ?: 'certification';

        for ($key = $base, $n = 2; self::query()->where('key', $key)->exists(); $n++) {
            $key = "{$base}_{$n}";
        }

        return $key;
    }

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'active' => 'boolean',
        ];
    }
}
