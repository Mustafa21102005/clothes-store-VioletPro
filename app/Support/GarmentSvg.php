<?php

namespace App\Support;

// Draws simple clothing pictures as SVG text. Every method returns a complete SVG file as a string.
class GarmentSvg
{
    // Which silhouette each category slug uses. Anything unknown falls back to 'tee'.
    private const TYPES = [
        't-shirts' => 'tee',
        'polos' => 'polo',
        'shirts' => 'shirt',
        'hoodies' => 'hoodie',
        'jeans' => 'jeans',
        'chinos' => 'chinos',
        'pants' => 'trousers',
        'shorts' => 'shorts',
        'jackets' => 'jacket',
        'coats' => 'coat',
    ];

    // PUBLIC METHODS: the three pictures of a color.

    public static function front(string $categorySlug, string $hex, string $label): string
    {
        return self::garment($categorySlug, $hex, $label, back: false);
    }

    public static function back(string $categorySlug, string $hex, string $label): string
    {
        return self::garment($categorySlug, $hex, $label, back: true);
    }

    // The fabric close-up: the color filled with a texture that depends on the fabric.
    public static function fabric(string $fabricSlug, string $hex, string $label): string
    {
        // Each texture is an SVG <pattern>: a tiny tile that SVG repeats across the whole area.
        // match picks the tile for the fabric. patternTransform='rotate(45)' turns the denim lines diagonal.
        $texture = match ($fabricSlug) {
            'denim' =>
            "<pattern id='tex' width='10' height='10' patternUnits='userSpaceOnUse' patternTransform='rotate(45)'>
                <path d='M0 5 H10' stroke='#000' stroke-opacity='.18' stroke-width='3'/>
                <path d='M0 1 H10' stroke='#fff' stroke-opacity='.10' stroke-width='1.5'/>
            </pattern>",

            'linen' =>
            "<pattern id='tex' width='14' height='14' patternUnits='userSpaceOnUse'>
                <path d='M0 3 H14' stroke='#000' stroke-opacity='.12' stroke-width='2'/>
                <path d='M5 0 V14' stroke='#000' stroke-opacity='.12' stroke-width='2'/>
                <path d='M0 10 H9' stroke='#fff' stroke-opacity='.12' stroke-width='1.5'/>
            </pattern>",

            'wool' =>
            "<pattern id='tex' width='16' height='16' patternUnits='userSpaceOnUse'>
                <path d='M2 2 L8 13 L14 2' fill='none' stroke='#000' stroke-opacity='.2' stroke-width='3' stroke-linecap='round' stroke-linejoin='round'/>
            </pattern>",

            'leather' =>
            "<pattern id='tex' width='18' height='18' patternUnits='userSpaceOnUse'>
                <circle cx='4' cy='5' r='1.8' fill='#000' fill-opacity='.2'/>
                <circle cx='13' cy='11' r='1.3' fill='#000' fill-opacity='.2'/>
                <circle cx='7' cy='15' r='1' fill='#000' fill-opacity='.15'/>
            </pattern>",

            'polyester' =>
            "<pattern id='tex' width='6' height='6' patternUnits='userSpaceOnUse'>
                <path d='M0 3 H6' stroke='#fff' stroke-opacity='.08' stroke-width='1'/>
            </pattern>",

            default =>
            "<pattern id='tex' width='8' height='8' patternUnits='userSpaceOnUse'>
                <path d='M0 4 H8 M4 0 V8' stroke='#000' stroke-opacity='.08' stroke-width='1.5'/>
            </pattern>",
        };

        $content =
            "<defs>{$texture}
                <linearGradient id='sheen' x1='0' y1='0' x2='1' y2='1'>
                    <stop offset='0' stop-color='#fff' stop-opacity='.20'/>
                    <stop offset='.5' stop-color='#fff' stop-opacity='0'/>
                    <stop offset='1' stop-color='#000' stop-opacity='.15'/>
                </linearGradient>
                <radialGradient id='vignette' cx='.5' cy='.5' r='.75'>
                    <stop offset='.55' stop-color='#000' stop-opacity='0'/>
                    <stop offset='1' stop-color='#000' stop-opacity='.35'/>
                </radialGradient>
            </defs>
            <rect width='600' height='800' fill='{$hex}'/>
            <rect width='600' height='800' fill='url(#tex)'/>
            <rect width='600' height='800' fill='url(#sheen)'/>
            <path d='M 0 410 H 600' stroke='#000' stroke-opacity='.3' stroke-width='3' stroke-dasharray='14 10'/>
            <rect width='600' height='800' fill='url(#vignette)'/>";
        // Layers, bottom to top: the color, the texture, a light sheen, a stitched seam, a dark edge (vignette)
        // so it looks like a zoomed-in photo.

        return self::wrap($content, $label, shadow: false);
    }

    // PRIVATE: the shared frame and the garments.

    private static function garment(string $categorySlug, string $hex, string $label, bool $back): string
    {
        $type = self::TYPES[$categorySlug] ?? 'tee';

        // Bottoms use two-legged shapes, everything else uses the top shape.
        $content = in_array($type, ['jeans', 'chinos', 'trousers', 'shorts'], true)
            ? self::bottoms($type, $hex, $back)
            : self::tops($type, $hex, $back);

        return self::wrap($content, $label, shadow: true);
    }

    // The frame around every picture: warm background, floor shadow, and a small caption pill.
    private static function wrap(string $content, string $label, bool $shadow): string
    {
        // htmlspecialchars makes the label safe inside XML (turns & into &amp; and so on).
        $label = htmlspecialchars($label, ENT_XML1 | ENT_QUOTES, 'UTF-8');
        $floor = $shadow ? "<ellipse cx='300' cy='764' rx='190' ry='12' fill='#000' opacity='.10'/>" : '';

        return
            "<svg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 600 800' width='600' height='800'>
                <defs>
                    <linearGradient id='bg' x1='0' y1='0' x2='0' y2='1'>
                        <stop offset='0' stop-color='#f1eadf'/>
                        <stop offset='1' stop-color='#ddd0bd'/>
                    </linearGradient>
                </defs>
                <rect width='600' height='800' fill='url(#bg)'/>
                {$floor}
                {$content}
                <rect x='150' y='772' width='300' height='24' rx='12' fill='#fff' fill-opacity='.75'/>
                <text x='300' y='789' text-anchor='middle' font-size='13' font-family='sans-serif' fill='#3a2a22'>
                    {$label}
                </text>
            </svg>";
    }

    // SMALL DRAWING HELPERS (each returns one SVG element as text).

    // The garment's main shape, filled with the real color and a soft dark outline (so white stays visible).
    private static function body(string $d, string $hex): string
    {
        return
            "<path d='{$d}' fill='{$hex}' stroke='#000' stroke-opacity='.25' stroke-width='3' stroke-linejoin='round'/>";
    }

    // A thin dark line (seams, stitching, creases). The opacity works on any color.
    private static function line(string $d, float $opacity = 0.28, int $width = 3): string
    {
        return
            "<path d='{$d}' fill='none' stroke='#000' stroke-opacity='{$opacity}' stroke-width='{$width}' stroke-linecap='round'/>";
    }

    // A darker filled area on top of the garment (collars, pockets, waistbands).
    private static function shade(string $d, float $opacity = 0.12): string
    {
        return
            "<path d='{$d}' fill='#000' fill-opacity='{$opacity}' stroke='#000' stroke-opacity='.2' stroke-width='2' stroke-linejoin='round'/>";
    }

    // A button or rivet.
    private static function dot(int $x, int $y, int $r = 5): string
    {
        return "<circle cx='{$x}' cy='{$y}' r='{$r}' fill='#000' fill-opacity='.35'/>";
    }

    // Two collar flaps meeting in the middle.
    private static function collar(): string
    {
        return self::shade('M 235 110 L 300 168 L 262 205 L 210 135 Z', 0.14)
            . self::shade('M 365 110 L 300 168 L 338 205 L 390 135 Z', 0.14);
    }

    // TOPS: tee, polo, shirt, hoodie, jacket, coat.

    private static function tops(string $type, string $hex, bool $back): string
    {
        $long   = in_array($type, ['shirt', 'hoodie', 'jacket', 'coat'], true); // long sleeves?
        $bottom = $long ? ($type === 'coat' ? 760 : 700) : 690;
        $neck   = $back ? 135 : 175;

        // The outline. Short-sleeve and long-sleeve shapes differ only in how far the sleeves go.
        $outline = $long
            ? "M 235 110 L 140 150 L 78 610 L 148 628 L 175 330 L 175 {$bottom} L 425 {$bottom} L 425 330 L 452 628 L 522 610 L 460 150 L 365 110 Q 300 {$neck} 235 110 Z"
            : "M 235 110 L 130 150 L 60 290 L 135 325 L 170 265 L 170 {$bottom} L 430 {$bottom} L 430 265 L 465 325 L 540 290 L 470 150 L 365 110 Q 300 {$neck} 235 110 Z";

        $svg = '';

        // A hoodie's hood is drawn FIRST so the body covers its lower part.
        if ($type === 'hoodie') {
            $svg .= self::body('M 225 125 Q 300 -10 375 125 Q 300 190 225 125 Z', $hex);
        }

        $svg .= self::body($outline, $hex);

        if ($back) {
            $svg .= self::line('M 175 205 Q 300 235 425 205', 0.2);
            $svg .= "<rect x='282' y='132' width='36' height='16' rx='3' fill='#fff' fill-opacity='.7'/>"; // neck label

            if ($type === 'hoodie') {
                $svg .= self::shade('M 232 112 Q 300 300 368 112 Q 300 150 232 112 Z', 0.16); // the hood hanging down the back
            }

            if (in_array($type, ['jacket', 'coat'], true)) {
                $svg .= self::line("M 300 150 V {$bottom}", 0.25); // seam down the center back
            }

            return $svg . self::line('M 172 ' . ($bottom - 32) . ' H 428', 0.18); // hem stitching
        }

        // FRONT details, by type.
        $svg .= match ($type) {
            'tee' => self::line("M 235 110 Q 300 {$neck} 365 110", 0.3, 9) // thick line = ribbed collar
                . self::line('M 172 658 H 428', 0.18), // hem stitching

            'polo' => self::collar()
                . self::shade('M 290 168 H 310 V 300 H 290 Z', 0.10) // button placket
                . self::dot(300, 195) . self::dot(300, 235) . self::dot(300, 275)
                . self::line('M 172 658 H 428', 0.18),

            'shirt' => self::collar()
                . self::shade('M 290 168 H 310 V 690 H 290 Z', 0.10) // long placket
                . self::shirtButtons()
                . self::shade('M 330 250 H 392 V 312 L 361 326 L 330 312 Z', 0.08) // chest pocket
                . self::line('M 82 578 L 152 594') . self::line('M 518 578 L 448 594'), // cuffs

            'hoodie' => self::shade('M 235 110 Q 300 175 365 110 Q 300 140 235 110 Z', 0.4) // the dark hood opening
                . self::line('M 282 165 L 278 262', 0.55, 4) . self::line('M 318 165 L 322 262', 0.55, 4) // drawstrings
                . self::shade('M 205 520 H 395 L 415 640 H 185 Z', 0.10) // kangaroo pocket
                . self::line('M 82 580 L 152 596') . self::line('M 518 580 L 448 596')
                . self::line('M 175 668 H 425', 0.2, 4), // ribbed hem

            'jacket' => self::collar()
                . self::line('M 300 170 V 700', 0.45, 5) // the zip
                . self::dot(300, 190, 7) // zip pull
                . "<rect x='200' y='530' width='62' height='9' rx='4' fill='#000' fill-opacity='.3'/>" // pocket slits
                . "<rect x='338' y='530' width='62' height='9' rx='4' fill='#000' fill-opacity='.3'/>"
                . self::line('M 82 580 L 152 596') . self::line('M 518 580 L 448 596')
                . self::line('M 175 668 H 425', 0.2, 4),

            'coat' => self::shade('M 235 110 L 300 330 L 248 300 L 205 170 Z', 0.12) // left lapel
                . self::shade('M 365 110 L 300 330 L 352 300 L 395 170 Z', 0.12) // right lapel
                . self::dot(280, 380) . self::dot(320, 380) . self::dot(280, 460) . self::dot(320, 460)
                . self::shade('M 190 560 H 262 V 585 H 190 Z', 0.12) // pocket flaps
                . self::shade('M 338 560 H 410 V 585 H 338 Z', 0.12)
                . self::line('M 82 580 L 152 596') . self::line('M 518 580 L 448 596'),

            default => '',
        };

        return $svg;
    }

    // Eight shirt buttons from top to bottom (y = 195, 255, ... 615).
    private static function shirtButtons(): string
    {
        $buttons = '';

        for ($y = 195; $y <= 615; $y += 60) {
            $buttons .= self::dot(300, $y);
        }

        return $buttons;
    }

    // BOTTOMS: jeans, chinos, trousers, shorts.

    private static function bottoms(string $type, string $hex, bool $back): string
    {
        $shorts = $type === 'shorts';
        $hem    = $shorts ? 440 : 720; // y position where the legs end

        // Two legs joined at the waist. The crotch point is (300, 330), or (300, 300) for shorts.
        $outline = $shorts
            ? 'M 190 110 L 410 110 L 430 440 L 318 440 L 300 300 L 282 440 L 170 440 Z'
            : 'M 190 110 L 410 110 L 425 720 L 318 720 L 300 330 L 282 720 L 175 720 Z';

        $svg  = self::body($outline, $hex);
        $svg .= self::shade('M 190 110 H 410 V 146 H 190 Z', 0.14); // waistband

        foreach ([212, 295, 378] as $x) { // three belt loops
            $svg .= "<rect x='{$x}' y='104' width='10' height='48' rx='3' fill='#000' fill-opacity='.12'/>";
        }

        // Hem stitching, drawn a little above the bottom of each leg.
        $y = $hem - 28;
        $svg .= $shorts
            ? self::line("M 172 {$y} H 284", 0.2) . self::line("M 316 {$y} H 428", 0.2)
            : self::line("M 176 {$y} H 283", 0.2) . self::line("M 317 {$y} H 424", 0.2);

        $seamEnd = $shorts ? 300 : 330; // where the center seam stops (at the crotch)

        if ($back) {
            return $svg
                . self::line("M 300 146 V {$seamEnd}", 0.25) // center-back seam
                . self::shade('M 208 175 H 280 V 235 L 244 255 L 208 235 Z', 0.10) // back pockets
                . self::shade('M 320 175 H 392 V 235 L 356 255 L 320 235 Z', 0.10);
        }

        // FRONT details, by type.
        $svg .= match ($type) {
            'jeans' => self::line('M 193 150 Q 225 240 275 150', 0.3) // curved front pockets
                . self::line('M 407 150 Q 375 240 325 150', 0.3)
                . self::line("M 300 146 V 250 Q 300 285 268 285", 0.25) // the J-shaped fly stitching
                . self::dot(205, 160, 4) . self::dot(395, 160, 4) // pocket rivets
                . self::dot(300, 128, 6), // waist button

            'chinos' => self::line('M 193 150 L 258 195', 0.3) // slanted pockets
                . self::line('M 407 150 L 342 195', 0.3)
                . self::line('M 300 146 V 270', 0.2)
                . self::dot(300, 128, 6),

            'trousers' => self::line('M 255 146 L 252 300', 0.2) // pleats
                . self::line('M 345 146 L 348 300', 0.2)
                . self::line('M 247 330 L 229 720', 0.18) // pressed creases down the legs
                . self::line('M 353 330 L 371 720', 0.18)
                . self::dot(300, 128, 6),

            'shorts' => self::line('M 285 146 L 281 235', 0.55, 4) // drawstring
                . self::line('M 315 146 L 319 235', 0.55, 4)
                . self::line('M 193 150 Q 225 240 275 150', 0.3)
                . self::line('M 407 150 Q 375 240 325 150', 0.3),

            default => '',
        };

        return $svg;
    }
}
