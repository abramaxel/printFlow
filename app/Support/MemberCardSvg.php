<?php
namespace App\Support;

/** Kartu member digital SVG 856x540 (rasio ISO ID-1). Nama simple (600), tanpa email, tier krom gelap terbaca, SEJAK kecil. */
class MemberCardSvg
{
    public static function palette(string $key): array
    {
        $p = [
            'silver' => ['g1'=>'#f2fbf7','g2'=>'#9fd8c6','g3'=>'#eaf7f1','ink'=>'#062e28','sub'=>'rgba(6,46,40,.78)','accent'=>'#0c6b60',
                'badge1'=>'#ffffff','badge2'=>'#aebbc9','badgeink'=>'#22384a','ringbg'=>'#f2fbf7','edge'=>'rgba(12,107,96,.25)','btn'=>'#0c6b60','btn_ink'=>'#eaf7f1',
                'm1'=>'#8fa3b5','m2'=>'#ffffff','m3'=>'#35485c','m4'=>'#4d6175','mstroke'=>'#22384a',
                'pill1'=>'#ffffff','pill2'=>'#dfe7ee','pill3'=>'#aebbc9'],
            'gold' => ['g1'=>'#fff9e8','g2'=>'#ecc873','g3'=>'#fdf6e3','ink'=>'#3a2703','sub'=>'rgba(58,39,3,.78)','accent'=>'#8f6206',
                'badge1'=>'#fffbea','badge2'=>'#d9ae4e','badgeink'=>'#4d3606','ringbg'=>'#fff9e8','edge'=>'rgba(143,98,6,.25)','btn'=>'#8f6206','btn_ink'=>'#fffbea',
                'm1'=>'#e0be74','m2'=>'#fffdf4','m3'=>'#7a5205','m4'=>'#8a6a1a','mstroke'=>'#5f4106',
                'pill1'=>'#fffbea','pill2'=>'#f6e3b0','pill3'=>'#d9ae4e'],
            'platinum' => ['g1'=>'#f5f8fc','g2'=>'#b7c6dd','g3'=>'#eef3f9','ink'=>'#16202e','sub'=>'rgba(22,32,46,.78)','accent'=>'#2f4d7d',
                'badge1'=>'#ffffff','badge2'=>'#a9b8cc','badgeink'=>'#24344d','ringbg'=>'#f5f8fc','edge'=>'rgba(47,77,125,.25)','btn'=>'#2f4d7d','btn_ink'=>'#f5f8fc',
                'm1'=>'#9fb0c6','m2'=>'#ffffff','m3'=>'#33486a','m4'=>'#46587a','mstroke'=>'#22344e',
                'pill1'=>'#ffffff','pill2'=>'#e3ebf3','pill3'=>'#a9b8cc'],
            'vip' => ['g1'=>'#f9f1ff','g2'=>'#c9a8ea','g3'=>'#f6ecfd','ink'=>'#2a0f45','sub'=>'rgba(42,15,69,.78)','accent'=>'#6b16b8',
                'badge1'=>'#fdf8ff','badge2'=>'#b795dd','badgeink'=>'#38105c','ringbg'=>'#f9f1ff','edge'=>'rgba(107,22,184,.25)','btn'=>'#6b16b8','btn_ink'=>'#fdf8ff',
                'm1'=>'#c3a0e2','m2'=>'#fdf9ff','m3'=>'#4d0f86','m4'=>'#5f2b96','mstroke'=>'#3c0d6b',
                'pill1'=>'#fdf8ff','pill2'=>'#ecd9fb','pill3'=>'#b795dd'],
        ];
        $c = $p[$key] ?? $p['silver'];
        $c['bg'] = 'linear-gradient(135deg,'.$c['g1'].' 0%,'.$c['g2'].' 45%,'.$c['g3'].' 100%)';
        return $c;
    }

    private static function e(string $s): string { return htmlspecialchars($s, ENT_QUOTES, 'UTF-8'); }

    private static function defs(string $uid, array $C): string
    {
        return '<defs>'
            .'<linearGradient id="bg'.$uid.'" x1="0" y1="0" x2="1" y2="1">'
            .'<stop offset="0" stop-color="'.$C['g1'].'"/><stop offset=".5" stop-color="'.$C['g2'].'"/><stop offset="1" stop-color="'.$C['g3'].'"/></linearGradient>'
            .'<linearGradient id="holo'.$uid.'" x1="0" y1="0" x2="1" y2="1">'
            .'<stop offset="0" stop-color="#ffd9e8"/><stop offset=".25" stop-color="#d9e9ff"/><stop offset=".5" stop-color="#d9ffe9"/><stop offset=".75" stop-color="#fff3d9"/><stop offset="1" stop-color="#e9d9ff"/></linearGradient>'
            // krom GELAP: seluruh stop cukup gelap sehingga terbaca di atas kartu terang
            .'<linearGradient id="md'.$uid.'" x1="0" y1="0" x2="0" y2="1">'
            .'<stop offset="0" stop-color="'.$C['m3'].'"/><stop offset=".5" stop-color="'.$C['mstroke'].'"/><stop offset="1" stop-color="'.$C['m4'].'"/></linearGradient>'
            // kilau glossy tipis di bagian atas huruf (tidak memutihkan seluruh teks)
            .'<linearGradient id="tg'.$uid.'" x1="0" y1="0" x2="0" y2="1">'
            .'<stop offset="0" stop-color="#fff" stop-opacity=".5"/><stop offset=".34" stop-color="#fff" stop-opacity=".14"/><stop offset=".52" stop-color="#fff" stop-opacity="0"/></linearGradient>'
            .'<linearGradient id="gtop'.$uid.'" x1="0" y1="0" x2="0" y2="1">'
            .'<stop offset="0" stop-color="#fff" stop-opacity=".34"/><stop offset="1" stop-color="#fff" stop-opacity="0"/></linearGradient>'
            .'<linearGradient id="stk'.$uid.'" x1="0" y1="0" x2="1" y2="0">'
            .'<stop offset="0" stop-color="#fff" stop-opacity="0"/><stop offset=".5" stop-color="#fff" stop-opacity=".55"/><stop offset="1" stop-color="#fff" stop-opacity="0"/></linearGradient>'
            .'<linearGradient id="shn'.$uid.'" x1="0" y1="0" x2="1" y2="0">'
            .'<stop offset="0" stop-color="#fff" stop-opacity="0"/><stop offset=".45" stop-color="#fff" stop-opacity=".5"/><stop offset=".55" stop-color="#fff" stop-opacity=".5"/><stop offset="1" stop-color="#fff" stop-opacity="0"/></linearGradient>'
            .'<linearGradient id="eg'.$uid.'" x1="0" y1="0" x2="1" y2="1">'
            .'<stop offset="0" stop-color="#fff" stop-opacity=".95"/><stop offset=".5" stop-color="#fff" stop-opacity=".35"/><stop offset="1" stop-color="#fff" stop-opacity=".12"/></linearGradient>'
            .'<radialGradient id="bl'.$uid.'" cx=".5" cy=".5" r=".5">'
            .'<stop offset="0" stop-color="#fff" stop-opacity=".55"/><stop offset="1" stop-color="#fff" stop-opacity="0"/></radialGradient>'
            .'<clipPath id="cp'.$uid.'"><rect width="856" height="540" rx="30"/></clipPath>'
            .'</defs>';
    }

    private static function waves(string $uid): string
    {
        $g = '<g clip-path="url(#cp'.$uid.')">'
           . '<path d="M 640 0 C 720 150 660 320 470 440 C 420 472 390 505 380 540 L 856 540 L 856 0 Z" fill="#fff" opacity=".22"/>'
           . '<path d="M 760 0 C 800 120 760 260 620 380 C 560 430 520 480 505 540 L 856 540 L 856 0 Z" fill="#fff" opacity=".16"/>';
        for ($i = 0; $i < 7; $i++) {
            $y = 30 + $i * 22; $x = 380 + $i * 26; $op = round(0.7 - $i * 0.08, 2);
            $g .= '<path d="M 856 '.$y.' C 720 '.($y+60).' 640 '.($y+190).' 520 '.($y+310).' C 460 '.($y+370).' 420 '.($y+430).' '.$x.' 540" fill="none" stroke="#fff" stroke-width="1.8" opacity="'.$op.'"/>';
        }
        return $g.'</g>';
    }

    private static function gloss(string $uid): string
    {
        return '<style>'
            . '@keyframes mcSweep{0%{transform:translateX(0)}58%{transform:translateX(1260px)}100%{transform:translateX(1260px)}}'
            . '.mcSheen{animation:mcSweep 7.5s cubic-bezier(.55,.06,.28,.94) 1.2s infinite}'
            . '@media (prefers-reduced-motion:reduce){.mcSheen{animation:none}}'
            . '</style>'
            . '<g clip-path="url(#cp'.$uid.')" pointer-events="none">'
            . '<path d="M 0 0 H 856 V 138 C 640 224 216 224 0 138 Z" fill="url(#gtop'.$uid.')"/>'
            . '<circle cx="770" cy="70" r="150" fill="url(#bl'.$uid.')"/>'
            . '<path d="M 500 -60 L 660 -60 L 330 600 L 210 600 Z" fill="url(#stk'.$uid.')" opacity=".14"/>'
            . '<path d="M 700 -60 L 760 -60 L 470 600 L 420 600 Z" fill="url(#stk'.$uid.')" opacity=".10"/>'
            . '<g class="mcSheen"><rect x="-300" y="-120" width="230" height="800" fill="url(#shn'.$uid.')" transform="rotate(16 -185 280)"/></g>'
            . '<rect x="2.5" y="2.5" width="851" height="535" rx="27.5" fill="none" stroke="url(#eg'.$uid.')" stroke-width="2.5"/>'
            . '</g>';
    }

    private static function open(string $uid, array $C): string
    {
        return '<svg viewBox="0 0 856 540" width="100%" height="100%" preserveAspectRatio="xMidYMid slice" style="display:block" xmlns="http://www.w3.org/2000/svg" font-family="system-ui,-apple-system,Segoe UI,Roboto,sans-serif">'
            . self::defs($uid, $C)
            . '<rect width="856" height="540" rx="30" fill="url(#bg'.$uid.')"/>'
            . self::waves($uid);
    }

    private static function spark(float $x, float $y, float $s, string $fill): string
    {
        return '<path transform="translate('.$x.' '.$y.') scale('.$s.')" d="M 0 -14 C 2 -4 4 -2 14 0 C 4 2 2 4 0 14 C -2 4 -4 2 -14 0 C -4 -2 -2 -4 0 -14 Z" fill="'.$fill.'"/>';
    }

    /** Teks tier: dasar krom gelap (terbaca) + kilau glossy tipis di atas huruf. Tanpa stroke tebal. */
    private static function glossyTier(string $uid, array $C, string $tier): string
    {
        $tw = mb_strlen($tier) * 26;
        $t = self::e($tier);
        return '<text x="48" y="436" font-size="20" font-weight="700" letter-spacing="4" fill="'.$C['ink'].'" opacity=".75">TIER MEMBERSHIP</text>'
             . '<text x="48" y="496" font-size="44" font-weight="700" letter-spacing="1" fill="url(#md'.$uid.')">'.$t.'</text>'
             . '<text x="48" y="496" font-size="44" font-weight="700" letter-spacing="1" fill="url(#tg'.$uid.')">'.$t.'</text>'
             . self::spark(48 + $tw + 22, 482, 0.8, $C['m3'])
             . self::spark(48 + $tw + 18, 476, 0.32, '#ffffff');
    }

    public static function identity(string $key, string $name, string $email, string $cardNo, string $tier, string $since): string
    {
        $C = self::palette($key); $uid = 'a'; $ink = $C['ink'];
        $nameSize = mb_strlen($name) > 16 ? 44 : 56;
        $svg = self::open($uid, $C);
        $svg .= '<g transform="translate(66 74) scale(1.2)" fill="none" stroke="'.$ink.'" stroke-width="3">'
              . '<path d="M 0 -17 L 17 0 L 0 17 L -17 0 Z"/><path d="M 0 -8 L 8 0 L 0 8 L -8 0 Z" opacity=".6"/></g>'
              . '<text x="104" y="84" font-size="28" font-weight="800" letter-spacing="4" fill="'.$ink.'">MURNI JAYA &#8226; MEMBER CARD</text>'
              . self::spark(786, 70, 1.5, '#ffffff');
        $svg .= '<rect x="48" y="126" width="92" height="70" rx="12" fill="url(#holo'.$uid.')" stroke="rgba(0,0,0,.16)"/>'
              . '<path d="M 79 126 V 196 M 110 126 V 196 M 48 161 H 140" stroke="rgba(0,0,0,.2)" stroke-width="1.6"/>'
              . '<rect x="53" y="131" width="82" height="60" rx="8" fill="none" stroke="rgba(255,255,255,.7)"/>'
              . '<text x="162" y="170" font-size="26" font-weight="700" letter-spacing="3" fill="'.$ink.'" opacity=".85">DIGITAL CARD</text>'
              . '<g transform="translate(402 160) scale(1.2)" fill="none" stroke="'.$ink.'" stroke-width="2.6" stroke-linecap="round" opacity=".8">'
              . '<path d="M 0 -7 a 7 7 0 0 1 0 14"/><path d="M 6 -11 a 11 11 0 0 1 0 22"/><path d="M 12 -15 a 15 15 0 0 1 0 30"/></g>';
        // nama: font simple, bobot 600 (tidak terlalu bold); email dihapus
        $svg .= '<text x="48" y="282" font-size="'.$nameSize.'" font-weight="600" letter-spacing="0" fill="'.$ink.'">'.self::e($name).'</text>'
              . '<text x="48" y="334" font-size="30" letter-spacing="10" fill="'.$ink.'" opacity=".9" font-family="ui-monospace,Menlo,Consolas,monospace">'.self::e($cardNo).'</text>';
        $svg .= self::glossyTier($uid, $C, $tier)
              // SEJAK diperkecil
              . '<text x="808" y="452" text-anchor="end" font-size="14" font-weight="700" letter-spacing="3" fill="'.$ink.'" opacity=".7">SEJAK</text>'
              . '<text x="808" y="480" text-anchor="end" font-size="18" font-weight="700" fill="'.$ink.'">'.self::e(mb_strtoupper($since)).'</text>';
        return $svg . self::gloss($uid) . '</svg>';
    }

    public static function benefits(string $key, string $tier, array $benefits): string
    {
        $C = self::palette($key); $uid = 'b'; $ink = $C['ink']; $acc = $C['accent'];
        $svg = self::open($uid, $C);
        $svg .= self::spark(60, 74, 1.0, $acc)
              . '<text x="88" y="84" font-size="24" font-weight="800" letter-spacing="3" fill="'.$acc.'">BENEFIT '.self::e(mb_strtoupper($tier)).' ANDA</text>';
        $y = 168;
        foreach (array_slice($benefits, 0, 5) as $b) {
            $svg .= '<circle cx="64" cy="'.($y-10).'" r="16" fill="#fff" opacity=".9"/>'
                  . '<path d="M 57 '.($y-10).' l 5 5 l 10 -10" fill="none" stroke="'.$acc.'" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"/>'
                  . '<text x="98" y="'.$y.'" font-size="30" font-weight="600" fill="'.$ink.'">'.self::e($b).'</text>';
            $y += 62;
        }
        $svg .= '<text x="48" y="506" font-size="20" fill="'.$ink.'" opacity=".75">Benefit melekat pada akun ini &#8226; geser untuk progres</text>';
        return $svg . self::gloss($uid) . '</svg>';
    }

    public static function progress(string $key, ?string $nextLabel, int $pct, array $chips, string $tier): string
    {
        $C = self::palette($key); $uid = 'c'; $ink = $C['ink']; $acc = $C['accent'];
        $svg = self::open($uid, $C);
        if ($nextLabel) {
            $circ = 2 * M_PI * 88; $dash = $circ * max(0, min(100, $pct)) / 100;
            $svg .= '<circle cx="428" cy="196" r="88" fill="none" stroke="rgba(255,255,255,.7)" stroke-width="16"/>'
                  . '<circle cx="428" cy="196" r="88" fill="none" stroke="'.$acc.'" stroke-width="16" stroke-linecap="round" stroke-dasharray="'.$dash.' '.$circ.'" transform="rotate(-90 428 196)"/>'
                  . '<text x="428" y="214" text-anchor="middle" font-size="54" font-weight="800" fill="'.$acc.'">'.$pct.'%</text>'
                  . '<text x="428" y="246" text-anchor="middle" font-size="16" font-weight="800" letter-spacing="3" fill="'.$ink.'" opacity=".8">TERCAPAI</text>'
                  . '<text x="428" y="356" text-anchor="middle" font-size="34" font-weight="800" fill="'.$ink.'">Menuju '.self::e($nextLabel).'</text>';
            $widths = array_map(fn($t) => mb_strlen($t) * 13.5 + 52, $chips);
            $total = array_sum($widths) + 18 * max(0, count($chips) - 1);
            $x = 428 - $total / 2;
            foreach ($chips as $i => $t) {
                $w = $widths[$i];
                $svg .= '<rect x="'.$x.'" y="386" width="'.$w.'" height="48" rx="24" fill="#fff" opacity=".85"/>'
                      . '<text x="'.($x + $w/2).'" y="418" text-anchor="middle" font-size="24" font-weight="700" fill="'.$ink.'">'.self::e($t).'</text>';
                $x += $w + 18;
            }
        } else {
            $svg .= '<g transform="translate(428 180) scale(3.4)" fill="none" stroke="'.$acc.'" stroke-width="2"><path d="M 6 -9 h 12 l 4 6 -10 12 L -8 -3 l 4 -6 z M -8 -3 h 20 M -3 -9 l 3 6 3 -6 M 0 9 L -3 -3 M 0 9 l 3 -12"/></g>'
                  . '<text x="428" y="330" text-anchor="middle" font-size="34" font-weight="800" fill="'.$ink.'">Tier tertinggi aktif</text>'
                  . '<text x="428" y="372" text-anchor="middle" font-size="24" fill="'.$ink.'" opacity=".8">Seluruh benefit '.self::e($tier).' sudah melekat di akun Anda.</text>';
        }
        return $svg . self::gloss($uid) . '</svg>';
    }
}
