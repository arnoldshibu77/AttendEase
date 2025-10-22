<?php
/**
 * Subject Management API
 * Handles CRUD operations for subjects
 */

require_once 'config.php';
requireLogin();

class SubjectManager {
    private $conn;
    private $userId;
    
    public function __construct() {
        $this->conn = getDBConnection();
        $this->userId = getUserId();
    }
    
    /**
     * Get all subjects for the logged-in user
     */
    public function getAllSubjects() {
        $stmt = $this->conn->prepare("
            SELECT subject_id, subject_name, subject_code, created_at 
            FROM subjects 
            WHERE user_id = ? 
            ORDER BY subject_name
        ");
        $stmt->bind_param("i", $this->userId);
        $stmt->execute();
        $result = $stmt->get_result();
        
        $subjects = [];
        while ($row = $result->fetch_assoc()) {
            $subjects[] = $row;
        }
        
        return ['success' => true, 'subjects' => $subjects];
    }
    
    /**
     * Add a new subject
     */
    public function addSubject($name, $code = '') {
        if (empty($name)) {
            return ['success' => false, 'message' => 'Subject name is required'];
        }
        
        // Check if subject already exists
        $stmt = $this->conn->prepare("
            SELECT subject_id FROM subjects 
            WHERE user_id = ? AND subject_name = ?
        ");
        $stmt->bind_param("is", $this->userId, $name);
        $stmt->execute();
        
        if ($stmt->get_result()->num_rows > 0) {
            return ['success' => false, 'message' => 'Subject already exists'];
        }
        
        // Insert new subject
        $stmt = $this->conn->prepare("
            INSERT INTO subjects (user_id, subject_name, subject_code) 
            VALUES (?, ?, ?)
        ");
        $stmt->bind_param("iss", $this->userId, $name, $code);
        
        if ($stmt->execute()) {
            return [
                'success' => true, 
                'message' => 'Subject added successfully',
                'subject_id' => $this->conn->insert_id
            ];
        } else {
            return ['success' => false, 'message' => 'Failed to add subject'];
        }
    }
    
    /**
     * Update a subject
     */
    public function updateSubject($subjectId, $name, $code = '') {
        if (empty($name)) {
            return ['success' => false, 'message' => 'Subject name is required'];
        }
        
        // Verify subject belongs to user
        $stmt = $this->conn->prepare("
            SELECT subject_id FROM subjects 
            WHERE subject_id = ? AND user_id = ?
        ");
        $stmt->bind_param("ii", $subjectId, $this->userId);
        $stmt->execute();
        
        if ($stmt->get_result()->num_rows === 0) {
            return ['success' => false, 'message' => 'Subject not found'];
        }
        
        // Update subject
        $stmt = $this->conn->prepare("
            UPDATE subjects 
            SET subject_name = ?, subject_code = ? 
            WHERE subject_id = ? AND user_id = ?
        ");
        $stmt->bind_param("ssii", $name, $code, $subjectId, $this->userId);
        
        if ($stmt->execute()) {
            return ['success' => true, 'message' => 'Subject updated successfully'];
        } else {
            return ['success' => false, 'message' => 'Failed to update subject'];
        }
    }
    
    /**
     * Delete a subject
     */
    public function deleteSubject($subjectId) {
        // Verify subject belongs to user
        $stmt = $this->conn->prepare("
            SELECT subject_id FROM subjects 
            WHERE subject_id = ? AND user_id = ?
        ");
        $stmt->bind_param("ii", $subjectId, $this->userId);
        $stmt->execute();
        
        if ($stmt->get_result()->num_rows === 0) {
            return ['success' => false, 'message' => 'Subject not found'];
        }
        
        // Delete subject (cascade will handle timetable and attendance records)
        $stmt = $this->conn->prepare("
            DELETE FROM subjects 
            WHERE subject_id = ? AND user_id = ?
        ");
        $stmt->bind_param("ii", $subjectId, $this->userId);
        
        if ($stmt->execute()) {
            return ['success' => true, 'message' => 'Subject deleted successfully'];
        } else {
            return ['success' => false, 'message' => 'Failed to delete subject'];
        }
    }
}

// Handle API requests
if ($_SERVER['REQUEST_METHOD'] === 'POST' || $_SERVER['REQUEST_METHOD'] === 'GET') {
    $manager = new SubjectManager();
    $response = [];
    
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $action = $_POST['action'] ?? '';
        
        switch ($action) {
            case 'add':
                $name = sanitize($_POST['name'] ?? '');
                $code = sanitize($_POST['code'] ?? '');
                $response = $manager->addSubject($name, $code);
                break;
                
            case 'update':
                $subjectId = intval($_POST['subject_id'] ?? 0);
                $name = sanitize($_POST['name'] ?? '');
                $code = sanitize($_POST['code'] ?? '');
                $response = $manager->updateSubject($subjectId, $name, $code);
                break;
                
            case 'delete':
                $subjectId = intval($_POST['subject_id'] ?? 0);
                $response = $manager->deleteSubject($subjectId);
                break;
                
            default:
                $response = ['success' => false, 'message' => 'Invalid action'];
        }
    } elseif ($_SERVER['REQUEST_METHOD'] === 'GET') {
        if (isset($_GET['action']) && $_GET['action'] === 'get_all') {
            $response = $manager->getAllSubjects();
        }
    }
    
    header('Content-Type: application/json');
    echo json_encode($response);
    exit;
}
 
?>