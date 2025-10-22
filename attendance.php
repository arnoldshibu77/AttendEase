<?php
/**
 * Attendance Management API
 * Handles marking and retrieving attendance records
 */

require_once 'config.php';
requireLogin();

class AttendanceManager {
    private $conn;
    private $userId;

    public function __construct() {
        $this->conn = getDBConnection();
        $this->userId = getUserId();
    }

    // Mark attendance for a class
    public function markAttendance($date, $subjectId, $periodNumber, $attended, $notes = '') {
        if (empty($date) || empty($subjectId) || !isset($attended)) {
            return ['success' => false, 'message' => 'Required fields missing'];
        }

        // Verify subject belongs to user
        $stmt = $this->conn->prepare("SELECT subject_id FROM subjects WHERE subject_id = ? AND user_id = ?");
        $stmt->bind_param("ii", $subjectId, $this->userId);
        $stmt->execute();

        if ($stmt->get_result()->num_rows === 0) {
            return ['success' => false, 'message' => 'Invalid subject'];
        }

        // Check if attendance already exists
        $stmt = $this->conn->prepare("
            SELECT record_id FROM attendance_records 
            WHERE user_id = ? AND date = ? AND subject_id = ? AND period_number = ?
        ");
        $stmt->bind_param("isii", $this->userId, $date, $subjectId, $periodNumber);
        $stmt->execute();
        $result = $stmt->get_result();

        if ($result->num_rows > 0) {
            // Update existing record
            $stmt = $this->conn->prepare("
                UPDATE attendance_records 
                SET attended = ?, notes = ? 
                WHERE user_id = ? AND date = ? AND subject_id = ? AND period_number = ?
            ");
            $stmt->bind_param("isisii", $attended, $notes, $this->userId, $date, $subjectId, $periodNumber);
        } else {
            // Insert new record
            $stmt = $this->conn->prepare("
                INSERT INTO attendance_records (user_id, date, subject_id, period_number, attended, notes) 
                VALUES (?, ?, ?, ?, ?, ?)
            ");
            $stmt->bind_param("isiiss", $this->userId, $date, $subjectId, $periodNumber, $attended, $notes);
        }

        if ($stmt->execute()) {
            return ['success' => true, 'message' => 'Attendance marked successfully'];
        } else {
            return ['success' => false, 'message' => 'Failed to mark attendance'];
        }
    }

    // Automatically mark full attendance if none exists and classes are scheduled
    public function autoFullAttendanceIfNone($date) {
        // 1. Check if ANY attendance is marked for the day by this user
        $stmt = $this->conn->prepare("
            SELECT COUNT(*) AS cnt FROM attendance_records
            WHERE user_id = ? AND date = ?
        ");
        $stmt->bind_param("is", $this->userId, $date);
        $stmt->execute();
        $result = $stmt->get_result();
        $row = $result->fetch_assoc();

        if ($row['cnt'] == 0) {
            // 2. Get all classes from timetable for that date
            $dayOfWeek = date('l', strtotime($date));
            $stmt2 = $this->conn->prepare("
                SELECT period_number, subject_id FROM timetable
                WHERE user_id = ? AND day_of_week = ?
            ");
            $stmt2->bind_param("is", $this->userId, $dayOfWeek);
            $stmt2->execute();
            $result2 = $stmt2->get_result();

            if ($result2->num_rows == 0) {
                // NO CLASSES SCHEDULED
                return ['success' => false, 'message' => 'No classes scheduled for this day'];
            }

            while ($class = $result2->fetch_assoc()) {
                // Insert attendance for each class with attended = 1
                $stmt3 = $this->conn->prepare("
                    INSERT INTO attendance_records (user_id, date, subject_id, period_number, attended, notes)
                    VALUES (?, ?, ?, ?, 1, 'Auto full attendance')
                ");
                $stmt3->bind_param("isii", $this->userId, $date, $class['subject_id'], $class['period_number']);
                $stmt3->execute();
                $stmt3->close();
            }
            $stmt2->close();
            return ['success' => true, 'message' => 'Full attendance marked for all classes on ' . $date];
        } else {
            return ['success' => false, 'message' => 'Attendance already marked for this date'];
        }
    }

    // Get attendance records for a specific date
    public function getAttendanceByDate($date) {
        $stmt = $this->conn->prepare("
            SELECT 
                ar.record_id,
                ar.date,
                ar.subject_id,
                ar.period_number,
                ar.attended,
                ar.notes,
                s.subject_name,
                s.subject_code
            FROM attendance_records ar
            JOIN subjects s ON ar.subject_id = s.subject_id
            WHERE ar.user_id = ? AND ar.date = ?
            ORDER BY ar.period_number
        ");
        $stmt->bind_param("is", $this->userId, $date);
        $stmt->execute();
        $result = $stmt->get_result();

        $records = [];
        while ($row = $result->fetch_assoc()) {
            $records[] = $row;
        }

        return ['success' => true, 'records' => $records];
    }

    // Get classes for a specific date based on timetable
    public function getClassesForDate($date) {
        $dayOfWeek = date('l', strtotime($date));

        $stmt = $this->conn->prepare("
            SELECT 
                t.period_number,
                t.subject_id,
                s.subject_name,
                s.subject_code,
                ar.attended,
                ar.notes
            FROM timetable t
            JOIN subjects s ON t.subject_id = s.subject_id
            LEFT JOIN attendance_records ar ON 
                ar.subject_id = t.subject_id AND 
                ar.period_number = t.period_number AND 
                ar.date = ? AND
                ar.user_id = ?
            WHERE t.user_id = ? AND t.day_of_week = ?
            ORDER BY t.period_number
        ");
        $stmt->bind_param("siis", $date, $this->userId, $this->userId, $dayOfWeek);
        $stmt->execute();
        $result = $stmt->get_result();

        $classes = [];
        while ($row = $result->fetch_assoc()) {
            $classes[] = $row;
        }

        return ['success' => true, 'classes' => $classes, 'day' => $dayOfWeek];
    }

    // Get subject-wise attendance summary
    public function getSubjectSummary() {
        $stmt = $this->conn->prepare("
            SELECT 
                s.subject_id,
                s.subject_name,
                s.subject_code,
                COUNT(ar.record_id) AS total_classes,
                SUM(CASE WHEN ar.attended = 1 THEN 1 ELSE 0 END) AS classes_attended,
                SUM(CASE WHEN ar.attended = 0 THEN 1 ELSE 0 END) AS classes_missed,
                IFNULL(ROUND(
                    SUM(CASE WHEN ar.attended = 1 THEN 1 ELSE 0 END) / NULLIF(COUNT(ar.record_id), 0) * 100, 2
                ), 0) AS attendance_percentage
            FROM subjects s
            LEFT JOIN attendance_records ar ON s.subject_id = ar.subject_id AND ar.user_id = s.user_id
            WHERE s.user_id = ?
            GROUP BY s.subject_id, s.subject_name, s.subject_code
            ORDER BY s.subject_name
        ");
        $stmt->bind_param("i", $this->userId);
        $stmt->execute();
        $result = $stmt->get_result();

        $summary = [];
        while ($row = $result->fetch_assoc()) {
            $summary[] = [
                'subject_id' => $row['subject_id'],
                'subject_name' => $row['subject_name'],
                'subject_code' => $row['subject_code'],
                'total_classes' => $row['total_classes'] ?? 0,
                'classes_attended' => $row['classes_attended'] ?? 0,
                'classes_missed' => $row['classes_missed'] ?? 0,
                'percentage' => $row['attendance_percentage'] ?? 0
            ];
        }

        return ['success' => true, 'summary' => $summary];
    }

    // Get overall attendance summary
    public function getOverallSummary() {
        $stmt = $this->conn->prepare("
            SELECT 
                COUNT(record_id) AS total_classes,
                SUM(CASE WHEN attended = 1 THEN 1 ELSE 0 END) AS classes_attended,
                SUM(CASE WHEN attended = 0 THEN 1 ELSE 0 END) AS classes_missed,
                IFNULL(ROUND( SUM(CASE WHEN attended = 1 THEN 1 ELSE 0 END) / NULLIF(COUNT(record_id), 0) * 100, 2), 0) AS overall_percentage
            FROM attendance_records
            WHERE user_id = ?
        ");
        $stmt->bind_param("i", $this->userId);
        $stmt->execute();
        $result = $stmt->get_result();

        $summary = $result->fetch_assoc();

        if ($summary) {
            return [
                'success' => true,
                'summary' => [
                    'total_classes' => $summary['total_classes'] ?? 0,
                    'classes_attended' => $summary['classes_attended'] ?? 0,
                    'classes_missed' => $summary['classes_missed'] ?? 0,
                    'overall_percentage' => $summary['overall_percentage'] ?? 0
                ]
            ];
        } else {
            return [
                'success' => true,
                'summary' => [
                    'total_classes' => 0,
                    'classes_attended' => 0,
                    'classes_missed' => 0,
                    'overall_percentage' => 0
                ]
            ];
        }
    }

    // Get weekly attendance summary
    public function getWeeklySummary($startDate) {
        $stmt = $this->conn->prepare("
            SELECT 
                date,
                COUNT(*) as total_classes,
                SUM(CASE WHEN attended = 1 THEN 1 ELSE 0 END) as attended,
                ROUND((SUM(CASE WHEN attended = 1 THEN 1 ELSE 0 END) / COUNT(*)) * 100, 2) as percentage
            FROM attendance_records
            WHERE user_id = ? AND date >= ? AND date < DATE_ADD(?, INTERVAL 7 DAY)
            GROUP BY date
            ORDER BY date
        ");
        $stmt->bind_param("iss", $this->userId, $startDate, $startDate);
        $stmt->execute();
        $result = $stmt->get_result();

        $summary = [];
        while ($row = $result->fetch_assoc()) {
            $summary[] = $row;
        }

        return ['success' => true, 'summary' => $summary];
    }

    // Get monthly attendance summary
    public function getMonthlySummary($year, $month) {
        $stmt = $this->conn->prepare("
            SELECT 
                DAY(date) as day,
                COUNT(*) as total_classes,
                SUM(CASE WHEN attended = 1 THEN 1 ELSE 0 END) as attended,
                ROUND((SUM(CASE WHEN attended = 1 THEN 1 ELSE 0 END) / COUNT(*)) * 100, 2) as percentage
            FROM attendance_records
            WHERE user_id = ? AND YEAR(date) = ? AND MONTH(date) = ?
            GROUP BY DAY(date)
            ORDER BY day
        ");
        $stmt->bind_param("iii", $this->userId, $year, $month);
        $stmt->execute();
        $result = $stmt->get_result();

        $summary = [];
        while ($row = $result->fetch_assoc()) {
            $summary[] = $row;
        }

        return ['success' => true, 'summary' => $summary];
    }

    // Get attendance records for a date range
    public function getAttendanceRange($startDate, $endDate) {
        $stmt = $this->conn->prepare("
            SELECT 
                ar.date,
                ar.period_number,
                ar.attended,
                ar.notes,
                s.subject_name,
                s.subject_code
            FROM attendance_records ar
            JOIN subjects s ON ar.subject_id = s.subject_id
            WHERE ar.user_id = ? AND ar.date >= ? AND ar.date <= ?
            ORDER BY ar.date DESC, ar.period_number
        ");
        $stmt->bind_param("iss", $this->userId, $startDate, $endDate);
        $stmt->execute();
        $result = $stmt->get_result();

        $records = [];
        while ($row = $result->fetch_assoc()) {
            $records[] = $row;
        }

        return ['success' => true, 'records' => $records];
    }
}

// Handle API requests
if ($_SERVER['REQUEST_METHOD'] === 'POST' || $_SERVER['REQUEST_METHOD'] === 'GET') {
    $manager = new AttendanceManager();
    $response = [];

    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $action = $_POST['action'] ?? '';

        switch ($action) {
            case 'mark':
                $date = sanitize($_POST['date'] ?? '');
                $subjectId = intval($_POST['subject_id'] ?? 0);
                $periodNumber = intval($_POST['period_number'] ?? 0);
                $attended = intval($_POST['attended'] ?? 0);
                $notes = sanitize($_POST['notes'] ?? '');
                $response = $manager->markAttendance($date, $subjectId, $periodNumber, $attended, $notes);
                break;
            case 'autofull':
                $date = sanitize($_POST['date'] ?? '');
                $response = $manager->autoFullAttendanceIfNone($date);
                break;
            default:
                $response = ['success' => false, 'message' => 'Invalid action'];
        }
    } elseif ($_SERVER['REQUEST_METHOD'] === 'GET') {
        $action = $_GET['action'] ?? '';

        switch ($action) {
            case 'get_by_date':
                $date = sanitize($_GET['date'] ?? '');
                $response = $manager->getAttendanceByDate($date);
                break;
            case 'get_classes':
                $date = sanitize($_GET['date'] ?? '');
                $response = $manager->getClassesForDate($date);
                break;
            case 'subject_summary':
                $response = $manager->getSubjectSummary();
                break;
            case 'overall_summary':
                $response = $manager->getOverallSummary();
                break;
            case 'weekly':
                $startDate = sanitize($_GET['start_date'] ?? '');
                $response = $manager->getWeeklySummary($startDate);
                break;
            case 'monthly':
                $year = intval($_GET['year'] ?? 0);
                $month = intval($_GET['month'] ?? 0);
                $response = $manager->getMonthlySummary($year, $month);
                break;
            case 'range':
                $startDate = sanitize($_GET['start_date'] ?? '');
                $endDate = sanitize($_GET['end_date'] ?? '');
                $response = $manager->getAttendanceRange($startDate, $endDate);
                break;
            case 'autofull':
                $date = sanitize($_GET['date'] ?? '');
                $response = $manager->autoFullAttendanceIfNone($date);
                break;
            default:
                $response = ['success' => false, 'message' => 'Invalid action'];
        }
    }

    header('Content-Type: application/json');
    echo json_encode($response);
    exit;
}
?>
