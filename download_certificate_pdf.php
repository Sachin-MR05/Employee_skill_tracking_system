<?php
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}
include 'config.php';

// You'll need to install TCPDF: composer require tecnickcom/tcpdf
// Or download TCPDF manually and include it
require_once('tcpdf/tcpdf.php');

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$user_id = $_SESSION['user_id'];
$training_id = isset($_GET['training_id']) ? intval($_GET['training_id']) : 0;

if (!$training_id) {
    die("Invalid training ID");
}

// Verify eligibility and get training details (same query as before)
$query = "SELECT tp.Training_ID as training_id, tp.Program_Name as program_name, 
          tp.Description as description, tp.skills, tp.Start_Date as start_date, tp.End_Date as end_date,
          e.Name as employee_name, e.Employee_ID as employee_id,
          (SELECT COUNT(*) FROM attendance 
           WHERE user_id = ? AND training_id = tp.Training_ID AND status = 'Present') as days_attended,
          (DATEDIFF(tp.End_Date, tp.Start_Date) + 1) as total_days,
          ROUND((SELECT COUNT(*) FROM attendance 
                 WHERE user_id = ? AND training_id = tp.Training_ID AND status = 'Present') / 
                (DATEDIFF(tp.End_Date, tp.Start_Date) + 1) * 100, 2) as attendance_percentage,
          cc.completion_date, cc.certification_status
          FROM training_programs tp
          JOIN enrollments en ON en.training_id = tp.Training_ID
          JOIN employees e ON e.User_ID = ?
          LEFT JOIN course_completion cc ON cc.user_id = ? AND cc.training_id = tp.Training_ID
          WHERE tp.Training_ID = ? AND en.user_id = ?";

$stmt = $conn->prepare($query);
$stmt->bind_param("iiiiii", $user_id, $user_id, $user_id, $user_id, $training_id, $user_id);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 0) {
    die("Training program not found or you are not enrolled in this program");
}

$training = $result->fetch_assoc();

// Check if eligible for certificate
if ($training['attendance_percentage'] < 70 || $training['certification_status'] !== 'Eligible') {
    die("You are not eligible for a certificate. Minimum 70% attendance required.");
}

// Generate unique certificate ID
$cert_id = strtoupper(substr(md5($user_id . $training_id . $training['completion_date']), 0, 8));

// Check/Insert certificate record
$cert_check = "SELECT certificate_id FROM certificates WHERE user_id = ? AND training_id = ?";
$cert_stmt = $conn->prepare($cert_check);
$cert_stmt->bind_param("ii", $user_id, $training_id);
$cert_stmt->execute();
$cert_result = $cert_stmt->get_result();

if ($cert_result->num_rows === 0) {
    $insert_cert = "INSERT INTO certificates (user_id, training_id, certificate_id, issue_date, employee_name, program_name) 
                    VALUES (?, ?, ?, CURDATE(), ?, ?)";
    $insert_stmt = $conn->prepare($insert_cert);
    $insert_stmt->bind_param("iisss", $user_id, $training_id, $cert_id, $training['employee_name'], $training['program_name']);
    $insert_stmt->execute();
} else {
    // Update download count
    $update_count = "UPDATE certificates SET download_count = download_count + 1 WHERE user_id = ? AND training_id = ?";
    $update_stmt = $conn->prepare($update_count);
    $update_stmt->bind_param("ii", $user_id, $training_id);
    $update_stmt->execute();
}

// Create PDF Certificate
class CertificatePDF extends TCPDF {
    public function Header() {
        // Custom header if needed
    }
    
    public function Footer() {
        // Custom footer if needed
    }
}

// Create new PDF document
$pdf = new CertificatePDF('L', PDF_UNIT, 'A4', true, 'UTF-8', false);

// Set document information
$pdf->SetCreator('Employee Skill Tracking System');
$pdf->SetAuthor('HR Department');
$pdf->SetTitle('Certificate of Completion - ' . $training['program_name']);
$pdf->SetSubject('Training Certificate');

// Remove default header/footer
$pdf->setPrintHeader(false);
$pdf->setPrintFooter(false);

// Set margins
$pdf->SetMargins(15, 15, 15);
$pdf->SetAutoPageBreak(false, 0);

// Add a page
$pdf->AddPage();

// Set background color
$pdf->SetFillColor(248, 249, 250);
$pdf->Rect(0, 0, 297, 210, 'F');

// Add border
$pdf->SetLineWidth(2);
$pdf->SetDrawColor(44, 90, 160);
$pdf->Rect(10, 10, 277, 190);

// Add inner border
$pdf->SetLineWidth(0.5);
$pdf->SetDrawColor(212, 175, 55);
$pdf->Rect(15, 15, 267, 180);

// Add decorative corners
$pdf->SetFillColor(212, 175, 55);
// Top corners
$pdf->Polygon(array(15, 15, 25, 15, 15, 25), 'F');
$pdf->Polygon(array(282, 15, 282, 25, 272, 15), 'F');
// Bottom corners
$pdf->Polygon(array(15, 195, 25, 195, 15, 185), 'F');
$pdf->Polygon(array(282, 195, 282, 185, 272, 195), 'F');

// Company Logo/Circle
$pdf->SetFillColor(44, 90, 160);
$pdf->Circle(148.5, 40, 15, 0, 360, 'F');
$pdf->SetTextColor(255, 255, 255);
$pdf->SetFont('helvetica', 'B', 16);
$pdf->Text(142, 37, 'ESK');

// Certificate Title
$pdf->SetTextColor(44, 90, 160);
$pdf->SetFont('times', 'B', 36);
$pdf->Text(95, 70, 'CERTIFICATE');
$pdf->SetFont('times', 'I', 20);
$pdf->SetTextColor(212, 175, 55);
$pdf->Text(115, 85, 'of Completion');

// Recipient section
$pdf->SetTextColor(0, 0, 0);
$pdf->SetFont('times', '', 16);
$pdf->Text(110, 105, 'This is to certify that');

// Employee name
$pdf->SetFont('times', 'B', 24);
$pdf->SetTextColor(44, 90, 160);
$name_width = $pdf->GetStringWidth($training['employee_name']);
$name_x = (297 - $name_width) / 2;
$pdf->Text($name_x, 125, $training['employee_name']);

// Underline for name
$pdf->SetDrawColor(212, 175, 55);
$pdf->SetLineWidth(1);
$pdf->Line($name_x, 130, $name_x + $name_width, 130);

// Completion text
$pdf->SetTextColor(0, 0, 0);
$pdf->SetFont('times', '', 14);
$pdf->Text(85, 145, 'has successfully completed the training program');

// Program name
$pdf->SetFont('times', 'BI', 20);
$pdf->SetTextColor(212, 175, 55);
$program_width = $pdf->GetStringWidth($training['program_name']);
$program_x = (297 - $program_width) / 2;
$pdf->Text($program_x, 160, $training['program_name']);

// Program details box
$pdf->SetFillColor(248, 249, 250);
$pdf->SetDrawColor(222, 226, 230);
$pdf->Rect(40, 170, 217, 25, 'DF');

$pdf->SetFont('helvetica', '', 10);
$pdf->SetTextColor(0, 0, 0);
$details = 'Program Duration: ' . date('F j, Y', strtotime($training['start_date'])) . ' - ' . date('F j, Y', strtotime($training['end_date'])) . 
           '  |  Attendance: ' . $training['days_attended'] . '/' . $training['total_days'] . ' days (' . $training['attendance_percentage'] . '%)' .
           '  |  Employee ID: EMP-' . sprintf('%04d', $training['employee_id']);
$pdf->Text(45, 178, 'Program Details:');
$pdf->SetFont('helvetica', '', 9);
$pdf->MultiCell(207, 4, $details, 0, 'L', false, 1, 45, 182);

// Skills section
$pdf->SetFont('helvetica', 'B', 10);
$pdf->Text(45, 188, 'Skills & Competencies: ');
$pdf->SetFont('helvetica', '', 9);
$pdf->Text(130, 188, $training['skills']);

// Signature lines
$pdf->SetDrawColor(0, 0, 0);
$pdf->SetLineWidth(0.5);
// HR Manager signature
$pdf->Line(50, 215, 120, 215);
$pdf->SetFont('helvetica', 'B', 8);
$pdf->Text(70, 220, 'HR Manager');

// Training Coordinator signature
$pdf->Line(177, 215, 247, 215);
$pdf->Text(185, 220, 'Training Coordinator');

// Certificate ID and date
$pdf->SetFont('helvetica', '', 8);
$pdf->SetTextColor(150, 150, 150);
$pdf->Text(20, 225, 'Certificate ID: ' . $cert_id);
$pdf->Text(220, 225, 'Issued: ' . date('F j, Y'));

// Add watermark
$pdf->SetAlpha(0.1);
$pdf->SetTextColor(212, 175, 55);
$pdf->SetFont('helvetica', 'B', 60);
$pdf->StartTransform();
$pdf->Rotate(-45, 148.5, 105);
$pdf->Text(90, 110, 'CERTIFIED');
$pdf->StopTransform();
$pdf->SetAlpha(1);

// Output PDF
$filename = 'Certificate_' . str_replace(' ', '_', $training['program_name']) . '_' . str_replace(' ', '_', $training['employee_name']) . '.pdf';
$pdf->Output($filename, 'D');

$stmt->close();
$conn->close();
?>