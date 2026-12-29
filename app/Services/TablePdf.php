<?php

namespace App\Services;

use App\Models\SchoolProfile;

/**
 * Generator PDF tabel sederhana tanpa dependensi eksternal.
 *
 * Output berupa PDF A4 landscape dengan header berulang di setiap halaman,
 * judul, informasi filter, dan nomor halaman.
 */
class TablePdf
{
    private const PAGE_WIDTH = 841.89;

    private const PAGE_HEIGHT = 595.28;

    private const MARGIN = 28.0;

    private const ROW_HEIGHT = 14.0;

    private const HEADER_HEIGHT = 18.0;

    private const FOOTER_HEIGHT = 18.0;

    public function render(string $title, array $headers, array $rows, array $meta = []): string
    {
        $headers = array_map(fn ($header) => $this->pdfText((string) $header), $headers);
        $rows = array_map(function ($row) {
            return array_map(fn ($value) => $this->pdfText((string) $value), array_values((array) $row));
        }, $rows);

        $widths = $this->columnWidths($headers, $rows);
        $brand = $this->brandName();

        $pageHeight = self::PAGE_HEIGHT;
        $top = $pageHeight - self::MARGIN;
        $metaLines = $this->metaLines($meta, count($rows));
        $tableTop = $top - 26 - (count($metaLines) * 11) - 8;
        $available = $tableTop - self::HEADER_HEIGHT - self::MARGIN - self::FOOTER_HEIGHT;
        $capacity = max(1, (int) floor($available / self::ROW_HEIGHT));
        $chunks = array_chunk($rows, $capacity);

        if ($chunks === []) {
            $chunks = [[]];
        }

        $totalPages = count($chunks);
        $pages = [];

        foreach ($chunks as $index => $chunk) {
            $pages[] = $this->pageContent(
                $title,
                $brand,
                $headers,
                $chunk,
                $widths,
                $metaLines,
                $index + 1,
                $totalPages
            );
        }

        return $this->buildPdf($pages);
    }

    private function pageContent(
        string $title,
        string $brand,
        array $headers,
        array $rows,
        array $widths,
        array $metaLines,
        int $page,
        int $totalPages
    ): string {
        $commands = [];
        $left = self::MARGIN;
        $right = self::PAGE_WIDTH - self::MARGIN;
        $top = self::PAGE_HEIGHT - self::MARGIN;

        $commands[] = $this->textCommand($left, $top - 10, $this->pdfText($title), 14, true);
        if ($brand !== '') {
            $commands[] = $this->textCommand(
                $right - 170,
                $top - 9,
                $this->fit($this->pdfText($brand), 170, 8),
                8,
                false,
                [0.35, 0.42, 0.5]
            );
        }

        $y = $top - 26;
        foreach ($metaLines as $line) {
            $commands[] = $this->textCommand(
                $left,
                $y,
                $this->fit($this->pdfText($line), $right - $left, 8),
                8,
                false,
                [0.35, 0.42, 0.5]
            );
            $y -= 11;
        }

        $tableTop = $y - 8;
        $tableBottom = self::MARGIN + self::FOOTER_HEIGHT;
        $rowTop = $tableTop;

        // Header tabel.
        $commands[] = $this->rectCommand($left, $rowTop - self::HEADER_HEIGHT, $right - $left, self::HEADER_HEIGHT, [0.11, 0.31, 0.85]);
        $x = $left;
        foreach ($headers as $index => $header) {
            $width = $widths[$index];
            $commands[] = $this->textCommand(
                $x + 3,
                $rowTop - 11.5,
                $this->fit($header, $width - 6, 8),
                8,
                true,
                [1, 1, 1]
            );
            $commands[] = $this->borderCommand($x, $rowTop - self::HEADER_HEIGHT, $width, self::HEADER_HEIGHT, [1, 1, 1]);
            $x += $width;
        }
        $rowTop -= self::HEADER_HEIGHT;

        foreach ($rows as $rowIndex => $row) {
            if ($rowTop - self::ROW_HEIGHT < $tableBottom) {
                break;
            }

            if ($rowIndex % 2 === 1) {
                $commands[] = $this->rectCommand($left, $rowTop - self::ROW_HEIGHT, $right - $left, self::ROW_HEIGHT, [0.97, 0.98, 1]);
            }

            $x = $left;
            foreach ($headers as $index => $header) {
                $width = $widths[$index];
                $value = $row[$index] ?? '';
                $commands[] = $this->textCommand(
                    $x + 3,
                    $rowTop - 9.8,
                    $this->fit($value, $width - 6, 7.5),
                    7.5,
                    false,
                    [0.12, 0.16, 0.22]
                );
                $commands[] = $this->borderCommand($x, $rowTop - self::ROW_HEIGHT, $width, self::ROW_HEIGHT, [0.85, 0.88, 0.92]);
                $x += $width;
            }

            $rowTop -= self::ROW_HEIGHT;
        }

        // Footer.
        $footerY = 18;
        $commands[] = $this->textCommand($left, $footerY, $this->pdfText($brand ?: $title), 7.5, false, [0.45, 0.5, 0.58]);
        $pageLabel = 'Halaman '.$page.' dari '.$totalPages;
        $commands[] = $this->textCommand(
            (self::PAGE_WIDTH - strlen($pageLabel) * 3.7) / 2,
            $footerY,
            $pageLabel,
            7.5,
            false,
            [0.45, 0.5, 0.58]
        );
        $commands[] = $this->textCommand(
            $right - 120,
            $footerY,
            'Dicetak '.now()->translatedFormat('d M Y H:i'),
            7.5,
            false,
            [0.45, 0.5, 0.58]
        );

        return implode("\n", $commands);
    }

    private function columnWidths(array $headers, array $rows): array
    {
        $available = self::PAGE_WIDTH - (self::MARGIN * 2);
        $weights = [];

        foreach ($headers as $index => $header) {
            $max = max(6, mb_strlen($header));
            foreach ($rows as $row) {
                $max = max($max, mb_strlen((string) ($row[$index] ?? '')));
            }
            $weights[] = min(42, $max);
        }

        $sum = array_sum($weights) ?: 1;
        $widths = [];
        $used = 0.0;

        foreach ($weights as $index => $weight) {
            if ($index === count($weights) - 1) {
                $widths[] = max(24, $available - $used);
                continue;
            }

            $width = max(24, $available * ($weight / $sum));
            $widths[] = $width;
            $used += $width;
        }

        return $widths;
    }

    private function metaLines(array $meta, int $totalRows): array
    {
        $lines = [
            'Dicetak: '.now()->translatedFormat('d M Y H:i').' · Total: '.number_format($totalRows, 0, ',', '.').' baris',
        ];

        $filters = array_values(array_filter(array_map(fn ($item) => trim((string) $item), $meta)));

        if ($filters !== []) {
            $lines[] = implode(' · ', $filters);
        }

        return $lines;
    }

    private function brandName(): string
    {
        try {
            $profile = SchoolProfile::current();

            return trim((string) ($profile?->name ?? ''));
        } catch (\Throwable) {
            return '';
        }
    }

    private function textCommand(
        float $x,
        float $y,
        string $text,
        float $size,
        bool $bold = false,
        array $color = [0.1, 0.15, 0.2]
    ): string {
        if ($text === '') {
            return '';
        }

        return sprintf(
            'q %.3F %.3F %.3F rg BT /%s %.2F Tf %.2F %.2F Td (%s) Tj ET Q',
            $color[0],
            $color[1],
            $color[2],
            $bold ? 'F2' : 'F1',
            $size,
            $x,
            $y,
            $text
        );
    }

    private function rectCommand(float $x, float $y, float $width, float $height, array $color): string
    {
        return sprintf(
            'q %.3F %.3F %.3F rg %.2F %.2F %.2F %.2F re f Q',
            $color[0],
            $color[1],
            $color[2],
            $x,
            $y,
            $width,
            $height
        );
    }

    private function borderCommand(float $x, float $y, float $width, float $height, array $color): string
    {
        return sprintf(
            'q %.3F %.3F %.3F RG 0.35 w %.2F %.2F %.2F %.2F re S Q',
            $color[0],
            $color[1],
            $color[2],
            $x,
            $y,
            $width,
            $height
        );
    }

    private function fit(string $text, float $width, float $fontSize): string
    {
        $maxChars = max(1, (int) floor(($width - 2) / ($fontSize * 0.52)));

        if (mb_strlen($text) <= $maxChars) {
            return $text;
        }

        if ($maxChars <= 3) {
            return mb_substr($text, 0, $maxChars);
        }

        return mb_substr($text, 0, $maxChars - 3).'...';
    }

    private function pdfText(string $text): string
    {
        $text = str_replace(["\r", "\n", "\t"], ' ', $text);
        $converted = @iconv('UTF-8', 'Windows-1252//TRANSLIT//IGNORE', $text);

        if ($converted === false) {
            $converted = preg_replace('/[^\x20-\x7E]/', '?', $text) ?? $text;
        }

        return str_replace(['\\', '(', ')'], ['\\\\', '\\(', '\\)'], $converted);
    }

    private function buildPdf(array $pages): string
    {
        $objects = [
            1 => '<< /Type /Catalog /Pages 2 0 R >>',
            3 => '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica /Encoding /WinAnsiEncoding >>',
            4 => '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica-Bold /Encoding /WinAnsiEncoding >>',
        ];

        $pageIds = [];
        $next = 5;

        foreach ($pages as $content) {
            $pageId = $next++;
            $contentId = $next++;
            $pageIds[] = $pageId;

            $objects[$pageId] = '<< /Type /Page /Parent 2 0 R /MediaBox [0 0 '
                .self::PAGE_WIDTH.' '.self::PAGE_HEIGHT.'] /Resources << /Font << /F1 3 0 R /F2 4 0 R >> >>'
                .' /Contents '.$contentId.' 0 R >>';

            $objects[$contentId] = '<< /Length '.strlen($content)." >>\nstream\n".$content."\nendstream";
        }

        $objects[2] = '<< /Type /Pages /Kids ['
            .implode(' ', array_map(fn ($id) => $id.' 0 R', $pageIds))
            .'] /Count '.count($pageIds).' >>';

        ksort($objects);

        $pdf = "%PDF-1.4\n%\xE2\xE3\xCF\xD3\n";
        $offsets = [];

        foreach ($objects as $id => $body) {
            $offsets[$id] = strlen($pdf);
            $pdf .= $id." 0 obj\n".$body."\nendobj\n";
        }

        $xref = strlen($pdf);
        $max = max(array_keys($objects));
        $pdf .= "xref\n0 ".($max + 1)."\n0000000000 65535 f \n";

        for ($id = 1; $id <= $max; $id++) {
            $pdf .= sprintf("%010d 00000 n \n", $offsets[$id] ?? 0);
        }

        $pdf .= "trailer\n<< /Size ".($max + 1)." /Root 1 0 R >>\nstartxref\n".$xref."\n%%EOF";

        return $pdf;
    }
}
