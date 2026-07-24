<?php
require_once __DIR__ . '/../includes/functions.php';
check_auth();

$user_id = $_SESSION['user_id'];
$db = get_db();

$format = sanitize($_GET['format'] ?? '');
if ($format !== 'pdf' && $format !== 'excel' && $format !== 'csv') {
    set_flash_message('danger', 'Invalid export format specified.');
    header("Location: /expense-tracker/reports/index.php");
    exit();
}

// Read filter parameters
$search = trim($_GET['search'] ?? '');
$type_filter = trim($_GET['type'] ?? '');
$category_filter = trim($_GET['category'] ?? '');
$start_date = trim($_GET['start_date'] ?? '');
$end_date = trim($_GET['end_date'] ?? '');
$sort_by = trim($_GET['sort_by'] ?? 'date_desc');

// Build SQL query
$params = ['user_id' => $user_id];
$where_income = "i.user_id = :user_id";
$where_expense = "e.user_id = :user_id";

if (!empty($search)) {
    $where_income .= " AND (i.source LIKE :search OR i.description LIKE :search)";
    $where_expense .= " AND (e.payment_method LIKE :search OR e.description LIKE :search OR c.category_name LIKE :search)";
    $params['search'] = '%' . $search . '%';
}

if (!empty($start_date)) {
    $where_income .= " AND i.income_date >= :start_date";
    $where_expense .= " AND e.expense_date >= :start_date";
    $params['start_date'] = $start_date;
}

if (!empty($end_date)) {
    $where_income .= " AND i.income_date <= :end_date";
    $where_expense .= " AND e.expense_date <= :end_date";
    $params['end_date'] = $end_date;
}

if (!empty($category_filter)) {
    $where_expense .= " AND e.category_id = :category_id";
    $params['category_id'] = intval($category_filter);
}

// Assemble query depending on type filter
$query = "";
if ($type_filter === 'income') {
    $query = "
        SELECT 'income' AS type, i.amount, i.source AS details, NULL AS category_name, i.income_date AS t_date, i.description 
        FROM income i
        WHERE {$where_income}
    ";
} elseif ($type_filter === 'expense') {
    $query = "
        SELECT 'expense' AS type, e.amount, e.payment_method AS details, c.category_name, e.expense_date AS t_date, e.description 
        FROM expense e
        JOIN categories c ON e.category_id = c.category_id
        WHERE {$where_expense}
    ";
} else {
    if (!empty($category_filter)) {
        $query = "
            SELECT 'expense' AS type, e.amount, e.payment_method AS details, c.category_name, e.expense_date AS t_date, e.description 
            FROM expense e
            JOIN categories c ON e.category_id = c.category_id
            WHERE {$where_expense}
        ";
    } else {
        $query = "
            SELECT 'income' AS type, i.amount, i.source AS details, NULL AS category_name, i.income_date AS t_date, i.description 
            FROM income i
            WHERE {$where_income}
            UNION ALL
            SELECT 'expense' AS type, e.amount, e.payment_method AS details, c.category_name, e.expense_date AS t_date, e.description 
            FROM expense e
            JOIN categories c ON e.category_id = c.category_id
            WHERE {$where_expense}
        ";
    }
}

// Apply Sorting
switch ($sort_by) {
    case 'date_asc':
        $query .= " ORDER BY t_date ASC";
        break;
    case 'amount_asc':
        $query .= " ORDER BY amount ASC";
        break;
    case 'amount_desc':
        $query .= " ORDER BY amount DESC";
        break;
    case 'date_desc':
    default:
        $query .= " ORDER BY t_date DESC";
        break;
}

$stmt = $db->prepare($query);
$stmt->execute($params);
$transactions = $stmt->fetchAll();

// Total aggregate
$total_income = 0.00;
$total_expense = 0.00;
foreach ($transactions as $t) {
    if ($t['type'] === 'income') {
        $total_income += (float)$t['amount'];
    } else {
        $total_expense += (float)$t['amount'];
    }
}
$net_savings = $total_income - $total_expense;


// EXPORT EXCEL FORMAT
if ($format === 'excel') {
    header("Content-Type: application/vnd.ms-excel");
    header("Content-Disposition: attachment; filename=\"transactions_report_" . date('Ymd') . ".xls\"");
    header("Pragma: no-cache");
    header("Expires: 0");

    echo "<table border='1'>";
    echo "<tr><th colspan='6' style='font-size:16px; font-weight:bold;'>Personal Expense Tracker - Transactions Report</th></tr>";
    echo "<tr><th colspan='6'>Report Generated Date: " . date('Y-m-d H:i:s') . "</th></tr>";
    echo "<tr>
            <th>Date</th>
            <th>Type</th>
            <th>Detail / Method</th>
            <th>Category</th>
            <th>Description</th>
            <th>Amount ($)</th>
          </tr>";

    foreach ($transactions as $t) {
        $type = ucfirst($t['type']);
        $amount = ($t['type'] === 'income' ? '+' : '-') . number_format($t['amount'], 2);
        $category = $t['category_name'] ? $t['category_name'] : '-';
        echo "<tr>
                <td>{$t['t_date']}</td>
                <td>{$type}</td>
                <td>" . htmlspecialchars($t['details']) . "</td>
                <td>" . htmlspecialchars($category) . "</td>
                <td>" . htmlspecialchars($t['description'] ?? '') . "</td>
                <td>{$amount}</td>
              </tr>";
    }

    echo "<tr><td colspan='6'></td></tr>";
    echo "<tr>
            <td colspan='5' align='right'><strong>Total Income:</strong></td>
            <td>$" . number_format($total_income, 2) . "</td>
          </tr>";
    echo "<tr>
            <td colspan='5' align='right'><strong>Total Expense:</strong></td>
            <td>$" . number_format($total_expense, 2) . "</td>
          </tr>";
    echo "<tr>
            <td colspan='5' align='right'><strong>Net Savings:</strong></td>
            <td>$" . number_format($net_savings, 2) . "</td>
          </tr>";
    echo "</table>";
    exit();
}

// EXPORT CSV FORMAT
if ($format === 'csv') {
    header("Content-Type: text/csv; charset=utf-8");
    header("Content-Disposition: attachment; filename=\"transactions_report_" . date('Ymd') . ".csv\"");
    $output = fopen("php://output", "w");
    
    // Add UTF-8 BOM for proper excel encoding
    fputs($output, "\xEF\xBB\xBF");
    
    fputcsv($output, ['Personal Expense Tracker Report']);
    fputcsv($output, ['Generated:', date('Y-m-d H:i:s')]);
    fputcsv($output, []); // Blank line
    fputcsv($output, ['Date', 'Type', 'Detail / Method', 'Category', 'Description', 'Amount ($)']);

    foreach ($transactions as $t) {
        $type = ucfirst($t['type']);
        $amount = ($t['type'] === 'income' ? '+' : '-') . number_format($t['amount'], 2);
        $category = $t['category_name'] ? $t['category_name'] : '-';
        fputcsv($output, [
            $t['t_date'],
            $type,
            $t['details'],
            $category,
            $t['description'] ?? '',
            $amount
        ]);
    }

    fputcsv($output, []);
    fputcsv($output, ['', '', '', '', 'Total Income', '$' . number_format($total_income, 2)]);
    fputcsv($output, ['', '', '', '', 'Total Expense', '$' . number_format($total_expense, 2)]);
    fputcsv($output, ['', '', '', '', 'Net Savings', '$' . number_format($net_savings, 2)]);
    fclose($output);
    exit();
}

// EXPORT PDF FORMAT
if ($format === 'pdf') {
    require_once __DIR__ . '/../fpdf/fpdf.php';

    class PDF extends FPDF {
        // Page header
        function Header() {
            $this->SetFont('Arial', 'B', 15);
            $this->SetTextColor(99, 102, 241); // Accent Purple
            $this->Cell(0, 10, 'Personal Expense Tracker', 0, 1, 'C');
            $this->SetFont('Arial', 'I', 10);
            $this->SetTextColor(120, 120, 120);
            $this->Cell(0, 6, 'Financial Statement Report', 0, 1, 'C');
            $this->Ln(8);
        }

        // Page footer
        function Footer() {
            $this->SetY(-15);
            $this->SetFont('Arial', 'I', 8);
            $this->SetTextColor(150, 150, 150);
            $this->Cell(0, 10, 'Page ' . $this->PageNo() . '/{nb}', 0, 0, 'C');
        }
    }

    $pdf = new PDF();
    $pdf->AliasNbPages();
    $pdf->AddPage();
    $pdf->SetFont('Arial', '', 10);

    // Metadata
    $pdf->SetTextColor(50, 50, 50);
    $pdf->Cell(50, 6, 'Generated For: ' . $_SESSION['fullname'], 0, 0);
    $pdf->Cell(0, 6, 'Date Generated: ' . date('Y-m-d H:i:s'), 0, 1, 'R');
    $pdf->Ln(5);

    // Table Header
    $pdf->SetFillColor(30, 41, 59); // Slate Dark
    $pdf->SetTextColor(255, 255, 255);
    $pdf->SetDrawColor(50, 50, 50);
    $pdf->SetLineWidth(.3);
    $pdf->SetFont('Arial', 'B', 9);

    $pdf->Cell(22, 8, 'Date', 1, 0, 'C', true);
    $pdf->Cell(18, 8, 'Type', 1, 0, 'C', true);
    $pdf->Cell(35, 8, 'Detail / Method', 1, 0, 'L', true);
    $pdf->Cell(32, 8, 'Category', 1, 0, 'L', true);
    $pdf->Cell(55, 8, 'Description', 1, 0, 'L', true);
    $pdf->Cell(28, 8, 'Amount', 1, 1, 'R', true);

    // Table Data
    $pdf->SetTextColor(30, 30, 30);
    $pdf->SetFont('Arial', '', 9);
    
    $fill = false;
    foreach ($transactions as $t) {
        $pdf->SetFillColor(245, 245, 245);
        
        $date = $t['t_date'];
        $type = ucfirst($t['type']);
        $details = $t['details'];
        $category = $t['category_name'] ? $t['category_name'] : '-';
        $description = $t['description'] ? $t['description'] : '';
        
        // Truncate strings if too long
        if (strlen($details) > 20) $details = substr($details, 0, 18) . '..';
        if (strlen($category) > 18) $category = substr($category, 0, 16) . '..';
        if (strlen($description) > 30) $description = substr($description, 0, 28) . '..';

        $amount = ($t['type'] === 'income' ? '+' : '-') . '$' . number_format($t['amount'], 2);
        
        if ($t['type'] === 'income') {
            $pdf->SetTextColor(16, 124, 65); // Green color for income
        } else {
            $pdf->SetTextColor(220, 53, 69); // Red color for expense
        }

        $pdf->Cell(22, 7, $date, 1, 0, 'C', $fill);
        $pdf->Cell(18, 7, $type, 1, 0, 'C', $fill);
        
        $pdf->SetTextColor(30, 30, 30); // reset color
        $pdf->Cell(35, 7, $details, 1, 0, 'L', $fill);
        $pdf->Cell(32, 7, $category, 1, 0, 'L', $fill);
        $pdf->Cell(55, 7, $description, 1, 0, 'L', $fill);
        
        if ($t['type'] === 'income') {
            $pdf->SetTextColor(16, 124, 65);
        } else {
            $pdf->SetTextColor(220, 53, 69);
        }
        $pdf->Cell(28, 7, $amount, 1, 1, 'R', $fill);
        
        $fill = !$fill;
    }

    $pdf->SetTextColor(30, 30, 30);
    $pdf->Ln(5);
    
    // Aggregates
    $pdf->SetFont('Arial', 'B', 10);
    $pdf->Cell(130, 7, '', 0, 0);
    $pdf->Cell(32, 7, 'Total Income:', 0, 0, 'R');
    $pdf->SetTextColor(16, 124, 65);
    $pdf->Cell(28, 7, '$' . number_format($total_income, 2), 0, 1, 'R');
    
    $pdf->SetTextColor(30, 30, 30);
    $pdf->Cell(130, 7, '', 0, 0);
    $pdf->Cell(32, 7, 'Total Expense:', 0, 0, 'R');
    $pdf->SetTextColor(220, 53, 69);
    $pdf->Cell(28, 7, '$' . number_format($total_expense, 2), 0, 1, 'R');
    
    $pdf->SetTextColor(30, 30, 30);
    $pdf->Cell(130, 7, '', 0, 0);
    $pdf->Cell(32, 7, 'Net Savings:', 0, 0, 'R');
    if ($net_savings >= 0) {
        $pdf->SetTextColor(16, 124, 65);
    } else {
        $pdf->SetTextColor(220, 53, 69);
    }
    $pdf->Cell(28, 7, '$' . number_format($net_savings, 2), 0, 1, 'R');

    $pdf->Output('I', 'transactions_report_' . date('Ymd') . '.pdf');
    exit();
}
?>
