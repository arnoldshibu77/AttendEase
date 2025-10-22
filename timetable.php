<?php
/**
 * Timetable Management API
 * Handles timetable creation and updates
 */

require_once 'config.php';
requireLogin();

class TimetableManager {
    private $conn;
    private $userId;
    
    public function __construct() {
        $this->conn = getDBConnection();
        $this->userId = getUserId();
    }
    
    /**
     * Get complete timetable for user
     */
    public function getTimetable() {
        $stmt = $this->conn->prepare("
            SELECT 
                t.timetable_id, 
                t.day_of_week, 
                t.period_number,
                t.subject_id,
                s.subject_name,
                s.subject_code
            FROM timetable t
            JOIN subjects s ON t.subject_id = s.subject_id
            WHERE t.user_id = ?
            ORDER BY 
                FIELD(t.day_of_week, 'Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday'),
                t.period_number
        ");
        $stmt->bind_param("i", $this->userId);
        $stmt->execute();
        $result = $stmt->get_result();
        
        $timetable = [];
        while ($row = $result->fetch_assoc()) {
            $day = $row['day_of_week'];
            if (!isset($timetable[$day])) {
                $timetable[$day] = [];
            }
            $timetable[$day][] = $row;
        }
        
        return ['success' => true, 'timetable' => $timetable];
    }
    
    /**
     * Get timetable for a specific day
     */
    public function getTimetableForDay($day) {
        $stmt = $this->conn->prepare("
            SELECT 
                t.timetable_id, 
                t.period_number,
                t.subject_id,
                s.subject_name,
                s.subject_code
            FROM timetable t
            JOIN subjects s ON t.subject_id = s.subject_id
            WHERE t.user_id = ? AND t.day_of_week = ?
            ORDER BY t.period_number
        ");
        $stmt->bind_param("is", $this->userId, $day);
        $stmt->execute();
        $result = $stmt->get_result();
        
        $schedule = [];
        while ($row = $result->fetch_assoc()) {
            $schedule[] = $row;
        }
        
        return ['success' => true, 'schedule' => $schedule];
    }
    
    /**
     * Add or update a timetable slot
     */
    public function setTimetableSlot($day, $period, $subjectId) {
        if (empty($day) || empty($period) || empty($subjectId)) {
            return ['success' => false, 'message' => 'All fields are required'];
        }
        
        // Verify subject belongs to user
        $stmt = $this->conn->prepare("SELECT subject_id FROM subjects WHERE subject_id = ? AND user_id = ?");
        $stmt->bind_param("ii", $subjectId, $this->userId);
        $stmt->execute();
        
        if ($stmt->get_result()->num_rows === 0) {
            return ['success' => false, 'message' => 'Invalid subject'];
        }
        
        // Check if slot exists
        $stmt = $this->conn->prepare("
            SELECT timetable_id FROM timetable 
            WHERE user_id = ? AND day_of_week = ? AND period_number = ?
        ");
        $stmt->bind_param("isi", $this->userId, $day, $period);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if ($result->num_rows > 0) {
            // Update existing slot
            $stmt = $this->conn->prepare("
                UPDATE timetable 
                SET subject_id = ? 
                WHERE user_id = ? AND day_of_week = ? AND period_number = ?
            ");
            $stmt->bind_param("iisi", $subjectId, $this->userId, $day, $period);
        } else {
            // Insert new slot
            $stmt = $this->conn->prepare("
                INSERT INTO timetable (user_id, day_of_week, period_number, subject_id) 
                VALUES (?, ?, ?, ?)
            ");
            $stmt->bind_param("isii", $this->userId, $day, $period, $subjectId);
        }
        
        if ($stmt->execute()) {
            return ['success' => true, 'message' => 'Timetable updated successfully'];
        } else {
            return ['success' => false, 'message' => 'Failed to update timetable'];
        }
    }
    
    /**
     * Delete a timetable slot
     */
    public function deleteTimetableSlot($day, $period) {
        $stmt = $this->conn->prepare("
            DELETE FROM timetable 
            WHERE user_id = ? AND day_of_week = ? AND period_number = ?
        ");
        $stmt->bind_param("isi", $this->userId, $day, $period);
        
        if ($stmt->execute()) {
            return ['success' => true, 'message' => 'Slot deleted successfully'];
        } else {
            return ['success' => false, 'message' => 'Failed to delete slot'];
        }
    }
    
    /**
     * Clear entire timetable
     */
    public function clearTimetable() {
        $stmt = $this->conn->prepare("DELETE FROM timetable WHERE user_id = ?");
        $stmt->bind_param("i", $this->userId);
        
        if ($stmt->execute()) {
            return ['success' => true, 'message' => 'Timetable cleared successfully'];
        } else {
            return ['success' => false, 'message' => 'Failed to clear timetable'];
        }
    }
    
    /**
     * Copy timetable from one day to another (for Saturday substitution)
     */
    public function copyDayTimetable($fromDay, $toDay) {
        // Get source day timetable
        $stmt = $this->conn->prepare("
            SELECT subject_id, period_number 
            FROM timetable 
            WHERE user_id = ? AND day_of_week = ?
        ");
        $stmt->bind_param("is", $this->userId, $fromDay);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if ($result->num_rows === 0) {
            return ['success' => false, 'message' => 'Source day has no timetable'];
        }
        
        // Clear target day first
        $this->conn->begin_transaction();
        
        try {
            $stmt = $this->conn->prepare("
                DELETE FROM timetable 
                WHERE user_id = ? AND day_of_week = ?
            ");
            $stmt->bind_param("is", $this->userId, $toDay);
            $stmt->execute();
            
            // Copy slots
            $stmt = $this->conn->prepare("
                INSERT INTO timetable (user_id, day_of_week, period_number, subject_id) 
                VALUES (?, ?, ?, ?)
            ");
            
            $result->data_seek(0);
            while ($row = $result->fetch_assoc()) {
                $stmt->bind_param("isii", $this->userId, $toDay, $row['period_number'], $row['subject_id']);
                $stmt->execute();
            }
            
            $this->conn->commit();
            return ['success' => true, 'message' => 'Timetable copied successfully'];
        } catch (Exception $e) {
            $this->conn->rollback();
            return ['success' => false, 'message' => 'Failed to copy timetable'];
        }
    }
}

// Handle API requests
if ($_SERVER['REQUEST_METHOD'] === 'POST' || $_SERVER['REQUEST_METHOD'] === 'GET') {
    $manager = new TimetableManager();
    $response = [];
    
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $action = $_POST['action'] ?? '';
        
        switch ($action) {
            case 'set_slot':
                $day = sanitize($_POST['day'] ?? '');
                $period = intval($_POST['period'] ?? 0);
                $subjectId = intval($_POST['subject_id'] ?? 0);
                $response = $manager->setTimetableSlot($day, $period, $subjectId);
                break;
                
            case 'delete_slot':
                $day = sanitize($_POST['day'] ?? '');
                $period = intval($_POST['period'] ?? 0);
                $response = $manager->deleteTimetableSlot($day, $period);
                break;
                
            case 'clear':
                $response = $manager->clearTimetable();
                break;
                
            case 'copy_day':
                $fromDay = sanitize($_POST['from_day'] ?? '');
                $toDay = sanitize($_POST['to_day'] ?? '');
                $response = $manager->copyDayTimetable($fromDay, $toDay);
                break;
                
            case 'get_day':
                $day = sanitize($_POST['day'] ?? '');
                $response = $manager->getTimetableForDay($day);
                break;
                
            default:
                $response = ['success' => false, 'message' => 'Invalid action'];
        }
    } elseif ($_SERVER['REQUEST_METHOD'] === 'GET') {
        if (isset($_GET['action'])) {
            $action = $_GET['action'];
            
            if ($action === 'get_all') {
                $response = $manager->getTimetable();
            } elseif ($action === 'get_day' && isset($_GET['day'])) {
                $day = sanitize($_GET['day']);
                $response = $manager->getTimetableForDay($day);
            }
        }
    }
    
    header('Content-Type: application/json');
    echo json_encode($response);
    exit;
}
?>