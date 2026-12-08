<?php

namespace App\Domain\AI;

use App\Models\AiPromptVersion;

class PromptRegistry
{
    /** Active version of a prompt; falls back to (and seeds) the library version if the table is empty. */
    public function get(string $key): AiPromptVersion
    {
        $prompt = PromptLibrary::PROMPTS[$key] ?? null;
        $libraryVersion = (int) ($prompt['version'] ?? 1);
        $version = AiPromptVersion::where('key', $key)->where('is_active', true)->orderByDesc('version')->first();
        if ($version && $version->version >= $libraryVersion) {
            return $version;
        }
        if (! $prompt) {
            throw new \InvalidArgumentException("Prompt desconocido: {$key}");
        }
        // A newer library version supersedes older stored ones (kept, inactive, for traceability).
        AiPromptVersion::where('key', $key)->where('version', '<', $libraryVersion)->update(['is_active' => false]);

        return AiPromptVersion::firstOrCreate(['key' => $key, 'version' => $libraryVersion], [
            'system_prompt' => $prompt['system'], 'template' => $prompt['template'], 'is_active' => true, 'created_at' => now(),
        ]);
    }

    /** @param array<string, mixed> $vars */
    public static function render(string $template, array $vars): string
    {
        return preg_replace_callback('/\{\{(\w+)\}\}/', function ($m) use ($vars) {
            $v = $vars[$m[1]] ?? '';

            return is_scalar($v) ? (string) $v : json_encode($v, JSON_UNESCAPED_UNICODE);
        }, $template) ?? $template;
    }
}
