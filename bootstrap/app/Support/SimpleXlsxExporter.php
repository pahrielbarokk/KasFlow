<?php

namespace App\Support;

use Illuminate\Support\Str;
use RuntimeException;
use ZipArchive;

class SimpleXlsxExporter
{
    /**
     * Membuat workbook OOXML (.xlsx) satu lembar di memori dan mengembalikan konten binernya.
     *
     * @param  array<int, string>  $headings
     * @param  array<int, array<int, string|int|float|null>>  $rows
     * @param  array{
     *     title?: string,
     *     subtitle?: string,
     *     columnWidths?: array<int, float>,
     *     numberColumns?: array<int, int>,
     *     summaryRow?: array<int, string|int|float|null>
     * }  $options
     */
    public function generate(string $sheetName, array $headings, array $rows, array $options = []): string
    {
        return $this->generateSheets([
            [
                'name' => $sheetName,
                'headings' => $headings,
                'rows' => $rows,
                'options' => $options,
            ],
        ]);
    }

    /**
     * Membuat workbook OOXML (.xlsx) beberapa lembar di memori dan mengembalikan konten binernya.
     *
     * @param  array<int, array{
     *     name: string,
     *     headings: array<int, string>,
     *     rows: array<int, array<int, string|int|float|null>>,
     *     options?: array<string, mixed>
     * }>  $sheets
     */
    public function generateSheets(array $sheets): string
    {
        if ($sheets === []) {
            throw new RuntimeException('Minimal satu sheet diperlukan untuk export Excel.');
        }

        $tempPath = tempnam(sys_get_temp_dir(), 'kasflow_xlsx_');
        if ($tempPath === false) {
            throw new RuntimeException('Gagal membuat file sementara untuk export Excel.');
        }

        $zip = new ZipArchive;
        if ($zip->open($tempPath, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
            @unlink($tempPath);
            throw new RuntimeException('Gagal membuka arsip XLSX.');
        }

        try {
            // Normalisasi nama dan setiap lembar menjadi XML sebelum dimasukkan ke arsip ZIP.
            $normalizedSheets = $this->normalizeSheetNames($sheets);
            $sharedStrings = [];
            $sharedStringMap = [];
            $sharedStringRefCount = 0;

            $sheetXmlList = [];
            foreach ($normalizedSheets as $index => $sheet) {
                $sheetXmlList[] = $this->sheetXml(
                    $sheet['headings'],
                    $sheet['rows'],
                    $sheet['options'] ?? [],
                    $index === 0,
                    $sharedStrings,
                    $sharedStringMap,
                    $sharedStringRefCount
                );
            }

            $zip->addFromString('[Content_Types].xml', $this->contentTypesXml(count($normalizedSheets)));
            $zip->addFromString('_rels/.rels', $this->rootRelsXml());
            $zip->addFromString('xl/_rels/workbook.xml.rels', $this->workbookRelsXml(count($normalizedSheets)));
            $zip->addFromString('xl/workbook.xml', $this->workbookXml($normalizedSheets));
            $zip->addFromString('xl/styles.xml', $this->stylesXml());
            $zip->addFromString('xl/sharedStrings.xml', $this->sharedStringsXml($sharedStrings, $sharedStringRefCount));

            foreach ($sheetXmlList as $index => $sheetXml) {
                $zip->addFromString('xl/worksheets/sheet'.($index + 1).'.xml', $sheetXml);
            }

            $zip->close();

            $binary = file_get_contents($tempPath);
            if ($binary === false) {
                throw new RuntimeException('Gagal membaca hasil export Excel.');
            }

            return $binary;
        } finally {
            @unlink($tempPath);
        }
    }

    /**
     * Memastikan nama lembar sesuai batas Excel dan tidak duplikat dalam satu workbook.
     *
     * @param  array<int, array<string, mixed>>  $sheets
     * @return array<int, array<string, mixed>>
     */
    private function normalizeSheetNames(array $sheets): array
    {
        $used = [];
        foreach ($sheets as $index => $sheet) {
            $base = $this->sanitizeSheetName((string) ($sheet['name'] ?? 'Sheet'.($index + 1)));
            $candidate = $base;
            $suffix = 2;
            while (in_array(mb_strtolower($candidate), $used, true)) {
                $suffixText = ' '.$suffix;
                $candidate = Str::limit($base, 31 - strlen($suffixText), '').$suffixText;
                $suffix++;
            }
            $used[] = mb_strtolower($candidate);
            $sheets[$index]['name'] = $candidate;
        }

        return $sheets;
    }

    /** Mengganti karakter terlarang dan membatasi nama lembar sesuai aturan Excel. */
    private function sanitizeSheetName(string $name): string
    {
        $cleaned = preg_replace('/[\\\\\/\?\*\[\]:]/', '-', trim($name)) ?: 'Data';

        return Str::limit($cleaned, 31, '');
    }

    /** Menghapus karakter XML yang tidak valid dan memastikan teks menjadi UTF-8. */
    private function cleanXmlString(string $value): string
    {
        $utf8 = mb_scrub($value, 'UTF-8');

        return preg_replace(
            '/[^\x{0009}\x{000A}\x{000D}\x{0020}-\x{D7FF}\x{E000}-\x{FFFD}\x{10000}-\x{10FFFF}]+/u',
            '',
            $utf8
        ) ?? '';
    }

    /** Meng-escape karakter khusus agar teks aman dimasukkan ke elemen XML. */
    private function escapeXml(string $value): string
    {
        return htmlspecialchars($this->cleanXmlString($value), ENT_XML1 | ENT_QUOTES, 'UTF-8');
    }

    /** Mengubah nomor kolom satu-basis menjadi huruf kolom Excel, misalnya 27 menjadi AA. */
    private function columnLetter(int $index): string
    {
        $letter = '';
        while ($index > 0) {
            $remainder = ($index - 1) % 26;
            $letter = chr(65 + $remainder).$letter;
            $index = intdiv($index - 1, 26);
        }

        return $letter;
    }

    /**
     * Mendaftarkan teks pada tabel string bersama dan membentuk simpul XML untuk sel.
     *
     * @param  array<int, string>  $sharedStrings
     * @param  array<string, int>  $sharedStringMap
     */
    private function stringCell(
        string $ref,
        string $value,
        int $styleIndex,
        array &$sharedStrings,
        array &$sharedStringMap,
        int &$sharedStringRefCount
    ): string {
        $cleaned = $this->cleanXmlString($value);
        if ($cleaned === '') {
            return sprintf('<c r="%s" s="%d"/>', $ref, $styleIndex);
        }

        if (! array_key_exists($cleaned, $sharedStringMap)) {
            $sharedStringMap[$cleaned] = count($sharedStrings);
            $sharedStrings[] = $cleaned;
        }

        $sharedStringRefCount++;

        return sprintf('<c r="%s" s="%d" t="s"><v>%d</v></c>', $ref, $styleIndex, $sharedStringMap[$cleaned]);
    }

    /** Membentuk simpul XML untuk nilai numerik agar Excel mengenalinya sebagai angka. */
    private function numberCell(string $ref, int|float $value, int $styleIndex): string
    {
        return sprintf('<c r="%s" s="%d"><v>%s</v></c>', $ref, $styleIndex, (string) $value);
    }

    /**
     * Menyusun keseluruhan XML worksheet beserta gaya, lebar kolom, dan baris datanya.
     *
     * @param  array<int, string>  $headings
     * @param  array<int, array<int, string|int|float|null>>  $rows
     * @param  array<string, mixed>  $options
     * @param  array<int, string>  $sharedStrings
     * @param  array<string, int>  $sharedStringMap
     */
    private function sheetXml(
        array $headings,
        array $rows,
        array $options,
        bool $isSelected,
        array &$sharedStrings,
        array &$sharedStringMap,
        int &$sharedStringRefCount
    ): string {
        // Bentuk baris judul, kepala tabel, data, dan ringkasan menjadi isi worksheet.
        $columnCount = count($headings);
        $numberColumns = array_flip($options['numberColumns'] ?? []);
        $columnWidths = $options['columnWidths'] ?? [];

        $colsXml = '';
        if ($columnCount > 0) {
            $cols = [];
            for ($i = 0; $i < $columnCount; $i++) {
                $width = $columnWidths[$i] ?? 18;
                $colNum = $i + 1;
                $cols[] = sprintf('<col min="%d" max="%d" width="%s" customWidth="1"/>', $colNum, $colNum, $width);
            }
            $colsXml = '<cols>'.implode('', $cols).'</cols>';
        }

        $sheetRows = [];
        $rowNumber = 1;

        if (! empty($options['title'])) {
            $sheetRows[] = '<row r="'.$rowNumber.'" ht="24" customHeight="1">'
                .$this->stringCell('A'.$rowNumber, (string) $options['title'], 1, $sharedStrings, $sharedStringMap, $sharedStringRefCount)
                .'</row>';
            $rowNumber++;
        }

        if (! empty($options['subtitle'])) {
            $sheetRows[] = '<row r="'.$rowNumber.'">'
                .$this->stringCell('A'.$rowNumber, (string) $options['subtitle'], 2, $sharedStrings, $sharedStringMap, $sharedStringRefCount)
                .'</row>';
            $rowNumber++;
        }

        if ($rowNumber > 1) {
            $rowNumber++; // Blank spacer row before table header.
        }

        $headerCells = [];
        foreach ($headings as $colIndex => $heading) {
            $ref = $this->columnLetter($colIndex + 1).$rowNumber;
            $headerCells[] = $this->stringCell($ref, (string) $heading, 3, $sharedStrings, $sharedStringMap, $sharedStringRefCount);
        }
        $sheetRows[] = '<row r="'.$rowNumber.'" ht="22" customHeight="1">'.implode('', $headerCells).'</row>';
        $lastRow = $rowNumber;
        $rowNumber++;

        foreach ($rows as $row) {
            $cells = [];
            for ($colIndex = 0; $colIndex < $columnCount; $colIndex++) {
                $ref = $this->columnLetter($colIndex + 1).$rowNumber;
                $value = $row[$colIndex] ?? '';

                if (is_int($value) || is_float($value)) {
                    $style = isset($numberColumns[$colIndex]) ? 5 : 4;
                    $cells[] = $this->numberCell($ref, $value, $style);
                } else {
                    $cells[] = $this->stringCell($ref, (string) $value, 4, $sharedStrings, $sharedStringMap, $sharedStringRefCount);
                }
            }
            $sheetRows[] = '<row r="'.$rowNumber.'">'.implode('', $cells).'</row>';
            $lastRow = $rowNumber;
            $rowNumber++;
        }

        if (! empty($options['summaryRow']) && is_array($options['summaryRow'])) {
            $cells = [];
            for ($colIndex = 0; $colIndex < $columnCount; $colIndex++) {
                $ref = $this->columnLetter($colIndex + 1).$rowNumber;
                $value = $options['summaryRow'][$colIndex] ?? '';
                if (is_int($value) || is_float($value)) {
                    $cells[] = $this->numberCell($ref, $value, 7);
                } else {
                    $cells[] = $this->stringCell($ref, (string) $value, 6, $sharedStrings, $sharedStringMap, $sharedStringRefCount);
                }
            }
            $sheetRows[] = '<row r="'.$rowNumber.'" ht="20" customHeight="1">'.implode('', $cells).'</row>';
            $lastRow = $rowNumber;
        }

        $lastCol = $this->columnLetter(max(1, $columnCount));
        $sheetViewTag = $isSelected
            ? '<sheetView tabSelected="1" workbookViewId="0"/>'
            : '<sheetView workbookViewId="0"/>';

        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" '
            .'xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">'
            .'<dimension ref="A1:'.$lastCol.$lastRow.'"/>'
            .'<sheetViews>'.$sheetViewTag.'</sheetViews>'
            .'<sheetFormatPr defaultRowHeight="15"/>'
            .$colsXml
            .'<sheetData>'.implode('', $sheetRows).'</sheetData>'
            .'</worksheet>';
    }

    /**
     * @param  array<int, string>  $sharedStrings
     */
    /** Menyerialisasi teks unik workbook sebagai tabel shared strings OOXML. */
    private function sharedStringsXml(array $sharedStrings, int $refCount): string
    {
        $items = [];
        foreach ($sharedStrings as $text) {
            $escaped = htmlspecialchars($text, ENT_XML1 | ENT_QUOTES, 'UTF-8');
            $preserve = preg_match('/^\s|\s$/u', $text) ? ' xml:space="preserve"' : '';
            $items[] = '<si><t'.$preserve.'>'.$escaped.'</t></si>';
        }

        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<sst xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" '
            .'count="'.$refCount.'" uniqueCount="'.count($sharedStrings).'">'
            .implode('', $items)
            .'</sst>';
    }

    /** Mendaftarkan tipe konten workbook dan tiap worksheet pada paket OOXML. */
    private function contentTypesXml(int $sheetCount): string
    {
        $overrides = [
            '<Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/>',
        ];
        for ($i = 1; $i <= $sheetCount; $i++) {
            $overrides[] = '<Override PartName="/xl/worksheets/sheet'.$i.'.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/>';
        }
        $overrides[] = '<Override PartName="/xl/styles.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.styles+xml"/>';
        $overrides[] = '<Override PartName="/xl/sharedStrings.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sharedStrings+xml"/>';

        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">'
            .'<Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/>'
            .'<Default Extension="xml" ContentType="application/xml"/>'
            .implode('', $overrides)
            .'</Types>';
    }

    /** Menautkan paket XLSX ke workbook utama. */
    private function rootRelsXml(): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
            .'<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/>'
            .'</Relationships>';
    }

    /** Membuat relasi workbook ke worksheet, gaya, dan tabel string bersama. */
    private function workbookRelsXml(int $sheetCount): string
    {
        $relationships = [];
        for ($i = 1; $i <= $sheetCount; $i++) {
            $relationships[] = '<Relationship Id="rId'.$i.'" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet'.$i.'.xml"/>';
        }
        $relationships[] = '<Relationship Id="rId'.($sheetCount + 1).'" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/styles" Target="styles.xml"/>';
        $relationships[] = '<Relationship Id="rId'.($sheetCount + 2).'" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/sharedStrings" Target="sharedStrings.xml"/>';

        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
            .implode('', $relationships)
            .'</Relationships>';
    }

    /**
     * Menghasilkan XML workbook yang mencantumkan semua lembar dan relasinya.
     *
     * @param  array<int, array<string, mixed>>  $sheets
     */
    private function workbookXml(array $sheets): string
    {
        // Daftarkan lembar dalam urutan yang diterima agar relasi tetap cocok dengan file sheet.
        $sheetTags = [];
        foreach ($sheets as $index => $sheet) {
            $id = $index + 1;
            $sheetTags[] = sprintf(
                '<sheet name="%s" sheetId="%d" r:id="rId%d"/>',
                $this->escapeXml((string) $sheet['name']),
                $id,
                $id
            );
        }

        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" '
            .'xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">'
            .'<bookViews><workbookView xWindow="0" yWindow="0" windowWidth="28800" windowHeight="17600"/></bookViews>'
            .'<sheets>'.implode('', $sheetTags).'</sheets>'
            .'<calcPr calcId="191029"/>'
            .'</workbook>';
    }

    /** Menyediakan gaya sel dasar untuk judul, kepala tabel, angka, dan ringkasan. */
    private function stylesXml(): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<styleSheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
            .'<fonts count="4">'
            .'<font><sz val="11"/><name val="Calibri"/><family val="2"/></font>'
            .'<font><b/><sz val="11"/><name val="Calibri"/><family val="2"/></font>'
            .'<font><b/><sz val="14"/><color rgb="FF20283A"/><name val="Calibri"/><family val="2"/></font>'
            .'<font><sz val="10"/><color rgb="FF64748B"/><name val="Calibri"/><family val="2"/></font>'
            .'</fonts>'
            .'<fills count="4">'
            .'<fill><patternFill patternType="none"/></fill>'
            .'<fill><patternFill patternType="gray125"/></fill>'
            .'<fill><patternFill patternType="solid"><fgColor rgb="FFEDF3FF"/><bgColor indexed="64"/></patternFill></fill>'
            .'<fill><patternFill patternType="solid"><fgColor rgb="FFF8FAFC"/><bgColor indexed="64"/></patternFill></fill>'
            .'</fills>'
            .'<borders count="2">'
            .'<border><left/><right/><top/><bottom/><diagonal/></border>'
            .'<border>'
            .'<left style="thin"><color rgb="FFCBD5E1"/></left>'
            .'<right style="thin"><color rgb="FFCBD5E1"/></right>'
            .'<top style="thin"><color rgb="FFCBD5E1"/></top>'
            .'<bottom style="thin"><color rgb="FFCBD5E1"/></bottom>'
            .'<diagonal/>'
            .'</border>'
            .'</borders>'
            .'<cellStyleXfs count="1"><xf numFmtId="0" fontId="0" fillId="0" borderId="0"/></cellStyleXfs>'
            .'<cellXfs count="8">'
            .'<xf numFmtId="0" fontId="0" fillId="0" borderId="0" xfId="0"/>'
            .'<xf numFmtId="0" fontId="2" fillId="0" borderId="0" xfId="0" applyFont="1"/>'
            .'<xf numFmtId="0" fontId="3" fillId="0" borderId="0" xfId="0" applyFont="1"/>'
            .'<xf numFmtId="0" fontId="1" fillId="2" borderId="1" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment vertical="center"/></xf>'
            .'<xf numFmtId="0" fontId="0" fillId="0" borderId="1" xfId="0" applyBorder="1" applyAlignment="1"><alignment vertical="center"/></xf>'
            .'<xf numFmtId="3" fontId="0" fillId="0" borderId="1" xfId="0" applyNumberFormat="1" applyBorder="1" applyAlignment="1"><alignment vertical="center"/></xf>'
            .'<xf numFmtId="0" fontId="1" fillId="3" borderId="1" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment vertical="center"/></xf>'
            .'<xf numFmtId="3" fontId="1" fillId="3" borderId="1" xfId="0" applyNumberFormat="1" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment vertical="center"/></xf>'
            .'</cellXfs>'
            .'<cellStyles count="1"><cellStyle name="Normal" xfId="0" builtinId="0"/></cellStyles>'
            .'<dxfs count="0"/>'
            .'<tableStyles count="0" defaultTableStyle="TableStyleMedium2" defaultPivotStyle="PivotStyleLight16"/>'
            .'</styleSheet>';
    }
}
