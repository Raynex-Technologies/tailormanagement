<?php

namespace App\Support;

use App\Models\BusinessSetting;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;
use Throwable;

class SystemUiSettings
{
    public const DEFAULT_PRIMARY = '#FFFFFF';

    public const DEFAULT_SECONDARY_1 = '#FE6328';

    public const DEFAULT_SECONDARY_2 = '#A3E635';

    public const CACHE_KEY = 'system-ui-settings:colors:v2';

    public static function defaults(): array
    {
        return [
            'primary' => self::DEFAULT_PRIMARY,
            'secondary_1' => self::DEFAULT_SECONDARY_1,
            'secondary_2' => self::DEFAULT_SECONDARY_2,
        ];
    }

    public static function colors(): array
    {
        return Cache::remember(self::CACHE_KEY, now()->addMinutes(10), function (): array {
            $defaults = self::defaults();

            try {
                if (! Schema::hasTable('business_settings') || ! Schema::hasColumn('business_settings', 'ui_primary_color')) {
                    return $defaults;
                }

                $settings = BusinessSetting::query()->find(1);

                return [
                    'primary' => self::normalize($settings?->ui_primary_color) ?? $defaults['primary'],
                    'secondary_1' => self::normalize($settings?->ui_secondary_color_1) ?? $defaults['secondary_1'],
                    'secondary_2' => self::normalize($settings?->ui_secondary_color_2) ?? $defaults['secondary_2'],
                ];
            } catch (Throwable $exception) {
                report($exception);

                return $defaults;
            }
        });
    }

    public static function color(string $key): string
    {
        return self::colors()[$key] ?? self::defaults()[$key] ?? self::DEFAULT_PRIMARY;
    }

    public static function foreground(?string $color): string
    {
        $hex = self::normalize($color) ?? self::DEFAULT_PRIMARY;
        $luminance = self::relativeLuminance($hex);

        if (($luminance + 0.05) / (self::relativeLuminance('#111827') + 0.05) >= 4.5) {
            return '#111827';
        }

        return 1.05 / ($luminance + 0.05) >= 4.5 ? '#FFFFFF' : '#000000';
    }

    private static function relativeLuminance(string $hex): float
    {
        $linear = static function (string $channel): float {
            $srgb = hexdec($channel) / 255;

            return $srgb <= 0.04045 ? $srgb / 12.92 : (($srgb + 0.055) / 1.055) ** 2.4;
        };

        return 0.2126 * $linear(substr($hex, 1, 2))
            + 0.7152 * $linear(substr($hex, 3, 2))
            + 0.0722 * $linear(substr($hex, 5, 2));
    }

    public static function normalize(?string $color): ?string
    {
        $color = trim((string) $color);

        if (! preg_match('/^#([A-Fa-f0-9]{6}|[A-Fa-f0-9]{3})$/', $color)) {
            return null;
        }

        $hex = strtoupper(ltrim($color, '#'));

        if (strlen($hex) === 3) {
            $hex = $hex[0].$hex[0].$hex[1].$hex[1].$hex[2].$hex[2];
        }

        return '#'.$hex;
    }

    public static function variables(): array
    {
        $colors = self::colors();
        $sidebarForeground = self::foreground($colors['primary']);
        $actionForeground = self::foreground($colors['secondary_1']);
        $accentForeground = self::foreground($colors['secondary_2']);
        $actionHoverMix = $actionForeground === '#FFFFFF' ? '#000000' : '#FFFFFF';
        $accentHoverMix = $accentForeground === '#FFFFFF' ? '#000000' : '#FFFFFF';

        return [
            '--tm-sidebar' => $colors['primary'],
            '--tm-sidebar-foreground' => $sidebarForeground,
            '--tm-hero' => $colors['primary'],
            '--tm-hero-foreground' => $sidebarForeground,
            '--tm-primary-action' => $colors['secondary_1'],
            '--tm-primary-action-hover' => "color-mix(in srgb, {$colors['secondary_1']} 88%, {$actionHoverMix} 12%)",
            '--tm-primary-action-foreground' => $actionForeground,
            '--tm-accent' => $colors['secondary_2'],
            '--tm-accent-hover' => "color-mix(in srgb, {$colors['secondary_2']} 86%, {$accentHoverMix} 14%)",
            '--tm-accent-foreground' => $accentForeground,

            // Backward-compatible aliases for existing templates and integrations.
            '--tailorpro-primary' => 'var(--tm-sidebar)',
            '--tailorpro-secondary' => 'var(--tm-primary-action)',
            '--tailorpro-secondary-2' => 'var(--tm-accent)',
            '--tailorpro-primary-foreground' => 'var(--tm-sidebar-foreground)',
            '--tailorpro-secondary-foreground' => 'var(--tm-primary-action-foreground)',
            '--tailorpro-secondary-2-foreground' => 'var(--tm-accent-foreground)',
            '--tailorpro-navigation-accent-start' => 'var(--tm-accent)',
            '--tailorpro-navigation-accent-end' => 'var(--tm-accent-hover)',
            '--tailorpro-navigation-accent-foreground' => 'var(--tm-accent-foreground)',
        ];
    }

    public static function cssVariables(): string
    {
        return collect(self::variables())
            ->map(fn (string $value, string $name): string => "{$name}: {$value};")
            ->implode("\n            ");
    }

    public static function clearCache(): void
    {
        Cache::forget(self::CACHE_KEY);
    }
}
