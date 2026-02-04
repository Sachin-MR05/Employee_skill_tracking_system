<?php
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

include 'config.php'; // Include your database connection file

// Check if user is logged in and redirect if not
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$user_id = $_SESSION['user_id'];
$training_id = isset($_GET['training_id']) ? intval($_GET['training_id']) : 0;

if ($training_id === 0) {
    die("Invalid training ID.");
}

// Fetch certificate details from the database
$query = "SELECT
            c.certificate_id,
            c.issue_date,
            c.employee_name,
            c.program_name,
            cc.attendance_percentage,
            tp.Start_Date,
            tp.End_Date,
            tp.Description,
            e.Department,
            e.position
          FROM certificates c
          JOIN course_completion cc ON c.user_id = cc.user_id AND c.training_id = cc.training_id
          JOIN training_programs tp ON c.training_id = tp.Training_ID
          LEFT JOIN employees e ON c.user_id = e.User_ID
          WHERE c.user_id = ? AND c.training_id = ? 
          AND ((cc.attendance_percentage = 100) OR (cc.attendance_percentage >= 70 AND cc.completion_status = 'Completed'))
          AND cc.certification_status = 'Eligible'";

$stmt = $conn->prepare($query);
$stmt->bind_param("ii", $user_id, $training_id);
$stmt->execute();
$result = $stmt->get_result();
$certificate_data = $result->fetch_assoc();
$stmt->close();

if (!$certificate_data) {
    // Check if user is eligible but certificate not generated yet
    $check_eligibility = "SELECT 
        cc.attendance_percentage,
        cc.completion_status,
        cc.certification_status,
        e.Name as employee_name,
        tp.Program_Name as program_name,
        tp.Start_Date,
        tp.End_Date
        FROM course_completion cc
        JOIN employees e ON cc.user_id = e.User_ID
        JOIN training_programs tp ON cc.training_id = tp.Training_ID
        WHERE cc.user_id = ? AND cc.training_id = ?
        AND ((cc.attendance_percentage = 100) OR (cc.attendance_percentage >= 70 AND cc.completion_status = 'Completed'))
        AND cc.certification_status = 'Eligible'";
    
    $check_stmt = $conn->prepare($check_eligibility);
    $check_stmt->bind_param("ii", $user_id, $training_id);
    $check_stmt->execute();
    $eligibility_result = $check_stmt->get_result();
    $eligibility_data = $eligibility_result->fetch_assoc();
    $check_stmt->close();

    if ($eligibility_data) {
        // Generate new certificate
        $cert_id = strtoupper(substr(md5($user_id . $training_id . date('Y-m-d')), 0, 8));
        $insert_cert = "INSERT INTO certificates (user_id, training_id, certificate_id, issue_date, employee_name, program_name) 
                        VALUES (?, ?, ?, CURDATE(), ?, ?)";
        $insert_stmt = $conn->prepare($insert_cert);
        $insert_stmt->bind_param("iisss", $user_id, $training_id, $cert_id, $eligibility_data['employee_name'], $eligibility_data['program_name']);
        
        if ($insert_stmt->execute()) {
            // Fetch the newly created certificate
            $certificate_data = [
                'certificate_id' => $cert_id,
                'issue_date' => date('Y-m-d'),
                'employee_name' => $eligibility_data['employee_name'],
                'program_name' => $eligibility_data['program_name'],
                'attendance_percentage' => $eligibility_data['attendance_percentage'],
                'Start_Date' => $eligibility_data['Start_Date'],
                'End_Date' => $eligibility_data['End_Date']
            ];
        } else {
            die("Error generating certificate. Please try again.");
        }
        $insert_stmt->close();
    } else {
        die("Certificate not found or you are not eligible for this certificate.");
    }
}

// Update download count in the database
$update_download_query = "UPDATE certificates SET download_count = download_count + 1 WHERE user_id = ? AND training_id = ?";
$update_download_stmt = $conn->prepare($update_download_query);
$update_download_stmt->bind_param("ii", $user_id, $training_id);
$update_download_stmt->execute();
$update_download_stmt->close();

$conn->close();

// Generate HTML certificate
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Certificate of Completion - <?php echo htmlspecialchars($certificate_data['employee_name']); ?></title>
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Playfair+Display:wght@400;700&family=Open+Sans:wght@300;400;600&display=swap');
        
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            font-family: 'Open Sans', sans-serif;
            background: linear-gradient(135deg, #f5f7fa 0%, #c3cfe2 100%);
            min-height: 100vh;
            display: flex;
            justify-content: center;
            align-items: center;
            padding: 20px;
        }
        
        .certificate-container {
            background: #ffffff;
            width: 900px;
            height: 650px;
            position: relative;
            box-shadow: 0 20px 40px rgba(0,0,0,0.1);
            border-radius: 15px;
            overflow: hidden;
        }
        
        .certificate-border {
            position: absolute;
            top: 15px;
            left: 15px;
            right: 15px;
            bottom: 15px;
            border: 3px solid #d4af37;
            border-radius: 10px;
        }
        
        .certificate-inner-border {
            position: absolute;
            top: 25px;
            left: 25px;
            right: 25px;
            bottom: 25px;
            border: 1px solid #d4af37;
            border-radius: 5px;
        }
        
        .certificate-content {
            position: absolute;
            top: 40px;
            left: 50px;
            right: 50px;
            bottom: 40px;
            text-align: center;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
        }
        
        .header {
            margin-bottom: 20px;
        }
        
        .company-name {
            font-family: 'Playfair Display', serif;
            font-size: 28px;
            font-weight: 700;
            color: #d4af37;
            margin-bottom: 8px;
            letter-spacing: 2px;
        }
        
        .subtitle {
            font-size: 14px;
            color: #666;
            font-weight: 300;
            letter-spacing: 1px;
        }
        
        .main-content {
            flex: 1;
            display: flex;
            flex-direction: column;
            justify-content: center;
        }
        
        .certificate-title {
            font-family: 'Playfair Display', serif;
            font-size: 42px;
            font-weight: 700;
            color: #333;
            margin-bottom: 30px;
            letter-spacing: 3px;
        }
        
        .certificate-text {
            font-size: 16px;
            color: #555;
            margin-bottom: 15px;
            line-height: 1.6;
        }
        
        .recipient-name {
            font-family: 'Playfair Display', serif;
            font-size: 36px;
            font-weight: 700;
            color: #d4af37;
            margin: 20px 0;
            text-transform: uppercase;
            letter-spacing: 2px;
            border-bottom: 2px solid #d4af37;
            display: inline-block;
            padding-bottom: 5px;
        }
        
        .program-name {
            font-size: 24px;
            font-weight: 600;
            color: #333;
            margin: 20px 0;
            font-style: italic;
        }
        
        .details-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 15px;
            margin: 25px 0;
            font-size: 14px;
            color: #666;
        }
        
        .detail-item {
            display: flex;
            justify-content: space-between;
            padding: 8px 15px;
            background: #f8f9fa;
            border-radius: 5px;
        }
        
        .detail-label {
            font-weight: 600;
            color: #333;
        }
        
        .footer {
            display: flex;
            justify-content: space-between;
            align-items: flex-end;
            margin-top: 30px;
        }
        
        .signature-section {
            text-align: center;
            width: 200px;
        }
        
        .signature-line {
            border-top: 2px solid #333;
            margin-bottom: 8px;
            height: 40px;
            position: relative;
        }
        
        .signature-title {
            font-size: 14px;
            font-weight: 600;
            color: #333;
            margin-bottom: 4px;
        }
        
        .signature-dept {
            font-size: 12px;
            color: #666;
        }
        
        .certificate-id-box {
            position: absolute;
            bottom: 20px;
            right: 20px;
            border: 2px solid #d4af37;
            padding: 10px 15px;
            border-radius: 8px;
            background: #fff;
        }
        
        .certificate-id-label {
            font-size: 10px;
            color: #666;
            font-weight: 600;
            margin-bottom: 2px;
        }
        
        .certificate-id-value {
            font-size: 14px;
            font-weight: 700;
            color: #d4af37;
        }
        
        .verification-info {
            position: absolute;
            bottom: 20px;
            left: 20px;
            font-size: 10px;
            color: #999;
            line-height: 1.4;
        }
        
        .download-button {
            position: fixed;
            top: 20px;
            right: 20px;
            background: #d4af37;
            color: white;
            padding: 12px 24px;
            border: none;
            border-radius: 25px;
            font-size: 14px;
            font-weight: 600;
            cursor: pointer;
            box-shadow: 0 4px 15px rgba(212, 175, 55, 0.3);
            transition: all 0.3s ease;
            z-index: 1000;
        }
        
        .download-button:hover {
            background: #b8941f;
            transform: translateY(-2px);
            box-shadow: 0 6px 20px rgba(212, 175, 55, 0.4);
        }
        
        @media print {
            body {
                background: white;
                padding: 0;
                margin: 0;
            }
            
            .certificate-container {
                box-shadow: none;
                border-radius: 0;
                width: 100%;
                height: 100vh;
            }
            
            .download-button {
                display: none;
            }
        }
        
        .decorative-elements {
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            pointer-events: none;
            overflow: hidden;
        }
        
        .decorative-elements::before {
            content: '';
            position: absolute;
            top: -50px;
            right: -50px;
            width: 200px;
            height: 200px;
            background: linear-gradient(45deg, rgba(212, 175, 55, 0.1), transparent);
            border-radius: 50%;
        }
        
        .decorative-elements::after {
            content: '';
            position: absolute;
            bottom: -50px;
            left: -50px;
            width: 200px;
            height: 200px;
            background: linear-gradient(45deg, rgba(212, 175, 55, 0.1), transparent);
            border-radius: 50%;
        }
    </style>
</head>
<body>
    <button class="download-button" onclick="window.print()">📄 Download PDF</button>
    
    <div class="certificate-container">
        <div class="decorative-elements"></div>
        <div class="certificate-border"></div>
        <div class="certificate-inner-border"></div>
        
        <div class="certificate-content">
            <div class="header">
                <div class="company-name">EMPLOYEE SKILL TRACKING SYSTEM</div>
                <div class="subtitle">PROFESSIONAL DEVELOPMENT & TRAINING DIVISION</div>
            </div>
            
            <div class="main-content">
                <div class="certificate-title">CERTIFICATE OF COMPLETION</div>
                
                <div class="certificate-text">This is to certify that</div>
                
                <div class="recipient-name"><?php echo htmlspecialchars($certificate_data['employee_name']); ?></div>
                
                <div class="certificate-text">has successfully completed the training program</div>
                
                <div class="program-name">"<?php echo htmlspecialchars($certificate_data['program_name']); ?>"</div>
                
                <div class="details-grid">
                    <div class="detail-item">
                        <span class="detail-label">Training Period:</span>
                        <span><?php echo date('M d, Y', strtotime($certificate_data['Start_Date'])) . ' - ' . date('M d, Y', strtotime($certificate_data['End_Date'])); ?></span>
                    </div>
                    <div class="detail-item">
                        <span class="detail-label">Attendance Rate:</span>
                        <span><?php echo $certificate_data['attendance_percentage']; ?>%</span>
                    </div>
                    <?php if (!empty($certificate_data['Department'])): ?>
                    <div class="detail-item">
                        <span class="detail-label">Department:</span>
                        <span><?php echo htmlspecialchars($certificate_data['Department']); ?></span>
                    </div>
                    <?php endif; ?>
                    <div class="detail-item">
                        <span class="detail-label">Date of Issue:</span>
                        <span><?php echo date('M d, Y', strtotime($certificate_data['issue_date'])); ?></span>
                    </div>
                </div>
            </div>
            
            <div class="footer">
                <div class="signature-section">
                    <div class="signature-line"></div>
                    <div class="signature-title">HR Manager</div>
                    <div class="signature-dept">Human Resources Department</div>
                </div>
                
                <div class="signature-section">
                    <div class="signature-line"></div>
                    <div class="signature-title">Training Coordinator</div>
                    <div class="signature-dept">Professional Development</div>
                </div>
            </div>
        </div>
        
        <div class="certificate-id-box">
            <div class="certificate-id-label">CERTIFICATE ID</div>
            <div class="certificate-id-value"><?php echo htmlspecialchars($certificate_data['certificate_id']); ?></div>
        </div>
        
        <div class="verification-info">
            Verify this certificate at: www.yourcompany.com/verify<br>
            This certificate is digitally generated and verified.
        </div>
    </div>
    
    <script>
        // Auto-trigger print dialog when page loads
        // window.addEventListener('load', function() {
        //     setTimeout(function() {
        //         window.print();
        //     }, 1000);
        // });
    </script>
</body>
</html>