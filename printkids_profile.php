<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Authentication check
if (!isset($_SESSION['account_id']) && !isset($_SESSION['user_id'])) {
    header("Location: index.php");
    exit;
}

require_once __DIR__ . '/db.php';

$childId = (int)($_GET['id'] ?? 0);

if ($childId <= 0) {
    echo "Invalid Child ID provided.";
    exit;
}

// Fetch complete record for the selected child
try {
    $stmt = $pdo->prepare("SELECT *, TIMESTAMPDIFF(YEAR, dob, CURDATE()) AS age FROM children WHERE id = ?");
    $stmt->execute([$childId]);
    $child = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$child) {
        echo "Child record not found.";
        exit;
    }
} catch (PDOException $e) {
    echo "Database error: " . htmlspecialchars($e->getMessage());
    exit;
}

// Format names & paths
$fullName = trim($child['first_name'] . ' ' . $child['second_name'] . ' ' . $child['surname']);
$photoPath = !empty($child['passport_photo']) && file_exists(__DIR__ . '/uploads/photos/' . $child['passport_photo']) 
    ? 'uploads/photos/' . htmlspecialchars($child['passport_photo']) 
    : 'https://via.placeholder.com/150?text=No+Photo';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Child Profile - <?= htmlspecialchars($fullName) ?></title>

    <!-- Favicon -->
    <link rel="icon" type="image/png" href="logo.png">
    
    <!-- Font Awesome & Google Fonts -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">

    <!-- html2pdf Library -->
    <script src="https://cdnjs.cloudflare.com/ajax/libs/html2pdf.js/0.10.1/html2pdf.bundle.min.js"></script>

    <style>
        * {
            box-sizing: border-box;
            -webkit-print-color-adjust: exact !important;
            print-color-adjust: exact !important;
        }

        body {
            margin: 0;
            padding: 20px 0;
            font-family: 'Inter', sans-serif;
            background-color: #e2e8f0;
            color: #0f172a;
        }

        /* Top Action Bar */
        .no-print-bar {
            width: 794px;
            margin: 0 auto 15px auto;
            background: #ffffff;
            padding: 10px 20px;
            border-radius: 10px;
            box-shadow: 0 4px 15px rgba(0, 0, 0, 0.08);
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .bar-group {
            display: flex;
            align-items: center;
            gap: 12px;
        }

        .btn-action {
            background-color: #0000bd;
            color: #ffffff;
            border: none;
            padding: 8px 16px;
            border-radius: 6px;
            font-size: 13px;
            font-weight: 700;
            cursor: pointer;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            text-decoration: none;
        }

        .btn-secondary { background-color: #64748b; }
        .btn-success { background-color: #059669; }

        /* Outer Centering Layout */
        .document-wrapper {
            width: 100%;
            display: flex;
            justify-content: center;
            align-items: center;
        }

        /* Standard A4 Printable Canvas Sheet (794px = 210mm at 96 DPI) */
        .document-page {
            width: 794px;
            min-height: 1123px;
            background: #ffffff;
            padding: 30px 35px;
            box-shadow: 0 10px 25px rgba(0, 0, 0, 0.12);
            border-top: 6px solid #0000bd;
            margin: 0 auto;
            position: relative;
        }

        .layout-table {
            width: 100%;
            border-collapse: collapse;
            table-layout: fixed;
        }

        /* Header / Letterhead */
        .letterhead {
            border-bottom: 2px solid #0000bd;
            padding-bottom: 8px;
            margin-bottom: 10px;
        }

        .organization-logo {
            max-width: 70px;
            max-height: 70px;
            object-fit: contain;
        }

        .org-details h1 {
            margin: 0;
            font-size: 16px;
            font-weight: 800;
            color: #0000bd;
            text-transform: uppercase;
        }

        .org-details p {
            margin: 2px 0 0 0;
            font-size: 9.5px;
            color: #475569;
            font-weight: 500;
        }

        .contact-info-block {
            text-align: right;
            font-size: 9.5px;
            color: #475569;
            line-height: 1.4;
        }

        .contact-info-block i {
            color: #0000bd;
        }

        /* Title Badge */
        .doc-title-wrapper {
            text-align: center;
            margin-bottom: 10px;
        }

        .doc-title {
            display: inline-block;
            font-size: 10.5px;
            font-weight: 800;
            text-transform: uppercase;
            letter-spacing: 0.8px;
            background: #f8fafc;
            color: #0000bd;
            padding: 4px 14px;
            border-radius: 12px;
            border: 1px solid #cbd5e1;
        }

        /* Profile Header Summary Box */
        .profile-header-card {
            background-color: #f8fafc;
            border: 1px solid #cbd5e1;
            border-radius: 8px;
            padding: 10px 12px;
            margin-bottom: 10px;
        }

        .passport-photo-box {
            width: 95px;
            height: 110px;
            border-radius: 6px;
            overflow: hidden;
            border: 2px solid #0000bd;
            background: #ffffff;
        }

        .passport-photo-box img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }

        .child-header-info h2 {
            margin: 0 0 4px 0;
            font-size: 15px;
            font-weight: 800;
            color: #0f172a;
        }

        .meta-grid-table {
            width: 100%;
            border-collapse: collapse;
            font-size: 10.5px;
        }

        .meta-grid-table td {
            padding: 2.5px 0;
            color: #475569;
        }

        .meta-grid-table td strong {
            color: #0f172a;
        }

        /* Section Block Styling */
        .section-block {
            margin-bottom: 10px;
        }

        .section-title {
            font-size: 10.5px;
            font-weight: 800;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            color: #0000bd;
            border-bottom: 2px solid #0000bd;
            padding-bottom: 2px;
            margin-bottom: 5px;
        }

        .data-table {
            width: 100%;
            border-collapse: collapse;
            font-size: 10.5px;
            table-layout: fixed;
        }

        .data-table td {
            padding: 4px 6px;
            border-bottom: 1px solid #f1f5f9;
            vertical-align: top;
            word-wrap: break-word;
        }

        .data-table td.label {
            font-weight: 700;
            color: #475569;
            width: 25%;
            background-color: #fafafa;
        }

        .data-table td.value {
            font-weight: 500;
            color: #0f172a;
            width: 25%;
        }

        .text-box {
            background-color: #fafafa;
            border: 1px solid #cbd5e1;
            border-radius: 6px;
            padding: 6px 10px;
            font-size: 10.5px;
            line-height: 1.35;
            color: #0f172a;
            min-height: 30px;
        }

        /* Signatures Section */
        .signatures-container {
            margin-top: 15px;
        }

        .sig-box {
            text-align: center;
        }

        .sig-line {
            border-bottom: 1.5px dashed #475569;
            height: 25px;
            margin-bottom: 4px;
        }

        .sig-role {
            font-size: 9.5px;
            font-weight: 700;
            color: #0f172a;
            text-transform: uppercase;
        }

        .sig-sub {
            font-size: 8px;
            color: #475569;
            margin-top: 2px;
        }

        .stamp-box {
            border: 2px dashed #cbd5e1;
            border-radius: 50%;
            width: 75px;
            height: 75px;
            margin: 0 auto;
            display: flex;
            align-items: center;
            justify-content: center;
            text-align: center;
            font-size: 7.5px;
            font-weight: 700;
            color: #94a3b8;
            text-transform: uppercase;
            padding: 4px;
            line-height: 1.2;
        }

        .doc-footer {
            margin-top: 12px;
            text-align: center;
            font-size: 8px;
            color: #94a3b8;
            border-top: 1px solid #f1f5f9;
            padding-top: 4px;
        }

        /* Native Browser Print Overrides */
        @media print {
            body {
                background-color: #ffffff !important;
                padding: 0 !important;
                margin: 0 !important;
            }

            .no-print-bar {
                display: none !important;
            }

            .document-wrapper {
                display: block !important;
            }

            .document-page {
                width: 100% !important;
                min-height: auto !important;
                box-shadow: none !important;
                padding: 0 !important;
                border-top: none !important;
                margin: 0 !important;
            }

            @page {
                size: A4 portrait;
                margin: 10mm;
            }
        }
    </style>
</head>
<body>

    <!-- Controls Bar -->
    <div class="no-print-bar">
        <div class="bar-group">
            <a href="add_child.php" class="btn-action btn-secondary">
                <i class="fa-solid fa-arrow-left"></i> Back
            </a>
        </div>

        <div class="bar-group">
            <button onclick="downloadPDF()" class="btn-action btn-success">
                <i class="fa-solid fa-file-pdf"></i> Download PDF
            </button>
            <button onclick="window.print()" class="btn-action">
                <i class="fa-solid fa-print"></i> Print Document
            </button>
        </div>
    </div>

    <!-- Centered Document Container -->
    <div class="document-wrapper">
        <div class="document-page" id="printableArea">

            <!-- Letterhead -->
            <div class="letterhead">
                <table class="layout-table">
                    <tr>
                        <td style="width: 80px; vertical-align: middle;">
                            <img src="logo.png" alt="Logo" class="organization-logo">
                        </td>
                        <td style="vertical-align: middle;" class="org-details">
                            <h1>GRACE MWATATE CHILDRENS HOME</h1>
                            <p>Official Child Registration & Profile Information Record</p>
                            <p>Providing Hope, Care & Quality Education for Every Child</p>
                        </td>
                        <td style="width: 200px; vertical-align: middle;" class="contact-info-block">
                            <div><i class="fa-solid fa-phone"></i> +254710153812</div>
                            <div><i class="fa-solid fa-phone"></i> +254722299838</div>
                            <div><i class="fa-solid fa-globe"></i> gracemwatatechildrenshome.org</div>
                            <div><i class="fa-solid fa-location-dot"></i> Kenya</div>
                        </td>
                    </tr>
                </table>
            </div>

            <!-- Document Title Badge -->
            <div class="doc-title-wrapper">
                <span class="doc-title">Official Child Profile Document</span>
            </div>

            <!-- Profile Summary Card -->
            <div class="profile-header-card">
                <table class="layout-table">
                    <tr>
                        <td style="width: 105px; vertical-align: top;">
                            <div class="passport-photo-box">
                                <img src="<?= $photoPath ?>" alt="Passport Photo">
                            </div>
                        </td>
                        <td style="vertical-align: top; padding-left: 10px;" class="child-header-info">
                            <h2><?= htmlspecialchars($fullName) ?></h2>
                            <table class="meta-grid-table">
                                <tr>
                                    <td>Registration ID: <strong>#CHILD-<?= str_pad($child['id'], 4, '0', STR_PAD_LEFT) ?></strong></td>
                                    <td>Date Joined: <strong><?= date('d M, Y', strtotime($child['date_joined'])) ?></strong></td>
                                </tr>
                                <tr>
                                    <td>Gender: <strong><?= htmlspecialchars($child['gender']) ?></strong></td>
                                    <td>Age: <strong><?= $child['age'] !== null ? $child['age'] . ' Years Old' : 'N/A' ?></strong></td>
                                </tr>
                                <tr>
                                    <td>Education Level: <strong><?= htmlspecialchars($child['education_level'] ?: 'Not Enrolled') ?></strong></td>
                                    <td>Grade/Form: <strong><?= htmlspecialchars($child['current_grade'] ?: 'N/A') ?></strong></td>
                                </tr>
                            </table>
                        </td>
                    </tr>
                </table>
            </div>

            <!-- Section 1: Personal Info -->
            <div class="section-block">
                <div class="section-title">
                    <i class="fa-solid fa-id-card"></i> 1. Personal & Background Information
                </div>
                <table class="data-table">
                    <tr>
                        <td class="label">First Name:</td>
                        <td class="value"><?= htmlspecialchars($child['first_name']) ?></td>
                        <td class="label">Second Name:</td>
                        <td class="value"><?= htmlspecialchars($child['second_name'] ?: 'N/A') ?></td>
                    </tr>
                    <tr>
                        <td class="label">Surname:</td>
                        <td class="value"><?= htmlspecialchars($child['surname']) ?></td>
                        <td class="label">Date of Birth:</td>
                        <td class="value"><?= date('d M, Y', strtotime($child['dob'])) ?></td>
                    </tr>
                    <tr>
                        <td class="label">Religion:</td>
                        <td class="value"><?= htmlspecialchars($child['religion'] ?: 'N/A') ?></td>
                        <td class="label">County of Origin:</td>
                        <td class="value"><?= htmlspecialchars($child['county'] ?: 'N/A') ?></td>
                    </tr>
                    <tr>
                        <td class="label">Town / Area:</td>
                        <td class="value" colspan="3"><?= htmlspecialchars($child['town_area'] ?: 'N/A') ?></td>
                    </tr>
                </table>
            </div>

            <!-- Section 2: Academic Details -->
            <div class="section-block">
                <div class="section-title">
                    <i class="fa-solid fa-graduation-cap"></i> 2. Academic & Education Details
                </div>
                <table class="data-table">
                    <tr>
                        <td class="label">Education Level:</td>
                        <td class="value"><?= htmlspecialchars($child['education_level'] ?: 'Not Enrolled') ?></td>
                        <td class="label">Current Grade/Form:</td>
                        <td class="value"><?= htmlspecialchars($child['current_grade'] ?: 'N/A') ?></td>
                    </tr>
                    <tr>
                        <td class="label">School Name:</td>
                        <td class="value" colspan="3"><?= htmlspecialchars($child['school_name'] ?: 'N/A') ?></td>
                    </tr>
                </table>
            </div>

            <!-- Section 3: Health Conditions -->
            <div class="section-block">
                <div class="section-title">
                    <i class="fa-solid fa-heart-pulse"></i> 3. Health & Special Conditions
                </div>
                <table class="data-table">
                    <tr>
                        <td class="label">Has Disability?</td>
                        <td class="value"><?= htmlspecialchars($child['has_disability']) ?></td>
                        <td class="label">Disability Details:</td>
                        <td class="value"><?= htmlspecialchars($child['disability_details'] ?: 'None Specified') ?></td>
                    </tr>
                </table>
            </div>

            <!-- Section 4: Admission Reason -->
            <div class="section-block">
                <div class="section-title">
                    <i class="fa-solid fa-file-lines"></i> 4. Reason for Admission
                </div>
                <div class="text-box">
                    <?= nl2br(htmlspecialchars($child['reason_for_admission'] ?: 'No reason for admission recorded.')) ?>
                </div>
            </div>

            <!-- Signatures Section -->
            <div class="signatures-container">
                <table class="layout-table">
                    <tr>
                        <td style="width: 40%; vertical-align: bottom;">
                            <div class="sig-box">
                                <div class="sig-line"></div>
                                <div class="sig-role">Administrator Signature</div>
                                <div class="sig-sub">Date: ____ / ____ / ________</div>
                            </div>
                        </td>
                        <td style="width: 20%; vertical-align: middle; text-align: center;">
                            <div class="stamp-box">
                                Official<br>Stamp / Seal<br>Here
                            </div>
                        </td>
                        <td style="width: 40%; vertical-align: bottom;">
                            <div class="sig-box">
                                <div class="sig-line"></div>
                                <div class="sig-role">Director Signature</div>
                                <div class="sig-sub">Date: ____ / ____ / ________</div>
                            </div>
                        </td>
                    </tr>
                </table>
            </div>

            <!-- Footer -->
            <footer class="doc-footer">
                This official profile document was generated automatically on <?= date('d M, Y \a\t h:i A') ?>. Any unauthorized alteration renders it invalid.
            </footer>

        </div>
    </div>

    <script>
        function downloadPDF() {
            const element = document.getElementById('printableArea');

            const opt = {
                margin:       0,
                filename:     'Child_Profile_<?= preg_replace('/[^A-Za-z0-9_\-]/', '_', $fullName) ?>.pdf',
                image:        { type: 'jpeg', quality: 0.98 },
                html2canvas:  { 
                    scale: 2, 
                    useCORS: true, 
                    logging: false,
                    scrollX: 0,
                    scrollY: 0,
                    width: 794,
                    windowWidth: 794
                },
                jsPDF:        { unit: 'px', format: [794, 1123], orientation: 'portrait' },
                pagebreak:    { mode: ['avoid-all'] }
            };

            html2pdf().set(opt).from(element).save();
        }
    </script>
</body>
</html>