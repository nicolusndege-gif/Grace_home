<?php
session_start();
require_once 'db.php';

// Retrieve exit record ID
$exit_id = isset($_GET['id']) ? intval($_GET['id']) : 0;

if ($exit_id <= 0) {
    die("Invalid request. Discharge record ID is missing.");
}

// Fetch record from database
$stmt = $pdo->prepare("SELECT * FROM exited_children WHERE id = ?");
$stmt->execute([$exit_id]);
$child = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$child) {
    die("Discharge record not found.");
}

// Prepare display values
$full_name = trim($child['first_name'] . ' ' . $child['second_name'] . ' ' . $child['surname']);
$gender = htmlspecialchars($child['gender']);
$dob = !empty($child['dob']) ? date('d F Y', strtotime($child['dob'])) : 'N/A';
$date_joined = !empty($child['date_joined']) ? date('d F Y', strtotime($child['date_joined'])) : 'N/A';
$exit_date = !empty($child['exit_date']) ? date('d F Y', strtotime($child['exit_date'])) : 'N/A';
$exit_status = htmlspecialchars($child['exit_status'] ?? 'Discharged');
$exit_reason = htmlspecialchars($child['exit_reason'] ?? 'N/A');
$destination = htmlspecialchars($child['destination'] ?? 'N/A');
$guardian_contact = htmlspecialchars($child['guardian_contact'] ?? 'N/A');
$remarks = htmlspecialchars($child['remarks'] ?? 'None recorded.');
$passport_photo = !empty($child['passport_photo']) ? 'uploads/photos/' . $child['passport_photo'] : '';
$cert_no = 'GH-DIS-' . str_pad($child['id'], 5, '0', STR_PAD_LEFT);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Official Discharge Certificate - <?= htmlspecialchars($full_name); ?></title>
    
    <!-- Favicon -->
    <link rel="icon" type="image/png" href="logo.png">
    <link rel="shortcut icon" type="image/png" href="logo.png">

    <!-- FontAwesome & Google Fonts -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Cinzel:wght@600;700&family=Times+New+Roman&family=Inter:wght@400;600;700&display=swap" rel="stylesheet">

    <style>
        :root {
            --primary-navy: #0f172a;
            --accent-gold: #b45309;
            --border-color: #cbd5e1;
        }

        * {
            box-sizing: border-box;
        }

        body {
            background-color: #f1f5f9;
            font-family: 'Times New Roman', Times, serif;
            color: #0f172a;
            margin: 0;
            padding: 20px;
        }

        /* Standard A4 Sheet Dimensions */
        .cert-wrapper {
            width: 210mm;
            min-height: 297mm;
            margin: 0 auto;
            background: #ffffff;
            padding: 18mm 15mm;
            border: 1px solid #cbd5e1;
            box-shadow: 0 10px 25px rgba(0, 0, 0, 0.1);
            position: relative;
        }

        /* Certificate Double Border Accent */
        .cert-inner-border {
            border: 3px double #1e3a8a;
            padding: 22px 25px;
            position: relative;
            min-height: calc(297mm - 36mm);
            display: flex;
            flex-direction: column;
            justify-content: space-between;
        }

        /* Header Layout */
        .header-table {
            width: 100%;
            border-bottom: 2.5px solid #1e3a8a;
            padding-bottom: 12px;
            margin-bottom: 15px;
        }

        .header-logo {
            width: 85px;
            height: auto;
        }

        .header-title {
            text-align: center;
            font-family: 'Cinzel', serif;
        }

        .header-title h2 {
            margin: 0;
            font-size: 21px;
            color: #1e3a8a;
            text-transform: uppercase;
            letter-spacing: 0.8px;
        }

        .header-title h5 {
            margin: 3px 0 0 0;
            font-size: 12px;
            color: #475569;
            font-weight: 600;
            text-transform: uppercase;
        }

        .header-title p {
            margin: 4px 0 0 0;
            font-size: 11px;
            color: #334155;
            font-family: 'Inter', sans-serif;
            line-height: 1.3;
        }

        .cert-meta {
            font-family: 'Inter', sans-serif;
            font-size: 11px;
            display: flex;
            justify-content: space-between;
            margin-bottom: 20px;
            color: #334155;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        .doc-heading {
            text-align: center;
            font-family: 'Cinzel', serif;
            font-size: 17px;
            font-weight: 700;
            color: #0f172a;
            text-decoration: underline;
            text-underline-offset: 5px;
            margin-bottom: 20px;
            text-transform: uppercase;
        }

        /* Photo & Overview Card Layout */
        .details-grid {
            display: flex;
            gap: 18px;
            align-items: flex-start;
            margin-bottom: 18px;
        }

        .photo-box {
            width: 105px;
            height: 115px;
            border: 2px solid #1e3a8a;
            padding: 3px;
            background: #fff;
            object-fit: cover;
            flex-shrink: 0;
        }

        /* Narrative Paragraphs */
        .narrative-p {
            font-size: 14.5px;
            line-height: 1.75;
            text-align: justify;
            margin-bottom: 15px;
            color: #1e293b;
        }

        .highlight {
            font-weight: bold;
            color: #0f172a;
            text-decoration: underline;
            text-underline-offset: 2px;
        }

        /* Summary Data Box */
        .summary-box {
            font-family: 'Inter', sans-serif;
            width: 100%;
            border-collapse: collapse;
            margin: 15px 0 20px 0;
            font-size: 11.5px;
        }

        .summary-box th, .summary-box td {
            border: 1px solid #94a3b8;
            padding: 7px 10px;
        }

        .summary-box th {
            background-color: #f1f5f9;
            color: #1e3a8a;
            text-align: left;
            width: 25%;
        }

        /* Signature Section */
        .signatures-table {
            width: 100%;
            margin-top: 25px;
            padding-top: 10px;
        }

        .signature-line {
            border-top: 1px solid #334155;
            width: 85%;
            margin-top: 45px;
            padding-top: 5px;
            text-align: center;
            font-family: 'Inter', sans-serif;
            font-size: 11px;
            font-weight: 600;
        }

        /* Floating Action Bar */
        .action-bar {
            position: fixed;
            top: 20px;
            right: 20px;
            display: flex;
            gap: 10px;
            z-index: 9999;
        }

        .btn-action {
            background: #1e3a8a;
            color: white;
            border: none;
            padding: 10px 18px;
            border-radius: 6px;
            font-family: 'Inter', sans-serif;
            font-weight: 600;
            cursor: pointer;
            box-shadow: 0 4px 10px rgba(0,0,0,0.15);
            display: flex;
            align-items: center;
            gap: 8px;
            text-decoration: none;
        }

        .btn-action:hover {
            background: #1e40af;
        }

        .btn-back {
            background: #64748b;
        }

        .btn-back:hover {
            background: #475569;
        }

        /* Print Media Styles */
        @media print {
            body {
                background: white;
                padding: 0;
                margin: 0;
            }
            .cert-wrapper {
                border: none;
                box-shadow: none;
                padding: 0;
                width: 100%;
                max-width: 100%;
                min-height: auto;
            }
            .cert-inner-border {
                min-height: auto;
                padding: 15px;
            }
            .action-bar {
                display: none !important;
            }
            @page {
                size: A4 portrait;
                margin: 10mm;
            }
        }
    </style>
</head>
<body>

    <!-- Floating Action Bar -->
    <div class="action-bar">
        <button onclick="window.print()" class="btn-action">
            <i class="fa-solid fa-print"></i> Print Official Document
        </button>
        <a href="exit_kids.php" class="btn-action btn-back">
            <i class="fa-solid fa-arrow-left"></i> Return to Directory
        </a>
    </div>

    <div class="cert-wrapper">
        <div class="cert-inner-border">
            
            <div>
                <!-- Header Letterhead -->
                <table class="header-table">
                    <tr>
                        <td style="width: 15%; text-align: left; vertical-align: middle;">
                            <img src="logo.png" alt="Grace Home Logo" class="header-logo" onerror="this.style.display='none'">
                        </td>
                        <td style="width: 70%;" class="header-title">
                            <h2>Grace Home Children's Center</h2>
                            <h5>Department of Child Protection & Social Services</h5>
                            <p>
                                P.O. Box 196, Mwatate | Phone: +254 710 153 812 / +254 722 299 838<br>
                                Email: gracemwatatechildrenhome@gmail.com
                            </p>
                        </td>
                        <td style="width: 15%; text-align: right; vertical-align: middle;">
                            <img src="logo.png" alt="Official Seal" class="header-logo" style="opacity: 0.15;" onerror="this.style.display='none'">
                        </td>
                    </tr>
                </table>

                <!-- Document Reference Metadata -->
                <div class="cert-meta">
                    <span><strong>CERTIFICATE NO:</strong> <?= $cert_no; ?></span>
                    <span><strong>DATE OF ISSUANCE:</strong> <?= date('d F Y'); ?></span>
                </div>

                <!-- Main Document Heading -->
                <div class="doc-heading">
                    Official Certificate of Discharge & Exit Clearance
                </div>

                <div class="details-grid">
                    <img src="<?= $passport_photo; ?>" 
                         onerror="this.src='https://ui-avatars.com/api/?name=<?= urlencode($full_name); ?>&background=1e3a8a&color=fff';" 
                         class="photo-box" alt="Child Photo">
                    
                    <div style="flex-grow: 1;">
                        <!-- Paragraph 1: Legal Admission and Identity Summary -->
                        <p class="narrative-p" style="margin-top: 0;">
                            This document serves as formal notification and legal certification that 
                            <span class="highlight"><?= strtoupper(htmlspecialchars($full_name)); ?></span>, 
                            a <span class="highlight"><?= $gender; ?></span> minor born on <span class="highlight"><?= $dob; ?></span>, 
                            was officially admitted under the care and legal guardianship of Grace Home Children's Center on 
                            <span class="highlight"><?= $date_joined; ?></span>. The minor was received into institutional care pursuant to statutory child protection standards, local welfare guidelines, and institutional management protocols.
                        </p>
                    </div>
                </div>

                <!-- Paragraph 2: Academic, Social Development & Discharge Rationale -->
                <p class="narrative-p">
                    Throughout the duration of residence, the child was provided with complete accommodation, medical support, character development, and academic schooling reaching the grade of 
                    <span class="highlight"><?= htmlspecialchars($child['education_level'] ?? 'N/A'); ?></span> 
                    at <span class="highlight"><?= htmlspecialchars($child['school_name'] ?? 'N/A'); ?></span>. 
                    As of <span class="highlight"><?= $exit_date; ?></span>, the minor has been formally processed and released under the official status of 
                    <span class="highlight"><?= strtoupper($exit_status); ?></span>, due to the following stated reason: 
                    <em>"<?= $exit_reason; ?>"</em>.
                </p>

                <!-- Paragraph 3: Transition, Guardian Transfer & Final Release Disclaimer -->
                <p class="narrative-p">
                    With the issuance of this legal clearance, full parental rights, physical custody, and ongoing welfare responsibilities are officially transferred to 
                    <span class="highlight"><?= $guardian_contact; ?></span>, located at 
                    <span class="highlight"><?= $destination; ?></span>. Grace Home Children's Center confirms that all exit checks and social transition protocols have been fully met, concluding institutional liability as of the discharge date.
                </p>

                <!-- Official Summary Data Table -->
                <table class="summary-box">
                    <tr>
                        <th>System Tracking ID</th>
                        <td>GH-CHILD-<?= htmlspecialchars($child['original_child_id'] ?? $child['id']); ?></td>
                        <th>County of Origin</th>
                        <td><?= htmlspecialchars($child['county'] ?? 'N/A'); ?></td>
                    </tr>
                    <tr>
                        <th>Admission Reason</th>
                        <td><?= htmlspecialchars($child['reason_for_admission'] ?? 'N/A'); ?></td>
                        <th>Town / Location</th>
                        <td><?= htmlspecialchars($child['town_area'] ?? 'N/A'); ?></td>
                    </tr>
                    <tr>
                        <th>Special Remarks</th>
                        <td colspan="3"><?= $remarks; ?></td>
                    </tr>
                </table>
            </div>

            <!-- Formal Authorization & Signatures -->
            <table class="signatures-table">
                <tr>
                    <td style="width: 33%; vertical-align: top;">
                        <div class="signature-line">
                            <strong>Social Officer In-Charge</strong><br>
                            Sign & Date: ________________
                        </div>
                    </td>
                    <td style="width: 34%; vertical-align: top;">
                        <div class="signature-line">
                            <strong>Receiving Guardian / Parent</strong><br>
                            Sign & Date: ________________
                        </div>
                    </td>
                    <td style="width: 33%; vertical-align: top;">
                        <div class="signature-line">
                            <strong>Director / Stamp Seal</strong><br>
                            Sign & Date: ________________
                        </div>
                    </td>
                </tr>
            </table>

        </div>
    </div>

</body>
</html>