<?php
header('Content-Type: application/json');
require_once 'db.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $month = intval($_POST['month']);
    $year  = intval($_POST['year']);

    try {
        $pdo->beginTransaction();

        // 1. Insert/Update Daily Attendance Records
        if (isset($_POST['attendance']) && is_array($_POST['attendance'])) {
            $stmt = $pdo->prepare("INSERT INTO attendance (child_id, date, status, remarks) 
                                   VALUES (?, ?, ?, ?) 
                                   ON DUPLICATE KEY UPDATE status = VALUES(status), remarks = VALUES(remarks)");

            foreach ($_POST['attendance'] as $childId => $days) {
                $remarks = $_POST['remarks'][$childId] ?? '';
                foreach ($days as $day => $status) {
                    if ($status === 'X' || $status === 'O') {
                        $dateStr = sprintf('%04d-%02d-%02d', $year, $month, $day);
                        $stmt->execute([$childId, $dateStr, $status, $remarks]);
                    }
                }
            }
        }

        // 2. Insert/Update Monthly Section Notes with bullet formatting
        if (isset($_POST['notes']) && is_array($_POST['notes'])) {
            $noteStmt = $pdo->prepare("INSERT INTO attendance_notes (gender, month, year, notes) 
                                       VALUES (?, ?, ?, ?) 
                                       ON DUPLICATE KEY UPDATE notes = VALUES(notes)");
            foreach ($_POST['notes'] as $gender => $noteText) {
                // Ensure text is clean and preserve bullet formatting
                $cleanNote = trim($noteText);
                $noteStmt->execute([$gender, $month, $year, $cleanNote]);
            }
        }

        $pdo->commit();
        echo json_encode(['status' => 'success']);
    } catch (Exception $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        echo json_encode(['status' => 'error', 'message' => $e->getMessage()]);
    }
}