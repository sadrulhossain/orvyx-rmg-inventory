<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['colour_id', 'size_id', 'quantity'])]
class OrderLine extends Model
{
    use Auditable;

    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['colour_id' => 'integer', 'size_id' => 'integer', 'quantity' => 'integer'];
    }
}
