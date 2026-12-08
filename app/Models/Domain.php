<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Guarded;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Guarded(['id'])]
class Domain extends Model
{
    public function skills(): HasMany
    {
        return $this->hasMany(Skill::class)->orderBy('sort');
    }
}
