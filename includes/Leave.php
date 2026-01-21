<?php
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/Security.php';

class Leave
{
    private $pdo;
    private $security;

    public function __construct($pdo)
    {
        $this->pdo = $pdo;
        $this->security = new Security();
    }

    public function request($userId, $type, $startDate, $endDate, $reason)
    {
        // Encrypt the sensitive reason
        $encReason = $this->security->encrypt($reason);

        $stmt = $this->pdo->prepare("INSERT INTO leave_requests (user_id, leave_type, start_date, end_date, reason, status) VALUES (?, ?, ?, ?, ?, 'pending')");
        return $stmt->execute([$userId, $type, $startDate, $endDate, $encReason]);
    }

    public function getHistory($userId)
    {
        $stmt = $this->pdo->prepare("SELECT * FROM leave_requests WHERE user_id = ? ORDER BY created_at DESC");
        $stmt->execute([$userId]);
        $leaves = $stmt->fetchAll();

        // Decrypt reason
        foreach ($leaves as &$leave) {
            $leave['reason'] = $this->security->decrypt($leave['reason']);
        }

        return $leaves;
    }

    // For Boss/Admin
    public function getAllPending()
    {
        $stmt = $this->pdo->query("SELECT l.*, u.full_name FROM leave_requests l JOIN users u ON l.user_id = u.id WHERE l.status = 'pending' ORDER BY l.created_at ASC");
        $leaves = $stmt->fetchAll();

        foreach ($leaves as &$leave) {
            $leave['reason'] = $this->security->decrypt($leave['reason']);
        }
        return $leaves;
    }

    public function updateStatus($id, $status)
    {
        $stmt = $this->pdo->prepare("UPDATE leave_requests SET status = ? WHERE id = ?");
        return $stmt->execute([$status, $id]);
    }
}
?>