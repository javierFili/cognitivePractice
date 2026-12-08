<?php

namespace Database\Seeders;

use App\Domain\AI\PromptLibrary;
use App\Models\AiPromptVersion;
use Illuminate\Database\Seeder;

/** Inserts the library version of each prompt (idempotent). New wording = new version, never an in-place edit. */
class AiPromptVersionSeeder extends Seeder
{
    public function run(): void
    {
        foreach (PromptLibrary::PROMPTS as $key => $prompt) {
            $current = AiPromptVersion::where('key', $key)->orderByDesc('version')->first();
            if ($current && $current->system_prompt === $prompt['system'] && $current->template === $prompt['template']) {
                continue;
            }
            AiPromptVersion::where('key', $key)->update(['is_active' => false]);
            AiPromptVersion::create([
                'key' => $key, 'version' => max(($current?->version ?? 0) + 1, (int) ($prompt['version'] ?? 1)), 'system_prompt' => $prompt['system'],
                'template' => $prompt['template'], 'is_active' => true, 'created_at' => now(),
            ]);
        }
    }
}
