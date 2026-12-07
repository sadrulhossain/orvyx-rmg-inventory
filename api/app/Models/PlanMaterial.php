<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use App\Models\Concerns\IsBomLine;
use Illuminate\Database\Eloquent\Model;

class PlanMaterial extends Model
{
    use Auditable;
    use IsBomLine;
}
