<?php

declare(strict_types=1);

namespace App\Reporting\Infrastructure\Analytics;

final readonly class AnalyticsExport
{
    public function __construct(private string $pdfEndpoint) {}

    public function render(array $data, string $format): array
    {
        $rows = $this->rows($data);

        $type = self::contentType($format);
        $bytes = match ($format) {
            'csv' => $this->csv($rows),
            'xlsx' => $this->xlsx($rows),
            'pdf' => $this->pdf($rows),
        };

        return [$type, $bytes];
    }

    public static function contentType(string $format): string
    {
        return match ($format) {
            'csv' => 'text/csv; charset=utf-8',
            'xlsx' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'pdf' => 'application/pdf',
            default => throw new \InvalidArgumentException('Unsupported export format.'),
        };
    }

    private function rows(array $data): array
    {
        $rows = [['Period', 'From UTC', 'To UTC (exclusive)', 'Section', 'Key', 'Currency', 'Metric', 'Value (amounts in minor units)']];
        $dimensions = ['series' => 'bucket', 'countries' => 'country', 'products' => 'id', 'brands' => 'id', 'categories' => 'id'];
        foreach (['current', 'comparison'] as $name) {
            $period = $data[$name];
            if ($period === null) {
                continue;
            }

            $sections = $period;
            $keys = $dimensions;
            foreach (['series'=>'bucket','products'=>'id','promotions'=>'id','brands'=>'id','categories'=>'id'] as $section=>$key) {
                $nameKey='sales_'.$section;
                $sections[$nameKey]=$period['sales'][$section]??[];
                $keys[$nameKey]=$key;
            }
            foreach ($keys as $section => $key) {
                foreach ($sections[$section] ?? [] as $entry) {
                    $prefix = [$name, $period['from'], $period['to'], $section, $entry[$key], $entry['currency']];
                    unset($entry[$key], $entry['currency']);
                    foreach ($entry as $metric => $value) {
                        $rows[] = [...$prefix, $metric, $value];
                    }
                }
            }
        }

        return $rows;
    }

    private function csv(array $rows): string
    {
        $file = fopen('php://temp', 'w+b');
        foreach ($rows as $row) {
            fputcsv($file, $row, ',', '"', '');
        }
        rewind($file);
        $bytes = stream_get_contents($file);
        fclose($file);

        return $bytes;
    }

    private function xlsx(array $rows): string
    {
        $path = tempnam(sys_get_temp_dir(), 'reporting-xlsx-');
        if ($path === false) {
            throw new \RuntimeException('Could not allocate spreadsheet.');
        }

        try {
            $zip = new \ZipArchive();
            if ($zip->open($path, \ZipArchive::OVERWRITE) !== true) {
                throw new \RuntimeException('Could not create spreadsheet.');
            }

            $zip->addFromString('[Content_Types].xml', '<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types"><Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/><Default Extension="xml" ContentType="application/xml"/><Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/><Override PartName="/xl/worksheets/report.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/></Types>');
            $zip->addFromString('_rels/.rels', $this->relationship('officeDocument', 'xl/workbook.xml'));
            $zip->addFromString('xl/workbook.xml', '<workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships"><sheets><sheet name="Reporting" sheetId="1" r:id="rId1"/></sheets></workbook>');
            $zip->addFromString('xl/_rels/workbook.xml.rels', $this->relationship('worksheet', 'worksheets/report.xml'));
            $sheet = '<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main"><sheetData>';
            foreach ($rows as $row) {
                $sheet .= '<row>';
                foreach ($row as $value) {
                    $sheet .= '<c t="inlineStr"><is><t>'.htmlspecialchars((string) $value, ENT_XML1 | ENT_QUOTES, 'UTF-8').'</t></is></c>';
                }
                $sheet .= '</row>';
            }
            $zip->addFromString('xl/worksheets/report.xml', $sheet.'</sheetData></worksheet>');
            if (!$zip->close() || ($bytes = file_get_contents($path)) === false) {
                throw new \RuntimeException('Could not read spreadsheet.');
            }

            return $bytes;
        } finally {
            unlink($path);
        }
    }

    private function relationship(string $type, string $target): string
    {
        return '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships"><Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/'.$type.'" Target="'.$target.'"/></Relationships>';
    }

    private function pdf(array $rows): string
    {
        if ($this->pdfEndpoint === '') {
            throw new \RuntimeException('Report PDF renderer is not configured.');
        }

        $html = '<!doctype html><meta charset="utf-8"><style>@page{size:A4 landscape;margin:12mm}body{font:11px sans-serif}td{padding:3px;border-bottom:1px solid #ccc}tr{break-inside:avoid}</style><h1>Commerce reporting</h1><table>';
        foreach ($rows as $row) {
            $html .= '<tr>';
            foreach ($row as $value) {
                $html .= '<td>'.htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8').'</td>';
            }
            $html .= '</tr>';
        }
        $curl = curl_init(rtrim($this->pdfEndpoint, '/').'/forms/chromium/convert/html');
        curl_setopt_array($curl, [
            CURLOPT_POST => true,
            CURLOPT_POSTFIELDS => ['files' => new \CURLStringFile($html.'</table>', 'index.html', 'text/html')],
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_CONNECTTIMEOUT => 3,
            CURLOPT_TIMEOUT => 30,
            CURLOPT_MAXFILESIZE => 10 * 1024 * 1024,
            CURLOPT_PROTOCOLS => CURLPROTO_HTTP | CURLPROTO_HTTPS,
        ]);
        $bytes = curl_exec($curl);
        if (!is_string($bytes) || curl_getinfo($curl, CURLINFO_RESPONSE_CODE) !== 200 || !str_starts_with($bytes, '%PDF-')) {
            throw new \RuntimeException('Report PDF rendering failed.');
        }

        return $bytes;
    }
}
