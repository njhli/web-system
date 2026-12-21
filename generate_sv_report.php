<?php

require_once __DIR__ . '/includes/profile1.php';

require_once __DIR__ . '/vendor/autoload.php';
require_once __DIR__ . '/db.php';

use PhpOffice\PhpWord\TemplateProcessor;

function escapeTemplateValue($charges)
{
    if ($charges === null) {
        return '';
    }

    return str_replace(
        ['&', '<', '>'],
        ['&amp;', '&lt;', '&gt;'],
        (string) $charges
    );
}

$templatePath = __DIR__ . '/templates/supervisor_report_template.docx';
$outputDir = __DIR__ . '/generated_reports';


if (!is_dir($outputDir)) {
    if (!mkdir($outputDir, 0777, true) && !is_dir($outputDir)) {
        throw new RuntimeException('Unable to create the report output directory.');
    }
}

try {
    $billingMonth = filter_input(INPUT_GET, 'month', FILTER_VALIDATE_INT);
    $year = filter_input(INPUT_GET, 'year', FILTER_VALIDATE_INT);
    
    if ( !is_int($billingMonth)|| $billingMonth < 1 || $billingMonth > 12 || !is_int($year) || $year < 2000 || $year > (int) date('Y')) {
    http_response_code(400);
    exit('Invalid month or year.');
    }

    $monthName = date('F', mktime(0, 0, 0, $billingMonth, 1, $year));
    $startDate = sprintf('%04d-%02d-01', $year, $billingMonth);
    $endDate = (new DateTimeImmutable($startDate))
        ->modify('+1 month')
        ->format('Y-m-d');

    $template = new TemplateProcessor($templatePath);

    $template->setValue('billing_month', escapeTemplateValue($monthName));
    $template->setValue('billing_year', escapeTemplateValue($year));
    $template->setValue('generated_date', escapeTemplateValue(date('d/m/Y')));


    $sql = 
    "SELECT
    x.staff_id,
    x.staff_title,
    x.staff_name,
    x.usage_type,
    x.collaborator,
    x.student_name,
    x.instrument_name,
    x.acronym,
    COUNT(*) AS total_usage,
    COALESCE(SUM(x.duration), 0) AS total_hours,
    COALESCE(SUM(x.charges), 0) AS total_charges

FROM (

    -- Student
    SELECT
        asf.id AS staff_id,
        asf.title AS staff_title,
        asf.full_name AS staff_name,
        'supervisor' AS usage_type,
        iu.collaborator,
        s.full_name AS student_name,
        ai.instrument_name,
        ai.acronym,
        iu.duration,
        iu.charges

    FROM instrument_usage iu

    JOIN student s
        ON s.user_id = iu.user_id

    JOIN academic_staff asf
        ON asf.id = iu.academic_staff_id

    JOIN analytical_instrument ai
        ON ai.id = iu.instrument_id

    WHERE iu.usage_date >= ?
    AND iu.usage_date < ?
    AND iu.status = 'processing'

    UNION ALL

    -- own usage
    SELECT
        asf.id AS staff_id,
        asf.title AS staff_title,
        asf.full_name AS staff_name,
        'own' AS usage_type,
        iu.collaborator,
        NULL AS student_name,
        ai.instrument_name,
        ai.acronym,
        iu.duration,
        iu.charges

    FROM instrument_usage iu

    JOIN academic_staff asf
        ON asf.user_id = iu.user_id

    JOIN analytical_instrument ai
        ON ai.id = iu.instrument_id

    WHERE iu.usage_date >= ?
    AND iu.usage_date < ?
    AND iu.status = 'processing'

) AS x

GROUP BY
    x.staff_id,
    x.staff_title,
    x.staff_name,
    x.usage_type,
    x.student_name,
    x.instrument_name,
    x.acronym,
    x.collaborator

ORDER BY
    x.staff_name,
    x.usage_type DESC,
    x.student_name,
    x.instrument_name
";

    $stmt = $dbc->prepare($sql);
    if ($stmt === false) {
        throw new RuntimeException('Unable to prepare supervisor report query: ' . $dbc->error);
    }

    $stmt->bind_param('ssss', $startDate, $endDate, $startDate, $endDate);
    if (!$stmt->execute()) {
        throw new RuntimeException('Unable to run supervisor report query: ' . $stmt->error);
    }

    $result = $stmt->get_result();
 
$reportId = bin2hex(random_bytes(8));
$outputFile = $outputDir . '/Supervisor_report_' . $reportId . '.docx';
$pdfFile = $outputDir . '/Supervisor_report_' . $reportId . '.pdf';
$supervisors = [];
$overallCharges = 0.0;

while ($row = $result->fetch_assoc()) {

    $staffId = (int)$row['staff_id'];
    $charges = (float)$row['total_charges'];

    // Create academic staff group
    if (!isset($supervisors[$staffId])) {

        $supervisors[$staffId] = [
            'name' => trim(
                $row['staff_title'] . ' ' . $row['staff_name']
            ),
            'students' => [],
            'collaborators' => [],
            'own_rows'=> [],
            
            'supervisor_total' => 0.0,
            'cl_total' => 0.0,
            'own_total' => 0.0
        ];
    }

    // Prepare instrument information
    $usageData = [
        'student' => $row['student_name'] ?? '-',
        'instrument' => $row['instrument_name'],
        'acronym' => $row['acronym'],
        'usage' => (string)$row['total_usage'],
        'hours' => number_format(
            (float)$row['total_hours'], 2
        ),
        'charges' => 'RM ' . number_format($charges, 2)
    ];

    // Student usage under supervisor
    if ($row['usage_type'] === 'supervisor') {
        $collaboratorName = trim((string) ($row['collaborator'] ?? ''));
        if ($collaboratorName !== '') {
            if (!isset($supervisors[$staffId]['collaborators'][$collaboratorName])) {
                $supervisors[$staffId]['collaborators'][$collaboratorName] = [
                    'name' => $collaboratorName,
                    'rows' => [],
                    'total_charges' => 0.0
                ];
            }

            $supervisors[$staffId]['collaborators'][$collaboratorName]['rows'][] = $usageData;
            $supervisors[$staffId]['collaborators'][$collaboratorName]['total_charges'] += $charges;
        }

        $studentName = $row['student_name'];
        if (!isset($supervisors[$staffId]['students'][$studentName])) {
            $supervisors[$staffId]['students'][$studentName] = [
                'name' => $studentName,
                'rows' => [],
                'total_charges' => 0.0
            ];
        }

        $supervisors[$staffId]['students'][$studentName]['rows'][] = $usageData;
        $supervisors[$staffId]['students'][$studentName]['total_charges'] += $charges;
        $supervisors[$staffId]['supervisor_total'] += $charges;

    }

    // Academic staff own usage
    else {
        $collaboratorName = trim((string)($row['collaborator']?? ''));
        if ($collaboratorName !== '') {
            if (!isset($supervisors[$staffId]['collaborators'][$collaboratorName])) {
                $supervisors[$staffId]['collaborators'][$collaboratorName] = [
                    'name' => $collaboratorName,
                    'rows' => [],
                    'total_charges' => 0.0
                ];
            }

            $supervisors[$staffId]['collaborators'][$collaboratorName]['rows'][] = $usageData;
            $supervisors[$staffId]['collaborators'][$collaboratorName]['total_charges'] += $charges;
            $supervisors[$staffId]['cl_total'] += $charges;
        } else {
            $supervisors[$staffId]['own_rows'][] = $usageData;
            $supervisors[$staffId]['own_total'] += $charges;
        }

    }

    // Overall charges
    $overallCharges += $charges;
}

    $result->free();
    $stmt->close();

$supervisors = array_values($supervisors);

$template->cloneBlock(
    'block',
    count($supervisors),
    true,
    true
);

foreach ($supervisors as $index => $supervisor) {

    $blockNo = $index + 1;

    // Academic staff name
    $template->setValue(
        "academic_staff#$blockNo",
        escapeTemplateValue($supervisor['name'])
    );
    // Supervisor total
    $template->setValue(
        "total#$blockNo",
        'RM ' . number_format(
            $supervisor['supervisor_total'], 2
        )
    );

    // Own usage total
    $template->setValue(
        "own_total_charges#$blockNo",
        'RM ' . number_format(
            $supervisor['own_total'], 2
        )
    );

    // Combined charges
    $totalCharges =
        $supervisor['supervisor_total'] +
        $supervisor['cl_total'] +
        $supervisor['own_total'];

    $template->setValue(
        "s_charges#$blockNo",
        'RM ' . number_format($totalCharges, 2)
    );

    // ==============================
    // SUPERVISOR USAGE BY STUDENT
    // ==============================

// Get all students under this supervisor
$students = array_values($supervisor['students']);

// Clone student block for each student
$template->cloneBlock(
    "student_block#$blockNo",
    count($students),
    true,
    true
);

// Loop through each student
foreach ($students as $studentIndex => $student) {

    $studentNo = $studentIndex + 1;

    // Combined suffix from academic staff and student blocks
    $suffix = "#$blockNo#$studentNo";

    // Set student name
    $template->setValue(
        "student$suffix",
        escapeTemplateValue($student['name'])
    );

    $template->setValue(
        "student_total_charges$suffix",
        'RM ' . number_format($student['total_charges'], 2) 
    );

    // Prepare instrument rows
    $rows = [];

    foreach ($student['rows'] as $row) {

        $rows[] = [
            "row_instrument$suffix" =>
                escapeTemplateValue($row['instrument']),

            "row_acronym$suffix" =>
                escapeTemplateValue($row['acronym']),

            "row_usage$suffix" =>
                escapeTemplateValue($row['usage']),

            "row_hours$suffix" =>
                escapeTemplateValue($row['hours']),

            "row_charges$suffix" =>
                escapeTemplateValue($row['charges'])
        ];
    }

    // Clone instrument rows for this student
    $template->cloneRowAndSetValues(
        "row_instrument$suffix",
        $rows
    );
    }

    // ==============================
    // ACADEMIC STAFF OWN USAGE (collaborator)
    // ==============================
    $collaborators = array_values($supervisor['collaborators']);
    $template->cloneBlock(
        "cl_block#$blockNo",
        count($collaborators),
        true,
        true
    );

    foreach ($collaborators as $collaboratorIndex => $collaborator) {
        $collaboratorNo = $collaboratorIndex + 1;
        $collabSuffix = "#$blockNo#$collaboratorNo";

        $template->setValue(
            "collaborator$collabSuffix",
            escapeTemplateValue($collaborator['name'])
        );
        $template->setValue(
            "cl_total_charges$collabSuffix",
            'RM ' . number_format($collaborator['total_charges'], 2)
        );

        $collabRows = [];
        foreach ($collaborator['rows'] as $row) {
            $collabRows[] = [
                "cl_row_instrument$collabSuffix" =>
                    escapeTemplateValue($row['instrument']),
                "cl_row_acronym$collabSuffix" =>
                    escapeTemplateValue($row['acronym']),
                "cl_row_usage$collabSuffix" =>
                    escapeTemplateValue($row['usage']),
                "cl_row_hours$collabSuffix" =>
                    escapeTemplateValue($row['hours']),
                "cl_row_charges$collabSuffix" =>
                    escapeTemplateValue($row['charges'])
            ];
        }

        $template->cloneRowAndSetValues(
            "cl_row_instrument$collabSuffix",
            $collabRows
        );
    }

    // ==============================
    // ACADEMIC STAFF OWN USAGE
    // ==============================

    $ownRows = [];

    foreach ($supervisor['own_rows'] as $row) {

        $ownRows[] = [

            "c_row_instrument#$blockNo" =>
                escapeTemplateValue($row['instrument']),

            "c_row_acronym#$blockNo" =>
                escapeTemplateValue($row['acronym']),

            "c_row_usage#$blockNo" =>
                escapeTemplateValue($row['usage']),

            "c_row_hours#$blockNo" =>
                escapeTemplateValue($row['hours']),

            "c_row_charges#$blockNo" =>
                escapeTemplateValue($row['charges'])
        ];
    }

    // Empty row if no own usage
    if (empty($ownRows)) {
        $ownRows[] = [
            "c_row_instrument#$blockNo" => '-',
            "c_row_acronym#$blockNo" => '-',
            "c_row_usage#$blockNo" => '0',
            "c_row_hours#$blockNo" => '0.00',
            "c_row_charges#$blockNo" => 'RM 0.00'
        ];
    }

    $template->cloneRowAndSetValues(
        "c_row_instrument#$blockNo",
        $ownRows
    );
}

$template->setValue(
    'overall_charges',
    escapeTemplateValue('RM ' . number_format($overallCharges, 2))
);

$template->saveAs($outputFile);

$pdfFile = $outputDir . '/Supervisor_report_' . $reportId . '.pdf';
$sofficePath = 'C:\\Program Files\\LibreOffice\\program\\soffice.exe';

if (!is_file($sofficePath)) {
    throw new RuntimeException('LibreOffice executable was not found.');
}

if (!function_exists('exec')) {
    throw new RuntimeException('PHP exec() is disabled.');
}

$profileDir = sys_get_temp_dir() . '\\lo-profile-' . bin2hex(random_bytes(6));
$userInstallation = '-env:UserInstallation=file:///'
    . str_replace('\\', '/', $profileDir);

if (is_file($pdfFile)) {
    unlink($pdfFile);
}

$command = escapeshellarg($sofficePath)
    . ' --headless --norestore --nolockcheck --nofirststartwizard '
    . escapeshellarg($userInstallation)
    . ' --convert-to pdf --outdir '
    . escapeshellarg($outputDir)
    . ' '
    . escapeshellarg($outputFile)
    . ' 2>&1';

exec($command, $conversionOutput, $exitCode);

if ($exitCode !== 0 || !is_file($pdfFile) || filesize($pdfFile) === 0) {
    throw new RuntimeException(
        'PDF conversion failed: ' . implode("\n", $conversionOutput)
    );
}

while (ob_get_level() > 0) {
    ob_end_clean();
}

header('Content-Type: application/pdf');
header('Content-Disposition: attachment; filename="Supervisor_report.pdf"');
header('Content-Length: ' . filesize($pdfFile));
header('Cache-Control: private, no-store');
header('X-Content-Type-Options: nosniff');

readfile($pdfFile);
} catch (Throwable $e) {
    http_response_code(500);
    echo 'Failed to generate report: ' . $e->getMessage();
} finally {
    $dbc->close();
}