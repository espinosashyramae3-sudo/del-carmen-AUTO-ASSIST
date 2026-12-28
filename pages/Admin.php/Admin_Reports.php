<?php
require_once __DIR__ . "/../../php/auth_helpers.php";
require_once __DIR__ . "/../../php/database.php";
require_user_role("admin", "Admin_Sign-In.php");

function admin_report_rows($conn, $sql, $types = "", $params = [])
{
  $statement = mysqli_prepare($conn, $sql);
  if (!$statement) {
    throw new RuntimeException("Unable to prepare a reports query: " . mysqli_error($conn));
  }
  if ($types !== "" && !mysqli_stmt_bind_param($statement, $types, ...$params)) {
    $error = mysqli_stmt_error($statement);
    mysqli_stmt_close($statement);
    throw new RuntimeException("Unable to bind report filters: " . $error);
  }
  if (!mysqli_stmt_execute($statement)) {
    $error = mysqli_stmt_error($statement);
    mysqli_stmt_close($statement);
    throw new RuntimeException("Unable to run a reports query: " . $error);
  }
  $result = mysqli_stmt_get_result($statement);
  if (!$result) {
    $error = mysqli_stmt_error($statement);
    mysqli_stmt_close($statement);
    throw new RuntimeException("Unable to read report results: " . $error);
  }
  $rows = mysqli_fetch_all($result, MYSQLI_ASSOC);
  mysqli_free_result($result);
  mysqli_stmt_close($statement);
  return $rows;
}

function admin_report_one($conn, $sql, $types, $params)
{
  $rows = admin_report_rows($conn, $sql, $types, $params);
  return $rows[0] ?? [];
}

function admin_report_escape_pdf($value)
{
  $value = iconv("UTF-8", "ASCII//TRANSLIT//IGNORE", (string) $value);
  if ($value === false) {
    $value = "";
  }
  $value = preg_replace('/[^\x20-\x7E]/', "?", $value);
  return str_replace(["\\", "(", ")"], ["\\\\", "\\(", "\\)"], $value);
}

function admin_report_download_pdf($reportType, $reportScope, $rangeLabel, $summary, $statuses, $categories, $payments, $paymentStatuses, $paymentMethods, $months, $records)
{
  $lines = [
    "Del Carmen Poblacion Auto Assist",
    "Reports and Analytics",
    "Generated: " . date("M j, Y g:i A"),
    "Report type: " . $reportType,
    "Date range: " . $rangeLabel,
    "",
    "SUMMARY"
  ];
  foreach ($summary as $label => $value) {
    $lines[] = $label . ": " . $value;
  }
  if (in_array($reportScope, ["all", "service_requests"], true)) {
    $lines[] = "";
    $lines[] = "SERVICE REQUEST STATUSES";
    foreach ($statuses as $label => $count) {
      $lines[] = $label . ": " . $count;
    }
  }
  if (in_array($reportScope, ["all", "service_requests", "service_categories"], true)) {
    $lines[] = "";
    $lines[] = "SERVICE CATEGORIES (request counts)";
    foreach ($categories as $category) {
      $lines[] = $category["category"] . ": " . (int) $category["request_count"];
    }
    if (!$categories) {
      $lines[] = "No service categories are available.";
    }
  }
  if (in_array($reportScope, ["all", "payments"], true)) {
    $lines[] = "";
    $lines[] = "PAYMENTS";
    $lines[] = "Recorded payments: " . (int) ($payments["total_payments"] ?? 0)
      . " | Collected: PHP " . number_format((float) ($payments["collected"] ?? 0), 2)
      . " | Paid: " . (int) ($payments["paid_count"] ?? 0)
      . " | Pending: " . (int) ($payments["pending_count"] ?? 0)
      . " | Unpaid: " . (int) ($payments["unpaid_count"] ?? 0);
    foreach ($paymentStatuses as $status => $count) {
      $lines[] = "Payment status " . $status . ": " . $count;
    }
    foreach ($paymentMethods as $method => $count) {
      $lines[] = "Payment method " . $method . ": " . $count;
    }
  }
  if (in_array($reportScope, ["all", "service_requests", "customers", "service_providers"], true)) {
    foreach ($months as $month) {
      if ($reportScope === "customers") {
        $lines[] = "Monthly " . $month["label"] . ": new customers " . $month["customers"]
          . ", customer activity " . $month["customer_activity"];
      } elseif ($reportScope === "service_providers") {
        $lines[] = "Monthly " . $month["label"] . ": new service providers " . ($month["providers"] ?? 0);
      } else {
        $lines[] = "Monthly " . $month["label"] . ": requests " . $month["requests"]
          . ", completed " . $month["completed"] . ", cancelled " . $month["cancelled"]
          . ", customer activity " . $month["customer_activity"]
          . ", new providers " . ($month["providers"] ?? 0);
      }
    }
  }
  $lines[] = "";
  $lines[] = "FILTERED REPORT RECORDS (" . count($records) . ")";
  if ($records) {
    $headers = array_keys($records[0]);
    $lines[] = implode(" | ", $headers);
    foreach ($records as $record) {
      $row = [];
      foreach ($headers as $header) {
        $row[] = (string) ($record[$header] ?? "");
      }
      $lines[] = implode(" | ", $row);
    }
  } else {
    $lines[] = "No matching records.";
  }

  $wrappedLines = [];
  foreach ($lines as $line) {
    $line = iconv("UTF-8", "ASCII//TRANSLIT//IGNORE", (string) $line);
    if ($line === false) {
      $line = "";
    }
    $line = preg_replace('/[^\x20-\x7E]/', "?", $line);
    foreach (explode("\n", wordwrap($line, 100, "\n", true)) as $wrappedLine) {
      $wrappedLines[] = $wrappedLine;
    }
  }
  $pages = array_chunk($wrappedLines, 54);
  if (!$pages) {
    $pages = [[]];
  }

  $objects = [];
  $pageObjectIds = [];
  $objects[1] = "<< /Type /Catalog /Pages 2 0 R >>";
  $objects[3] = "<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica >>";
  foreach ($pages as $pageIndex => $pageLines) {
    $pageId = 4 + $pageIndex * 2;
    $contentId = $pageId + 1;
    $pageObjectIds[] = $pageId . " 0 R";
    $stream = "BT\n/F1 9 Tf\n46 790 Td\n12 TL\n";
    foreach ($pageLines as $line) {
      $stream .= "(" . admin_report_escape_pdf($line) . ") Tj\nT*\n";
    }
    $stream .= "ET";
    $objects[$pageId] = "<< /Type /Page /Parent 2 0 R /MediaBox [0 0 612 842] "
      . "/Resources << /Font << /F1 3 0 R >> >> /Contents " . $contentId . " 0 R >>";
    $objects[$contentId] = "<< /Length " . strlen($stream) . " >>\nstream\n"
      . $stream . "\nendstream";
  }
  $objects[2] = "<< /Type /Pages /Kids [" . implode(" ", $pageObjectIds)
    . "] /Count " . count($pageObjectIds) . " >>";
  ksort($objects);
  $pdf = "%PDF-1.4\n";
  $offsets = [0];
  foreach ($objects as $objectId => $object) {
    $offsets[$objectId] = strlen($pdf);
    $pdf .= $objectId . " 0 obj\n" . $object . "\nendobj\n";
  }
  $xrefOffset = strlen($pdf);
  $objectCount = max(array_keys($objects)) + 1;
  $pdf .= "xref\n0 " . $objectCount . "\n0000000000 65535 f \n";
  for ($id = 1; $id < $objectCount; $id++) {
    $pdf .= sprintf("%010d 00000 n \n", $offsets[$id] ?? 0);
  }
  $pdf .= "trailer\n<< /Size " . $objectCount . " /Root 1 0 R >>\n"
    . "startxref\n" . $xrefOffset . "\n%%EOF";

  header("Content-Type: application/pdf");
  header("Content-Disposition: attachment; filename=\"del-carmen-report-" . date("Ymd") . ".pdf\"");
  header("Content-Length: " . strlen($pdf));
  header("Cache-Control: private, no-store, max-age=0");
  echo $pdf;
  exit;
}

function admin_report_download_xlsx($reportType, $rangeLabel, $records)
{
  $columnsByType = [
    "all" => ["Record type", "Record ID", "Name", "Details", "Status", "Date", "Amount"],
    "service_requests" => ["Request ID", "Customer", "Services", "Status", "Created"],
    "customers" => ["Customer ID", "Name", "Registered"],
    "service_providers" => ["Provider ID", "Name", "Specialization", "Availability", "Joined"],
    "service_categories" => ["Category", "Requests"],
    "payments" => ["Payment ID", "Request ID", "Customer", "Amount", "Method", "Status", "Payment date"]
  ];
  $columns = $columnsByType[$reportType] ?? $columnsByType["all"];
  $rows = [
    ["Del Carmen Poblacion Auto Assist"],
    ["Reports and Analytics"],
    ["Report type", $reportType],
    ["Date range", $rangeLabel],
    ["Generated", date("Y-m-d H:i:s")],
    [],
    $columns
  ];
  foreach ($records as $record) {
    $line = [];
    foreach ($columns as $column) {
      $line[] = $record[$column] ?? "";
    }
    $rows[] = $line;
  }

  $columnName = function ($columnIndex) {
    $name = "";
    for ($number = $columnIndex + 1; $number > 0;) {
      $zeroBasedNumber = $number - 1;
      $name = chr(65 + $zeroBasedNumber % 26) . $name;
      $number = intdiv($zeroBasedNumber, 26);
    }
    return $name;
  };
  $xmlEscape = function ($value) {
    $value = (string) $value;
    $value = preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F]/', "", $value);
    return htmlspecialchars($value, ENT_QUOTES | ENT_XML1, "UTF-8");
  };
  $numericColumns = ["Customer ID", "Provider ID", "Request ID", "Payment ID", "Record ID", "Amount", "Requests"];
  $sheetRows = "";
  foreach ($rows as $rowIndex => $row) {
    $excelRow = $rowIndex + 1;
    $cells = "";
    foreach ($row as $columnIndex => $value) {
      $cellReference = $columnName($columnIndex) . $excelRow;
      $value = (string) $value;
      if (
        isset($columns[$columnIndex]) &&
        in_array($columns[$columnIndex], $numericColumns, true) &&
        preg_match('/^-?\d+(?:\.\d+)?$/', $value)
      ) {
        $cells .= '<c r="' . $cellReference . '"><v>' . $value . '</v></c>';
      } else {
        $cells .= '<c r="' . $cellReference . '" t="inlineStr"><is><t xml:space="preserve">'
          . $xmlEscape($value) . '</t></is></c>';
      }
    }
    $sheetRows .= '<row r="' . $excelRow . '">' . $cells . '</row>';
  }
  $zipFiles = [
    "[Content_Types].xml" => '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
      . '<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">'
      . '<Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/>'
      . '<Default Extension="xml" ContentType="application/xml"/>'
      . '<Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/>'
      . '<Override PartName="/xl/worksheets/sheet1.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/>'
      . '</Types>',
    "_rels/.rels" => '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
      . '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
      . '<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/>'
      . '</Relationships>',
    "xl/workbook.xml" => '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
      . '<workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" '
      . 'xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">'
      . '<sheets><sheet name="Report" sheetId="1" r:id="rId1"/></sheets></workbook>',
    "xl/_rels/workbook.xml.rels" => '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
      . '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
      . '<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet1.xml"/>'
      . '</Relationships>',
    "xl/worksheets/sheet1.xml" => '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
      . '<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main"><sheetData>'
      . $sheetRows . '</sheetData></worksheet>'
  ];
  $zipBody = "";
  $centralDirectory = "";
  $now = getdate();
  $dosTime = ($now["hours"] << 11) | ($now["minutes"] << 5) | (int) ($now["seconds"] / 2);
  $dosDate = (($now["year"] - 1980) << 9) | ($now["mon"] << 5) | $now["mday"];
  foreach ($zipFiles as $name => $contents) {
    $compressed = gzdeflate($contents, 6);
    if ($compressed === false) {
      throw new RuntimeException("Unable to compress the Excel report.");
    }
    $nameLength = strlen($name);
    $compressedLength = strlen($compressed);
    $contentLength = strlen($contents);
    $checksum = crc32($contents);
    $localOffset = strlen($zipBody);
    $zipBody .= pack("VvvvvvVVVvv", 0x04034b50, 20, 0, 8, $dosTime, $dosDate, $checksum, $compressedLength, $contentLength, $nameLength, 0)
      . $name . $compressed;
    $centralDirectory .= pack("VvvvvvvVVVvvvvvVV", 0x02014b50, 20, 20, 0, 8, $dosTime, $dosDate, $checksum, $compressedLength, $contentLength, $nameLength, 0, 0, 0, 0, 0, $localOffset)
      . $name;
  }
  $centralOffset = strlen($zipBody);
  $zipBody .= $centralDirectory;
  $fileCount = count($zipFiles);
  $zipBody .= pack("VvvvvVVv", 0x06054b50, 0, 0, $fileCount, $fileCount, strlen($centralDirectory), $centralOffset, 0);

  header("Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet");
  header("Content-Disposition: attachment; filename=\"del-carmen-report-" . date("Ymd") . ".xlsx\"");
  header("Content-Length: " . strlen($zipBody));
  header("Cache-Control: private, no-store, max-age=0");
  echo $zipBody;
  exit;
}

$reportTypes = [
  "all" => "All Reports",
  "service_requests" => "Service Requests",
  "customers" => "Customers",
  "service_providers" => "Service Providers",
  "service_categories" => "Service Categories",
  "payments" => "Payments"
];
$requestedReportType = $_GET["report_type"] ?? "all";
$requestedDateFilter = $_GET["date_filter"] ?? "this_year";
$reportType = is_string($requestedReportType) ? $requestedReportType : "";
$dateFilter = is_string($requestedDateFilter) ? $requestedDateFilter : "";
$filterMessages = [];
if (!array_key_exists($reportType, $reportTypes)) {
  $reportType = "all";
  $filterMessages[] = "The selected report type was invalid. All Reports is shown instead.";
}
if (!in_array($dateFilter, ["today", "this_week", "this_month", "this_year", "custom"], true)) {
  $dateFilter = "this_year";
  $filterMessages[] = "The selected date filter was invalid. This Year is shown instead.";
}
$showAllReportData = $reportType === "all";
$showRequestAnalytics = $showAllReportData || $reportType === "service_requests";
$showCategoryAnalytics = $showAllReportData
  || $reportType === "service_requests"
  || $reportType === "service_categories";
$showMonthlyAnalytics = $showAllReportData
  || in_array($reportType, ["service_requests", "customers", "service_providers"], true);
$showPaymentAnalytics = $showAllReportData || $reportType === "payments";

$today = new DateTimeImmutable("today");
$endDate = $today->format("Y-m-d");
$requestedStartDate = $_GET["start_date"] ?? "";
$requestedEndDate = $_GET["end_date"] ?? "";
$startDateInput = is_string($requestedStartDate) ? $requestedStartDate : "";
$endDateInput = is_string($requestedEndDate) ? $requestedEndDate : "";
switch ($dateFilter) {
  case "today":
    $startDate = $endDate;
    $rangeLabel = "Today (" . $today->format("M j, Y") . ")";
    break;
  case "this_week":
    $weekStart = $today->modify("monday this week");
    $startDate = $weekStart->format("Y-m-d");
    $rangeLabel = "This Week (" . $weekStart->format("M j") . " - " . $today->format("M j, Y") . ")";
    break;
  case "this_month":
    $monthStart = $today->modify("first day of this month");
    $startDate = $monthStart->format("Y-m-d");
    $rangeLabel = "This Month (" . $today->format("F Y") . ")";
    break;
  case "custom":
    $customStart = $startDateInput;
    $customEnd = $endDateInput;
    $validStart = DateTimeImmutable::createFromFormat("!Y-m-d", $customStart);
    $validEnd = DateTimeImmutable::createFromFormat("!Y-m-d", $customEnd);
    if (
      !$validStart || !$validEnd ||
      $validStart->format("Y-m-d") !== $customStart ||
      $validEnd->format("Y-m-d") !== $customEnd ||
      $customStart > $customEnd
    ) {
      $dateFilter = "this_year";
      $startDate = $today->modify("first day of January")->format("Y-m-d");
      $rangeLabel = "This Year (" . $today->format("Y") . ")";
      $filterMessages[] = "Choose valid custom start and end dates (start must not follow end). This Year is shown instead.";
    } else {
      $startDate = $customStart;
      $endDate = $customEnd;
      $rangeLabel = $validStart->format("M j, Y") . " - " . $validEnd->format("M j, Y");
    }
    break;
  default:
    $startDate = $today->modify("first day of January")->format("Y-m-d");
    $rangeLabel = "This Year (" . $today->format("Y") . ")";
}
$endDateObject = new DateTimeImmutable($endDate);
$endDateExclusive = $endDateObject->modify("+1 day")->format("Y-m-d");
$filterError = implode(" ", $filterMessages);
$dateParams = [$startDate, $endDateExclusive];
$adminUnreadCount = 0;
$reportError = "";
$customerCount = 0;
$providerCount = 0;
$requestTotal = 0;
$completedCount = 0;
$pendingCount = 0;
$cancelledCount = 0;
// Total services currently registered in the services table
$offeredServicesCount = 0;
$requestStatuses = [
  "Pending" => 0,
  "Accepted" => 0,
  "Confirmed" => 0,
  "Processing" => 0,
  "Ongoing" => 0,
  "Completed" => 0,
  "Cancelled" => 0
];
$categories = [];
$monthlyRows = [];
$payments = [
  "total_payments" => 0,
  "collected" => 0,
  "paid_count" => 0,
  "pending_count" => 0,
  "unpaid_count" => 0
];
$paymentStatuses = [];
$paymentMethods = [];
$records = [];

try {
  $unread = admin_report_one(
    $conn,
    "SELECT COUNT(*) AS unread_count FROM notifications WHERE user_id = ? AND is_read = 0",
    "i",
    [(int) $_SESSION["user_id"]]
  );
  $adminUnreadCount = (int) ($unread["unread_count"] ?? 0);

  // GET TOTAL OFFERED SERVICES FROM DATABASE
$offeredServicesSummary = admin_report_one(
    $conn,
    "SELECT COUNT(*) AS total_services FROM services",
    "",
    []
);

$offeredServicesCount = (int) (
    $offeredServicesSummary["total_services"] ?? 0
);

  if (in_array($reportType, ["all", "customers", "service_providers"], true)) {
    $userSummary = admin_report_one(
      $conn,
      "SELECT
         SUM(role = 'customer') AS customers,
         SUM(role = 'mechanic') AS providers
       FROM users
       WHERE created_at >= ? AND created_at < ?",
      "ss",
      $dateParams
    );
    $customerCount = (int) ($userSummary["customers"] ?? 0);
    $providerCount = (int) ($userSummary["providers"] ?? 0);
  }

  $rawStatuses = [];
  if ($showRequestAnalytics || $reportType === "service_categories") {
    $rawStatuses = admin_report_rows(
      $conn,
      "SELECT request_status, COUNT(*) AS request_count
       FROM service_requests
       WHERE created_at >= ? AND created_at < ?
       GROUP BY request_status",
      "ss",
      $dateParams
    );
  }
  foreach ($rawStatuses as $statusRow) {
    $status = strtolower((string) $statusRow["request_status"]);
    $count = (int) $statusRow["request_count"];
    if ($status === "canceled" || $status === "cancelled") {
      $requestStatuses["Cancelled"] += $count;
    } elseif (isset($requestStatuses[ucfirst($status)])) {
      $requestStatuses[ucfirst($status)] += $count;
    }
  }
  $requestTotal = array_sum($requestStatuses);
  $completedCount = $requestStatuses["Completed"];
  $pendingCount = $requestStatuses["Pending"];
  $cancelledCount = $requestStatuses["Cancelled"];

  if ($showCategoryAnalytics) {
    $categories = admin_report_rows(
      $conn,
      "SELECT s.category, COUNT(DISTINCT r.request_id) AS request_count
       FROM services s
       LEFT JOIN request_services rs ON rs.service_id = s.service_id
       LEFT JOIN service_requests r
         ON r.request_id = rs.request_id
        AND r.created_at >= ? AND r.created_at < ?
       GROUP BY s.category
       ORDER BY request_count DESC, s.category",
      "ss",
      $dateParams
    );
  }

  if ($showMonthlyAnalytics) {
  $monthlyRequests = admin_report_rows(
    $conn,
    "SELECT DATE_FORMAT(created_at, '%Y-%m') AS month_key,
            COUNT(*) AS requests,
            SUM(request_status = 'completed') AS completed,
            SUM(request_status IN ('canceled', 'cancelled')) AS cancelled
     FROM service_requests
     WHERE created_at >= ? AND created_at < ?
     GROUP BY month_key",
    "ss",
    $dateParams
  );
  $monthlyUsers = admin_report_rows(
    $conn,
    "SELECT DATE_FORMAT(created_at, '%Y-%m') AS month_key,
            SUM(role = 'customer') AS customer_count,
            SUM(role = 'mechanic') AS provider_count
     FROM users
     WHERE role IN ('customer', 'mechanic') AND created_at >= ? AND created_at < ?
     GROUP BY month_key",
    "ss",
    $dateParams
  );
  $monthlyReviews = admin_report_rows(
    $conn,
    "SELECT DATE_FORMAT(created_at, '%Y-%m') AS month_key, COUNT(*) AS review_count
     FROM reviews
     WHERE created_at >= ? AND created_at < ?
     GROUP BY month_key",
    "ss",
    $dateParams
  );
  $monthStart = new DateTimeImmutable(substr($startDate, 0, 7) . "-01");
  $monthEnd = new DateTimeImmutable(substr($endDate, 0, 7) . "-01");
  $monthData = [];
  foreach ([$monthlyRequests, $monthlyUsers, $monthlyReviews] as $monthSet) {
    foreach ($monthSet as $row) {
      $monthData[$row["month_key"]] = $monthData[$row["month_key"]] ?? [
        "requests" => 0,
        "completed" => 0,
        "cancelled" => 0,
        "customers" => 0,
        "providers" => 0,
        "reviews" => 0
      ];
    }
  }
  foreach ($monthlyRequests as $row) {
    $monthData[$row["month_key"]]["requests"] = (int) $row["requests"];
    $monthData[$row["month_key"]]["completed"] = (int) $row["completed"];
    $monthData[$row["month_key"]]["cancelled"] = (int) $row["cancelled"];
  }
  foreach ($monthlyUsers as $row) {
    $monthData[$row["month_key"]]["customers"] = (int) $row["customer_count"];
    $monthData[$row["month_key"]]["providers"] = (int) $row["provider_count"];
  }
  foreach ($monthlyReviews as $row) {
    $monthData[$row["month_key"]]["reviews"] = (int) $row["review_count"];
  }
  $cursor = $monthStart;
  while ($cursor <= $monthEnd) {
    $monthKey = $cursor->format("Y-m");
    $data = $monthData[$monthKey] ?? [
      "requests" => 0,
      "completed" => 0,
      "cancelled" => 0,
      "customers" => 0,
      "providers" => 0,
      "reviews" => 0
    ];
    $monthlyRows[] = [
      "month_key" => $monthKey,
      "label" => $cursor->format("M Y"),
      "requests" => $data["requests"],
      "completed" => $data["completed"],
      "cancelled" => $data["cancelled"],
      "customers" => $data["customers"],
      "providers" => $data["providers"],
      "reviews" => $data["reviews"],
      "customer_activity" => $data["customers"] + $data["requests"] + $data["reviews"]
    ];
    $cursor = $cursor->modify("+1 month");
  }
  }

  if ($showPaymentAnalytics) {
  $payments = admin_report_one(
    $conn,
    "SELECT COUNT(*) AS total_payments,
            COALESCE(SUM(CASE WHEN LOWER(payment_status) = 'paid' THEN amount ELSE 0 END), 0) AS collected,
            SUM(LOWER(payment_status) = 'paid') AS paid_count,
            SUM(LOWER(payment_status) IN ('pending', 'pending cash', 'for verification')) AS pending_count,
            SUM(LOWER(payment_status) = 'unpaid') AS unpaid_count
     FROM payments
     WHERE COALESCE(payment_date, created_at) >= ?
       AND COALESCE(payment_date, created_at) < ?",
    "ss",
    $dateParams
  );
  $payments["total_payments"] = (int) ($payments["total_payments"] ?? 0);
  $payments["collected"] = (float) ($payments["collected"] ?? 0);
  $payments["paid_count"] = (int) ($payments["paid_count"] ?? 0);
  $payments["pending_count"] = (int) ($payments["pending_count"] ?? 0);
  $payments["unpaid_count"] = (int) ($payments["unpaid_count"] ?? 0);
  $paymentBreakdown = admin_report_rows(
    $conn,
    "SELECT payment_status, payment_method, COUNT(*) AS transaction_count
     FROM payments
     WHERE COALESCE(payment_date, created_at) >= ?
       AND COALESCE(payment_date, created_at) < ?
     GROUP BY payment_status, payment_method",
    "ss",
    $dateParams
  );
  foreach ($paymentBreakdown as $row) {
    $status = (string) $row["payment_status"];
    $method = (string) ($row["payment_method"] ?? "Unspecified");
    $paymentStatuses[$status] = ($paymentStatuses[$status] ?? 0) + (int) $row["transaction_count"];
    $paymentMethods[$method] = ($paymentMethods[$method] ?? 0) + (int) $row["transaction_count"];
  }
  }

  $recordDatePredicate = "created_at >= ? AND created_at < ?";
  switch ($reportType) {
    case "customers":
      $records = admin_report_rows(
        $conn,
        "SELECT user_id AS `Customer ID`, full_name AS `Name`,
                DATE_FORMAT(created_at, '%Y-%m-%d %H:%i') AS `Registered`
         FROM users
         WHERE role = 'customer' AND " . $recordDatePredicate . "
         ORDER BY created_at DESC, user_id DESC",
        "ss",
        $dateParams
      );
      break;
    case "service_providers":
      $records = admin_report_rows(
        $conn,
        "SELECT u.user_id AS `Provider ID`, u.full_name AS `Name`,
                COALESCE(mp.specialization, 'Not specified') AS `Specialization`,
                COALESCE(mp.availability, 'Not set') AS `Availability`,
                DATE_FORMAT(u.created_at, '%Y-%m-%d %H:%i') AS `Joined`
         FROM users u
         LEFT JOIN mechanic_profiles mp ON mp.user_id = u.user_id
         WHERE u.role = 'mechanic' AND u.created_at >= ? AND u.created_at < ?
         ORDER BY u.created_at DESC, u.user_id DESC",
        "ss",
        $dateParams
      );
      break;
    case "service_categories":
      foreach ($categories as $category) {
        $records[] = [
          "Category" => $category["category"],
          "Requests" => (int) $category["request_count"]
        ];
      }
      break;
    case "payments":
      $records = admin_report_rows(
        $conn,
        "SELECT p.payment_id AS `Payment ID`, p.request_id AS `Request ID`,
                u.full_name AS `Customer`, p.amount AS `Amount`,
                COALESCE(p.payment_method, 'Unspecified') AS `Method`,
                p.payment_status AS `Status`,
                DATE_FORMAT(COALESCE(p.payment_date, p.created_at), '%Y-%m-%d %H:%i') AS `Payment date`
         FROM payments p
         INNER JOIN service_requests r ON r.request_id = p.request_id
         INNER JOIN users u ON u.user_id = r.customer_id
         WHERE COALESCE(p.payment_date, p.created_at) >= ?
           AND COALESCE(p.payment_date, p.created_at) < ?
         ORDER BY COALESCE(p.payment_date, p.created_at) DESC, p.payment_id DESC",
        "ss",
        $dateParams
      );
      break;
    case "service_requests":
      $records = admin_report_rows(
        $conn,
        "SELECT r.request_id AS `Request ID`, u.full_name AS `Customer`,
                COALESCE(requested_services.services, r.problem_description) AS `Services`,
                r.request_status AS `Status`,
                DATE_FORMAT(r.created_at, '%Y-%m-%d %H:%i') AS `Created`
         FROM service_requests r
         INNER JOIN users u ON u.user_id = r.customer_id AND u.role = 'customer'
         LEFT JOIN (
           SELECT rs.request_id,
                  GROUP_CONCAT(DISTINCT s.service_name ORDER BY s.service_name SEPARATOR ', ') AS services
           FROM request_services rs
           INNER JOIN services s ON s.service_id = rs.service_id
           GROUP BY rs.request_id
         ) requested_services ON requested_services.request_id = r.request_id
         WHERE r.created_at >= ? AND r.created_at < ?
         ORDER BY r.created_at DESC, r.request_id DESC",
        "ss",
        $dateParams
      );
      break;
    default:
      $requestRecords = admin_report_rows(
        $conn,
        "SELECT r.request_id, u.full_name, r.request_status,
                COALESCE(requested_services.services, r.problem_description) AS services,
                DATE_FORMAT(r.created_at, '%Y-%m-%d %H:%i') AS record_date
         FROM service_requests r
         INNER JOIN users u ON u.user_id = r.customer_id AND u.role = 'customer'
         LEFT JOIN (
           SELECT rs.request_id,
                  GROUP_CONCAT(DISTINCT s.service_name ORDER BY s.service_name SEPARATOR ', ') AS services
           FROM request_services rs
           INNER JOIN services s ON s.service_id = rs.service_id
           GROUP BY rs.request_id
         ) requested_services ON requested_services.request_id = r.request_id
         WHERE r.created_at >= ? AND r.created_at < ?
         ORDER BY r.created_at DESC, r.request_id DESC",
        "ss",
        $dateParams
      );
      foreach ($requestRecords as $row) {
        $records[] = [
          "Record type" => "Service request",
          "Record ID" => $row["request_id"],
          "Name" => $row["full_name"],
          "Details" => $row["services"],
          "Status" => $row["request_status"],
          "Date" => $row["record_date"],
          "Amount" => ""
        ];
      }

      $customerRecords = admin_report_rows(
        $conn,
        "SELECT user_id, full_name, account_status,
                DATE_FORMAT(created_at, '%Y-%m-%d %H:%i') AS record_date
         FROM users
         WHERE role = 'customer' AND created_at >= ? AND created_at < ?
         ORDER BY created_at DESC, user_id DESC",
        "ss",
        $dateParams
      );
      foreach ($customerRecords as $row) {
        $records[] = [
          "Record type" => "Customer",
          "Record ID" => $row["user_id"],
          "Name" => $row["full_name"],
          "Details" => "Registered customer",
          "Status" => $row["account_status"],
          "Date" => $row["record_date"],
          "Amount" => ""
        ];
      }

      $providerRecords = admin_report_rows(
        $conn,
        "SELECT u.user_id, u.full_name, u.account_status,
                COALESCE(mp.specialization, 'Not specified') AS specialization,
                COALESCE(mp.availability, 'Not set') AS availability,
                DATE_FORMAT(u.created_at, '%Y-%m-%d %H:%i') AS record_date
         FROM users u
         LEFT JOIN mechanic_profiles mp ON mp.user_id = u.user_id
         WHERE u.role = 'mechanic' AND u.created_at >= ? AND u.created_at < ?
         ORDER BY u.created_at DESC, u.user_id DESC",
        "ss",
        $dateParams
      );
      foreach ($providerRecords as $row) {
        $records[] = [
          "Record type" => "Service provider",
          "Record ID" => $row["user_id"],
          "Name" => $row["full_name"],
          "Details" => $row["specialization"],
          "Status" => $row["availability"] . " / " . $row["account_status"],
          "Date" => $row["record_date"],
          "Amount" => ""
        ];
      }

      foreach ($categories as $row) {
        $records[] = [
          "Record type" => "Service category",
          "Record ID" => "",
          "Name" => $row["category"],
          "Details" => "Requests: " . (int) $row["request_count"],
          "Status" => "",
          "Date" => $rangeLabel,
          "Amount" => ""
        ];
      }

      $paymentRecords = admin_report_rows(
        $conn,
        "SELECT p.payment_id, p.request_id, u.full_name, p.amount,
                COALESCE(p.payment_method, 'Unspecified') AS payment_method,
                p.payment_status,
                DATE_FORMAT(COALESCE(p.payment_date, p.created_at), '%Y-%m-%d %H:%i') AS record_date
         FROM payments p
         INNER JOIN service_requests r ON r.request_id = p.request_id
         INNER JOIN users u ON u.user_id = r.customer_id
         WHERE COALESCE(p.payment_date, p.created_at) >= ?
           AND COALESCE(p.payment_date, p.created_at) < ?
         ORDER BY COALESCE(p.payment_date, p.created_at) DESC, p.payment_id DESC",
        "ss",
        $dateParams
      );
      foreach ($paymentRecords as $row) {
        $records[] = [
          "Record type" => "Payment",
          "Record ID" => $row["payment_id"],
          "Name" => $row["full_name"],
          "Details" => "Request #" . $row["request_id"] . " · " . $row["payment_method"],
          "Status" => $row["payment_status"],
          "Date" => $row["record_date"],
          "Amount" => number_format((float) $row["amount"], 2)
        ];
      }
      break;
  }

  if (isset($_GET["export"]) && in_array($_GET["export"], ["xlsx", "pdf"], true)) {
    if ($_GET["export"] === "xlsx") {
      admin_report_download_xlsx($reportType, $rangeLabel, $records);
    }
    switch ($reportType) {
      case "customers":
        $summary = ["Total registered customers" => $customerCount];
        break;
      case "service_providers":
        $summary = ["Total service providers" => $providerCount];
        break;
      case "service_requests":
        $summary = [
          "Total service requests" => $requestTotal,
          "Completed services" => $completedCount,
          "Pending requests" => $pendingCount,
          "Cancelled requests" => $cancelledCount
        ];
        break;
      case "service_categories":
        $summary = [
          "Tracked service categories" => count($categories),
          "Total service requests" => $requestTotal
        ];
        break;
      case "payments":
        $summary = [
          "Total recorded payments" => $payments["total_payments"],
          "Total collected (PHP)" => number_format($payments["collected"], 2),
          "Paid transactions" => $payments["paid_count"],
          "Pending payments" => $payments["pending_count"],
          "Unpaid transactions" => $payments["unpaid_count"]
        ];
        break;
      default:
        $summary = [
          "Total registered customers" => $customerCount,
          "Total service providers" => $providerCount,
          "Total service requests" => $requestTotal,
          "Completed services" => $completedCount,
          "Pending requests" => $pendingCount,
          "Cancelled requests" => $cancelledCount
        ];
        break;
    }
    admin_report_download_pdf(
      $reportTypes[$reportType],
      $reportType,
      $rangeLabel,
      $summary,
      $requestStatuses,
      $categories,
      $payments,
      $paymentStatuses,
      $paymentMethods,
      $monthlyRows,
      $records
    );
  }
} catch (Throwable $error) {
  error_log("Unable to load admin reports: " . $error->getMessage());
  $reportError = "Report data could not be loaded. Please try again or contact the system administrator.";
  http_response_code(500);
}

$largestCategory = $categories ? (int) $categories[0]["request_count"] : 0;
$leastCategory = $categories ? (int) $categories[count($categories) - 1]["request_count"] : 0;
$monthlyMetricKey = $reportType === "customers"
  ? "customers"
  : ($reportType === "service_providers" ? "providers" : "requests");
$monthlyMetricLabel = $reportType === "customers"
  ? "new customer registrations"
  : ($reportType === "service_providers" ? "new service provider registrations" : "service requests");
$maxMonthlyValue = 0;
foreach ($monthlyRows as $month) {
  $maxMonthlyValue = max($maxMonthlyValue, (int) $month[$monthlyMetricKey]);
}
$recordColumns = $records ? array_keys($records[0]) : [];
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="theme-color" content="#168486">
  <title>Reports and Analytics | Del Carmen Poblacion Auto Assist</title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="../../css/style.css/Admin_Dashboard.css">
  <link rel="stylesheet" href="../../css/style.css/Admin_Reports.css">
</head>
<body>
  <div class="dashboard-layout" id="dashboardLayout">
    <aside class="sidebar" id="sidebar" aria-label="Admin sidebar">
      <div class="sidebar-heading">
        <a class="sidebar-brand" href="Admin_Home.php">
          <img src="../../assets/images/logo.img/Del%20Carmen%20Poblacion%20Auto%20Auto%20Assist%20Logo.png" alt="" class="brand-logo">
          <span class="brand-copy"><strong>Del Carmen</strong><small>Poblacion Auto Assist</small></span>
        </a>
        <button class="sidebar-close" id="sidebarClose" type="button" aria-label="Close sidebar">×</button>
      </div>
      <nav class="side-nav" aria-label="Admin pages">
        <a class="side-link" href="Admin_Dashboard.php">Dashboard</a>
        <a class="side-link" href="Admin_Customer%20Requests.php">Customer Requests</a>
        <a class="side-link" href="Admin_Service_Locator_Map.php">Service Locator Map</a>
        <a class="side-link" href="Admin_Schedule.php">Schedule</a>
        <a class="side-link" href="Admin_Payments.php">Payment Management</a>
       <a class="side-link current" href="Admin_Reports.php"aria-current="page">Reports</a>
        <a class="side-link" href="Admin_Notifications.php">Notifications</a>
        <a class="side-link t" href="Admin_Settings.php" >Settings</a>
      </nav>
      <div class="account">
        <div class="avatar" aria-hidden="true"><svg viewBox="0 0 48 48"><circle cx="24" cy="17" r="9"></circle><path d="M7 43c1-10 7-15 17-15s16 5 17 15"></path></svg></div>
        <a class="account-copy" href="Admin_Profile.php" aria-label="View admin profile">
          <strong><?= escape_html($_SESSION["full_name"] ?? "Administrator") ?></strong><small>Shop Administrator</small>
        </a>
        <a class="logout-link" href="../../php/logout.php" aria-label="Log out"><span aria-hidden="true">←</span> Log Out</a>
      </div>
    </aside>
    <main class="main-area">
      <header class="topbar">
        <button class="topbar-menu" id="sidebarOpen" type="button" aria-label="Open sidebar" aria-expanded="false">
          <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4 6h16M4 12h16M4 18h16"></path></svg>
        </button>
        <div class="topbar-actions" aria-label="Quick links">
          <a class="topbar-icon home-icon" href="Admin_Home.php" aria-label="Home" title="Home">
            <svg viewBox="0 0 24 24" aria-hidden="true"><path d="m3 10 9-7 9 7"></path><path d="M5 9v12h14V9M9 21v-7h6v7"></path></svg>
          </a>
          <button class="topbar-icon active-menu" id="menuToggle" type="button" aria-label="Toggle sidebar" title="Menu" aria-expanded="true">
            <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M3 6h18M3 12h18M3 18h18"></path></svg>
            <span id="adminAlertBadge" class="notification-badge" <?= $adminUnreadCount === 0 ? "hidden" : "" ?>><?= $adminUnreadCount ?></span>
          </button>
          <a class="topbar-icon" href="Admin_About.php" aria-label="Information" title="Information">
            <svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="12" r="9"></circle><path d="M12 11v5M12 8h.01"></path></svg>
          </a>
        </div>
      </header>
      <section class="reports-content" aria-labelledby="reportsTitle">
        <div class="reports-heading">
          <div>
            <h1 id="reportsTitle">Reports and Analytics</h1>
            <p>Monitor, analyze, and generate reports about customer activities, service requests, service providers, and transactions.</p>
          </div>
        </div>


<!-- PRINT PAPER HEADER -->
<div class="print-report-header">
    <img
        src="../../assets/images/logo.img/Del%20Carmen%20Poblacion%20Auto%20Auto%20Assist%20Logo.png"
        alt="Del Carmen Poblacion Auto Assist Logo"
        class="print-report-logo"
    >

    <div class="print-report-brand">
        <h1>DEL CARMEN POBLACION AUTO ASSIST</h1>
        <p>Vehicle Repair and Roadside Assistance</p>
        <h2>OFFICIAL REPORT</h2>
    </div>

    <div class="print-report-meta">
        <p>Reports and Analytics</p>
        <p><?= date("F d, Y") ?></p>
        <p><?= date("h:i A") ?></p>
    </div>
</div>

<div class="print-report-line"></div>

        

        <form class="report-filters" id="reportFilters" method="get" action="Admin_Reports.php">
          <label>Report type
            <select name="report_type" id="reportType">
              <?php foreach ($reportTypes as $value => $label): ?>
                <option value="<?= escape_html($value) ?>" <?= $reportType === $value ? "selected" : "" ?>><?= escape_html($label) ?></option>
              <?php endforeach; ?>
            </select>
          </label>
          <label>Date range
            <select name="date_filter" id="dateFilter">
              <option value="today" <?= $dateFilter === "today" ? "selected" : "" ?>>Today</option>
              <option value="this_week" <?= $dateFilter === "this_week" ? "selected" : "" ?>>This Week</option>
              <option value="this_month" <?= $dateFilter === "this_month" ? "selected" : "" ?>>This Month</option>
              <option value="this_year" <?= $dateFilter === "this_year" ? "selected" : "" ?>>This Year</option>
              <option value="custom" <?= $dateFilter === "custom" ? "selected" : "" ?>>Custom Date Range</option>
            </select>
          </label>
          <div class="custom-date-fields" id="customDateFields" <?= $dateFilter !== "custom" ? "hidden" : "" ?>>
            <label>Start date<input type="date" name="start_date" id="startDate" value="<?= escape_html($startDateInput) ?>"></label>
            <label>End date<input type="date" name="end_date" id="endDate" value="<?= escape_html($endDateInput) ?>"></label>
          </div>
          <button class="report-button primary-report-button" type="submit" name="generate" value="1">Generate Report</button>
        </form>

        <?php if ($filterError !== ""): ?><p class="report-message report-warning" role="status"><?= escape_html($filterError) ?></p><?php endif; ?>
        <?php if ($reportError !== ""): ?>
          <p class="report-message report-error" role="alert"><?= escape_html($reportError) ?></p>
        <?php else: ?>
          <p class="report-status" id="reportStatus" role="status" aria-live="polite"></p>
          
     








          
          <section class="report-summary-grid" aria-label="Report summary">

          
     
<!-- TOTAL OFFERED SERVICES -->
<article class="report-summary-card offered-services-summary-card">

    <span class="report-icon" aria-hidden="true">
        <svg viewBox="0 0 24 24">
            <path d="M14 6 8 12l4 4 6-6"></path>
            <path d="m6 14-3 3 4 4 3-3"></path>
            <path d="m15 5 4-2 2 2-2 4"></path>
        </svg>
    </span>
<div>
    <h2>Total Offered Services</h2>
    <strong><?= number_format($offeredServicesCount) ?></strong>
</div>

</article>
            <?php if ($showAllReportData || $reportType === "customers"): ?>
              <article class="report-summary-card"><span class="report-icon" aria-hidden="true"><svg viewBox="0 0 24 24"><circle cx="9" cy="8" r="3"></circle><path d="M3 20v-1a6 6 0 0 1 12 0v1M16 5a3 3 0 0 1 0 6m2 3a5 5 0 0 1 3 5v1"></path></svg></span><div><h2>Total Registered Customers</h2><strong><?= number_format($customerCount) ?></strong></div></article>
            <?php endif; ?>





            <?php if ($showAllReportData || $reportType === "service_requests" || $reportType === "service_categories"): ?>
             <article class="report-summary-card"><span class="report-icon" aria-hidden="true"><svg viewBox="0 0 24 24"><path d="M7 4h10l2 2v15H5V6zM9 10h6M9 14h6M9 18h4"></path></svg></span><div><h2>Total Service Requests</h2><strong><?= number_format($requestTotal) ?></strong></div></article>
            <?php endif; ?>


<?php if ($showAllReportData || $reportType === "service_requests"): ?>

    <!-- FIRST: PENDING REQUESTS -->
    <article class="report-summary-card pending-summary-card">
        <!-- Keep your existing Pending Requests icon -->
        <span class="report-icon warning" aria-hidden="true">
            <svg viewBox="0 0 24 24">
                <circle cx="12" cy="12" r="9"></circle>
                <path d="M12 7v5l3 2"></path>
            </svg>
        </span>

        <div>
            <h2>Pending Requests</h2>
            <strong><?= number_format($pendingCount) ?></strong>
        </div>
    </article>


    <!-- SECOND: CANCELLED REQUESTS -->
    <article class="report-summary-card cancelled-summary-card">
        <!-- Keep your existing Cancelled Requests icon -->
        <span class="report-icon danger" aria-hidden="true">
            <svg viewBox="0 0 24 24">
                <circle cx="12" cy="12" r="9"></circle>
                <path d="m9 9 6 6m0-6-6 6"></path>
            </svg>
        </span>

        <div>
            <h2>Cancelled Requests</h2>
            <strong><?= number_format($cancelledCount) ?></strong>
        </div>
    </article>


    <!-- THIRD: COMPLETED SERVICES -->
    <article class="report-summary-card completed-summary-card">
        <!-- Keep your existing Completed Services icon -->
        <span class="report-icon success" aria-hidden="true">
            <svg viewBox="0 0 24 24">
                <circle cx="12" cy="12" r="9"></circle>
                <path d="m8 12 3 3 5-6"></path>
            </svg>
        </span>

        <div>
            <h2>Completed Services</h2>
            <strong><?= number_format($completedCount) ?></strong>
        </div>
    </article>

<?php endif; ?>



            <?php if ($reportType === "service_categories"): ?>
              <article class="report-summary-card"><span class="report-icon" aria-hidden="true"><svg viewBox="0 0 24 24"><path d="M4 5h7v6H4zM13 5h7v6h-7zM4 13h7v6H4zM13 13h7v6h-7z"></path></svg></span><div><h2>Service Categories</h2><strong><?= number_format(count($categories)) ?></strong></div></article>
            <?php endif; ?>
            <?php if ($reportType === "payments"): ?>
              <article class="report-summary-card"><span class="report-icon" aria-hidden="true"><svg viewBox="0 0 24 24"><rect x="3" y="5" width="18" height="14" rx="2"></rect><path d="M3 10h18M7 15h4"></path></svg></span><div><h2>Total Recorded Payments</h2><strong><?= number_format($payments["total_payments"]) ?></strong></div></article>
              <article class="report-summary-card"><span class="report-icon success" aria-hidden="true"><svg viewBox="0 0 24 24"><path d="M4 7h16v12H4zM4 10h16M8 15h3"></path></svg></span><div><h2>Total Collected</h2><strong>₱<?= number_format($payments["collected"], 2) ?></strong></div></article>
              <article class="report-summary-card"><span class="report-icon success" aria-hidden="true"><svg viewBox="0 0 24 24"><circle cx="12" cy="12" r="9"></circle><path d="m8 12 3 3 5-6"></path></svg></span><div><h2>Paid Transactions</h2><strong><?= number_format($payments["paid_count"]) ?></strong></div></article>
              <article class="report-summary-card"><span class="report-icon warning" aria-hidden="true"><svg viewBox="0 0 24 24"><circle cx="12" cy="12" r="9"></circle><path d="M12 7v5l3 2"></path></svg></span><div><h2>Pending Payments</h2><strong><?= number_format($payments["pending_count"]) ?></strong></div></article>
              <article class="report-summary-card"><span class="report-icon danger" aria-hidden="true"><svg viewBox="0 0 24 24"><circle cx="12" cy="12" r="9"></circle><path d="M8 12h8"></path></svg></span><div><h2>Unpaid Transactions</h2><strong><?= number_format($payments["unpaid_count"]) ?></strong></div></article>
            <?php endif; ?>
          </section>
          <p class="report-period-note">Summary statistics for <strong><?= escape_html($reportTypes[$reportType]) ?></strong> during <strong><?= escape_html($rangeLabel) ?></strong>.</p>

          <?php if ($showRequestAnalytics || $showCategoryAnalytics): ?>
            <div class="analytics-grid <?= !$showRequestAnalytics && $showCategoryAnalytics ? "single-analytics" : "" ?>">
              <?php if ($showRequestAnalytics): ?>
                <section class="report-panel" aria-labelledby="requestAnalyticsTitle">
              <div class="panel-heading"><div><h2 id="requestAnalyticsTitle">Service Request Analytics</h2><p>Request statuses based on the existing service request workflow.</p></div></div>
          
<div class="status-chart" role="img" aria-label="Request counts by status">
    <?php
        $largestStatusCount = !empty($requestStatuses)
            ? max(array_map('intval', $requestStatuses))
            : 0;
    ?>

    <?php foreach ($requestStatuses as $status => $count): ?>
        <?php
            $width = $largestStatusCount > 0
                ? round(((int)$count / $largestStatusCount) * 100, 1)
                : 0;
        ?>

    <div class="status-row">
        <span><?= escape_html($status) ?></span>

        <div class="bar-track">
            <?php if ($count > 0): ?>
                <span
                    class="status-bar"
                    style="width: <?= $width ?>%;"
                ></span>
            <?php endif; ?>
        </div>

        <strong><?= number_format($count) ?></strong>
    </div>
<?php endforeach; ?>



              </div>
              <?php if ($requestTotal === 0): ?><p class="report-empty">No service requests were recorded for this period.</p><?php endif; ?>
                </section>
              <?php endif; ?>

              <?php if ($showCategoryAnalytics): ?>
                <section class="report-panel" aria-labelledby="categoryAnalyticsTitle">
              <div class="panel-heading"><div><h2 id="categoryAnalyticsTitle">Service Category Analytics</h2><p>Request counts by the categories stored in the services catalog.</p></div></div>
              <?php if ($categories): ?>
                <div class="category-chart">
                  <?php foreach ($categories as $category): ?>
                    <?php $categoryCount = (int) $category["request_count"]; $categoryWidth = $largestCategory > 0 ? round($categoryCount / $largestCategory * 100, 1) : 0; ?>
                    <div class="category-row">
                      <span><?= escape_html($category["category"]) ?></span>
                      <div class="bar-track"><span class="category-bar" style="width:<?= $categoryWidth ?>%"></span></div>
                      <strong><?= number_format($categoryCount) ?></strong>
                    </div>
                  <?php endforeach; ?>
                </div>
                <?php if ($largestCategory > 0): ?>
                  <p class="category-highlights">
                    Most requested: <strong><?= escape_html($categories[0]["category"]) ?></strong> (<?= number_format((int) $categories[0]["request_count"]) ?>)
                    <span aria-hidden="true">·</span>
                    Least requested: <strong><?= escape_html($categories[count($categories) - 1]["category"]) ?></strong> (<?= number_format($leastCategory) ?>)
                  </p>
                <?php else: ?><p class="report-empty">No requests were recorded for the available service categories in this period.</p><?php endif; ?>
              <?php else: ?><p class="report-empty">No service categories are available in the catalog.</p><?php endif; ?>
                </section>
              <?php endif; ?>
            </div>
          <?php endif; ?>

          <?php if ($showMonthlyAnalytics): ?>
            <section class="report-panel monthly-panel" aria-labelledby="monthlyReportsTitle">
            <div class="panel-heading"><div><h2 id="monthlyReportsTitle">Monthly Reports</h2><p>Monthly <?= escape_html($monthlyMetricLabel) ?> and customer activity for <?= escape_html($rangeLabel) ?>.</p></div></div>
            <?php if ($monthlyRows): ?>
              <div class="monthly-chart" role="img" aria-label="Monthly <?= escape_html($monthlyMetricLabel) ?>">
                <?php foreach ($monthlyRows as $month): ?>
                  <?php $monthlyValue = (int) $month[$monthlyMetricKey]; $height = $maxMonthlyValue > 0 ? max(4, round($monthlyValue / $maxMonthlyValue * 100)) : 4; ?>
                  <div class="month-column" title="<?= escape_html($month["label"] . ": " . $monthlyValue . " " . $monthlyMetricLabel) ?>">
                    <strong><?= number_format($monthlyValue) ?></strong>
                    <span class="month-bar" style="height:<?= $height ?>%"></span>
                    <span class="month-label"><?= escape_html($month["label"]) ?></span>
                  </div>
                <?php endforeach; ?>
              </div>
              <div class="monthly-table-scroll">
                <table class="report-table monthly-table">
                  <?php if ($reportType === "service_providers"): ?>
                    <thead><tr><th>Month</th><th>New providers</th></tr></thead>
                    <tbody><?php foreach ($monthlyRows as $month): ?><tr><td><?= escape_html($month["label"]) ?></td><td><?= number_format($month["providers"]) ?></td></tr><?php endforeach; ?></tbody>
                  <?php elseif ($reportType === "customers"): ?>
                    <thead><tr><th>Month</th><th>Customer activity*</th><th>New customers</th><th>Requests</th><th>Reviews</th></tr></thead>
                    <tbody><?php foreach ($monthlyRows as $month): ?><tr><td><?= escape_html($month["label"]) ?></td><td><?= number_format($month["customer_activity"]) ?></td><td><?= number_format($month["customers"]) ?></td><td><?= number_format($month["requests"]) ?></td><td><?= number_format($month["reviews"]) ?></td></tr><?php endforeach; ?></tbody>
                  <?php else: ?>
                    <thead><tr><th>Month</th><th>Requests</th><th>Completed</th><th>Cancelled</th><th>Customer activity*</th><th>New customers</th><th>New providers</th><th>Reviews</th></tr></thead>
                    <tbody><?php foreach ($monthlyRows as $month): ?><tr><td><?= escape_html($month["label"]) ?></td><td><?= number_format($month["requests"]) ?></td><td><?= number_format($month["completed"]) ?></td><td><?= number_format($month["cancelled"]) ?></td><td><?= number_format($month["customer_activity"]) ?></td><td><?= number_format($month["customers"]) ?></td><td><?= number_format($month["providers"]) ?></td><td><?= number_format($month["reviews"]) ?></td></tr><?php endforeach; ?></tbody>
                  <?php endif; ?>
                </table>
              </div>
              <p class="report-footnote">*Customer activity is the sum of newly registered customers, requests submitted, and reviews submitted; each is counted once as a recorded activity.</p>
            <?php else: ?><p class="report-empty">No monthly activity was recorded for this period.</p><?php endif; ?>
            </section>
          <?php endif; ?>

          <?php if ($showPaymentAnalytics): ?>
          <section class="report-panel payment-panel" aria-labelledby="paymentReportsTitle">
            <div class="panel-heading"><div><h2 id="paymentReportsTitle">Payment and Transaction Reports</h2><p>Payment rows are counted once; collected amounts include transactions marked Paid.</p></div></div>
            <?php if ($reportType !== "payments"): ?>
            <div class="payment-report-stats">
              <article><span>Total recorded payments</span><strong><?= number_format($payments["total_payments"]) ?></strong></article>
              <article><span>Total collected</span><strong>₱<?= number_format($payments["collected"], 2) ?></strong></article>
              <article><span>Paid transactions</span><strong><?= number_format($payments["paid_count"]) ?></strong></article>
              <article><span>Pending payments</span><strong><?= number_format($payments["pending_count"]) ?></strong></article>
              <article><span>Unpaid transactions</span><strong><?= number_format($payments["unpaid_count"]) ?></strong></article>
            </div>
            <?php endif; ?>
            <div class="payment-breakdowns">
              <div><h3>Payment status breakdown</h3>
                <?php if ($paymentStatuses): ?><ul><?php foreach ($paymentStatuses as $status => $count): ?><li><span><?= escape_html($status) ?></span><strong><?= number_format($count) ?></strong></li><?php endforeach; ?></ul><?php else: ?><p class="report-empty">No payment records for this period.</p><?php endif; ?>
              </div>
              <div><h3>Payment method breakdown</h3>
                <?php if ($paymentMethods): ?><ul><?php foreach ($paymentMethods as $method => $count): ?><li><span><?= escape_html(ucwords(str_replace("_", " ", $method))) ?></span><strong><?= number_format($count) ?></strong></li><?php endforeach; ?></ul><?php else: ?><p class="report-empty">No payment methods recorded for this period.</p><?php endif; ?>
              </div>
            </div>
          </section>
          <?php endif; ?>

          <section class="report-panel generated-report" aria-labelledby="generatedReportTitle">
            <div class="panel-heading">
              <div><h2 id="generatedReportTitle">Generate Reports</h2><p><?= escape_html($reportTypes[$reportType]) ?> · <?= escape_html($rangeLabel) ?></p></div>
              <div class="export-actions">
                <button class="report-button" type="submit" form="reportFilters" name="export" value="pdf">Download PDF</button>
                <button class="report-button" type="submit" form="reportFilters" name="export" value="xlsx">Export to Excel</button>
                <button class="report-button" id="printReport" type="button">Print Report</button>
              </div>
            </div>
            <div class="report-records-heading"><h3>Detailed Records</h3><span><?= number_format(count($records)) ?> records</span></div>
            <?php if ($records): ?>
              <div class="report-table-scroll">
                <table class="report-table">
                  <thead><tr><?php foreach ($recordColumns as $column): ?><th scope="col"><?= escape_html($column) ?></th><?php endforeach; ?></tr></thead>
                  <tbody><?php foreach ($records as $record): ?><tr><?php foreach ($recordColumns as $column): ?><td><?= escape_html($record[$column] ?? "") ?></td><?php endforeach; ?></tr><?php endforeach; ?></tbody>
                </table>
              </div>
            <?php else: ?><p class="report-empty">No matching <?= escape_html(strtolower($reportTypes[$reportType])) ?> records were found for this period.</p><?php endif; ?>
          </section>
        <?php endif; ?>
      </section>
    </main>
  </div>
  <script src="../../js/main.js/Admin_Reports.js"></script>
</body>
</html>
