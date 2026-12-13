<?php

namespace App\Support;

/**
 * Flat "sticker" illustrations (200x200) used for category chips, the landing
 * collage and the demo listing images. One hand-drawn vocabulary: warm fills,
 * a heavy ink outline, no gradients.
 *
 * Colours: {1} main, {2} accent, {3} light. {i} is the ink outline.
 */
final class Art
{
    public const INK = '#1B1612';

    public const PALETTES = [
        'nar' => ['#B5173B', '#F6B93B', '#F5EEE2'],
        'sea' => ['#0C5C6E', '#F26A21', '#BFE3E0'],
        'sun' => ['#F6B93B', '#B5173B', '#FFF4D6'],
        'leaf' => ['#2F7D4F', '#F6B93B', '#DDEFD9'],
        'flame' => ['#F26A21', '#0C5C6E', '#FFE3CF'],
        'plum' => ['#6B2D5C', '#F6B93B', '#F1DDEA'],
        'sky' => ['#4A7FB5', '#F26A21', '#DCEAF7'],
    ];

    public const NAMES = [
        'tv', 'phone', 'laptop', 'plug', 'sofa', 'shirt', 'teddy', 'book', 'ball', 'plant', 'car', 'wrench', 'guitar', 'tag',
        'bicycle', 'lamp', 'glass', 'headphones',
    ];

    /** Map category icon keys (categories.icon) to art names. */
    public static function forIcon(string $icon): string
    {
        return in_array($icon, self::NAMES, true) ? $icon : 'tag';
    }

    /** The inner SVG markup (no <svg> wrapper) with colours applied. */
    public static function shapes(string $name, ?string $palette = null): string
    {
        $colors = self::PALETTES[$palette ?? 'nar'] ?? self::PALETTES['nar'];
        $body = self::SHAPES[$name] ?? self::SHAPES['tag'];

        return str_replace(['{1}', '{2}', '{3}', '{i}'], [...$colors, self::INK], $body);
    }

    /** A complete standalone SVG (used for demo images). */
    public static function svg(string $name, string $palette = 'nar', string $background = '#F5EEE2'): string
    {
        return '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 400 400" width="800" height="800">'
            .'<rect width="400" height="400" fill="'.$background.'"/>'
            .'<g transform="translate(40 40) scale(1.6)" stroke="'.self::INK.'" stroke-width="4" stroke-linejoin="round" stroke-linecap="round">'
            .self::shapes($name, $palette).'</g></svg>';
    }

    private const SHAPES = [
        'sofa' => '<rect x="48" y="50" width="104" height="72" rx="26" fill="{1}"/>'
            .'<rect x="24" y="84" width="38" height="70" rx="17" fill="{1}"/><rect x="138" y="84" width="38" height="70" rx="17" fill="{1}"/>'
            .'<rect x="38" y="108" width="124" height="44" rx="14" fill="{2}"/><rect x="62" y="96" width="76" height="30" rx="12" fill="{3}"/>'
            .'<path d="M52 154l-5 20M148 154l5 20" stroke-width="8"/>',

        'phone' => '<rect x="60" y="20" width="80" height="160" rx="18" fill="{1}"/><rect x="69" y="40" width="62" height="118" rx="6" fill="{3}"/>'
            .'<rect x="88" y="27" width="24" height="6" rx="3" fill="{i}" stroke="none"/>'
            .'<circle cx="86" cy="66" r="9" fill="{2}"/><circle cx="114" cy="66" r="9" fill="{1}"/><circle cx="86" cy="96" r="9" fill="{1}"/><circle cx="114" cy="96" r="9" fill="{2}"/>'
            .'<rect x="80" y="126" width="40" height="8" rx="4" fill="{2}"/>',

        'laptop' => '<rect x="38" y="48" width="124" height="82" rx="9" fill="{1}"/><rect x="49" y="59" width="102" height="60" rx="3" fill="{3}"/>'
            .'<path d="M20 136h160l-12 22H32z" fill="{2}"/><path d="M84 146h32" stroke-width="3"/>'
            .'<path d="M60 74h30M60 86h50M60 98h24" stroke-width="5" stroke="{1}"/>',

        'tv' => '<path d="M100 50L76 24M100 50l26-26" stroke-width="5"/>'
            .'<rect x="22" y="50" width="156" height="104" rx="13" fill="{1}"/><rect x="33" y="61" width="134" height="82" rx="7" fill="{3}"/>'
            .'<circle cx="68" cy="88" r="13" fill="{2}"/><path d="M33 143l40-28 32 20 28-18 34 26v0a7 7 0 0 1-7 7H40a7 7 0 0 1-7-7z" fill="{1}"/>'
            .'<path d="M72 170h56" stroke-width="9"/>',

        'plug' => '<rect x="44" y="20" width="112" height="160" rx="15" fill="{1}"/><path d="M44 62h112" stroke-width="4"/>'
            .'<circle cx="68" cy="41" r="7" fill="{2}"/><circle cx="90" cy="41" r="7" fill="{3}"/><rect x="116" y="35" width="26" height="12" rx="6" fill="{3}"/>'
            .'<circle cx="100" cy="122" r="41" fill="{3}"/><circle cx="100" cy="122" r="27" fill="{2}"/><path d="M86 112q14-12 28 0" stroke="{3}" stroke-width="5" fill="none"/>',

        'shirt' => '<path d="M68 28L36 52l17 32 19-9v95h56V75l19 9 17-32-32-24c-6 14-18 21-32 21S74 42 68 28z" fill="{1}"/>'
            .'<path d="M68 28c6 14 18 21 32 21s26-7 32-21" fill="{3}"/>'
            .'<path d="M100 98l7 14 15 2-11 10 3 15-14-8-14 8 3-15-11-10 15-2z" fill="{2}" stroke-width="3"/>',

        'teddy' => '<circle cx="64" cy="54" r="17" fill="{1}"/><circle cx="136" cy="54" r="17" fill="{1}"/><circle cx="64" cy="54" r="8" fill="{3}" stroke-width="3"/><circle cx="136" cy="54" r="8" fill="{3}" stroke-width="3"/>'
            .'<ellipse cx="100" cy="152" rx="42" ry="34" fill="{1}"/><ellipse cx="60" cy="140" rx="14" ry="20" fill="{1}" transform="rotate(25 60 140)"/><ellipse cx="140" cy="140" rx="14" ry="20" fill="{1}" transform="rotate(-25 140 140)"/>'
            .'<ellipse cx="100" cy="156" rx="25" ry="21" fill="{3}" stroke-width="3"/>'
            .'<circle cx="100" cy="88" r="40" fill="{1}"/><ellipse cx="100" cy="100" rx="19" ry="15" fill="{3}" stroke-width="3"/><ellipse cx="100" cy="94" rx="7" ry="5" fill="{i}"/>'
            .'<circle cx="85" cy="78" r="4.5" fill="{i}" stroke="none"/><circle cx="115" cy="78" r="4.5" fill="{i}" stroke="none"/>'
            .'<path d="M100 126l-17-10v20zM100 126l17-10v20z" fill="{2}"/>',

        'book' => '<rect x="34" y="132" width="132" height="34" rx="7" fill="{1}"/><path d="M52 132v34" stroke-width="3"/>'
            .'<rect x="46" y="96" width="112" height="34" rx="7" fill="{2}"/><path d="M64 96v34" stroke-width="3"/>'
            .'<rect x="38" y="60" width="122" height="34" rx="7" fill="{3}"/><path d="M56 60v34" stroke-width="3"/>'
            .'<path d="M120 60v22l9-6 9 6V60" fill="{1}" stroke-width="3"/>',

        'ball' => '<circle cx="100" cy="100" r="72" fill="{3}"/>'
            .'<path d="M100 68l30 22-11 35H81L70 90z" fill="{1}"/><path d="M100 68V30M130 90l36-12M119 125l22 30M81 125l-22 30M70 90L34 78" />'
            .'<path d="M100 30l22-4M166 78l8 24M141 155l-20 18M59 155l20 18M34 78l-8 24" stroke-width="3"/>',

        'plant' => '<path d="M100 122C94 84 66 74 52 46c38 2 56 32 48 76z" fill="{3}"/><path d="M100 122c8-36 34-52 52-70-36-2-60 24-52 70z" fill="{3}"/><path d="M100 122c-2-30 4-52 0-82 14 22 16 54 0 82z" fill="{2}"/>'
            .'<path d="M62 134h76l-11 44H73z" fill="{1}"/><rect x="56" y="120" width="88" height="17" rx="7" fill="{2}"/>',

        'car' => '<path d="M54 96l20-32h54l26 32z" fill="{3}"/><path d="M96 66v30" stroke-width="3"/>'
            .'<rect x="20" y="94" width="160" height="48" rx="15" fill="{1}"/><rect x="26" y="108" width="22" height="9" rx="4.5" fill="{2}" stroke-width="3"/>'
            .'<circle cx="58" cy="144" r="21" fill="{i}"/><circle cx="148" cy="144" r="21" fill="{i}"/><circle cx="58" cy="144" r="8" fill="{3}" stroke-width="3"/><circle cx="148" cy="144" r="8" fill="{3}" stroke-width="3"/>',

        'wrench' => '<g transform="rotate(38 100 100)"><rect x="89" y="58" width="22" height="118" rx="9" fill="{2}"/>'
            .'<rect x="58" y="30" width="84" height="38" rx="9" fill="{1}"/><path d="M136 36q30 0 34 18-14-6-34 0z" fill="{1}"/></g>'
            .'<circle cx="46" cy="160" r="6" fill="{3}" stroke-width="3"/><circle cx="160" cy="44" r="5" fill="{3}" stroke-width="3"/>',

        'guitar' => '<g transform="rotate(-38 100 100)"><rect x="93" y="10" width="14" height="86" rx="4" fill="{2}"/><rect x="88" y="2" width="24" height="20" rx="5" fill="{i}"/>'
            .'<ellipse cx="100" cy="100" rx="31" ry="27" fill="{1}"/><ellipse cx="100" cy="146" rx="42" ry="36" fill="{1}"/>'
            .'<circle cx="100" cy="132" r="13" fill="{i}"/><rect x="82" y="162" width="36" height="8" rx="4" fill="{3}" stroke-width="3"/><path d="M100 22v140" stroke="{3}" stroke-width="2"/></g>',

        'tag' => '<path d="M34 78l66-30 66 30v70l-66 30-66-30z" fill="{1}"/><path d="M34 78l66 30 66-30-66-30z" fill="{3}"/><path d="M100 108v70" stroke-width="4"/>'
            .'<path d="M166 78v70l-66 30v-70z" fill="{2}"/><path d="M74 60l54 24" stroke-width="9" stroke="{2}"/>',

        'bicycle' => '<circle cx="48" cy="128" r="34" fill="none" stroke-width="6"/><circle cx="152" cy="128" r="34" fill="none" stroke-width="6"/>'
            .'<circle cx="48" cy="128" r="5" fill="{2}"/><circle cx="152" cy="128" r="5" fill="{2}"/>'
            .'<path d="M48 128l34-56h56l14 56M82 72l22 56h-56M138 72l-34 56" fill="none" stroke="{1}" stroke-width="7"/>'
            .'<path d="M70 62h26M128 56l12-12h14" stroke-width="7" fill="none"/><circle cx="104" cy="128" r="9" fill="{2}"/>',

        'lamp' => '<path d="M64 26h72l20 62H44z" fill="{1}"/><path d="M60 88h80" stroke-width="5"/><rect x="95" y="88" width="10" height="76" fill="{i}"/>'
            .'<ellipse cx="100" cy="170" rx="34" ry="9" fill="{2}"/><path d="M56 104l-14 10M144 104l14 10M100 104v12" stroke="{2}" stroke-width="5"/>',

        'glass' => '<ellipse cx="100" cy="176" rx="56" ry="11" fill="{2}"/><path d="M76 32h48c0 26 20 40 18 76-2 34-20 62-42 62s-40-28-42-62c-2-36 18-50 18-76z" fill="{3}"/>'
            .'<path d="M64 110c0 30 16 58 36 58s36-28 36-58c-24 8-48 8-72 0z" fill="{1}" stroke="none"/><path d="M76 32h48" stroke-width="6"/>'
            .'<path d="M88 14q-8-8 0-16M112 14q-8-8 0-16" stroke-width="4" fill="none" transform="translate(0 14)"/>',

        'headphones' => '<path d="M38 118C34 52 166 52 162 118" fill="none" stroke-width="13"/><path d="M38 118C34 52 166 52 162 118" fill="none" stroke="{1}" stroke-width="6"/>'
            .'<rect x="26" y="108" width="34" height="58" rx="15" fill="{1}"/><rect x="140" y="108" width="34" height="58" rx="15" fill="{1}"/>'
            .'<rect x="34" y="120" width="14" height="34" rx="7" fill="{2}" stroke-width="3"/><rect x="152" y="120" width="14" height="34" rx="7" fill="{2}" stroke-width="3"/>',
    ];
}
