<?php

namespace App\Support;

/**
 * رسومات SVG توضيحية للشنط (للمنتجات التجريبية فقط) — ليست صور منتجات حقيقية.
 * الأشكال: tote, crossbody, clutch, hobo, mini
 */
class DemoBagArt
{
    private const HARDWARE = '#B89A6A';

    public static function svg(string $shape, string $body, string $background, int $variant = 1): string
    {
        $id = substr(md5($shape.$body.$background.$variant), 0, 8);
        $dark = self::shade($body, -0.22);
        $light = self::isLight($body);
        $accent = $light ? '#0E4A3A' : self::shade($body, -0.35);
        $hw = self::HARDWARE;
        $stitch = $light ? 'rgba(14,74,58,.35)' : 'rgba(255,255,255,.28)';
        $transform = $variant === 2 ? 'translate(400 520) rotate(-7) scale(1.08) translate(-400 -520)' : 'translate(0 0)';

        $bag = match ($shape) {
            'tote' => <<<SVG
                <path d="M290 380C290 215 380 215 380 380" fill="none" stroke="{$accent}" stroke-width="20" stroke-linecap="round"/>
                <path d="M420 380C420 215 510 215 510 380" fill="none" stroke="{$accent}" stroke-width="20" stroke-linecap="round"/>
                <path d="M190 360H610L652 812Q654 840 626 840H174Q146 840 148 812Z" fill="{$body}"/>
                <path d="M190 360H610L615 412H185Z" fill="{$dark}"/>
                <path d="M210 430H590M168 790H632" stroke="{$stitch}" stroke-width="3" stroke-dasharray="10 8"/>
                <rect x="380" y="455" width="40" height="26" rx="6" fill="{$hw}"/>
            SVG,
            'crossbody' => <<<SVG
                <path d="M235 470C200 140 600 140 565 470" fill="none" stroke="{$accent}" stroke-width="12"/>
                <rect x="215" y="450" width="370" height="320" rx="46" fill="{$body}"/>
                <path d="M215 496Q215 450 261 450H539Q585 450 585 496V560Q400 680 215 560Z" fill="{$dark}"/>
                <path d="M240 575Q400 680 560 575" fill="none" stroke="{$stitch}" stroke-width="3" stroke-dasharray="9 7"/>
                <circle cx="400" cy="622" r="17" fill="{$hw}"/>
                <circle cx="231" cy="470" r="9" fill="{$hw}"/><circle cx="569" cy="470" r="9" fill="{$hw}"/>
            SVG,
            'clutch' => <<<SVG
                <rect x="160" y="430" width="480" height="290" rx="26" fill="{$body}"/>
                <path d="M160 456Q160 430 186 430H614Q640 430 640 456V470L400 618L160 470Z" fill="{$dark}"/>
                <path d="M182 478L400 610L618 478" fill="none" stroke="{$stitch}" stroke-width="3" stroke-dasharray="9 7"/>
                <rect x="382" y="596" width="36" height="30" rx="8" fill="{$hw}"/>
                <path d="M600 560C690 560 700 700 640 700" fill="none" stroke="{$hw}" stroke-width="6" stroke-dasharray="2 10" stroke-linecap="round"/>
            SVG,
            'hobo' => <<<SVG
                <path d="M255 440Q400 120 545 440" fill="none" stroke="{$dark}" stroke-width="34" stroke-linecap="round"/>
                <path d="M200 430Q400 370 600 430Q650 640 565 805Q400 870 235 805Q150 640 200 430Z" fill="{$body}"/>
                <path d="M200 430Q400 370 600 430L594 462Q400 408 206 462Z" fill="{$dark}"/>
                <path d="M230 790Q400 845 570 790" fill="none" stroke="{$stitch}" stroke-width="3" stroke-dasharray="9 7"/>
                <rect x="388" y="452" width="24" height="44" rx="8" fill="{$hw}"/>
            SVG,
            default => <<<SVG
                <path d="M315 430V385Q315 290 400 290Q485 290 485 385V430" fill="none" stroke="{$accent}" stroke-width="20" stroke-linecap="round"/>
                <path d="M245 420H555L590 765Q592 795 562 795H238Q208 795 210 765Z" fill="{$body}"/>
                <path d="M245 420H555L566 530Q400 600 234 530Z" fill="{$dark}"/>
                <path d="M244 548Q400 612 556 548" fill="none" stroke="{$stitch}" stroke-width="3" stroke-dasharray="9 7"/>
                <rect x="378" y="552" width="44" height="30" rx="9" fill="{$hw}"/>
            SVG,
        };

        return <<<SVG
            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 800 1000" width="800" height="1000">
              <defs>
                <linearGradient id="g{$id}" x1="0" y1="0" x2="1" y2="1">
                  <stop offset="0" stop-color="#fff" stop-opacity=".18"/>
                  <stop offset=".55" stop-color="#fff" stop-opacity="0"/>
                </linearGradient>
              </defs>
              <rect width="800" height="1000" fill="{$background}"/>
              <ellipse cx="400" cy="872" rx="250" ry="26" fill="#000" opacity=".08"/>
              <g transform="{$transform}">
                {$bag}
                <rect width="800" height="1000" fill="url(#g{$id})" style="mix-blend-mode:screen" opacity=".9"/>
              </g>
            </svg>
            SVG;
    }

    public static function isLight(string $hex): bool
    {
        [$r, $g, $b] = self::rgb($hex);

        return (0.299 * $r + 0.587 * $g + 0.114 * $b) > 170;
    }

    private static function shade(string $hex, float $amount): string
    {
        [$r, $g, $b] = self::rgb($hex);
        $f = fn ($c) => (int) max(0, min(255, round($amount < 0 ? $c * (1 + $amount) : $c + (255 - $c) * $amount)));

        return sprintf('#%02X%02X%02X', $f($r), $f($g), $f($b));
    }

    private static function rgb(string $hex): array
    {
        $hex = ltrim($hex, '#');

        return [hexdec(substr($hex, 0, 2)), hexdec(substr($hex, 2, 2)), hexdec(substr($hex, 4, 2))];
    }
}
