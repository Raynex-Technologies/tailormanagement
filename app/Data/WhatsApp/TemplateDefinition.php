<?php

namespace App\Data\WhatsApp;

final readonly class TemplateDefinition
{
    public function __construct(public string $name, public string $language, public string $category, public array $components, public array $variableMappings = []) {}

    public static function fromArray(array $data): self
    {
        return new self((string) ($data['name'] ?? ''), (string) ($data['language'] ?? ''), strtoupper((string) ($data['category'] ?? '')), array_values($data['components'] ?? []), $data['variable_mappings'] ?? []);
    }

    public function toArray(): array
    {
        return ['name' => $this->name, 'language' => $this->language, 'category' => $this->category, 'components' => $this->components, 'variable_mappings' => $this->variableMappings];
    }

    public function fingerprint(): string
    {
        return hash('sha256', json_encode($this->toArray(), JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE));
    }

    public function matches(self $other): bool
    {
        return self::ordered($this->toArray()) === self::ordered($other->toArray());
    }

    public function customerAction(): ?string
    {
        $action = collect($this->components)->firstWhere('type', 'CUSTOMER_ACTION')['action'] ?? null;

        return is_string($action) ? $action : null;
    }

    public function actionVariable(): int
    {
        preg_match_all('/\{\{(\d+)\}\}/', (string) data_get($this->components, '0.text', ''), $matches);

        return max([0, ...array_map('intval', $matches[1])]) + 1;
    }

    private static function ordered(array $values): array
    {
        if (! array_is_list($values)) {
            ksort($values);
        }
        foreach ($values as $key => $value) {
            if (is_array($value)) {
                $values[$key] = self::ordered($value);
            }
        }

        return $values;
    }
}
