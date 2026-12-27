<?php

namespace Cachet\Data\Cachet;

use Cachet\Data\BaseData;
use Cachet\Settings\ThemeSettings;
use Filament\Support\Colors\Color;
use Spatie\LaravelData\Attributes\Computed;
use Spatie\LaravelData\Attributes\Validation\Required;

final class ThemeData extends BaseData
{
    public const GRAYS = ['slate', 'gray', 'zinc', 'neutral', 'stone', 'mauve', 'olive', 'mist', 'taupe'];

    public const CACHET_ACCENT = '#038539';

    private const DEFAULT_PAIRING = 'zinc';

    private const THEME_PAIRINGS = [
        'cachet' => 'slate',
        'red' => 'zinc',
        'orange' => 'neutral',
        'amber' => 'neutral',
        'yellow' => 'stone',
        'lime' => 'zinc',
        'green' => 'zinc',
        'emerald' => 'zinc',
        'teal' => 'gray',
        'cyan' => 'gray',
        'sky' => 'gray',
        'blue' => 'slate',
        'indigo' => 'slate',
        'violet' => 'gray',
        'purple' => 'gray',
        'fuchsia' => 'zinc',
        'pink' => 'zinc',
        'rose' => 'zinc',
    ];

    private const THEMES = [
        'cachet' => [
            'light' => [
                'accent' => self::CACHET_ACCENT,
                'accent-content' => self::CACHET_ACCENT,
                'accent-foreground' => '#ffffff',
            ],
            'dark' => [
                'accent' => '#56d994',
                'accent-content' => '#56d994',
                'accent-foreground' => '#101828',
            ],
        ],
        'gray' => [
            'light' => [
                'accent' => Color::Gray[800],
                'accent-content' => Color::Gray[800],
                'accent-foreground' => 'oklch(1 0 0)',
            ],
            'dark' => [
                'accent' => 'oklch(1 0 0)',
                'accent-content' => 'oklch(1 0 0)',
                'accent-foreground' => Color::Gray[800],
            ],
        ],
        'zinc' => [
            'light' => [
                'accent' => Color::Zinc[800],
                'accent-content' => Color::Zinc[800],
                'accent-foreground' => 'oklch(1 0 0)',
            ],
            'dark' => [
                'accent' => 'oklch(1 0 0)',
                'accent-content' => 'oklch(1 0 0)',
                'accent-foreground' => Color::Zinc[800],
            ],
        ],
        'neutral' => [
            'light' => [
                'accent' => Color::Neutral[800],
                'accent-content' => Color::Neutral[800],
                'accent-foreground' => 'oklch(1 0 0)',
            ],
            'dark' => [
                'accent' => 'oklch(1 0 0)',
                'accent-content' => 'oklch(1 0 0)',
                'accent-foreground' => Color::Neutral[800],
            ],
        ],
        'stone' => [
            'light' => [
                'accent' => Color::Stone[800],
                'accent-content' => Color::Stone[800],
                'accent-foreground' => 'oklch(1 0 0)',
            ],
            'dark' => [
                'accent' => 'oklch(1 0 0)',
                'accent-content' => 'oklch(1 0 0)',
                'accent-foreground' => Color::Stone[800],
            ],
        ],
        'red' => [
            'light' => [
                'accent' => Color::Red[600],
                'accent-content' => Color::Red[600],
                'accent-foreground' => 'oklch(1 0 0)',
            ],
            'dark' => [
                'accent' => Color::Red[400],
                'accent-content' => Color::Red[400],
                'accent-foreground' => Color::Red[950],
            ],
        ],
        'orange' => [
            'light' => [
                'accent' => Color::Orange[700],
                'accent-content' => Color::Orange[700],
                'accent-foreground' => 'oklch(1 0 0)',
            ],
            'dark' => [
                'accent' => Color::Orange[400],
                'accent-content' => Color::Orange[400],
                'accent-foreground' => Color::Orange[950],
            ],
        ],
        'amber' => [
            'light' => [
                'accent' => Color::Amber[400],
                'accent-content' => Color::Amber[700],
                'accent-foreground' => Color::Amber[950],
            ],
            'dark' => [
                'accent' => Color::Amber[400],
                'accent-content' => Color::Amber[400],
                'accent-foreground' => Color::Amber[950],
            ],
        ],
        'yellow' => [
            'light' => [
                'accent' => Color::Yellow[400],
                'accent-content' => Color::Yellow[700],
                'accent-foreground' => Color::Yellow[950],
            ],
            'dark' => [
                'accent' => Color::Yellow[400],
                'accent-content' => Color::Yellow[400],
                'accent-foreground' => Color::Yellow[950],
            ],
        ],
        'lime' => [
            'light' => [
                'accent' => Color::Lime[400],
                'accent-content' => Color::Lime[700],
                'accent-foreground' => Color::Lime[900],
            ],
            'dark' => [
                'accent' => Color::Lime[400],
                'accent-content' => Color::Lime[400],
                'accent-foreground' => Color::Lime[950],
            ],
        ],
        'green' => [
            'light' => [
                'accent' => Color::Green[700],
                'accent-content' => Color::Green[700],
                'accent-foreground' => 'oklch(1 0 0)',
            ],
            'dark' => [
                'accent' => Color::Green[400],
                'accent-content' => Color::Green[400],
                'accent-foreground' => Color::Green[950],
            ],
        ],
        'emerald' => [
            'light' => [
                'accent' => Color::Emerald[700],
                'accent-content' => Color::Emerald[700],
                'accent-foreground' => 'oklch(1 0 0)',
            ],
            'dark' => [
                'accent' => Color::Emerald[400],
                'accent-content' => Color::Emerald[400],
                'accent-foreground' => Color::Emerald[950],
            ],
        ],
        'teal' => [
            'light' => [
                'accent' => Color::Teal[700],
                'accent-content' => Color::Teal[700],
                'accent-foreground' => 'oklch(1 0 0)',
            ],
            'dark' => [
                'accent' => Color::Teal[400],
                'accent-content' => Color::Teal[400],
                'accent-foreground' => Color::Teal[950],
            ],
        ],
        'cyan' => [
            'light' => [
                'accent' => Color::Cyan[700],
                'accent-content' => Color::Cyan[700],
                'accent-foreground' => 'oklch(1 0 0)',
            ],
            'dark' => [
                'accent' => Color::Cyan[400],
                'accent-content' => Color::Cyan[400],
                'accent-foreground' => Color::Cyan[950],
            ],
        ],
        'sky' => [
            'light' => [
                'accent' => Color::Sky[700],
                'accent-content' => Color::Sky[700],
                'accent-foreground' => 'oklch(1 0 0)',
            ],
            'dark' => [
                'accent' => Color::Sky[400],
                'accent-content' => Color::Sky[400],
                'accent-foreground' => Color::Sky[950],
            ],
        ],
        'blue' => [
            'light' => [
                'accent' => Color::Blue[600],
                'accent-content' => Color::Blue[600],
                'accent-foreground' => 'oklch(1 0 0)',
            ],
            'dark' => [
                'accent' => Color::Blue[400],
                'accent-content' => Color::Blue[400],
                'accent-foreground' => Color::Blue[950],
            ],
        ],
        'indigo' => [
            'light' => [
                'accent' => Color::Indigo[500],
                'accent-content' => Color::Indigo[600],
                'accent-foreground' => 'oklch(1 0 0)',
            ],
            'dark' => [
                'accent' => Color::Indigo[500],
                'accent-content' => Color::Indigo[300],
                'accent-foreground' => 'oklch(1 0 0)',
            ],
        ],
        'violet' => [
            'light' => [
                'accent' => Color::Violet[600],
                'accent-content' => Color::Violet[600],
                'accent-foreground' => 'oklch(1 0 0)',
            ],
            'dark' => [
                'accent' => Color::Violet[400],
                'accent-content' => Color::Violet[400],
                'accent-foreground' => Color::Violet[950],
            ],
        ],
        'purple' => [
            'light' => [
                'accent' => Color::Purple[600],
                'accent-content' => Color::Purple[600],
                'accent-foreground' => 'oklch(1 0 0)',
            ],
            'dark' => [
                'accent' => Color::Purple[400],
                'accent-content' => Color::Purple[300],
                'accent-foreground' => Color::Purple[950],
            ],
        ],
        'fuchsia' => [
            'light' => [
                'accent' => Color::Fuchsia[600],
                'accent-content' => Color::Fuchsia[600],
                'accent-foreground' => 'oklch(1 0 0)',
            ],
            'dark' => [
                'accent' => Color::Fuchsia[600],
                'accent-content' => Color::Fuchsia[400],
                'accent-foreground' => 'oklch(1 0 0)',
            ],
        ],
        'pink' => [
            'light' => [
                'accent' => Color::Pink[600],
                'accent-content' => Color::Pink[600],
                'accent-foreground' => 'oklch(1 0 0)',
            ],
            'dark' => [
                'accent' => Color::Pink[600],
                'accent-content' => Color::Pink[400],
                'accent-foreground' => 'oklch(1 0 0)',
            ],
        ],
        'rose' => [
            'light' => [
                'accent' => Color::Rose[700],
                'accent-content' => Color::Rose[700],
                'accent-foreground' => 'oklch(1 0 0)',
            ],
            'dark' => [
                'accent' => Color::Rose[400],
                'accent-content' => Color::Rose[400],
                'accent-foreground' => Color::Rose[950],
            ],
        ],
    ];

    #[Computed]
    public string $styles;

    /** @var array<string, string> */
    private array $lightColors = [];

    public function __construct(
        #[Required]
        public readonly ThemeSettings $themeSettings,
    ) {
        $this->generate();
    }

    /**
     * Generate the theme from the given settings.
     */
    protected function generate(): void
    {
        $accent = $this->themeSettings->accent;
        $theme = self::THEMES[$accent] ?? self::THEMES['cachet'];

        if ($this->themeSettings->accent_pairing) {
            $pairing = self::matchPairing($accent);
        } else {
            $pairing = $this->themeSettings->accent_content ?? self::matchPairing($accent);
        }

        $this->styles = $this->compileCss($theme, $pairing);
    }

    /**
     * Compile the CSS from the theme and background pairing.
     */
    protected function compileCss(array $theme, string $pairing): string
    {
        $pairingColor = Color::all()[$pairing] ?? Color::all()[self::DEFAULT_PAIRING];

        // Keep the light canvas neutral and reserve slate for the automatic dark pairing.
        if ($this->themeSettings->accent === 'cachet' && $this->themeSettings->accent_pairing) {
            $pairingColor[50] = '#fafafa';
            $pairingColor[900] = '#101828';
        }

        $this->lightColors = [
            'accent' => $theme['light']['accent'],
            'accent-content' => $theme['light']['accent-content'],
            'accent-foreground' => $theme['light']['accent-foreground'],
            'accent-background' => $pairingColor[50],
        ];

        return <<<CSS
            :root {
                color-scheme: light;
                --accent: {$theme['light']['accent']};
                --accent-content: {$theme['light']['accent-content']};
                --accent-foreground: {$theme['light']['accent-foreground']};
                --accent-background: {$pairingColor[50]};
            }

            :root.dark {
                color-scheme: dark;
                --accent: {$theme['dark']['accent']};
                --accent-content: {$theme['dark']['accent-content']};
                --accent-foreground: {$theme['dark']['accent-foreground']};
                --accent-background: {$pairingColor[900]};
            }

            @media(prefers-color-scheme: dark) {
                :root:not(.light) {
                    color-scheme: dark;
                    --accent: {$theme['dark']['accent']};
                    --accent-content: {$theme['dark']['accent-content']};
                    --accent-foreground: {$theme['dark']['accent-foreground']};
                    --accent-background: {$pairingColor[900]};
                }
            }
        CSS;
    }

    /**
     * The resolved light-mode theme colors, keyed by CSS variable name.
     *
     * @return array<string, string>
     */
    public function lightColors(): array
    {
        return $this->lightColors;
    }

    /**
     * Match the pairing for the given accent, falling back to a neutral gray
     * for accents Cachet has no explicit pairing for.
     */
    public static function matchPairing(?string $accent): string
    {
        return self::THEME_PAIRINGS[$accent] ?? self::DEFAULT_PAIRING;
    }
}
