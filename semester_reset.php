<?php
/**
 * Semester Reset API
 * Handles archiving old attendance data and starting a new semester
 */

require_once 'config.php';
requireLogin();

class SemesterManager {
    private $conn;
    private $userId;
    
    public function __construct() {
        $this->conn = getDBConnection();
        $this->userId = getUserId();
    }
    
    /**
     * Get current semester statistics
     */
    public function getCurrentSemesterStats() {
        $stmt = $this->conn->prepare("
            SELECT 
                COUNT(*) as total_records,
                MIN(date) as first_date,
                MAX(date) as last_date,
                SUM(CASE WHEN attended = 1 THEN 1 ELSE 0 END) as attended_count,
                COUNT(DISTINCT subject_id) as subjects_count
            FROM attendance_records
            WHERE user_id = ?
        ");
        $stmt->bind_param("i", $this->userId);
        $stmt->execute();
        $result = $stmt->get_result();
        $stats = $result->fetch_assoc();
        
        return [
            'success' => true,
            'stats' => $stats
        ];
    }
    
    /**
     * Archive current semester data
     * Archives attendance, subjects, and timetable, then resets for new semester
     */
    public function archiveSemester($semesterName) {
        if (empty($semesterName)) {
            return ['success' => false, 'message' => 'Semester name is required'];
        }
        
        $this->conn->begin_transaction();
        
        try {
            // Create archive tables if not exist
            $this->conn->query("
                CREATE TABLE IF NOT EXISTS attendance_archives (
                    archive_id INT PRIMARY KEY AUTO_INCREMENT,
                    user_id INT NOT NULL,
                    semester_name VARCHAR(100) NOT NULL,
                    date DATE NOT NULL,
                    subject_id INT NOT NULL,
                    subject_name VARCHAR(100) NOT NULL,
                    subject_code VARCHAR(20),
                    attended BOOLEAN NOT NULL,
                    period_number INT,
                    notes VARCHAR(255),
                    original_date TIMESTAMP,
                    archived_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                    INDEX idx_user_archive (user_id, semester_name),
                    INDEX idx_archive_date (date)
                ) ENGINE=InnoDB
            ");
            
            $this->conn->query("
                CREATE TABLE IF NOT EXISTS subjects_archives (
                    archive_id INT PRIMARY KEY AUTO_INCREMENT,
                    user_id INT NOT NULL,
                    semester_name VARCHAR(100) NOT NULL,
                    subject_name VARCHAR(100) NOT NULL,
                    subject_code VARCHAR(20),
                    archived_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                    INDEX idx_user_subject_archive (user_id, semester_name)
                ) ENGINE=InnoDB
            ");
            
            $this->conn->query("
                CREATE TABLE IF NOT EXISTS timetable_archives (
                    archive_id INT PRIMARY KEY AUTO_INCREMENT,
                    user_id INT NOT NULL,
                    semester_name VARCHAR(100) NOT NULL,
                    day_of_week VARCHAR(20) NOT NULL,
                    period_number INT NOT NULL,
                    subject_name VARCHAR(100) NOT NULL,
                    subject_code VARCHAR(20),
                    archived_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                    INDEX idx_user_timetable_archive (user_id, semester_name)
                ) ENGINE=InnoDB
            ");
            
            // Archive attendance records
            $stmt = $this->conn->prepare("
                SELECT 
                    ar.user_id,
                    ar.date,
                    ar.subject_id,
                    s.subject_name,
                    s.subject_code,
                    ar.attended,
                    ar.period_number,
                    ar.notes,
                    ar.created_at
                FROM attendance_records ar
                JOIN subjects s ON ar.subject_id = s.subject_id
                WHERE ar.user_id = ?
            ");
            $stmt->bind_param("i", $this->userId);
            $stmt->execute();
            $result = $stmt->get_result();
            
            $attendanceCount = 0;
            if ($result->num_rows > 0) {
                $insertStmt = $this->conn->prepare("
                    INSERT INTO attendance_archives 
                    (user_id, semester_name, date, subject_id, subject_name, subject_code, 
                     attended, period_number, notes, original_date)
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
                ");
                
                while ($row = $result->fetch_assoc()) {
                    $insertStmt->bind_param(
                        "ississiiss",
                        $row['user_id'],
                        $semesterName,
                        $row['date'],
                        $row['subject_id'],
                        $row['subject_name'],
                        $row['subject_code'],
                        $row['attended'],
                        $row['period_number'],
                        $row['notes'],
                        $row['created_at']
                    );
                    $insertStmt->execute();
                    $attendanceCount++;
                }
            }
            
            // Archive subjects
            $stmt = $this->conn->prepare("
                SELECT subject_name, subject_code
                FROM subjects
                WHERE user_id = ?
            ");
            $stmt->bind_param("i", $this->userId);
            $stmt->execute();
            $result = $stmt->get_result();
            
            $subjectsCount = 0;
            if ($result->num_rows > 0) {
                $insertStmt = $this->conn->prepare("
                    INSERT INTO subjects_archives 
                    (user_id, semester_name, subject_name, subject_code)
                    VALUES (?, ?, ?, ?)
                ");
                
                while ($row = $result->fetch_assoc()) {
                    $insertStmt->bind_param(
                        "isss",
                        $this->userId,
                        $semesterName,
                        $row['subject_name'],
                        $row['subject_code']
                    );
                    $insertStmt->execute();
                    $subjectsCount++;
                }
            }
            
            // Archive timetable
            $stmt = $this->conn->prepare("
                SELECT 
                    t.day_of_week,
                    t.period_number,
                    s.subject_name,
                    s.subject_code
                FROM timetable t
                JOIN subjects s ON t.subject_id = s.subject_id
                WHERE t.user_id = ?
            ");
            $stmt->bind_param("i", $this->userId);
            $stmt->execute();
            $result = $stmt->get_result();
            
            $timetableCount = 0;
            if ($result->num_rows > 0) {
                $insertStmt = $this->conn->prepare("
                    INSERT INTO timetable_archives 
                    (user_id, semester_name, day_of_week, period_number, subject_name, subject_code)
                    VALUES (?, ?, ?, ?, ?, ?)
                ");
                
                while ($row = $result->fetch_assoc()) {
                    $insertStmt->bind_param(
                        "ississ",
                        $this->userId,
                        $semesterName,
                        $row['day_of_week'],
                        $row['period_number'],
                        $row['subject_name'],
                        $row['subject_code']
                    );
                    $insertStmt->execute();
                    $timetableCount++;
                }
            }
            
            // Delete current data (attendance records will be deleted by cascade when subjects are deleted)
            $deleteStmt = $this->conn->prepare("DELETE FROM timetable WHERE user_id = ?");
            $deleteStmt->bind_param("i", $this->userId);
            $deleteStmt->execute();
            
            $deleteStmt = $this->conn->prepare("DELETE FROM subjects WHERE user_id = ?");
            $deleteStmt->bind_param("i", $this->userId);
            $deleteStmt->execute();
            
            $this->conn->commit();
            
            return [
                'success' => true, 
                'message' => "Successfully archived semester '{$semesterName}'. Ready for new semester!",
                'archived' => [
                    'attendance_records' => $attendanceCount,
                    'subjects' => $subjectsCount,
                    'timetable_slots' => $timetableCount
                ]
            ];
            
        } catch (Exception $e) {
            $this->conn->rollback();
            return ['success' => false, 'message' => 'Failed to archive semester: ' . $e->getMessage()];
        }
    }
    
    /**
     * Get list of archived semesters with full details
     */
    public function getArchivedSemesters() {
        $stmt = $this->conn->prepare("
            SELECT 
                semester_name,
                COUNT(DISTINCT archive_id) as total_records,
                MIN(date) as start_date,
                MAX(date) as end_date,
                MIN(archived_at) as archived_date,
                SUM(CASE WHEN attended = 1 THEN 1 ELSE 0 END) as attended_count
            FROM attendance_archives
            WHERE user_id = ?
            GROUP BY semester_name
            ORDER BY archived_date DESC
        ");
        $stmt->bind_param("i", $this->userId);
        $stmt->execute();
        $result = $stmt->get_result();
        
        $archives = [];
        while ($row = $result->fetch_assoc()) {
            // Get subjects count for this archive
            $stmt2 = $this->conn->prepare("
                SELECT COUNT(*) as subjects_count
                FROM subjects_archives
                WHERE user_id = ? AND semester_name = ?
            ");
            $stmt2->bind_param("is", $this->userId, $row['semester_name']);
            $stmt2->execute();
            $subjectsResult = $stmt2->get_result()->fetch_assoc();
            $row['subjects_count'] = $subjectsResult['subjects_count'];
            
            $archives[] = $row;
        }
        
        return ['success' => true, 'archives' => $archives];
    }
    
    /**
     * Get archived semester details
     */
    public function getArchivedSemesterDetails($semesterName) {
        // Get subject-wise summary
        $stmt = $this->conn->prepare("
            SELECT 
                subject_name,
                subject_code,
                COUNT(*) as total_classes,
                SUM(CASE WHEN attended = 1 THEN 1 ELSE 0 END) as classes_attended,
                SUM(CASE WHEN attended = 0 THEN 1 ELSE 0 END) as classes_missed,
                ROUND((SUM(CASE WHEN attended = 1 THEN 1 ELSE 0 END) / COUNT(*)) * 100, 2) as percentage
            FROM attendance_archives
            WHERE user_id = ? AND semester_name = ?
            GROUP BY subject_name, subject_code
            ORDER BY subject_name
        ");
        $stmt->bind_param("is", $this->userId, $semesterName);
        $stmt->execute();
        $result = $stmt->get_result();
        
        $subjects = [];
        while ($row = $result->fetch_assoc()) {
            $subjects[] = $row;
        }
        
        return ['success' => true, 'subjects' => $subjects];
    }
    
    /**
     * Delete an archived semester permanently (all data: attendance, subjects, timetable)
     */
    public function deleteArchivedSemester($semesterName) {
        $this->conn->begin_transaction();
        
        try {
            // Delete attendance archives
            $stmt = $this->conn->prepare("
                DELETE FROM attendance_archives 
                WHERE user_id = ? AND semester_name = ?
            ");
            $stmt->bind_param("is", $this->userId, $semesterName);
            $stmt->execute();
            $attendanceDeleted = $stmt->affected_rows;
            
            // Delete subjects archives
            $stmt = $this->conn->prepare("
                DELETE FROM subjects_archives 
                WHERE user_id = ? AND semester_name = ?
            ");
            $stmt->bind_param("is", $this->userId, $semesterName);
            $stmt->execute();
            $subjectsDeleted = $stmt->affected_rows;
            
            // Delete timetable archives
            $stmt = $this->conn->prepare("
                DELETE FROM timetable_archives 
                WHERE user_id = ? AND semester_name = ?
            ");
            $stmt->bind_param("is", $this->userId, $semesterName);
            $stmt->execute();
            $timetableDeleted = $stmt->affected_rows;
            
            $this->conn->commit();
            
            return [
                'success' => true, 
                'message' => "Deleted archived semester '{$semesterName}'",
                'deleted' => [
                    'attendance_records' => $attendanceDeleted,
                    'subjects' => $subjectsDeleted,
                    'timetable_slots' => $timetableDeleted
                ]
            ];
        } catch (Exception $e) {
            $this->conn->rollback();
            return ['success' => false, 'message' => 'Failed to delete archive'];
        }
    }
}

// Handle API requests
if ($_SERVER['REQUEST_METHOD'] === 'POST' || $_SERVER['REQUEST_METHOD'] === 'GET') {
    $manager = new SemesterManager();
    $response = [];
    
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $action = $_POST['action'] ?? '';
        
        switch ($action) {
            case 'archive_semester':
                $semesterName = sanitize($_POST['semester_name'] ?? '');
                $response = $manager->archiveSemester($semesterName);
                break;
                
            case 'delete_archive':
                $semesterName = sanitize($_POST['semester_name'] ?? '');
                $response = $manager->deleteArchivedSemester($semesterName);
                break;
                
            default:
                $response = ['success' => false, 'message' => 'Invalid action'];
        }
    } elseif ($_SERVER['REQUEST_METHOD'] === 'GET') {
        $action = $_GET['action'] ?? '';
        
        switch ($action) {
            case 'get_stats':
                $response = $manager->getCurrentSemesterStats();
                break;
                
            case 'get_archives':
                $response = $manager->getArchivedSemesters();
                break;
                
            case 'get_archive_details':
                $semesterName = sanitize($_GET['semester_name'] ?? '');
                $response = $manager->getArchivedSemesterDetails($semesterName);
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