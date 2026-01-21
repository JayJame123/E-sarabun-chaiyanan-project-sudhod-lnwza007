<?php
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/Security.php';
require_once __DIR__ . '/blockchain_logger.php';

class Document
{
    private $pdo;
    private $security;

    public function __construct($pdo)
    {
        $this->pdo = $pdo;
        $this->security = new Security();
    }

    public function create($title, $sender, $receiver, $content, $filePath, $createdBy, $docType = 'internal', $secretLevel = 'normal')
    {
        // 1. Generate Document Number
        $docNumber = 'DOC-' . date('Ymd') . '-' . rand(1000, 9999);

        // 2. Encrypt Sensitive Data
        $encTitle = $this->security->encrypt($title);
        $encSender = $this->security->encrypt($sender);
        $encReceiver = $this->security->encrypt($receiver);
        $encContent = $this->security->encrypt($content);

        // 3. Insert into Database
        $stmt = $this->pdo->prepare("INSERT INTO documents (document_number, title, sender, receiver, content, file_path, created_by, status, doc_type, secret_level, current_holder, blockchain_status) VALUES (?, ?, ?, ?, ?, ?, ?, 'registered', ?, ?, ?, 'PENDING')");
        $stmt->execute([$docNumber, $encTitle, $encSender, $encReceiver, $encContent, $filePath, $createdBy, $docType, $secretLevel, $createdBy]);

        $docId = $this->pdo->lastInsertId();

        // 4. Publish to Blockchain using new BlockchainLogger
        require_once __DIR__ . '/BlockchainLogger.php';
        $bcLogger = new BlockchainLogger($this->pdo);

        // Get creator name for signing
        $userStmt = $this->pdo->prepare("SELECT full_name FROM users WHERE id = ?");
        $userStmt->execute([$createdBy]);
        $userName = $userStmt->fetchColumn() ?: 'System';

        $fullFilePath = $filePath ? (__DIR__ . '/../uploads/' . $filePath) : null;
        $bcLogger->publishDocument($docId, 'ลงทะเบียน', $userName, $fullFilePath);

        // 5. Audit Log
        require_once 'Audit.php';
        $audit = new Audit($this->pdo);
        $audit->log($createdBy, 'create_document', 'document', $docId, "Created document $docNumber");

        return $docId;
    }

    public function getAll()
    {
        $stmt = $this->pdo->query("SELECT d.*, u.full_name as created_by_name FROM documents d JOIN users u ON d.created_by = u.id ORDER BY d.created_at DESC");
        $docs = $stmt->fetchAll();

        // Decrypt data for display
        foreach ($docs as &$doc) {
            $doc['title'] = $this->security->decrypt($doc['title']);
            $doc['sender'] = $this->security->decrypt($doc['sender']);
            $doc['receiver'] = $this->security->decrypt($doc['receiver']);
            // Content might be too large for list view, decrypt on demand or truncate
            $doc['content'] = $this->security->decrypt($doc['content']);
        }

        return $docs;
    }

    public function forward($docId, $toUserId, $byUserId)
    {
        $stmt = $this->pdo->prepare("UPDATE documents SET current_holder = ? WHERE id = ?");
        $stmt->execute([$toUserId, $docId]);

        require_once 'Audit.php';
        $audit = new Audit($this->pdo);
        $audit->log($byUserId, 'forward_document', 'document', $docId, "Forwarded to user ID $toUserId");
        return true;
    }

    public function getById($id)
    {
        $stmt = $this->pdo->prepare("SELECT d.*, u.full_name as created_by_name FROM documents d JOIN users u ON d.created_by = u.id WHERE d.id = ?");
        $stmt->execute([$id]);
        $doc = $stmt->fetch();

        if ($doc) {
            $doc['title'] = $this->security->decrypt($doc['title']);
            $doc['sender'] = $this->security->decrypt($doc['sender']);
            $doc['receiver'] = $this->security->decrypt($doc['receiver']);
            $doc['content'] = $this->security->decrypt($doc['content']);

            // Log View
            if (isset($_SESSION['user_id'])) {
                require_once 'Audit.php';
                $audit = new Audit($this->pdo);
                $audit->log($_SESSION['user_id'], 'view_document', 'document', $id);
            }
        }
        return $doc;
    }

    public function updateStatus($id, $status)
    {
        $stmt = $this->pdo->prepare("UPDATE documents SET status = ? WHERE id = ?");
        return $stmt->execute([$status, $id]);
    }

    public function search($query)
    {
        // Search by Document Number (plaintext)
        $stmt = $this->pdo->prepare("SELECT d.*, u.full_name as created_by_name FROM documents d JOIN users u ON d.created_by = u.id WHERE d.document_number LIKE ? ORDER BY d.created_at DESC");
        $term = "%$query%";
        $stmt->execute([$term]);
        $docs = $stmt->fetchAll();

        foreach ($docs as &$doc) {
            $doc['title'] = $this->security->decrypt($doc['title']);
            $doc['sender'] = $this->security->decrypt($doc['sender']);
            $doc['receiver'] = $this->security->decrypt($doc['receiver']);
        }
        return $docs;
    }
}
?>