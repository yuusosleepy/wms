<?php

namespace App\Support;

use Carbon\Carbon;
use Illuminate\Http\Response;
use RuntimeException;
use XMLWriter;
use ZipArchive;

/**
 * Generates styled, multi-feature OOXML (.xlsx) spreadsheets for WMS reports
 * without external GD dependencies.
 */
class XlsxReport
{
    // Style index constants matching xl/styles.xml <cellXfs>
    private const STYLE_DEFAULT       = 0;
    private const STYLE_BANNER_TITLE  = 1;
    private const STYLE_BANNER_SUB    = 2;
    private const STYLE_META_LEFT     = 3;
    private const STYLE_META_RIGHT    = 4;
    private const STYLE_KPI_LABEL     = 5;
    private const STYLE_KPI_TEXT      = 6;
    private const STYLE_KPI_NUMBER    = 7;
    private const STYLE_KPI_CURRENCY  = 8;
    private const STYLE_TH_LEFT       = 9;
    private const STYLE_TH_CENTER     = 10;
    private const STYLE_TH_RIGHT      = 11;
    private const STYLE_EVEN_TEXT     = 12;
    private const STYLE_EVEN_CENTER   = 13;
    private const STYLE_EVEN_CODE     = 14;
    private const STYLE_EVEN_NUMBER   = 15;
    private const STYLE_EVEN_CURRENCY = 16;
    private const STYLE_EVEN_DIFF     = 17;
    private const STYLE_ODD_TEXT      = 18;
    private const STYLE_ODD_CENTER    = 19;
    private const STYLE_ODD_CODE      = 20;
    private const STYLE_ODD_NUMBER    = 21;
    private const STYLE_ODD_CURRENCY  = 22;
    private const STYLE_ODD_DIFF      = 23;
    private const STYLE_STATUS_SAFE   = 24;
    private const STYLE_STATUS_WARN   = 25;
    private const STYLE_STATUS_DANGER = 26;
    private const STYLE_STATUS_INFO   = 27;
    private const STYLE_TOTAL_LABEL   = 28;
    private const STYLE_TOTAL_NUMBER  = 29;
    private const STYLE_TOTAL_CURR    = 30;
    private const STYLE_TOTAL_DIFF    = 31;
    private const STYLE_TOTAL_BLANK   = 32;
    private const STYLE_EMPTY_ROW     = 33;
    private const STYLE_FOOTER        = 34;

    private string $title;
    private string $subtitle;
    private string $sheetName;
    private string $filename;
    private string $exportedBy;
    private string $filterSummary = 'Semua Data';
    private ?Carbon $exportedAt = null;

    /** @var array<int, array{label:string, value:int|float|string, type?:string}> */
    private array $summary = [];

    /** @var array<int, array{key:string, label:string, type?:string, align?:string, width?:int, sum?:bool, wrap?:bool}> */
    private array $columns = [];

    /** @var array<int, array<string, mixed>> */
    private array $rows = [];

    private function __construct(string $title, string $subtitle, string $filename, string $sheetName = 'Laporan')
    {
        $this->title = $title;
        $this->subtitle = $subtitle;
        $this->filename = str_ends_with(strtolower($filename), '.xlsx') ? $filename : $filename . '.xlsx';
        $this->sheetName = $this->sanitizeSheetName($sheetName);
        $this->exportedBy = auth()->user()?->name ?? 'Sistem WMS';
        $this->exportedAt = now()->timezone('Asia/Jakarta');
    }

    public static function make(string $title, string $subtitle, string $filename, string $sheetName = 'Laporan'): self
    {
        return new self($title, $subtitle, $filename, $sheetName);
    }

    public function filterSummary(string $summary): self
    {
        $this->filterSummary = $summary !== '' ? $summary : 'Semua Data';

        return $this;
    }

    public function exportedBy(string $name): self
    {
        $this->exportedBy = $name !== '' ? $name : 'Sistem WMS';

        return $this;
    }

    /**
     * @param array<int, array{label:string, value:int|float|string, type?:string}> $items
     */
    public function summary(array $items): self
    {
        $this->summary = array_values($items);

        return $this;
    }

    /**
     * @param array<int, array{key:string, label:string, type?:string, align?:string, width?:int, sum?:bool, wrap?:bool}> $columns
     */
    public function columns(array $columns): self
    {
        $this->columns = array_values($columns);

        return $this;
    }

    /**
     * @param array<int, array<string, mixed>> $rows
     */
    public function rows(array $rows): self
    {
        $this->rows = array_values($rows);

        return $this;
    }

    public function download(): Response
    {
        $binary = $this->toBinary();

        return response($binary, 200, [
            'Content-Type'              => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'Content-Disposition'       => 'attachment; filename="' . $this->filename . '"',
            'Content-Length'            => (string) strlen($binary),
            'Cache-Control'             => 'max-age=0, no-cache, must-revalidate',
            'Pragma'                    => 'public',
        ]);
    }

    public function toBinary(): string
    {
        if (empty($this->columns)) {
            throw new RuntimeException('XlsxReport requires at least one column.');
        }

        $tmpFile = tempnam(sys_get_temp_dir(), 'wms_xlsx_');
        if ($tmpFile === false) {
            throw new RuntimeException('Unable to create temporary file for XLSX generation.');
        }

        $zip = new ZipArchive();
        if ($zip->open($tmpFile, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
            @unlink($tmpFile);
            throw new RuntimeException('Unable to open ZipArchive for XLSX generation.');
        }

        $sharedStrings = [];
        $sharedStringIndex = [];

        $intern = function (string $value) use (&$sharedStrings, &$sharedStringIndex): int {
            if (!isset($sharedStringIndex[$value])) {
                $sharedStringIndex[$value] = count($sharedStrings);
                $sharedStrings[] = $value;
            }

            return $sharedStringIndex[$value];
        };

        $sheetXml = $this->buildSheetXml($intern);
        $sharedStringsXml = $this->buildSharedStringsXml($sharedStrings);

        $zip->addFromString('[Content_Types].xml', $this->buildContentTypesXml());
        $zip->addFromString('_rels/.rels', $this->buildRootRelsXml());
        $zip->addFromString('docProps/core.xml', $this->buildCorePropsXml());
        $zip->addFromString('docProps/app.xml', $this->buildAppPropsXml());
        $zip->addFromString('xl/workbook.xml', $this->buildWorkbookXml());
        $zip->addFromString('xl/_rels/workbook.xml.rels', $this->buildWorkbookRelsXml());
        $zip->addFromString('xl/styles.xml', $this->buildStylesXml());
        $zip->addFromString('xl/sharedStrings.xml', $sharedStringsXml);
        $zip->addFromString('xl/worksheets/sheet1.xml', $sheetXml);

        $zip->close();

        $binary = file_get_contents($tmpFile);
        @unlink($tmpFile);

        if ($binary === false) {
            throw new RuntimeException('Unable to read generated XLSX binary.');
        }

        return $binary;
    }

    /**
     * @param callable(string): int $intern
     */
    private function buildSheetXml(callable $intern): string
    {
        $colCount = count($this->columns);
        $lastCol = self::columnLetter($colCount);
        $exportedAt = $this->exportedAt ?? now()->timezone('Asia/Jakarta');
        $timestampStr = $exportedAt->format('d/m/Y H:i') . ' WIB';

        /** @var array<int, array{height:float, cells:array<int, array{type:string, value:mixed, style:int, formula?:string}>}> $gridRows */
        $gridRows = [];
        /** @var array<int, string> $merges */
        $merges = [];

        // Row 1: Title Banner
        $gridRows[1] = [
            'height' => 30.0,
            'cells'  => $this->fillMergedRow(1, $colCount, 'WMS GUDANG — ' . mb_strtoupper($this->title), self::STYLE_BANNER_TITLE, $intern),
        ];
        if ($colCount > 1) {
            $merges[] = "A1:{$lastCol}1";
        }

        // Row 2: Subtitle / WMS Identity
        $gridRows[2] = [
            'height' => 20.0,
            'cells'  => $this->fillMergedRow(2, $colCount, 'Warehouse Management System  |  ' . $this->subtitle, self::STYLE_BANNER_SUB, $intern),
        ];
        if ($colCount > 1) {
            $merges[] = "A2:{$lastCol}2";
        }

        // Row 3: Export Metadata & Active Filter
        $metaLeftText = "Tanggal Export: {$timestampStr}  |  Petugas: {$this->exportedBy}";
        $metaRightText = "Filter: {$this->filterSummary}";
        if ($colCount >= 4) {
            $splitCol = (int) ceil($colCount / 2);
            $splitLetter = self::columnLetter($splitCol);
            $nextLetter = self::columnLetter($splitCol + 1);

            $row3Cells = [];
            for ($c = 1; $c <= $colCount; $c++) {
                if ($c === 1) {
                    $row3Cells[$c] = ['type' => 's', 'value' => $intern($metaLeftText), 'style' => self::STYLE_META_LEFT];
                } elseif ($c <= $splitCol) {
                    $row3Cells[$c] = ['type' => 'blank', 'value' => null, 'style' => self::STYLE_META_LEFT];
                } elseif ($c === $splitCol + 1) {
                    $row3Cells[$c] = ['type' => 's', 'value' => $intern($metaRightText), 'style' => self::STYLE_META_RIGHT];
                } else {
                    $row3Cells[$c] = ['type' => 'blank', 'value' => null, 'style' => self::STYLE_META_RIGHT];
                }
            }
            $gridRows[3] = ['height' => 20.0, 'cells' => $row3Cells];
            if ($splitCol > 1) {
                $merges[] = "A3:{$splitLetter}3";
            }
            if ($splitCol + 1 < $colCount) {
                $merges[] = "{$nextLetter}3:{$lastCol}3";
            }
        } else {
            $gridRows[3] = [
                'height' => 20.0,
                'cells'  => $this->fillMergedRow(3, $colCount, "{$metaLeftText}  |  {$metaRightText}", self::STYLE_META_LEFT, $intern),
            ];
            if ($colCount > 1) {
                $merges[] = "A3:{$lastCol}3";
            }
        }

        $currentRow = 4;

        // Optional KPI Summary Cards (2 rows: label + value)
        if (!empty($this->summary)) {
            $gridRows[$currentRow] = ['height' => 8.0, 'cells' => []];
            $currentRow++;

            $labelRowNum = $currentRow;
            $valueRowNum = $currentRow + 1;
            $spans = $this->computeSummarySpans($colCount, count($this->summary));

            $labelCells = [];
            $valueCells = [];

            foreach ($spans as $idx => [$startCol, $endCol]) {
                $item = $this->summary[$idx] ?? null;
                $itemType = $item['type'] ?? 'number';
                $valueStyle = match ($itemType) {
                    'currency' => self::STYLE_KPI_CURRENCY,
                    'text'     => self::STYLE_KPI_TEXT,
                    default    => self::STYLE_KPI_NUMBER,
                };

                for ($c = $startCol; $c <= $endCol; $c++) {
                    if ($c === $startCol && $item !== null) {
                        $labelCells[$c] = [
                            'type'  => 's',
                            'value' => $intern((string) $item['label']),
                            'style' => self::STYLE_KPI_LABEL,
                        ];
                        $valueCells[$c] = $this->makeTypedCell($item['value'], $itemType, $valueStyle, $intern);
                    } else {
                        $labelCells[$c] = ['type' => 'blank', 'value' => null, 'style' => self::STYLE_KPI_LABEL];
                        $valueCells[$c] = ['type' => 'blank', 'value' => null, 'style' => $valueStyle];
                    }
                }

                if ($endCol > $startCol) {
                    $sL = self::columnLetter($startCol);
                    $eL = self::columnLetter($endCol);
                    $merges[] = "{$sL}{$labelRowNum}:{$eL}{$labelRowNum}";
                    $merges[] = "{$sL}{$valueRowNum}:{$eL}{$valueRowNum}";
                }
            }

            $gridRows[$labelRowNum] = ['height' => 17.0, 'cells' => $labelCells];
            $gridRows[$valueRowNum] = ['height' => 23.0, 'cells' => $valueCells];
            $currentRow += 2;
        }

        // Spacer before table header
        $gridRows[$currentRow] = ['height' => 8.0, 'cells' => []];
        $currentRow++;

        // Table Header Row
        $headerRowNum = $currentRow;
        $headerCells = [];
        $colWidths = [];

        foreach ($this->columns as $idx => $col) {
            $colNum = $idx + 1;
            $align = $this->resolveAlignment($col);
            $headerStyle = match ($align) {
                'center' => self::STYLE_TH_CENTER,
                'right'  => self::STYLE_TH_RIGHT,
                default  => self::STYLE_TH_LEFT,
            };
            $headerCells[$colNum] = [
                'type'  => 's',
                'value' => $intern($col['label']),
                'style' => $headerStyle,
            ];
            // +4 accounts for AutoFilter dropdown button in Excel header
            $colWidths[$colNum] = max($col['width'] ?? 0, mb_strlen($col['label']) + 4);
        }
        $gridRows[$headerRowNum] = ['height' => 26.0, 'cells' => $headerCells];
        $currentRow++;

        // Data Rows
        $firstDataRow = $currentRow;
        $hasSumColumn = false;
        foreach ($this->columns as $col) {
            if (!empty($col['sum'])) {
                $hasSumColumn = true;
                break;
            }
        }

        if (empty($this->rows)) {
            $gridRows[$currentRow] = [
                'height' => 28.0,
                'cells'  => $this->fillMergedRow($currentRow, $colCount, 'Tidak ada data yang sesuai dengan filter.', self::STYLE_EMPTY_ROW, $intern),
            ];
            if ($colCount > 1) {
                $merges[] = "A{$currentRow}:{$lastCol}{$currentRow}";
            }
            $lastDataRow = $currentRow;
            $currentRow++;
        } else {
            foreach ($this->rows as $rowIdx => $rowData) {
                $isOdd = ($rowIdx % 2) === 1;
                $rowCells = [];
                $maxLines = 1;

                foreach ($this->columns as $colIdx => $col) {
                    $colNum = $colIdx + 1;
                    $key = $col['key'];
                    $type = $col['type'] ?? 'text';
                    $val = $rowData[$key] ?? ($type === 'number' || $type === 'currency' || $type === 'diff' ? 0 : '-');

                    $style = $this->resolveDataStyle($col, $val, $isOdd);
                    $cell = $this->makeTypedCell($val, $type, $style, $intern);
                    $rowCells[$colNum] = $cell;

                    $displayLen = $this->estimateDisplayLength($val, $type);
                    $colWidths[$colNum] = max($colWidths[$colNum], $displayLen + 3);

                    if (!empty($col['wrap']) || str_contains((string) $val, "\n")) {
                        $lineCount = $this->estimateLineCount((string) $val, min($colWidths[$colNum], 42));
                        $maxLines = max($maxLines, $lineCount);
                    }
                }

                $rowHeight = max(20.0, min(90.0, 14.0 + ($maxLines - 1) * 14.0 + 6.0));
                $gridRows[$currentRow] = ['height' => $rowHeight, 'cells' => $rowCells];
                $currentRow++;
            }
            $lastDataRow = $currentRow - 1;
        }

        // Totals Row (when data exists & any column is marked sum => true)
        if (!empty($this->rows) && $hasSumColumn) {
            $totalRowNum = $currentRow;
            $firstSumCol = $colCount + 1;

            foreach ($this->columns as $colIdx => $col) {
                if (!empty($col['sum'])) {
                    $firstSumCol = $colIdx + 1;
                    break;
                }
            }

            $totalCells = [];
            for ($c = 1; $c <= $colCount; $c++) {
                $col = $this->columns[$c - 1];
                if ($c < $firstSumCol) {
                    $totalCells[$c] = [
                        'type'  => $c === 1 ? 's' : 'blank',
                        'value' => $c === 1 ? $intern('TOTAL') : null,
                        'style' => self::STYLE_TOTAL_LABEL,
                    ];
                } elseif (!empty($col['sum'])) {
                    $colLetter = self::columnLetter($c);
                    $key = $col['key'];
                    $type = $col['type'] ?? 'number';
                    $sumVal = 0;
                    foreach ($this->rows as $r) {
                        $sumVal += (float) ($r[$key] ?? 0);
                    }
                    $totalStyle = match ($type) {
                        'currency' => self::STYLE_TOTAL_CURR,
                        'diff'     => self::STYLE_TOTAL_DIFF,
                        default    => self::STYLE_TOTAL_NUMBER,
                    };
                    $totalCells[$c] = [
                        'type'    => 'n',
                        'value'   => $sumVal,
                        'formula' => "SUM({$colLetter}{$firstDataRow}:{$colLetter}{$lastDataRow})",
                        'style'   => $totalStyle,
                    ];
                    $colWidths[$c] = max($colWidths[$c], $this->estimateDisplayLength($sumVal, $type) + 4);
                } else {
                    $totalCells[$c] = ['type' => 'blank', 'value' => null, 'style' => self::STYLE_TOTAL_BLANK];
                }
            }

            if ($firstSumCol - 1 > 1) {
                $endLabelLetter = self::columnLetter($firstSumCol - 1);
                $merges[] = "A{$totalRowNum}:{$endLabelLetter}{$totalRowNum}";
            }

            $gridRows[$totalRowNum] = ['height' => 23.0, 'cells' => $totalCells];
            $currentRow++;
        }

        // Spacer before footer
        $gridRows[$currentRow] = ['height' => 10.0, 'cells' => []];
        $currentRow++;

        // Footer Row
        $footerRowNum = $currentRow;
        $rowCount = count($this->rows);
        $footerText = "Sistem Informasi Manajemen Gudang (WMS Gudang)  •  Dibuat pada: {$timestampStr}  •  Total Baris Data: {$rowCount}";
        $gridRows[$footerRowNum] = [
            'height' => 20.0,
            'cells'  => $this->fillMergedRow($footerRowNum, $colCount, $footerText, self::STYLE_FOOTER, $intern),
        ];
        if ($colCount > 1) {
            $merges[] = "A{$footerRowNum}:{$lastCol}{$footerRowNum}";
        }

        $lastRow = $footerRowNum;

        // Clamp column widths cleanly
        foreach ($colWidths as $colNum => $width) {
            $col = $this->columns[$colNum - 1];
            $minW = ($col['type'] ?? 'text') === 'index' ? 6 : 10;
            $maxW = !empty($col['wrap']) ? 42 : 36;
            if (!empty($col['width'])) {
                $colWidths[$colNum] = (float) $col['width'];
            } else {
                $colWidths[$colNum] = (float) max($minW, min($maxW, $width));
            }
        }

        // Build sheet1.xml via XMLWriter in strict ECMA-376 XSD order
        $xw = new XMLWriter();
        $xw->openMemory();
        $xw->startDocument('1.0', 'UTF-8', 'yes');

        $xw->startElement('worksheet');
        $xw->writeAttribute('xmlns', 'http://schemas.openxmlformats.org/spreadsheetml/2006/main');
        $xw->writeAttribute('xmlns:r', 'http://schemas.openxmlformats.org/officeDocument/2006/relationships');

        // 1. sheetPr
        $xw->startElement('sheetPr');
        $xw->startElement('pageSetUpPr');
        $xw->writeAttribute('fitToPage', '1');
        $xw->endElement();
        $xw->endElement();

        // 2. dimension
        $xw->startElement('dimension');
        $xw->writeAttribute('ref', "A1:{$lastCol}{$lastRow}");
        $xw->endElement();

        // 3. sheetViews (freeze header row)
        $xw->startElement('sheetViews');
        $xw->startElement('sheetView');
        $xw->writeAttribute('tabSelected', '1');
        $xw->writeAttribute('workbookViewId', '0');
        $xw->startElement('pane');
        $xw->writeAttribute('ySplit', (string) $headerRowNum);
        $xw->writeAttribute('topLeftCell', 'A' . ($headerRowNum + 1));
        $xw->writeAttribute('activePane', 'bottomLeft');
        $xw->writeAttribute('state', 'frozen');
        $xw->endElement();
        $xw->startElement('selection');
        $xw->writeAttribute('pane', 'bottomLeft');
        $xw->writeAttribute('activeCell', 'A' . ($headerRowNum + 1));
        $xw->writeAttribute('sqref', 'A' . ($headerRowNum + 1));
        $xw->endElement();
        $xw->endElement();
        $xw->endElement();

        // 4. sheetFormatPr
        $xw->startElement('sheetFormatPr');
        $xw->writeAttribute('defaultRowHeight', '20');
        $xw->endElement();

        // 5. cols
        $xw->startElement('cols');
        foreach ($colWidths as $colNum => $width) {
            $xw->startElement('col');
            $xw->writeAttribute('min', (string) $colNum);
            $xw->writeAttribute('max', (string) $colNum);
            $xw->writeAttribute('width', number_format($width, 2, '.', ''));
            $xw->writeAttribute('customWidth', '1');
            $xw->endElement();
        }
        $xw->endElement();

        // 6. sheetData
        $xw->startElement('sheetData');
        ksort($gridRows);
        foreach ($gridRows as $rNum => $rDef) {
            $xw->startElement('row');
            $xw->writeAttribute('r', (string) $rNum);
            $xw->writeAttribute('ht', number_format($rDef['height'], 2, '.', ''));
            $xw->writeAttribute('customHeight', '1');

            ksort($rDef['cells']);
            foreach ($rDef['cells'] as $cNum => $cell) {
                $ref = self::columnLetter($cNum) . $rNum;
                $xw->startElement('c');
                $xw->writeAttribute('r', $ref);
                $xw->writeAttribute('s', (string) $cell['style']);

                if ($cell['type'] === 's') {
                    $xw->writeAttribute('t', 's');
                    $xw->writeElement('v', (string) $cell['value']);
                } elseif ($cell['type'] === 'n') {
                    if (isset($cell['formula'])) {
                        $xw->writeElement('f', $cell['formula']);
                    }
                    $xw->writeElement('v', (string) $cell['value']);
                }
                $xw->endElement();
            }

            $xw->endElement();
        }
        $xw->endElement();

        // 7. autoFilter (must follow sheetData and precede mergeCells)
        $filterEndRow = !empty($this->rows) ? $lastDataRow : $headerRowNum;
        $xw->startElement('autoFilter');
        $xw->writeAttribute('ref', "A{$headerRowNum}:{$lastCol}{$filterEndRow}");
        $xw->endElement();

        // 8. mergeCells
        if (!empty($merges)) {
            $xw->startElement('mergeCells');
            $xw->writeAttribute('count', (string) count($merges));
            foreach ($merges as $mergeRef) {
                $xw->startElement('mergeCell');
                $xw->writeAttribute('ref', $mergeRef);
                $xw->endElement();
            }
            $xw->endElement();
        }

        // 9. pageMargins
        $xw->startElement('pageMargins');
        $xw->writeAttribute('left', '0.4');
        $xw->writeAttribute('right', '0.4');
        $xw->writeAttribute('top', '0.6');
        $xw->writeAttribute('bottom', '0.6');
        $xw->writeAttribute('header', '0.3');
        $xw->writeAttribute('footer', '0.3');
        $xw->endElement();

        // 10. pageSetup
        $xw->startElement('pageSetup');
        $xw->writeAttribute('paperSize', '9'); // A4
        $xw->writeAttribute('orientation', $colCount > 7 ? 'landscape' : 'portrait');
        $xw->writeAttribute('fitToWidth', '1');
        $xw->writeAttribute('fitToHeight', '0');
        $xw->endElement();

        // 11. headerFooter
        $xw->startElement('headerFooter');
        $xw->writeElement('oddHeader', '&L&B' . $this->title . '&R&8WMS Gudang');
        $xw->writeElement('oddFooter', '&L&8Dicetak: ' . $timestampStr . '&R&8Halaman &P dari &N');
        $xw->endElement();

        $xw->endElement(); // worksheet
        $xw->endDocument();

        return $xw->outputMemory();
    }

    /**
     * @param callable(string): int $intern
     * @return array<int, array{type:string, value:mixed, style:int}>
     */
    private function fillMergedRow(int $rowNum, int $colCount, string $text, int $style, callable $intern): array
    {
        $cells = [];
        for ($c = 1; $c <= $colCount; $c++) {
            $cells[$c] = $c === 1
                ? ['type' => 's', 'value' => $intern($text), 'style' => $style]
                : ['type' => 'blank', 'value' => null, 'style' => $style];
        }

        return $cells;
    }

    /**
     * Distribute summary cards evenly across the table width.
     *
     * @return array<int, array{0:int, 1:int}>
     */
    private function computeSummarySpans(int $colCount, int $itemCount): array
    {
        $visibleCount = min($colCount, $itemCount);
        $base = intdiv($colCount, $visibleCount);
        $remainder = $colCount % $visibleCount;

        $spans = [];
        $cursor = 1;
        for ($i = 0; $i < $visibleCount; $i++) {
            $span = $base + ($i < $remainder ? 1 : 0);
            $spans[] = [$cursor, $cursor + $span - 1];
            $cursor += $span;
        }

        return $spans;
    }

    /**
     * @param callable(string): int $intern
     * @return array{type:string, value:mixed, style:int}
     */
    private function makeTypedCell(mixed $val, string $type, int $style, callable $intern): array
    {
        if (in_array($type, ['index', 'number', 'currency', 'diff'], true) && is_numeric($val)) {
            $numVal = $type === 'currency' ? round((float) $val, 2) : (int) round((float) $val);

            return ['type' => 'n', 'value' => $numVal, 'style' => $style];
        }

        return ['type' => 's', 'value' => $intern((string) ($val ?? '-')), 'style' => $style];
    }

    /**
     * @param array{key:string, label:string, type?:string, align?:string, width?:int, sum?:bool, wrap?:bool} $col
     */
    private function resolveAlignment(array $col): string
    {
        if (!empty($col['align'])) {
            return $col['align'];
        }

        return match ($col['type'] ?? 'text') {
            'index', 'code', 'date', 'status' => 'center',
            'number', 'currency', 'diff'      => 'right',
            default                           => 'left',
        };
    }

    /**
     * @param array{key:string, label:string, type?:string, align?:string, width?:int, sum?:bool, wrap?:bool} $col
     */
    private function resolveDataStyle(array $col, mixed $val, bool $isOdd): int
    {
        $type = $col['type'] ?? 'text';

        if ($type === 'status') {
            $normalized = mb_strtolower(trim((string) $val));
            if (
                str_contains($normalized, 'aman')
                || (str_contains($normalized, 'aktif') && !str_contains($normalized, 'nonaktif'))
                || str_contains($normalized, 'retur penjualan')
                || str_contains($normalized, 'sesuai')
            ) {
                return self::STYLE_STATUS_SAFE;
            }
            if (str_contains($normalized, 'menipis') || str_contains($normalized, 'peringatan')) {
                return self::STYLE_STATUS_WARN;
            }
            if (str_contains($normalized, 'habis') || str_contains($normalized, 'nonaktif') || str_contains($normalized, 'retur supplier')) {
                return self::STYLE_STATUS_DANGER;
            }

            return self::STYLE_STATUS_INFO;
        }

        $align = $this->resolveAlignment($col);

        return match ($type) {
            'index'    => $isOdd ? self::STYLE_ODD_CENTER : self::STYLE_EVEN_CENTER,
            'code'     => $isOdd ? self::STYLE_ODD_CODE : self::STYLE_EVEN_CODE,
            'date'     => $isOdd ? self::STYLE_ODD_CENTER : self::STYLE_EVEN_CENTER,
            'number'   => $isOdd ? self::STYLE_ODD_NUMBER : self::STYLE_EVEN_NUMBER,
            'currency' => $isOdd ? self::STYLE_ODD_CURRENCY : self::STYLE_EVEN_CURRENCY,
            'diff'     => $isOdd ? self::STYLE_ODD_DIFF : self::STYLE_EVEN_DIFF,
            default    => match ($align) {
                'center' => $isOdd ? self::STYLE_ODD_CENTER : self::STYLE_EVEN_CENTER,
                'right'  => $isOdd ? self::STYLE_ODD_NUMBER : self::STYLE_EVEN_NUMBER,
                default  => $isOdd ? self::STYLE_ODD_TEXT : self::STYLE_EVEN_TEXT,
            },
        };
    }

    private function estimateDisplayLength(mixed $val, string $type): int
    {
        if (in_array($type, ['number', 'currency', 'diff'], true) && is_numeric($val)) {
            $formatted = number_format(abs((float) $val), 0, ',', '.');
            if ($type === 'currency') {
                return mb_strlen('Rp ' . $formatted) + ((float) $val < 0 ? 1 : 0);
            }
            if ($type === 'diff') {
                return mb_strlen('+' . $formatted);
            }

            return mb_strlen($formatted) + ((float) $val < 0 ? 1 : 0);
        }

        $lines = explode("\n", (string) $val);
        $max = 0;
        foreach ($lines as $line) {
            $max = max($max, mb_strlen($line));
        }

        return $max;
    }

    private function estimateLineCount(string $text, int $colWidth): int
    {
        $colWidth = max(12, $colWidth);
        $lines = 0;
        foreach (explode("\n", $text) as $segment) {
            $lines += max(1, (int) ceil(max(1, mb_strlen($segment)) / ($colWidth - 2)));
        }

        return $lines;
    }

    private function sanitizeSheetName(string $name): string
    {
        $clean = preg_replace('/[\\\\\/\?\*\[\]\:]/', '', $name) ?? 'Laporan';
        $clean = trim($clean);
        if ($clean === '') {
            $clean = 'Laporan';
        }

        return mb_substr($clean, 0, 31);
    }

    public static function columnLetter(int $index): string
    {
        $letter = '';
        while ($index > 0) {
            $mod = ($index - 1) % 26;
            $letter = chr(65 + $mod) . $letter;
            $index = intdiv($index - 1, 26);
        }

        return $letter;
    }

    /**
     * @param array<int, string> $strings
     */
    private function buildSharedStringsXml(array $strings): string
    {
        $xw = new XMLWriter();
        $xw->openMemory();
        $xw->startDocument('1.0', 'UTF-8', 'yes');
        $xw->startElement('sst');
        $xw->writeAttribute('xmlns', 'http://schemas.openxmlformats.org/spreadsheetml/2006/main');
        $xw->writeAttribute('count', (string) count($strings));
        $xw->writeAttribute('uniqueCount', (string) count($strings));

        foreach ($strings as $str) {
            $xw->startElement('si');
            $xw->startElement('t');
            if ($str !== trim($str) || str_contains($str, "\n")) {
                $xw->writeAttribute('xml:space', 'preserve');
            }
            $xw->text($str);
            $xw->endElement();
            $xw->endElement();
        }

        $xw->endElement();
        $xw->endDocument();

        return $xw->outputMemory();
    }

    private function buildStylesXml(): string
    {
        // Theme palette: Navy (#0F172A, #1E3A8A) & Royal Blue (#1D4ED8, #DBEAFE, #EFF6FF)
        $xml = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<styleSheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
            . '<numFmts count="3">'
            .   '<numFmt numFmtId="164" formatCode="#,##0"/>'
            .   '<numFmt numFmtId="165" formatCode="&quot;Rp &quot;#,##0"/>'
            .   '<numFmt numFmtId="166" formatCode="+#,##0;-#,##0;0"/>'
            . '</numFmts>'
            . '<fonts count="13">'
            // 0: default body
            .   '<font><sz val="10"/><color rgb="FF0F172A"/><name val="Calibri"/></font>'
            // 1: title banner
            .   '<font><b/><sz val="15"/><color rgb="FFFFFFFF"/><name val="Calibri"/></font>'
            // 2: subtitle banner
            .   '<font><sz val="10"/><color rgb="FFDBEAFE"/><name val="Calibri"/></font>'
            // 3: metadata
            .   '<font><sz val="9"/><color rgb="FF1E293B"/><name val="Calibri"/></font>'
            // 4: KPI label
            .   '<font><b/><sz val="8"/><color rgb="FF1E3A8A"/><name val="Calibri"/></font>'
            // 5: KPI value
            .   '<font><b/><sz val="11"/><color rgb="FF0F172A"/><name val="Calibri"/></font>'
            // 6: table header
            .   '<font><b/><sz val="10"/><color rgb="FFFFFFFF"/><name val="Calibri"/></font>'
            // 7: code bold navy
            .   '<font><b/><sz val="10"/><color rgb="FF1E3A8A"/><name val="Calibri"/></font>'
            // 8: total row
            .   '<font><b/><sz val="10"/><color rgb="FF0F172A"/><name val="Calibri"/></font>'
            // 9: status safe (emerald)
            .   '<font><b/><sz val="9"/><color rgb="FF166534"/><name val="Calibri"/></font>'
            // 10: status warn (amber)
            .   '<font><b/><sz val="9"/><color rgb="FF92400E"/><name val="Calibri"/></font>'
            // 11: status danger (rose)
            .   '<font><b/><sz val="9"/><color rgb="FF991B1B"/><name val="Calibri"/></font>'
            // 12: footer / empty muted
            .   '<font><i/><sz val="9"/><color rgb="FF475569"/><name val="Calibri"/></font>'
            . '</fonts>'
            . '<fills count="13">'
            // 0 & 1 reserved by Excel
            .   '<fill><patternFill patternType="none"/></fill>'
            .   '<fill><patternFill patternType="gray125"/></fill>'
            // 2: Deep Navy #0F172A
            .   '<fill><patternFill patternType="solid"><fgColor rgb="FF0F172A"/></patternFill></fill>'
            // 3: Royal Navy #1E3A8A
            .   '<fill><patternFill patternType="solid"><fgColor rgb="FF1E3A8A"/></patternFill></fill>'
            // 4: Ice Blue #EFF6FF
            .   '<fill><patternFill patternType="solid"><fgColor rgb="FFEFF6FF"/></patternFill></fill>'
            // 5: Soft Blue #DBEAFE
            .   '<fill><patternFill patternType="solid"><fgColor rgb="FFDBEAFE"/></patternFill></fill>'
            // 6: White #FFFFFF
            .   '<fill><patternFill patternType="solid"><fgColor rgb="FFFFFFFF"/></patternFill></fill>'
            // 7: Zebra Slate #F8FAFC
            .   '<fill><patternFill patternType="solid"><fgColor rgb="FFF8FAFC"/></patternFill></fill>'
            // 8: Status Safe #DCFCE7
            .   '<fill><patternFill patternType="solid"><fgColor rgb="FFDCFCE7"/></patternFill></fill>'
            // 9: Status Warn #FEF3C7
            .   '<fill><patternFill patternType="solid"><fgColor rgb="FFFEF3C7"/></patternFill></fill>'
            // 10: Status Danger #FEE2E2
            .   '<fill><patternFill patternType="solid"><fgColor rgb="FFFEE2E2"/></patternFill></fill>'
            // 11: Status Info #E0F2FE
            .   '<fill><patternFill patternType="solid"><fgColor rgb="FFE0F2FE"/></patternFill></fill>'
            // 12: Footer Slate #F1F5F9
            .   '<fill><patternFill patternType="solid"><fgColor rgb="FFF1F5F9"/></patternFill></fill>'
            . '</fills>'
            . '<borders count="6">'
            // 0: none
            .   '<border><left/><right/><top/><bottom/><diagonal/></border>'
            // 1: thin table cell border
            .   '<border><left style="thin"><color rgb="FFCBD5E1"/></left><right style="thin"><color rgb="FFCBD5E1"/></right><top style="thin"><color rgb="FFCBD5E1"/></top><bottom style="thin"><color rgb="FFCBD5E1"/></bottom><diagonal/></border>'
            // 2: header cell border
            .   '<border><left style="thin"><color rgb="FF2563EB"/></left><right style="thin"><color rgb="FF2563EB"/></right><top style="thin"><color rgb="FF0F172A"/></top><bottom style="medium"><color rgb="FF0F172A"/></bottom><diagonal/></border>'
            // 3: KPI card border
            .   '<border><left style="thin"><color rgb="FF93C5FD"/></left><right style="thin"><color rgb="FF93C5FD"/></right><top style="thin"><color rgb="FF93C5FD"/></top><bottom style="thin"><color rgb="FF93C5FD"/></bottom><diagonal/></border>'
            // 4: total row border
            .   '<border><left style="thin"><color rgb="FF93C5FD"/></left><right style="thin"><color rgb="FF93C5FD"/></right><top style="medium"><color rgb="FF1E3A8A"/></top><bottom style="double"><color rgb="FF1E3A8A"/></bottom><diagonal/></border>'
            // 5: footer top border
            .   '<border><left/><right/><top style="thin"><color rgb="FFCBD5E1"/></top><bottom style="thin"><color rgb="FFCBD5E1"/></bottom><diagonal/></border>'
            . '</borders>'
            . '<cellStyleXfs count="1">'
            .   '<xf numFmtId="0" fontId="0" fillId="0" borderId="0"/>'
            . '</cellStyleXfs>'
            . '<cellXfs count="35">'
            // 0: DEFAULT
            .   '<xf numFmtId="0" fontId="0" fillId="0" borderId="0" xfId="0"/>'
            // 1: BANNER_TITLE
            .   '<xf numFmtId="0" fontId="1" fillId="2" borderId="0" xfId="0" applyFont="1" applyFill="1" applyAlignment="1"><alignment horizontal="left" vertical="center" indent="1"/></xf>'
            // 2: BANNER_SUB
            .   '<xf numFmtId="0" fontId="2" fillId="3" borderId="0" xfId="0" applyFont="1" applyFill="1" applyAlignment="1"><alignment horizontal="left" vertical="center" indent="1"/></xf>'
            // 3: META_LEFT
            .   '<xf numFmtId="0" fontId="3" fillId="4" borderId="3" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="left" vertical="center" indent="1"/></xf>'
            // 4: META_RIGHT
            .   '<xf numFmtId="0" fontId="3" fillId="4" borderId="3" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="right" vertical="center"/></xf>'
            // 5: KPI_LABEL
            .   '<xf numFmtId="0" fontId="4" fillId="5" borderId="3" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="center" vertical="center"/></xf>'
            // 6: KPI_TEXT
            .   '<xf numFmtId="0" fontId="5" fillId="6" borderId="3" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="center" vertical="center"/></xf>'
            // 7: KPI_NUMBER
            .   '<xf numFmtId="164" fontId="5" fillId="6" borderId="3" xfId="0" applyNumberFormat="1" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="center" vertical="center"/></xf>'
            // 8: KPI_CURRENCY
            .   '<xf numFmtId="165" fontId="5" fillId="6" borderId="3" xfId="0" applyNumberFormat="1" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="center" vertical="center"/></xf>'
            // 9: TH_LEFT
            .   '<xf numFmtId="0" fontId="6" fillId="3" borderId="2" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="left" vertical="center" wrapText="1"/></xf>'
            // 10: TH_CENTER
            .   '<xf numFmtId="0" fontId="6" fillId="3" borderId="2" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="center" vertical="center" wrapText="1"/></xf>'
            // 11: TH_RIGHT
            .   '<xf numFmtId="0" fontId="6" fillId="3" borderId="2" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="right" vertical="center" wrapText="1"/></xf>'
            // 12..17: EVEN ROW (White #FFFFFF)
            .   '<xf numFmtId="0" fontId="0" fillId="6" borderId="1" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="left" vertical="center" wrapText="1"/></xf>'
            .   '<xf numFmtId="0" fontId="0" fillId="6" borderId="1" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="center" vertical="center" wrapText="1"/></xf>'
            .   '<xf numFmtId="0" fontId="7" fillId="6" borderId="1" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="center" vertical="center"/></xf>'
            .   '<xf numFmtId="164" fontId="0" fillId="6" borderId="1" xfId="0" applyNumberFormat="1" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="right" vertical="center"/></xf>'
            .   '<xf numFmtId="165" fontId="0" fillId="6" borderId="1" xfId="0" applyNumberFormat="1" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="right" vertical="center"/></xf>'
            .   '<xf numFmtId="166" fontId="0" fillId="6" borderId="1" xfId="0" applyNumberFormat="1" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="right" vertical="center"/></xf>'
            // 18..23: ODD ROW (Zebra #F8FAFC)
            .   '<xf numFmtId="0" fontId="0" fillId="7" borderId="1" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="left" vertical="center" wrapText="1"/></xf>'
            .   '<xf numFmtId="0" fontId="0" fillId="7" borderId="1" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="center" vertical="center" wrapText="1"/></xf>'
            .   '<xf numFmtId="0" fontId="7" fillId="7" borderId="1" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="center" vertical="center"/></xf>'
            .   '<xf numFmtId="164" fontId="0" fillId="7" borderId="1" xfId="0" applyNumberFormat="1" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="right" vertical="center"/></xf>'
            .   '<xf numFmtId="165" fontId="0" fillId="7" borderId="1" xfId="0" applyNumberFormat="1" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="right" vertical="center"/></xf>'
            .   '<xf numFmtId="166" fontId="0" fillId="7" borderId="1" xfId="0" applyNumberFormat="1" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="right" vertical="center"/></xf>'
            // 24..27: STATUS BADGE CELLS
            .   '<xf numFmtId="0" fontId="9" fillId="8" borderId="1" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="center" vertical="center"/></xf>'
            .   '<xf numFmtId="0" fontId="10" fillId="9" borderId="1" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="center" vertical="center"/></xf>'
            .   '<xf numFmtId="0" fontId="11" fillId="10" borderId="1" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="center" vertical="center"/></xf>'
            .   '<xf numFmtId="0" fontId="7" fillId="11" borderId="1" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="center" vertical="center"/></xf>'
            // 28..32: TOTAL ROW
            .   '<xf numFmtId="0" fontId="8" fillId="5" borderId="4" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="right" vertical="center"/></xf>'
            .   '<xf numFmtId="164" fontId="8" fillId="5" borderId="4" xfId="0" applyNumberFormat="1" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="right" vertical="center"/></xf>'
            .   '<xf numFmtId="165" fontId="8" fillId="5" borderId="4" xfId="0" applyNumberFormat="1" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="right" vertical="center"/></xf>'
            .   '<xf numFmtId="166" fontId="8" fillId="5" borderId="4" xfId="0" applyNumberFormat="1" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="right" vertical="center"/></xf>'
            .   '<xf numFmtId="0" fontId="8" fillId="5" borderId="4" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="center" vertical="center"/></xf>'
            // 33: EMPTY ROW
            .   '<xf numFmtId="0" fontId="12" fillId="6" borderId="1" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="center" vertical="center"/></xf>'
            // 34: FOOTER
            .   '<xf numFmtId="0" fontId="12" fillId="12" borderId="5" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="left" vertical="center" indent="1"/></xf>'
            . '</cellXfs>'
            . '</styleSheet>';

        return $xml;
    }

    private function buildContentTypesXml(): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">'
            . '<Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/>'
            . '<Default Extension="xml" ContentType="application/xml"/>'
            . '<Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/>'
            . '<Override PartName="/xl/worksheets/sheet1.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/>'
            . '<Override PartName="/xl/styles.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.styles+xml"/>'
            . '<Override PartName="/xl/sharedStrings.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sharedStrings+xml"/>'
            . '<Override PartName="/docProps/core.xml" ContentType="application/vnd.openxmlformats-package.core-properties+xml"/>'
            . '<Override PartName="/docProps/app.xml" ContentType="application/vnd.openxmlformats-officedocument.extended-properties+xml"/>'
            . '</Types>';
    }

    private function buildRootRelsXml(): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
            . '<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/>'
            . '<Relationship Id="rId2" Type="http://schemas.openxmlformats.org/package/2006/relationships/metadata/core-properties" Target="docProps/core.xml"/>'
            . '<Relationship Id="rId3" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/extended-properties" Target="docProps/app.xml"/>'
            . '</Relationships>';
    }

    private function buildWorkbookXml(): string
    {
        $xw = new XMLWriter();
        $xw->openMemory();
        $xw->startDocument('1.0', 'UTF-8', 'yes');
        $xw->startElement('workbook');
        $xw->writeAttribute('xmlns', 'http://schemas.openxmlformats.org/spreadsheetml/2006/main');
        $xw->writeAttribute('xmlns:r', 'http://schemas.openxmlformats.org/officeDocument/2006/relationships');
        $xw->startElement('sheets');
        $xw->startElement('sheet');
        $xw->writeAttribute('name', $this->sheetName);
        $xw->writeAttribute('sheetId', '1');
        $xw->writeAttribute('r:id', 'rId1');
        $xw->endElement();
        $xw->endElement();
        $xw->endElement();
        $xw->endDocument();

        return $xw->outputMemory();
    }

    private function buildWorkbookRelsXml(): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
            . '<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet1.xml"/>'
            . '<Relationship Id="rId2" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/styles" Target="styles.xml"/>'
            . '<Relationship Id="rId3" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/sharedStrings" Target="sharedStrings.xml"/>'
            . '</Relationships>';
    }

    private function buildCorePropsXml(): string
    {
        $isoTime = ($this->exportedAt ?? now()->timezone('Asia/Jakarta'))->toIso8601ZuluString();
        $xw = new XMLWriter();
        $xw->openMemory();
        $xw->startDocument('1.0', 'UTF-8', 'yes');
        $xw->startElement('cp:coreProperties');
        $xw->writeAttribute('xmlns:cp', 'http://schemas.openxmlformats.org/package/2006/metadata/core-properties');
        $xw->writeAttribute('xmlns:dc', 'http://purl.org/dc/elements/1.1/');
        $xw->writeAttribute('xmlns:dcterms', 'http://purl.org/dc/terms/');
        $xw->writeAttribute('xmlns:xsi', 'http://www.w3.org/2001/XMLSchema-instance');
        $xw->writeElement('dc:title', $this->title);
        $xw->writeElement('dc:creator', $this->exportedBy);
        $xw->writeElement('cp:lastModifiedBy', $this->exportedBy);
        $xw->startElement('dcterms:created');
        $xw->writeAttribute('xsi:type', 'dcterms:W3CDTF');
        $xw->text($isoTime);
        $xw->endElement();
        $xw->startElement('dcterms:modified');
        $xw->writeAttribute('xsi:type', 'dcterms:W3CDTF');
        $xw->text($isoTime);
        $xw->endElement();
        $xw->endElement();
        $xw->endDocument();

        return $xw->outputMemory();
    }

    private function buildAppPropsXml(): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<Properties xmlns="http://schemas.openxmlformats.org/officeDocument/2006/extended-properties"'
            . ' xmlns:vt="http://schemas.openxmlformats.org/officeDocument/2006/docPropsVTypes">'
            . '<Application>WMS Gudang</Application>'
            . '</Properties>';
    }
}
