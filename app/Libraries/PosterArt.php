<?php

namespace App\Libraries;

/**
 * Generator poster ilustrasi (SVG) untuk data contoh tix.ly.
 * Setiap motif menggambarkan isi acaranya: panggung konser, ruang seminar,
 * meja workshop, festival kopi, galeri, lari pagi, kelas data, meetup, teater, dan lainnya.
 */
class PosterArt
{
    // palet tix.ly
    private const C = [
        'charcoal' => '#231D2A', 'plum' => '#2E2337', 'muted' => '#4F3B4C', 'mauve' => '#806A7D', 'soft' => '#9C8396',
        'pink' => '#C08AA5', 'mystic' => '#625A80', 'indigo' => '#474771', 'white' => '#EFEAF1', 'baby' => '#C0D6ED',
        'espresso' => '#40222E', 'cherry' => '#8C2F4F', 'butter' => '#FEFAE0', 'pinksoft' => '#F2D6E3', 'lilac' => '#E3DDEE',
    ];

    public static function make(string $motif, int $seed): string
    {
        mt_srand($seed);
        $method = 'scene' . ucfirst($motif);
        $body   = method_exists(self::class, $method) ? self::$method() : self::sceneSeminar();

        return '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 800 1000" preserveAspectRatio="xMidYMid slice">' . $body . '</svg>';
    }

    // ------------------------------------------------------------------ helper

    private static function c(string $k): string
    {
        return self::C[$k];
    }

    /** Siluet orang: kepala + badan membulat; $arms = 'up' | 'one' | null */
    private static function person(float $x, float $y, float $s, string $fill, ?string $arms = null): string
    {
        $o = '<g transform="translate(' . $x . ' ' . $y . ') scale(' . $s . ')" fill="' . $fill . '">'
           . '<circle cx="0" cy="-58" r="17"/><path d="M-26 0 V-26 a26 26 0 0 1 52 0 V0Z"/>';
        if ($arms === 'up') {
            $o .= '<path d="M-20 -30 L-34 -84" stroke="' . $fill . '" stroke-width="10" stroke-linecap="round"/><path d="M20 -30 L34 -84" stroke="' . $fill . '" stroke-width="10" stroke-linecap="round"/>';
        } elseif ($arms === 'one') {
            $o .= '<path d="M20 -30 L38 -90" stroke="' . $fill . '" stroke-width="10" stroke-linecap="round"/>';
        }

        return $o . '</g>';
    }

    private static function bg(string $a, string $b, string $id = 'bg'): string
    {
        return "<defs><linearGradient id=\"{$id}\" x1=\"0\" y1=\"0\" x2=\"0\" y2=\"1\"><stop offset=\"0\" stop-color=\"{$a}\"/><stop offset=\"1\" stop-color=\"{$b}\"/></linearGradient></defs><rect width=\"800\" height=\"1000\" fill=\"url(#{$id})\"/>";
    }

    private static function sparkles(int $n, string $color, int $ymax = 500): string
    {
        $o = '';
        for ($i = 0; $i < $n; $i++) {
            $k  = mt_rand(6, 16) / 12;
            $o .= '<path transform="translate(' . mt_rand(40, 760) . ' ' . mt_rand(40, $ymax) . ') scale(' . $k . ')" d="M0 -12c1 7 5 11 12 12-7 1-11 5-12 12-1-7-5-11-12-12 7-1 11-5 12-12z" fill="' . $color . '"/>';
        }

        return $o;
    }

    private static function confetti(int $n, int $ymin, int $ymax): string
    {
        $cols = ['pink', 'baby', 'butter', 'white'];
        $o    = '';
        for ($i = 0; $i < $n; $i++) {
            $o .= '<rect x="' . mt_rand(20, 780) . '" y="' . mt_rand($ymin, $ymax) . '" width="' . mt_rand(10, 18) . '" height="6" rx="3" fill="' . self::c($cols[$i % 4]) . '" transform="rotate(' . mt_rand(0, 180) . ' ' . mt_rand(0, 800) . ' ' . mt_rand($ymin, $ymax) . ')" opacity=".9"/>';
        }

        return $o;
    }

    // ------------------------------------------------------------------ scenes

    /** Konser: panggung, sorot lampu, penyanyi, penonton mengangkat tangan. */
    private static function sceneConcert(): string
    {
        $o  = self::bg(self::c('charcoal'), self::c('indigo'));
        $o .= self::sparkles(10, self::c('baby'), 300);
        // sorot lampu
        foreach ([[150, 'pink'], [400, 'baby'], [650, 'pink']] as [$x, $col]) {
            $o .= "<path d=\"M{$x} 120 L" . ($x - 170) . " 720 L" . ($x + 170) . " 720Z\" fill=\"" . self::c($col) . "\" opacity=\".16\"/>";
            $o .= "<circle cx=\"{$x}\" cy=\"120\" r=\"16\" fill=\"" . self::c('butter') . "\"/>";
        }
        // truss
        $o .= '<rect x="60" y="96" width="680" height="16" rx="4" fill="' . self::c('muted') . '"/>';
        for ($x = 70; $x < 740; $x += 30) {
            $o .= "<path d=\"M{$x} 96 l15 16 l15 -16\" stroke=\"" . self::c('mauve') . '" stroke-width="2" fill="none"/>';
        }
        // panggung
        $o .= '<rect x="40" y="640" width="720" height="70" fill="' . self::c('espresso') . '"/><rect x="40" y="636" width="720" height="8" fill="' . self::c('pink') . '"/>';
        // speaker
        foreach ([60, 680] as $x) {
            $o .= "<rect x=\"{$x}\" y=\"470\" width=\"60\" height=\"170\" rx=\"8\" fill=\"" . self::c('plum') . '"/><circle cx="' . ($x + 30) . '" cy="520" r="18" fill="' . self::c('muted') . '"/><circle cx="' . ($x + 30) . '" cy="590" r="24" fill="' . self::c('muted') . '"/>';
        }
        // penyanyi + mic + gitaris
        $o .= self::person(400, 640, 1.9, self::c('charcoal'), 'one');
        $o .= '<path d="M440 640 V520" stroke="' . self::c('charcoal') . '" stroke-width="5"/><circle cx="440" cy="514" r="8" fill="' . self::c('charcoal') . '"/>';
        $o .= self::person(250, 640, 1.5, self::c('plum'));
        $o .= '<path d="M215 590 l80 -40" stroke="' . self::c('pink') . '" stroke-width="8" stroke-linecap="round"/><ellipse cx="228" cy="596" rx="22" ry="16" fill="' . self::c('pink') . '"/>';
        $o .= self::person(560, 640, 1.5, self::c('plum'));
        $o .= '<rect x="525" y="585" width="70" height="40" rx="6" fill="' . self::c('mystic') . '"/>';
        // penonton
        for ($i = 0; $i < 12; $i++) {
            $x = 20 + $i * 70 + mt_rand(-10, 10);
            $o .= self::person($x, 1000, mt_rand(150, 190) / 100, self::c('charcoal'), $i % 3 === 0 ? 'up' : ($i % 3 === 1 ? 'one' : null));
        }
        $o .= self::confetti(26, 150, 620);

        return $o;
    }

    /** Seminar / talkshow: layar presentasi, pembicara di podium, kursi penonton. */
    private static function sceneSeminar(): string
    {
        $o  = self::bg(self::c('lilac'), self::c('baby'));
        // dinding & lantai
        $o .= '<rect y="700" width="800" height="300" fill="' . self::c('mystic') . '"/>';
        // layar
        $o .= '<rect x="150" y="150" width="500" height="300" rx="16" fill="' . self::c('plum') . '"/><rect x="170" y="170" width="460" height="260" rx="8" fill="' . self::c('white') . '"/>';
        $o .= '<rect x="200" y="200" width="200" height="18" rx="9" fill="' . self::c('cherry') . '"/><rect x="200" y="232" width="140" height="12" rx="6" fill="' . self::c('soft') . '"/>';
        // ikon perisai (keamanan) & grafik
        $o .= '<path d="M520 205 l55 20 v50 c0 40 -30 60 -55 72 c-25 -12 -55 -32 -55 -72 v-50z" fill="' . self::c('pink') . '"/><path d="M500 275 l15 15 l30 -32" stroke="' . self::c('white') . '" stroke-width="9" fill="none" stroke-linecap="round"/>';
        foreach ([[200, 80], [240, 120], [280, 60], [320, 150]] as [$x, $h]) {
            $o .= "<rect x=\"{$x}\" y=\"" . (400 - $h) . "\" width=\"28\" height=\"{$h}\" rx=\"5\" fill=\"" . self::c('mystic') . '"/>';
        }
        $o .= '<rect x="390" y="450" width="20" height="60" fill="' . self::c('plum') . '"/>';
        // podium & pembicara
        $o .= self::person(640, 640, 1.6, self::c('espresso'), 'one');
        $o .= '<path d="M590 560 h110 l-12 140 h-86z" fill="' . self::c('cherry') . '"/><rect x="618" y="590" width="54" height="8" rx="4" fill="' . self::c('pink') . '"/>';
        // penonton (tampak belakang)
        for ($r = 0; $r < 3; $r++) {
            for ($i = 0; $i < 7; $i++) {
                $x = 60 + $i * 115 + ($r % 2) * 50;
                $y = 860 + $r * 70;
                $o .= '<rect x="' . ($x - 40) . '" y="' . ($y - 8) . '" width="80" height="60" rx="14" fill="' . self::c('indigo') . '"/>';
                $o .= self::person($x, $y + 30, 1.0, [self::c('charcoal'), self::c('espresso'), self::c('plum')][($i + $r) % 3]);
            }
        }

        return $o;
    }

    /** Workshop UI/UX: dinding sticky note, laptop berisi wireframe, tangan peserta. */
    private static function sceneWorkshop(): string
    {
        $o  = self::bg(self::c('butter'), self::c('pinksoft'));
        // papan sticky notes
        $o .= '<rect x="80" y="90" width="640" height="360" rx="20" fill="' . self::c('white') . '" stroke="' . self::c('soft') . '" stroke-width="4"/>';
        $cols = ['pink', 'baby', 'butter', 'lilac', 'pinksoft'];
        for ($r = 0; $r < 3; $r++) {
            for ($i = 0; $i < 5; $i++) {
                $x  = 115 + $i * 120 + mt_rand(-6, 6);
                $y  = 120 + $r * 105 + mt_rand(-6, 6);
                $o .= '<g transform="rotate(' . mt_rand(-6, 6) . " {$x} {$y})\"><rect x=\"{$x}\" y=\"{$y}\" width=\"86\" height=\"80\" rx=\"4\" fill=\"" . self::c($cols[($i + $r * 2) % 5]) . '" stroke="' . self::c('soft') . '" stroke-width="1.5"/><rect x="' . ($x + 12) . '" y="' . ($y + 18) . '" width="56" height="6" rx="3" fill="' . self::c('mauve') . '"/><rect x="' . ($x + 12) . '" y="' . ($y + 32) . '" width="40" height="6" rx="3" fill="' . self::c('mauve') . '"/></g>';
            }
        }
        // meja + laptop dengan wireframe
        $o .= '<rect y="640" width="800" height="360" fill="' . self::c('pink') . '"/>';
        $o .= '<path d="M230 520 h340 a12 12 0 0 1 12 12 v190 h-364 v-190 a12 12 0 0 1 12 -12z" fill="' . self::c('plum') . '"/><rect x="240" y="534" width="320" height="176" rx="6" fill="' . self::c('white') . '"/>';
        $o .= '<rect x="256" y="550" width="90" height="144" rx="10" fill="' . self::c('lilac') . '" stroke="' . self::c('mystic') . '" stroke-width="3"/><rect x="268" y="566" width="66" height="40" rx="6" fill="' . self::c('baby') . '"/><rect x="268" y="616" width="50" height="8" rx="4" fill="' . self::c('mystic') . '"/><rect x="268" y="632" width="60" height="8" rx="4" fill="' . self::c('soft') . '"/><rect x="268" y="664" width="66" height="18" rx="9" fill="' . self::c('cherry') . '"/>';
        $o .= '<rect x="370" y="556" width="170" height="12" rx="6" fill="' . self::c('cherry') . '"/><rect x="370" y="580" width="120" height="10" rx="5" fill="' . self::c('soft') . '"/><rect x="370" y="610" width="170" height="80" rx="8" fill="' . self::c('pinksoft') . '"/>';
        $o .= '<path d="M190 722 h420 l-30 30 h-360z" fill="' . self::c('muted') . '"/>';
        // tangan & alat tulis
        $o .= '<ellipse cx="120" cy="860" rx="70" ry="38" fill="' . self::c('espresso') . '"/><rect x="560" y="800" width="160" height="110" rx="10" fill="' . self::c('white') . '" transform="rotate(-8 640 855)"/><path d="M600 830 l70 -10" stroke="' . self::c('mystic') . '" stroke-width="6" stroke-linecap="round"/>';
        $o .= '<rect x="300" y="830" width="170" height="14" rx="7" fill="' . self::c('cherry') . '" transform="rotate(-20 385 837)"/>';

        return $o;
    }

    /** Festival kopi: tenda pasar, lampu gantung, cangkir besar, biji kopi. */
    private static function sceneCoffee(): string
    {
        $o  = self::bg(self::c('pinksoft'), self::c('butter'));
        // lampu gantung
        $o .= '<path d="M0 120 Q200 200 400 130 T800 140" stroke="' . self::c('espresso') . '" stroke-width="3" fill="none"/>';
        for ($i = 0; $i < 9; $i++) {
            $x  = 40 + $i * 90;
            $y  = 130 + (int) (40 * sin($i / 1.4));
            $o .= "<circle cx=\"{$x}\" cy=\"" . ($y + 22) . "\" r=\"28\" fill=\"" . self::c('butter') . '" opacity=".5"/><circle cx="' . $x . '" cy="' . ($y + 22) . '" r="11" fill="' . self::c('butter') . '" stroke="' . self::c('espresso') . '" stroke-width="2"/>';
        }
        // tenda
        foreach ([[40, 'cherry'], [440, 'mystic']] as [$x, $col]) {
            $o .= "<path d=\"M{$x} 360 L" . ($x + 160) . " 260 L" . ($x + 320) . " 360Z\" fill=\"" . self::c($col) . '"/>';
            for ($k = 0; $k < 4; $k++) {
                $o .= '<path d="M' . ($x + $k * 80) . ' 360 q40 40 80 0" fill="' . self::c($k % 2 ? 'white' : $col) . '"/>';
            }
            $o .= '<rect x="' . ($x + 20) . '" y="360" width="10" height="300" fill="' . self::c('espresso') . '"/><rect x="' . ($x + 290) . '" y="360" width="10" height="300" fill="' . self::c('espresso') . '"/>';
            $o .= '<rect x="' . ($x + 10) . '" y="560" width="300" height="100" rx="8" fill="' . self::c('muted') . '"/>';
        }
        // cangkir besar
        $o .= '<ellipse cx="400" cy="900" rx="250" ry="40" fill="' . self::c('espresso') . '" opacity=".25"/>';
        $o .= '<path d="M240 600 h320 v120 a160 160 0 0 1 -320 0z" fill="' . self::c('white') . '" stroke="' . self::c('espresso') . '" stroke-width="8"/>';
        $o .= '<path d="M560 640 a60 60 0 0 1 0 120" stroke="' . self::c('espresso') . '" stroke-width="22" fill="none"/>';
        $o .= '<ellipse cx="400" cy="600" rx="160" ry="30" fill="' . self::c('espresso') . '"/><path d="M360 598 q40 -24 80 0 q-40 18 -80 0" fill="' . self::c('butter') . '" opacity=".8"/>';
        // uap
        foreach ([340, 400, 460] as $x) {
            $o .= "<path d=\"M{$x} 560 q-24 -40 0 -80 t0 -80\" stroke=\"" . self::c('mauve') . '" stroke-width="8" fill="none" stroke-linecap="round" opacity=".7"/>';
        }
        // biji kopi
        for ($i = 0; $i < 7; $i++) {
            $x = mt_rand(60, 740);
            $y = mt_rand(820, 960);
            $o .= "<g transform=\"rotate(" . mt_rand(0, 180) . " {$x} {$y})\"><ellipse cx=\"{$x}\" cy=\"{$y}\" rx=\"22\" ry=\"15\" fill=\"" . self::c('espresso') . "\"/><path d=\"M" . ($x - 18) . " {$y} q18 -8 36 0\" stroke=\"" . self::c('pink') . '" stroke-width="3" fill="none"/></g>';
        }

        return $o;
    }

    /** Pameran ilustrasi: dinding galeri, bingkai karya, lampu sorot, pengunjung. */
    private static function sceneExhibition(): string
    {
        $o  = self::bg(self::c('white'), self::c('lilac'));
        $o .= '<rect y="760" width="800" height="240" fill="' . self::c('mauve') . '"/><rect y="756" width="800" height="8" fill="' . self::c('soft') . '"/>';
        $frames = [[70, 230, 200, 260], [320, 180, 170, 220], [530, 250, 200, 160], [330, 450, 150, 150], [560, 450, 140, 180]];
        foreach ($frames as $i => [$x, $y, $w, $h]) {
            $o .= "<path d=\"M" . ($x + $w / 2) . " 60 L" . ($x - 20) . " {$y} L" . ($x + $w + 20) . " {$y}Z\" fill=\"" . self::c('butter') . '" opacity=".35"/>';
            $o .= "<rect x=\"{$x}\" y=\"{$y}\" width=\"{$w}\" height=\"{$h}\" fill=\"" . self::c('espresso') . "\"/><rect x=\"" . ($x + 12) . '" y="' . ($y + 12) . '" width="' . ($w - 24) . '" height="' . ($h - 24) . '" fill="' . self::c(['pinksoft', 'baby', 'butter', 'pink', 'lilac'][$i]) . '"/>';
            // isi karya: bentuk abstrak / garis
            $cx = $x + $w / 2;
            $cy = $y + $h / 2;
            $o .= match ($i % 3) {
                0       => "<circle cx=\"{$cx}\" cy=\"" . ($cy - 10) . '" r="' . ($w / 5) . '" fill="' . self::c('cherry') . "\"/><path d=\"M" . ($x + 12) . ' ' . ($y + $h - 40) . " q" . ($w / 4) . ' -40 ' . ($w / 2) . " 0 t" . ($w / 2 - 24) . ' 0 V' . ($y + $h - 12) . ' H' . ($x + 12) . 'Z" fill="' . self::c('mystic') . '"/>',
                1       => "<path d=\"M" . ($x + 30) . ' ' . ($y + $h - 30) . ' L' . $cx . ' ' . ($y + 40) . ' L' . ($x + $w - 30) . ' ' . ($y + $h - 30) . 'Z" fill="' . self::c('indigo') . '"/>',
                default => "<path d=\"M" . ($x + 24) . " {$cy} c30 -40 60 40 90 0 s60 -40 " . ($w - 140) . ' 0" stroke="' . self::c('cherry') . '" stroke-width="8" fill="none"/>',
            };
        }
        // pengunjung
        $o .= self::person(220, 1000, 2.4, self::c('espresso'));
        $o .= self::person(560, 1000, 2.1, self::c('plum'), 'one');
        $o .= self::person(400, 1000, 1.8, self::c('muted'));

        return $o;
    }

    /** Lari pagi: jalan raya perspektif, matahari pagi, pelari, garis finish. */
    private static function sceneRun(): string
    {
        $o  = self::bg(self::c('pinksoft'), self::c('butter'));
        $o .= '<circle cx="400" cy="380" r="150" fill="' . self::c('pink') . '" opacity=".55"/><circle cx="400" cy="380" r="100" fill="' . self::c('butter') . '"/>';
        // gedung kota
        for ($i = 0; $i < 10; $i++) {
            $x = $i * 82;
            $h = mt_rand(120, 260);
            $o .= "<rect x=\"{$x}\" y=\"" . (520 - $h) . "\" width=\"74\" height=\"{$h}\" fill=\"" . self::c($i % 2 ? 'lilac' : 'baby') . '"/>';
        }
        // jalan
        $o .= '<path d="M0 520 H800 V1000 H0Z" fill="' . self::c('mystic') . '"/><path d="M340 520 L460 520 L760 1000 L40 1000Z" fill="' . self::c('indigo') . '"/>';
        for ($i = 0; $i < 6; $i++) {
            $y = 540 + $i * 80;
            $w = 6 + $i * 4;
            $o .= '<rect x="' . (400 - $w / 2) . "\" y=\"{$y}\" width=\"{$w}\" height=\"" . (30 + $i * 8) . '" fill="' . self::c('butter') . '"/>';
        }
        // banner finish
        $o .= '<rect x="150" y="440" width="12" height="160" fill="' . self::c('espresso') . '"/><rect x="638" y="440" width="12" height="160" fill="' . self::c('espresso') . '"/><rect x="150" y="430" width="500" height="50" rx="6" fill="' . self::c('cherry') . '"/>';
        for ($i = 0; $i < 12; $i++) {
            $o .= '<rect x="' . (170 + $i * 40) . '" y="445" width="20" height="20" fill="' . self::c($i % 2 ? 'white' : 'espresso') . '"/>';
        }
        // pelari
        foreach ([[250, 900, 2.2], [500, 840, 1.8], [380, 760, 1.3], [600, 720, 1.0]] as [$x, $y, $s]) {
            $o .= '<g transform="translate(' . $x . ' ' . $y . ') scale(' . $s . ')" fill="' . self::c('espresso') . '"><circle cx="6" cy="-112" r="15"/><path d="M-6 -95 L14 -95 L22 -50 L4 -48Z"/>'
                . '<path d="M10 -50 L-18 -12 L-30 -16" stroke="' . self::c('espresso') . '" stroke-width="10" fill="none" stroke-linecap="round"/><path d="M12 -50 L30 -14 L44 -18" stroke="' . self::c('espresso') . '" stroke-width="10" fill="none" stroke-linecap="round"/>'
                . '<path d="M2 -88 L-20 -64" stroke="' . self::c('espresso') . '" stroke-width="9" stroke-linecap="round"/><path d="M14 -86 L34 -66" stroke="' . self::c('espresso') . '" stroke-width="9" stroke-linecap="round"/>'
                . '<rect x="-4" y="-90" width="20" height="16" rx="3" fill="' . self::c('pink') . '"/></g>';
        }

        return $o;
    }

    /** Kelas data science: layar dengan grafik & kode, meja dengan laptop. */
    private static function sceneClass(): string
    {
        $o  = self::bg(self::c('baby'), self::c('lilac'));
        $o .= '<rect x="70" y="110" width="660" height="390" rx="20" fill="' . self::c('plum') . '"/>';
        // grafik garis
        $o .= '<rect x="100" y="140" width="330" height="330" rx="12" fill="' . self::c('white') . '"/>';
        $o .= '<path d="M130 430 H410 M130 430 V170" stroke="' . self::c('soft') . '" stroke-width="3"/>';
        $o .= '<path d="M140 400 L200 360 L250 380 L300 280 L350 300 L400 200" stroke="' . self::c('cherry') . '" stroke-width="8" fill="none" stroke-linejoin="round"/>';
        foreach ([[140, 400], [200, 360], [250, 380], [300, 280], [350, 300], [400, 200]] as [$x, $y]) {
            $o .= "<circle cx=\"{$x}\" cy=\"{$y}\" r=\"8\" fill=\"" . self::c('pink') . '"/>';
        }
        for ($i = 0; $i < 12; $i++) {
            $o .= '<circle cx="' . mt_rand(150, 400) . '" cy="' . mt_rand(220, 420) . '" r="4" fill="' . self::c('mystic') . '"/>';
        }
        // kode
        $lines = [[60, 'pink'], [120, 'baby'], [90, 'soft'], [140, 'baby'], [70, 'pink'], [110, 'soft'], [150, 'baby'], [80, 'pink']];
        foreach ($lines as $i => [$w, $col]) {
            $o .= '<rect x="' . (460 + ($i % 3) * 16) . '" y="' . (160 + $i * 36) . "\" width=\"{$w}\" height=\"12\" rx=\"6\" fill=\"" . self::c($col) . '"/>';
        }
        // meja & laptop peserta
        $o .= '<rect y="720" width="800" height="280" fill="' . self::c('mystic') . '"/>';
        foreach ([150, 400, 650] as $x) {
            $o .= self::person($x, 780, 1.4, self::c('espresso'));
            $o .= '<path d="M' . ($x - 70) . ' 760 h140 l20 -90 h-180z" fill="' . self::c('muted') . '"/><rect x="' . ($x - 80) . '" y="760" width="160" height="12" rx="4" fill="' . self::c('plum') . '"/>';
            $o .= '<circle cx="' . $x . '" cy="716" r="10" fill="' . self::c('pink') . '"/>';
        }
        $o .= '<rect y="780" width="800" height="40" fill="' . self::c('indigo') . '"/>';

        return $o;
    }

    /** Meetup developer: meja bundar, laptop, balon kode, peserta ngobrol. */
    private static function sceneMeetup(): string
    {
        $o  = self::bg(self::c('plum'), self::c('indigo'));
        $o .= self::sparkles(8, self::c('pink'), 420);
        // balon chat kode
        foreach ([[140, 180, '</>'], [470, 140, '{ }'], [300, 330, 'CI4']] as [$x, $y, $t]) {
            $o .= "<rect x=\"{$x}\" y=\"{$y}\" width=\"200\" height=\"110\" rx=\"28\" fill=\"" . self::c('white') . "\"/><path d=\"M" . ($x + 40) . ' ' . ($y + 108) . ' l-10 34 l40 -34z" fill="' . self::c('white') . '"/>';
            $o .= '<text x="' . ($x + 100) . '" y="' . ($y + 72) . '" text-anchor="middle" font-family="monospace" font-size="46" font-weight="700" fill="' . self::c('cherry') . "\">" . htmlspecialchars($t) . '</text>';
        }
        // meja bundar
        $o .= '<ellipse cx="400" cy="800" rx="330" ry="90" fill="' . self::c('pink') . '"/><rect x="380" y="820" width="40" height="180" fill="' . self::c('espresso') . '"/>';
        // orang di sekeliling
        foreach ([[130, 760, 'one'], [300, 720, null], [500, 720, 'one'], [670, 760, null]] as [$x, $y, $a]) {
            $o .= self::person($x, $y, 1.6, self::c($x < 400 ? 'espresso' : 'charcoal'), $a);
        }
        // laptop
        foreach ([[220, 780], [420, 770], [580, 785]] as [$x, $y]) {
            $o .= "<path d=\"M{$x} {$y} h90 l-12 -60 h-66z\" fill=\"" . self::c('muted') . '"/><circle cx="' . ($x + 45) . '" cy="' . ($y - 30) . '" r="7" fill="' . self::c('baby') . '"/><rect x="' . ($x - 8) . "\" y=\"{$y}\" width=\"106\" height=\"8\" rx=\"3\" fill=\"" . self::c('plum') . '"/>';
        }
        // cangkir & stiker
        $o .= '<rect x="350" y="790" width="34" height="34" rx="6" fill="' . self::c('white') . '"/><rect x="660" y="790" width="30" height="30" rx="6" fill="' . self::c('butter') . '"/>';

        return $o;
    }

    /** Teater: tirai, panggung, sorot lampu, topeng komedi & tragedi. */
    private static function sceneTheater(): string
    {
        $o  = self::bg(self::c('espresso'), self::c('charcoal'));
        $o .= '<path d="M400 60 L180 760 L620 760Z" fill="' . self::c('butter') . '" opacity=".12"/>';
        $o .= '<ellipse cx="400" cy="760" rx="260" ry="40" fill="' . self::c('butter') . '" opacity=".18"/>';
        $o .= '<rect y="760" width="800" height="240" fill="' . self::c('muted') . '"/><rect y="756" width="800" height="10" fill="' . self::c('pink') . '"/>';
        // tirai
        $o .= '<path d="M0 0 H800 V90 Q700 140 600 90 Q500 140 400 90 Q300 140 200 90 Q100 140 0 90Z" fill="' . self::c('cherry') . '"/>';
        $o .= '<path d="M0 80 C 110 260 150 560 90 1000 H0Z" fill="' . self::c('cherry') . '"/><path d="M800 80 C 690 260 650 560 710 1000 H800Z" fill="' . self::c('cherry') . '"/>';
        for ($i = 0; $i < 4; $i++) {
            $o .= '<path d="M' . (15 + $i * 18) . ' 120 C ' . (60 + $i * 18) . ' 400 ' . (80 + $i * 10) . ' 700 ' . (40 + $i * 14) . ' 1000" stroke="' . self::c('espresso') . '" stroke-width="4" fill="none" opacity=".5"/>';
            $o .= '<path d="M' . (785 - $i * 18) . ' 120 C ' . (740 - $i * 18) . ' 400 ' . (720 - $i * 10) . ' 700 ' . (760 - $i * 14) . ' 1000" stroke="' . self::c('espresso') . '" stroke-width="4" fill="none" opacity=".5"/>';
        }
        // topeng
        $mask = static function (float $x, float $y, float $rot, string $fill, bool $happy): string {
            $mouth = $happy ? 'M-40 30 Q0 70 40 30' : 'M-40 55 Q0 15 40 55';
            $brow  = $happy ? '' : '<path d="M-52 -30 l30 10 M52 -30 l-30 10" stroke="#231D2A" stroke-width="6" stroke-linecap="round"/>';

            return "<g transform=\"translate({$x} {$y}) rotate({$rot})\"><path d=\"M-80 -60 Q0 -100 80 -60 Q90 40 0 110 Q-90 40 -80 -60Z\" fill=\"{$fill}\"/>"
                . '<ellipse cx="-34" cy="-10" rx="18" ry="12" fill="#231D2A"/><ellipse cx="34" cy="-10" rx="18" ry="12" fill="#231D2A"/>' . $brow
                . "<path d=\"{$mouth}\" stroke=\"#231D2A\" stroke-width=\"9\" fill=\"none\" stroke-linecap=\"round\"/></g>";
        };
        $o .= $mask(330, 460, -14, self::c('white'), true);
        $o .= $mask(480, 500, 12, self::c('pink'), false);
        $o .= '<path d="M380 580 q40 60 0 120" stroke="' . self::c('butter') . '" stroke-width="6" fill="none"/>';
        // penonton kursi depan
        for ($i = 0; $i < 9; $i++) {
            $o .= self::person(40 + $i * 92, 1000, 1.5, self::c('charcoal'));
        }

        return $o;
    }

    /** Kelas fotografi ponsel: ponsel besar memotret, foto polaroid. */
    private static function scenePhoto(): string
    {
        $o  = self::bg(self::c('butter'), self::c('baby'));
        foreach ([[110, 160, -10, 'pink'], [520, 140, 8, 'lilac'], [560, 560, -6, 'pinksoft']] as [$x, $y, $r, $col]) {
            $o .= "<g transform=\"rotate({$r} " . ($x + 90) . ' ' . ($y + 110) . ")\"><rect x=\"{$x}\" y=\"{$y}\" width=\"180\" height=\"220\" fill=\"" . self::c('white') . '" stroke="' . self::c('soft') . '" stroke-width="2"/><rect x="' . ($x + 14) . '" y="' . ($y + 14) . '" width="152" height="150" fill="' . self::c($col) . '"/><circle cx="' . ($x + 110) . '" cy="' . ($y + 60) . '" r="20" fill="' . self::c('butter') . '"/><path d="M' . ($x + 14) . ' ' . ($y + 164) . ' l50 -60 l40 40 l30 -30 l32 50z" fill="' . self::c('mystic') . '"/></g>';
        }
        $o .= '<g transform="rotate(-8 400 560)"><rect x="270" y="300" width="260" height="500" rx="40" fill="' . self::c('espresso') . '"/><rect x="288" y="340" width="224" height="400" rx="20" fill="' . self::c('pinksoft') . '"/>';
        $o .= '<circle cx="400" cy="480" r="60" fill="' . self::c('pink') . '"/><path d="M288 640 l80 -90 l60 60 l40 -40 l44 70 v60 h-224z" fill="' . self::c('mystic') . '"/>';
        $o .= '<circle cx="400" cy="770" r="18" fill="' . self::c('white') . '"/><rect x="370" y="316" width="60" height="10" rx="5" fill="' . self::c('plum') . '"/></g>';
        $o .= self::sparkles(6, self::c('cherry'), 900);

        return $o;
    }

    /** Konser akustik: gitar, mikrofon, lampu tumbler. */
    private static function sceneAcoustic(): string
    {
        $o  = self::bg(self::c('indigo'), self::c('plum'));
        $o .= '<path d="M0 140 Q200 240 400 150 T800 160" stroke="' . self::c('soft') . '" stroke-width="2" fill="none"/>';
        for ($i = 0; $i < 12; $i++) {
            $x = 30 + $i * 66;
            $y = 150 + (int) (45 * sin($i / 1.7));
            $o .= "<circle cx=\"{$x}\" cy=\"" . ($y + 14) . '" r="18" fill="' . self::c('butter') . '" opacity=".3"/><circle cx="' . $x . '" cy="' . ($y + 14) . '" r="7" fill="' . self::c('butter') . '"/>';
        }
        // gitar
        $o .= '<g transform="rotate(-24 380 640)"><rect x="370" y="220" width="30" height="320" rx="6" fill="' . self::c('espresso') . '"/><rect x="362" y="190" width="46" height="60" rx="8" fill="' . self::c('espresso') . '"/>';
        $o .= '<circle cx="385" cy="620" r="120" fill="' . self::c('pink') . '"/><circle cx="385" cy="740" r="140" fill="' . self::c('pink') . '"/><circle cx="385" cy="650" r="40" fill="' . self::c('espresso') . '"/>';
        $o .= '<rect x="345" y="760" width="80" height="16" rx="4" fill="' . self::c('espresso') . '"/>';
        for ($k = 0; $k < 4; $k++) {
            $o .= '<path d="M' . (377 + $k * 5) . ' 200 V770" stroke="' . self::c('butter') . '" stroke-width="1.5"/>';
        }
        $o .= '</g>';
        // mikrofon
        $o .= '<path d="M620 1000 V520" stroke="' . self::c('charcoal') . '" stroke-width="10"/><path d="M620 520 L560 440" stroke="' . self::c('charcoal') . '" stroke-width="8"/><rect x="530" y="390" width="44" height="76" rx="22" fill="' . self::c('soft') . '" transform="rotate(-40 552 428)"/>';
        $o .= '<path d="M560 1000 l60 -40 l60 40" fill="' . self::c('charcoal') . '"/>';
        $o .= self::sparkles(7, self::c('baby'), 400);

        return $o;
    }

    /** Talkshow: dua kursi, meja kecil, dua pembicara, layar latar. */
    private static function sceneTalkshow(): string
    {
        $o  = self::bg(self::c('pinksoft'), self::c('lilac'));
        $o .= '<rect x="110" y="120" width="580" height="320" rx="24" fill="' . self::c('mystic') . '"/><circle cx="400" cy="280" r="90" fill="' . self::c('pink') . '"/><rect x="330" y="250" width="140" height="18" rx="9" fill="' . self::c('white') . '"/><rect x="350" y="282" width="100" height="12" rx="6" fill="' . self::c('white') . '"/>';
        $o .= '<rect y="700" width="800" height="300" fill="' . self::c('mauve') . '"/>';
        foreach ([[250, 'one'], [550, null]] as [$x, $a]) {
            $o .= '<path d="M' . ($x - 70) . ' 700 h140 v-40 a20 20 0 0 0 -20 -20 h-100 a20 20 0 0 0 -20 20z" fill="' . self::c('cherry') . '"/><rect x="' . ($x - 70) . '" y="700" width="140" height="90" rx="10" fill="' . self::c('cherry') . '"/>';
            $o .= self::person($x, 690, 1.7, self::c('espresso'), $a);
        }
        $o .= '<rect x="370" y="660" width="60" height="140" rx="6" fill="' . self::c('plum') . '"/><ellipse cx="400" cy="660" rx="60" ry="14" fill="' . self::c('plum') . '"/><rect x="384" y="626" width="22" height="30" rx="4" fill="' . self::c('white') . '"/>';
        $o .= self::sparkles(5, self::c('cherry'), 600);

        return $o;
    }
}
