<?php
/**
 * Minimal dependency-free PDF writer (Helvetica, A4 landscape/portrait) for report tables.
 * Text is converted to Windows-1252; unsupported characters are transliterated.
 */
declare(strict_types=1);

final class SimplePdf
{
    private array $pages = [];
    private string $cur = '';
    private float $y = 0;
    private int $n = 0;
    public function __construct(private string $title, private bool $landscape = true)
    {
        $this->w = $landscape ? 842.0 : 595.0;
        $this->h = $landscape ? 595.0 : 842.0;
    }
    private float $w;
    private float $h;
    private float $m = 36;

    private function enc(string $s): string
    {
        $s = str_replace(["\u{2013}", "\u{2014}", "\u{2018}", "\u{2019}", "\u{201C}", "\u{201D}", "\u{2026}", "\u{2022}"], ['-', '-', "'", "'", '"', '"', '...', '*'], $s);
        $c = @iconv('UTF-8', 'Windows-1252//TRANSLIT//IGNORE', $s);
        $c = $c === false ? preg_replace('/[^\x20-\x7E]/', '?', $s) : $c;
        return str_replace(['\\', '(', ')', "\r", "\n"], ['\\\\', '\\(', '\\)', ' ', ' '], $c);
    }

    private function approxWidth(string $s, float $size): float
    {
        return strlen($s) * $size * 0.5;
    }

    private function fit(string $s, float $width, float $size): string
    {
        $s = trim(preg_replace('/\s+/', ' ', $s));
        $max = (int) floor($width / ($size * 0.5));
        return mb_strlen($s) > $max ? mb_substr($s, 0, max(1, $max - 1)) . '…' : $s;
    }

    private function text(float $x, float $y, string $s, float $size = 9, bool $bold = false, array $rgb = [0.06, 0.09, 0.16]): void
    {
        $this->cur .= sprintf("BT /%s %.1f Tf %.3f %.3f %.3f rg %.2f %.2f Td (%s) Tj ET\n", $bold ? 'F2' : 'F1', $size, $rgb[0], $rgb[1], $rgb[2], $x, $this->h - $y, $this->enc($s));
    }

    private function rect(float $x, float $y, float $w, float $h, array $rgb): void
    {
        $this->cur .= sprintf("%.3f %.3f %.3f rg %.2f %.2f %.2f %.2f re f\n", $rgb[0], $rgb[1], $rgb[2], $x, $this->h - $y - $h, $w, $h);
    }

    private function newPage(): void
    {
        if ($this->cur !== '') {
            $this->pages[] = $this->cur;
        }
        $this->cur = '';
        $this->n++;
        $this->rect(0, 0, $this->w, 6, [0.06, 0.435, 0.87]);
        $this->y = $this->m + 8;
    }

    public function header(string $org, string $subtitle): void
    {
        $this->newPage();
        $this->text($this->m, $this->y + 6, $org, 9, true, [0.06, 0.435, 0.87]);
        $this->y += 24;
        $this->text($this->m, $this->y, $this->title, 17, true);
        $this->y += 16;
        $this->text($this->m, $this->y, $subtitle, 9, false, [0.39, 0.45, 0.55]);
        $this->y += 18;
    }

    public function summary(array $pairs): void
    {
        if (!$pairs) {
            return;
        }
        $x = $this->m;
        $bw = min(170.0, ($this->w - 2 * $this->m) / max(1, count($pairs)) - 8);
        foreach ($pairs as $k => $v) {
            $this->rect($x, $this->y, $bw, 38, [0.93, 0.95, 0.98]);
            $this->text($x + 8, $this->y + 13, $this->fit((string) $k, $bw - 12, 8), 8, false, [0.39, 0.45, 0.55]);
            $this->text($x + 8, $this->y + 29, $this->fit((string) $v, $bw - 12, 11), 11, true);
            $x += $bw + 8;
        }
        $this->y += 54;
    }

    /** @param string[] $headers @param array[] $rows @param float[] $weights relative column widths @param bool[] $right right-align flags */
    public function table(array $headers, array $rows, array $weights, array $right): void
    {
        $avail = $this->w - 2 * $this->m;
        $tw = array_sum($weights);
        $cw = array_map(fn($w) => $w / $tw * $avail, $weights);
        $drawHead = function () use ($headers, $cw, $right): void {
            $this->rect($this->m, $this->y - 10, $this->w - 2 * $this->m, 18, [0.06, 0.435, 0.87]);
            $x = $this->m;
            foreach ($headers as $i => $hd) {
                $t = $this->fit($hd, $cw[$i] - 8, 8);
                $tx = $right[$i] ? $x + $cw[$i] - 4 - $this->approxWidth($t, 8) : $x + 4;
                $this->text($tx, $this->y + 3, $t, 8, true, [1, 1, 1]);
                $x += $cw[$i];
            }
            $this->y += 18;
        };
        $drawHead();
        $zebra = false;
        foreach ($rows as $r) {
            if ($this->y > $this->h - $this->m - 20) {
                $this->footer();
                $this->newPage();
                $this->y += 12;
                $drawHead();
            }
            if ($zebra) {
                $this->rect($this->m, $this->y - 9, $this->w - 2 * $this->m, 15, [0.97, 0.98, 0.99]);
            }
            $zebra = !$zebra;
            $x = $this->m;
            foreach (array_values($r) as $i => $cell) {
                $t = $this->fit((string) $cell, $cw[$i] - 8, 8);
                $tx = $right[$i] ? $x + $cw[$i] - 4 - $this->approxWidth($t, 8) : $x + 4;
                $this->text($tx, $this->y + 1, $t, 8);
                $x += $cw[$i];
            }
            $this->y += 15;
        }
        if (!$rows) {
            $this->text($this->m + 4, $this->y + 4, 'No records for the selected period.', 9, false, [0.39, 0.45, 0.55]);
            $this->y += 16;
        }
    }

    private function footer(): void
    {
        $this->text($this->m, $this->h - 18, 'Generated by HUMANITARIAN360 on ' . date('d M Y H:i'), 7.5, false, [0.58, 0.64, 0.72]);
        $this->text($this->w - $this->m - 40, $this->h - 18, 'Page ' . $this->n, 7.5, false, [0.58, 0.64, 0.72]);
    }

    public function output(string $filename): never
    {
        $this->footer();
        $this->pages[] = $this->cur;
        $objs = [];
        $objs[1] = '<< /Type /Catalog /Pages 2 0 R >>';
        $kids = [];
        $count = count($this->pages);
        for ($i = 0; $i < $count; $i++) {
            $kids[] = (5 + $i * 2) . ' 0 R';
        }
        $objs[2] = '<< /Type /Pages /Kids [' . implode(' ', $kids) . "] /Count $count >>";
        $objs[3] = '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica /Encoding /WinAnsiEncoding >>';
        $objs[4] = '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica-Bold /Encoding /WinAnsiEncoding >>';
        foreach ($this->pages as $i => $content) {
            $pn = 5 + $i * 2;
            $objs[$pn] = sprintf('<< /Type /Page /Parent 2 0 R /MediaBox [0 0 %.0f %.0f] /Resources << /Font << /F1 3 0 R /F2 4 0 R >> >> /Contents %d 0 R >>', $this->w, $this->h, $pn + 1);
            $objs[$pn + 1] = '<< /Length ' . strlen($content) . " >>\nstream\n" . $content . 'endstream';
        }
        $pdf = "%PDF-1.4\n";
        $offsets = [];
        ksort($objs);
        foreach ($objs as $num => $body) {
            $offsets[$num] = strlen($pdf);
            $pdf .= "$num 0 obj\n$body\nendobj\n";
        }
        $xref = strlen($pdf);
        $max = max(array_keys($objs));
        $pdf .= "xref\n0 " . ($max + 1) . "\n0000000000 65535 f \n";
        for ($i = 1; $i <= $max; $i++) {
            $pdf .= sprintf("%010d 00000 n \n", $offsets[$i] ?? 0);
        }
        $pdf .= "trailer\n<< /Size " . ($max + 1) . " /Root 1 0 R /Info << /Title (" . $this->enc($this->title) . ") /Producer (HUMANITARIAN360) >> >>\nstartxref\n$xref\n%%EOF";
        header('Content-Type: application/pdf');
        header('Content-Disposition: attachment; filename="' . $filename . '"');
        header('Content-Length: ' . strlen($pdf));
        header('Cache-Control: no-store');
        echo $pdf;
        exit;
    }
}
