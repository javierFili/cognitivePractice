<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Guarded;
use Illuminate\Database\Eloquent\Model;

/** mistake_tag → error category (database/content/_meta/error_taxonomy.json). */
#[Guarded(['id'])]
class ErrorTaxonomyEntry extends Model
{
    protected $table = 'error_taxonomy';
}
