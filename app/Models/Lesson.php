<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Guarded;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Micro-lesson + worked example of a topic (database/content/_meta/lessons). */
#[Guarded(['id'])]
class Lesson extends Model
{
    protected function casts(): array
    {
        return ['method' => 'array', 'worked_example' => 'array', 'key_ideas' => 'array', 'common_pitfalls' => 'array'];
    }

    public function topic(): BelongsTo
    {
        return $this->belongsTo(Topic::class);
    }

    /** @return array<string, mixed> */
    public function toPublicArray(): array
    {
        return [
            'id' => $this->id,
            'topic' => $this->topic?->name,
            'title' => $this->title,
            'summary' => $this->summary,
            'body' => $this->body,
            'method' => $this->method,
            'worked_example' => $this->worked_example,
            'key_ideas' => $this->key_ideas,
            'common_pitfalls' => $this->common_pitfalls ?? [],
        ];
    }
}
