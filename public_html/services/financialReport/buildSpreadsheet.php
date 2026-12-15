<?php

/**
 * Escape text for XML / XLSX cells.
 */
function financialReportXmlEscape(string $value): string
{
    return htmlspecialchars($value, ENT_XML1 | ENT_QUOTES, 'UTF-8');
}

/**
 * Build column letters for Excel (A, B, ... Z, AA, ...).
 */
function financialReportColumnLetter(int $index): string
{
    $letter = '';
    $index++;

    while ($index > 0) {
        $mod = ($index - 1) % 26;
        $letter = chr(65 + $mod) . $letter;
        $index = (int) (($index - $mod) / 26);
    }

    return $letter;
}

/**
 * Build shared strings table and cell references for a sheet grid.
 *
 * @param array<int, array<int, string|int|float>> $rows
 * @return array{xml: string, shared: string[]}
 */
function financialReportBuildSheetXml(array $rows): array
{
    $shared = [];
    $sharedIndex = [];
    $getSharedIndex = static function ($value) use (&$shared, &$sharedIndex): int {
        $key = (string) $value;
        if (!isset($sharedIndex[$key])) {
            $sharedIndex[$key] = count($shared);
            $shared[] = $key;
        }

        return $sharedIndex[$key];
    };

    $sheetRows = '';
    foreach ($rows as $rowIndex => $row) {
        $rowNumber = $rowIndex + 1;
        $cells = '';

        foreach ($row as $colIndex => $value) {
            $colLetter = financialReportColumnLetter($colIndex);
            $cellRef = $colLetter . $rowNumber;

            if (is_int($value) || is_float($value)) {
                $cells .= '<c r="' . $cellRef . '"><v>' . $value . '</v></c>';
            } else {
                $stringIndex = $getSharedIndex($value);
                $cells .= '<c r="' . $cellRef . '" t="s"><v>' . $stringIndex . '</v></c>';
            }
        }

        $sheetRows .= '<row r="' . $rowNumber . '">' . $cells . '</row>';
    }

    $xml = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
        . '<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
        . '<sheetData>' . $sheetRows . '</sheetData>'
        . '</worksheet>';

    return ['xml' => $xml, 'shared' => $shared];
}

/**
 * Append insight rows to a monthly sheet.
 *
 * @param array<int, array<int, string|int|float>> $rows
 * @param array<string, mixed> $insights
 * @return array<int, array<int, string|int|float>>
 */
function financialReportAppendMonthInsightRows(array $rows, array $insights): array
{
    $util = $insights['utilization'] ?? [];
    $rows[] = ['REVENUE PER MEMBER / ATTENDEE'];
    $rows[] = ['Active Members (end of month)', $util['active_members_end_of_month'] ?? 0];
    $rows[] = ['Unique Attendees', $util['unique_attendees'] ?? 0];
    $rows[] = ['Revenue per Active Member', $util['revenue_per_active_member'] ?? 0];
    $rows[] = ['Revenue per Attendee', $util['revenue_per_attendee'] ?? 0];
    $rows[] = ['Paying Members (< 4 classes)', $util['low_attendance_payers'] ?? 0];
    $rows[] = ['Low Attendance Payer %', ($util['low_attendance_payer_pct'] ?? 0) . '%'];
    $rows[] = [''];

    $nvr = $insights['new_vs_returning'] ?? [];
    $rows[] = ['NEW VS RETURNING REVENUE'];
    $rows[] = ['New Member Revenue', $nvr['new_member_revenue'] ?? 0];
    $rows[] = ['Returning Member Revenue', $nvr['returning_member_revenue'] ?? 0];
    $rows[] = ['New Members (count)', $nvr['new_member_count'] ?? 0];
    $rows[] = ['Returning Members (count)', $nvr['returning_member_count'] ?? 0];
    $rows[] = ['New Revenue %', ($nvr['new_revenue_pct'] ?? 0) . '%'];
    $rows[] = ['Returning Revenue %', ($nvr['returning_revenue_pct'] ?? 0) . '%'];
    $rows[] = [''];

    $mix = $insights['plan_mix_pct'] ?? [];
    $rows[] = ['PLAN MIX (% OF REVENUE)'];
    $rows[] = ['Plan Type', 'Revenue', '% of Revenue', 'Members'];
    foreach ($mix as $item) {
        $rows[] = [
            $item['label'] ?? '',
            $item['revenue'] ?? 0,
            ($item['pct_of_revenue'] ?? 0) . '%',
            $item['member_count'] ?? 0,
        ];
    }
    $rows[] = [''];

    $risk = $insights['revenue_at_risk'] ?? [];
    $rows[] = ['REVENUE AT RISK (NEXT 30 DAYS FROM MONTH END)'];
    $rows[] = ['Expiring Without Renewal', $risk['expiring_count'] ?? 0];
    $rows[] = ['Expected Revenue at Risk', $risk['expected_revenue_at_risk'] ?? 0];
    foreach ($risk['members'] ?? [] as $member) {
        $rows[] = [
            $member['name'] ?? '',
            $member['end_date'] ?? '',
            $member['plan'] ?? '',
            $member['expected_amount'] ?? 0,
        ];
    }
    $rows[] = [''];

    $lag = $insights['payment_lag'] ?? [];
    $rows[] = ['PAYMENT LAG / COLLECTION'];
    $rows[] = ['Payments with Due Date', $lag['payments_with_due_date'] ?? 0];
    $rows[] = ['Avg Payment Lag (days)', $lag['avg_payment_lag_days'] ?? 0];
    $rows[] = ['On-Time Payments', $lag['on_time_count'] ?? 0];
    $rows[] = ['Late (> 7 days)', $lag['late_over_7_days'] ?? 0];
    foreach ($lag['late_payments'] ?? [] as $late) {
        $rows[] = [
            $late['name'] ?? '',
            $late['due_date'] ?? '',
            $late['payment_date'] ?? '',
            ($late['lag_days'] ?? 0) . ' days',
            $late['amount'] ?? 0,
        ];
    }
    $rows[] = [''];

    $trial = $insights['trial_conversion'] ?? [];
    $rows[] = ['TRIAL-TO-PAID CONVERSION'];
    $rows[] = ['Trials This Month', $trial['trials_in_month'] ?? 0];
    $rows[] = ['Converted (within 90 days)', $trial['converted_count'] ?? 0];
    $rows[] = ['Conversion Rate', ($trial['conversion_rate_pct'] ?? 0) . '%'];
    $rows[] = ['Conversion Revenue', $trial['conversion_revenue'] ?? 0];
    foreach ($trial['conversions'] ?? [] as $conv) {
        $rows[] = [
            $conv['name'] ?? '',
            $conv['trial_date'] ?? '',
            $conv['first_payment_date'] ?? '',
            ($conv['days_to_convert'] ?? 0) . ' days',
            $conv['first_payment_amount'] ?? 0,
        ];
    }
    $rows[] = [''];

    return $rows;
}

/**
 * Build the period-level insights summary sheet.
 *
 * @param array<string, mixed> $data
 * @return array<int, array<int, string|int|float>>
 */
function financialReportInsightsSummaryRows(array $data): array
{
    $rows = [];
    $rows[] = ['Catch Jiu Jitsu — Financial Insights Summary'];
    $rows[] = ['Period', $data['meta']['period_label'] ?? ''];
    $rows[] = ['Generated', $data['meta']['generated_at'] ?? date('Y-m-d H:i:s')];
    $rows[] = [''];

    $period = $data['insights'] ?? [];
    $shift = $period['plan_mix_shift'] ?? [];
    if (!empty($shift['available'])) {
        $rows[] = ['PLAN MIX SHIFT (' . ($shift['first_month'] ?? '') . ' → ' . ($shift['last_month'] ?? '') . ')'];
        $rows[] = ['Plan Type', 'First Month %', 'Last Month %', 'Change (pts)'];
        foreach ($shift['shift'] ?? [] as $item) {
            $rows[] = [
                $item['label'] ?? '',
                ($item['first_month_pct'] ?? 0) . '%',
                ($item['last_month_pct'] ?? 0) . '%',
                $item['change_pct_points'] ?? 0,
            ];
        }
        $rows[] = [''];
    }

    $outstanding = $period['collection_outstanding'] ?? [];
    $rows[] = ['COLLECTION OUTSTANDING (EXPIRED, NO PAYMENT 45+ DAYS)'];
    $rows[] = ['Members', $outstanding['outstanding_count'] ?? 0];
    $rows[] = ['Est. Outstanding Amount', $outstanding['outstanding_amount'] ?? 0];
    foreach ($outstanding['members'] ?? [] as $member) {
        $rows[] = [
            $member['name'] ?? '',
            $member['last_end_date'] ?? '',
            ($member['days_expired'] ?? 0) . ' days expired',
            $member['last_payment_date'] ?? '',
            $member['last_payment_amount'] ?? 0,
        ];
    }
    $rows[] = [''];

    $currentRisk = $period['revenue_at_risk_current'] ?? [];
    $rows[] = ['CURRENT REVENUE AT RISK (NEXT 30 DAYS)'];
    $rows[] = ['Expiring Without Renewal', $currentRisk['expiring_count'] ?? 0];
    $rows[] = ['Expected Revenue at Risk', $currentRisk['expected_revenue_at_risk'] ?? 0];
    foreach ($currentRisk['members'] ?? [] as $member) {
        $rows[] = [
            $member['name'] ?? '',
            $member['end_date'] ?? '',
            $member['plan'] ?? '',
            $member['expected_amount'] ?? 0,
        ];
    }
    $rows[] = [''];

    $rows[] = ['MONTHLY INSIGHTS ROLLUP'];
    $rows[] = [
        'Month',
        'Revenue',
        'Rev/Active Mbr',
        'Rev/Attendee',
        'New Rev %',
        'At Risk $',
        'Avg Lag (days)',
        'Trial Conv %',
    ];

    foreach ($data['months'] as $month) {
        $ins = $month['insights'] ?? [];
        $rows[] = [
            $month['month_label'] ?? '',
            $month['summary']['total_revenue'] ?? 0,
            $ins['utilization']['revenue_per_active_member'] ?? 0,
            $ins['utilization']['revenue_per_attendee'] ?? 0,
            ($ins['new_vs_returning']['new_revenue_pct'] ?? 0) . '%',
            $ins['revenue_at_risk']['expected_revenue_at_risk'] ?? 0,
            $ins['payment_lag']['avg_payment_lag_days'] ?? 0,
            ($ins['trial_conversion']['conversion_rate_pct'] ?? 0) . '%',
        ];
    }

    return $rows;
}

/**
 * Build rows for one monthly sheet.
 *
 * @param array<string, mixed> $monthData
 * @return array<int, array<int, string|int|float>>
 */
function financialReportMonthSheetRows(array $monthData): array
{
    $rows = [];
    $rows[] = ['Catch Jiu Jitsu — Financial Report — ' . $monthData['month_label']];
    $rows[] = ['Generated', date('Y-m-d H:i')];
    $rows[] = [''];
    $rows[] = ['SUMMARY'];
    $rows[] = ['Total Members Paid (> $500)', $monthData['summary']['payment_count']];
    $rows[] = ['Total Revenue', $monthData['summary']['total_revenue']];
    $rows[] = ['Total Monthly Equivalent Revenue', $monthData['summary']['total_monthly_equivalent']];
    $rows[] = [''];

    $categoryLabels = [
        'monthly' => 'Monthly Members',
        '3-month' => '3-Month Members',
        '6-month' => '6-Month Members',
        '12-month' => '12-Month / Yearly Members',
    ];

    $rows[] = ['PLAN TYPE BREAKDOWN'];
    $rows[] = ['Plan Type', 'Count', 'Total Paid', 'Avg Monthly Equivalent'];

    foreach ($categoryLabels as $key => $label) {
        $stats = $monthData['summary']['by_category'][$key] ?? ['count' => 0, 'total_paid' => 0, 'avg_monthly_equiv' => 0];
        $rows[] = [
            $label,
            $stats['count'],
            round((float) $stats['total_paid'], 2),
            round((float) $stats['avg_monthly_equiv'], 2),
        ];
    }

    $rows[] = [''];
    $rows = financialReportAppendMonthInsightRows($rows, $monthData['insights'] ?? []);

    $rows[] = ['MEMBER PAYMENTS (> $500)'];
    $rows[] = [
        'Payment Date',
        'Member Name',
        'Member Type',
        'Plan',
        'Plan Duration',
        'Duration (Days)',
        'Payment Amount',
        'Monthly Equivalent',
        'Payment Method',
        'Notes',
    ];

    foreach ($monthData['payments'] as $payment) {
        $rows[] = [
            $payment['payment_date'],
            $payment['member_name'],
            $payment['member_type'],
            $payment['membership_type'],
            $payment['duration_category'],
            $payment['duration_days'],
            $payment['payment_amount'],
            $payment['monthly_equivalent'],
            $payment['payment_method'],
            $payment['notes'],
        ];
    }

    return $rows;
}

/**
 * Sanitize sheet name for Excel (max 31 chars).
 */
function financialReportSheetName(string $monthKey): string
{
    $name = date('M Y', strtotime($monthKey . '-01'));
    $name = preg_replace('/[\\\\\\/\\?\\*\\[\\]:]/', '', $name) ?? $name;

    return substr($name, 0, 31);
}

/**
 * Build a multi-sheet XLSX file from report data.
 *
 * @param array<string, mixed> $data
 * @return string Binary XLSX content
 */
function buildFinancialReportXlsx(array $data): string
{
    if (!class_exists('ZipArchive')) {
        throw new RuntimeException('ZipArchive is required to build the financial report spreadsheet.');
    }

    $allShared = [];
    $sheetPayloads = [];

    $summaryBuilt = financialReportBuildSheetXml(financialReportInsightsSummaryRows($data));
    $sheetPayloads[] = [
        'name' => 'Insights Summary',
        'xml' => $summaryBuilt['xml'],
        'shared' => $summaryBuilt['shared'],
    ];

    foreach ($data['months'] as $monthKey => $monthData) {
        $built = financialReportBuildSheetXml(financialReportMonthSheetRows($monthData));
        $sheetPayloads[] = [
            'name' => financialReportSheetName($monthKey),
            'xml' => $built['xml'],
            'shared' => $built['shared'],
        ];
        $allShared = array_merge($allShared, $built['shared']);
    }

    // Deduplicate shared strings globally
    $globalShared = [];
    $globalIndex = [];
    $remapSheetXml = static function (string $xml, array $localShared) use (&$globalShared, &$globalIndex): string {
        foreach ($localShared as $localIdx => $text) {
            if (!isset($globalIndex[$text])) {
                $globalIndex[$text] = count($globalShared);
                $globalShared[] = $text;
            }
        }

        return preg_replace_callback(
            '/t="s"><v>(\d+)<\/v>/',
            static function ($matches) use ($localShared, &$globalIndex) {
                $localIdx = (int) $matches[1];
                $text = $localShared[$localIdx] ?? '';
                $globalIdx = $globalIndex[$text] ?? 0;

                return 't="s"><v>' . $globalIdx . '</v>';
            },
            $xml
        ) ?? $xml;
    };

    $tmpFile = tempnam(sys_get_temp_dir(), 'finrpt_');
    if ($tmpFile === false) {
        throw new RuntimeException('Could not create temporary file for spreadsheet.');
    }

    $zipPath = $tmpFile . '.xlsx';
    @unlink($tmpFile);

    $zip = new ZipArchive();
    if ($zip->open($zipPath, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
        throw new RuntimeException('Could not create XLSX archive.');
    }

    $contentTypes = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
        . '<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">'
        . '<Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/>'
        . '<Default Extension="xml" ContentType="application/xml"/>'
        . '<Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/>'
        . '<Override PartName="/xl/styles.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.styles+xml"/>'
        . '<Override PartName="/xl/sharedStrings.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sharedStrings+xml"/>';

    foreach ($sheetPayloads as $idx => $sheet) {
        $sheetNum = $idx + 1;
        $contentTypes .= '<Override PartName="/xl/worksheets/sheet' . $sheetNum . '.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/>';
    }

    $contentTypes .= '</Types>';

    $rels = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
        . '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
        . '<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/>'
        . '</Relationships>';

    $workbookSheets = '';
    $workbookRels = '';
    foreach ($sheetPayloads as $idx => $sheet) {
        $sheetId = $idx + 1;
        $workbookSheets .= '<sheet name="' . financialReportXmlEscape($sheet['name']) . '" sheetId="' . $sheetId . '" r:id="rId' . $sheetId . '"/>';
        $workbookRels .= '<Relationship Id="rId' . $sheetId . '" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet' . $sheetId . '.xml"/>';
    }

    $sheetCount = count($sheetPayloads);
    $workbookRels .= '<Relationship Id="rId' . ($sheetCount + 1) . '" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/sharedStrings" Target="sharedStrings.xml"/>';
    $workbookRels .= '<Relationship Id="rId' . ($sheetCount + 2) . '" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/styles" Target="styles.xml"/>';

    $workbook = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
        . '<workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">'
        . '<sheets>' . $workbookSheets . '</sheets>'
        . '</workbook>';

    $workbookRelsXml = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
        . '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
        . $workbookRels
        . '</Relationships>';

    $styles = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
        . '<styleSheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
        . '<fonts count="1"><font><sz val="11"/><name val="Calibri"/></font></fonts>'
        . '<fills count="1"><fill><patternFill patternType="none"/></fill></fills>'
        . '<borders count="1"><border/></borders>'
        . '<cellStyleXfs count="1"><xf/></cellStyleXfs>'
        . '<cellXfs count="1"><xf/></cellXfs>'
        . '</styleSheet>';

    $zip->addFromString('[Content_Types].xml', $contentTypes);
    $zip->addFromString('_rels/.rels', $rels);
    $zip->addFromString('xl/workbook.xml', $workbook);
    $zip->addFromString('xl/_rels/workbook.xml.rels', $workbookRelsXml);
    $zip->addFromString('xl/styles.xml', $styles);

    foreach ($sheetPayloads as $idx => $sheet) {
        $sheetNum = $idx + 1;
        $remappedXml = $remapSheetXml($sheet['xml'], $sheet['shared']);
        $zip->addFromString('xl/worksheets/sheet' . $sheetNum . '.xml', $remappedXml);
    }

    $sharedItems = '';
    foreach ($globalShared as $text) {
        $sharedItems .= '<si><t>' . financialReportXmlEscape($text) . '</t></si>';
    }

    $sharedStrings = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
        . '<sst xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" count="' . count($globalShared) . '" uniqueCount="' . count($globalShared) . '">'
        . $sharedItems
        . '</sst>';

    $zip->addFromString('xl/sharedStrings.xml', $sharedStrings);
    $zip->close();

    $binary = file_get_contents($zipPath);
    @unlink($zipPath);

    if ($binary === false) {
        throw new RuntimeException('Failed to read generated spreadsheet.');
    }

    return $binary;
}
