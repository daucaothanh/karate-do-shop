<?php

namespace App\Support;

use RuntimeException;
use ZipArchive;

class ExcelReportExporter
{
    public function download(
        string $fileName,
        string $title,
        string $subtitle,
        array $headings,
        iterable $rows,
        array $widths,
        array $numericColumns = []
    ) {
        $rows = is_array($rows) ? $rows : iterator_to_array($rows, false);
        $lastColumn = $this->columnLetter(count($headings));
        $lastRow = count($rows) + 4;
        $cells = function (array $values, int $rowNumber, bool $header = false) use ($numericColumns): string {
            $xml = '';
            foreach (array_values($values) as $index => $value) {
                $reference = $this->columnLetter($index + 1) . $rowNumber;
                if ($header) {
                    $xml .= '<c r="' . $reference . '" s="3" t="inlineStr"><is><t xml:space="preserve">' . $this->escape($value) . '</t></is></c>';
                } elseif (in_array($index, $numericColumns, true) && is_numeric($value)) {
                    $style = $rowNumber % 2 === 0 ? 7 : 6;
                    $xml .= '<c r="' . $reference . '" s="' . $style . '"><v>' . $value . '</v></c>';
                } else {
                    $style = $rowNumber % 2 === 0 ? 5 : 4;
                    $xml .= '<c r="' . $reference . '" s="' . $style . '" t="inlineStr"><is><t xml:space="preserve">' . $this->escape($value) . '</t></is></c>';
                }
            }

            return $xml;
        };

        $sheetRows = '<row r="1" ht="34" customHeight="1"><c r="A1" s="1" t="inlineStr"><is><t>' . $this->escape($title) . '</t></is></c></row>'
            . '<row r="2" ht="23" customHeight="1"><c r="A2" s="2" t="inlineStr"><is><t>' . $this->escape($subtitle) . '</t></is></c></row>'
            . '<row r="3" ht="21" customHeight="1"><c r="A3" s="2" t="inlineStr"><is><t>' . $this->escape('Thời gian xuất: ' . now()->format('d/m/Y H:i')) . '</t></is></c></row>'
            . '<row r="4" ht="30" customHeight="1">' . $cells($headings, 4, true) . '</row>';

        foreach ($rows as $index => $row) {
            $rowNumber = $index + 5;
            $sheetRows .= '<row r="' . $rowNumber . '">' . $cells((array) $row, $rowNumber) . '</row>';
        }

        $columnXml = '';
        foreach ($widths as $index => $width) {
            $number = $index + 1;
            $columnXml .= '<col min="' . $number . '" max="' . $number . '" width="' . $width . '" customWidth="1"/>';
        }

        $worksheet = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
            . '<dimension ref="A1:' . $lastColumn . $lastRow . '"/>'
            . '<sheetViews><sheetView tabSelected="1" workbookViewId="0"><pane ySplit="4" topLeftCell="A5" activePane="bottomLeft" state="frozen"/></sheetView></sheetViews>'
            . '<sheetFormatPr defaultRowHeight="21"/><cols>' . $columnXml . '</cols>'
            . '<sheetData>' . $sheetRows . '</sheetData>'
            . '<autoFilter ref="A4:' . $lastColumn . $lastRow . '"/>'
            . '<mergeCells count="1"><mergeCell ref="A1:' . $lastColumn . '1"/></mergeCells>'
            . '<pageMargins left="0.3" right="0.3" top="0.5" bottom="0.5" header="0.2" footer="0.2"/>'
            . '<pageSetup orientation="landscape" fitToWidth="1" fitToHeight="0" paperSize="9"/>'
            . '</worksheet>';

        $temporaryFile = tempnam(sys_get_temp_dir(), 'karatedo-report-');
        if ($temporaryFile === false) {
            throw new RuntimeException('Không thể tạo tệp báo cáo Excel.');
        }

        $archive = new ZipArchive();
        $openResult = $archive->open($temporaryFile, ZipArchive::OVERWRITE);
        if ($openResult !== true) {
            @unlink($temporaryFile);
            throw new RuntimeException('Không thể tạo tệp Excel. Mã lỗi: ' . $openResult);
        }

        $files = [
            '[Content_Types].xml' => '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
                . '<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">'
                . '<Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/>'
                . '<Default Extension="xml" ContentType="application/xml"/>'
                . '<Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/>'
                . '<Override PartName="/xl/worksheets/sheet1.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/>'
                . '<Override PartName="/xl/styles.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.styles+xml"/>'
                . '</Types>',
            '_rels/.rels' => '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
                . '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
                . '<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/>'
                . '</Relationships>',
            'xl/workbook.xml' => '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
                . '<workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">'
                . '<sheets><sheet name="Báo cáo" sheetId="1" r:id="rId1"/></sheets></workbook>',
            'xl/_rels/workbook.xml.rels' => '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
                . '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
                . '<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet1.xml"/>'
                . '<Relationship Id="rId2" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/styles" Target="styles.xml"/>'
                . '</Relationships>',
            'xl/styles.xml' => '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
                . '<styleSheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
                . '<numFmts count="1"><numFmt numFmtId="164" formatCode="#,##0"/></numFmts>'
                . '<fonts count="3"><font><sz val="10"/><name val="Aptos"/><color rgb="FF243247"/></font>'
                . '<font><b/><sz val="18"/><color rgb="FFFFFFFF"/><name val="Aptos Display"/></font>'
                . '<font><b/><sz val="10"/><color rgb="FFFFFFFF"/><name val="Aptos"/></font></fonts>'
                . '<fills count="5"><fill><patternFill patternType="none"/></fill><fill><patternFill patternType="gray125"/></fill>'
                . '<fill><patternFill patternType="solid"><fgColor rgb="FF17365D"/><bgColor indexed="64"/></patternFill></fill>'
                . '<fill><patternFill patternType="solid"><fgColor rgb="FFEAF1F8"/><bgColor indexed="64"/></patternFill></fill>'
                . '<fill><patternFill patternType="solid"><fgColor rgb="FFF5F8FC"/><bgColor indexed="64"/></patternFill></fill></fills>'
                . '<borders count="2"><border><left/><right/><top/><bottom/><diagonal/></border>'
                . '<border><left style="thin"><color rgb="FFD5DFEA"/></left><right style="thin"><color rgb="FFD5DFEA"/></right>'
                . '<top style="thin"><color rgb="FFD5DFEA"/></top><bottom style="thin"><color rgb="FFD5DFEA"/></bottom><diagonal/></border></borders>'
                . '<cellStyleXfs count="1"><xf numFmtId="0" fontId="0" fillId="0" borderId="0"/></cellStyleXfs>'
                . '<cellXfs count="8"><xf numFmtId="0" fontId="0" fillId="0" borderId="0" xfId="0"/>'
                . '<xf numFmtId="0" fontId="1" fillId="2" borderId="0" xfId="0" applyFont="1" applyFill="1" applyAlignment="1"><alignment vertical="center"/></xf>'
                . '<xf numFmtId="0" fontId="0" fillId="0" borderId="0" xfId="0" applyAlignment="1"><alignment vertical="center"/></xf>'
                . '<xf numFmtId="0" fontId="2" fillId="2" borderId="1" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment vertical="center" wrapText="1"/></xf>'
                . '<xf numFmtId="0" fontId="0" fillId="0" borderId="1" xfId="0" applyBorder="1" applyAlignment="1"><alignment vertical="center" wrapText="1"/></xf>'
                . '<xf numFmtId="0" fontId="0" fillId="4" borderId="1" xfId="0" applyFill="1" applyBorder="1" applyAlignment="1"><alignment vertical="center" wrapText="1"/></xf>'
                . '<xf numFmtId="164" fontId="0" fillId="0" borderId="1" xfId="0" applyNumberFormat="1" applyBorder="1" applyAlignment="1"><alignment horizontal="right" vertical="center"/></xf>'
                . '<xf numFmtId="164" fontId="0" fillId="4" borderId="1" xfId="0" applyNumberFormat="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="right" vertical="center"/></xf>'
                . '</cellXfs><cellStyles count="1"><cellStyle name="Normal" xfId="0" builtinId="0"/></cellStyles></styleSheet>',
            'xl/worksheets/sheet1.xml' => $worksheet,
        ];

        foreach ($files as $path => $contents) {
            if (!$archive->addFromString($path, $contents)) {
                $archive->close();
                @unlink($temporaryFile);
                throw new RuntimeException('Không thể ghi dữ liệu vào tệp Excel.');
            }
        }

        if (!$archive->close()) {
            @unlink($temporaryFile);
            throw new RuntimeException('Không thể hoàn tất tệp Excel.');
        }

        return response()->download($temporaryFile, $fileName, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ])->deleteFileAfterSend(true);
    }

    private function escape($value): string
    {
        $value = preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F]/', '', (string) $value);

        return htmlspecialchars($value, ENT_XML1 | ENT_COMPAT, 'UTF-8');
    }

    private function columnLetter(int $column): string
    {
        $letter = '';
        while ($column > 0) {
            $remainder = ($column - 1) % 26;
            $letter = chr(65 + $remainder) . $letter;
            $column = intdiv($column - 1, 26);
        }

        return $letter;
    }
}
