<?php
/**
 * Blockchain Logger Service
 * จุดเชื่อม Blockchain สำหรับระบบ E-Saraban
 */

require_once __DIR__ . '/Blockchain.php';
require_once __DIR__ . '/db.php';

class BlockchainLogger
{
    private $blockchain;
    private $pdo;

    public function __construct($pdo)
    {
        $this->blockchain = new Blockchain();
        $this->pdo = $pdo;
    }

    /**
     * บันทึกเอกสารไปยัง Blockchain พร้อม PIN-Protected Digital Signature
     * For Production Use
     */
    public function publishDocumentWithPin($documentId, $action, $signedBy, $filePath = null, $userId = null, $pin = null)
    {
        try {
            $stmt = $this->pdo->prepare("SELECT * FROM documents WHERE id = ?");
            $stmt->execute([$documentId]);
            $doc = $stmt->fetch(PDO::FETCH_ASSOC);

            if (!$doc) {
                return ['success' => false, 'error' => 'ไม่พบเอกสาร'];
            }

            // คำนวณ hash
            $contentHash = hash(
                'sha256',
                $doc['document_number'] .
                $doc['title'] .
                $doc['content'] .
                $action .
                $signedBy .
                date('Y-m-d H:i:s')
            );

            // คำนวณ hash ของไฟล์
            $fileHash = null;
            if ($filePath && file_exists($filePath)) {
                $fileHash = hash_file('sha256', $filePath);
            }

            // สร้าง Digital Signature (พร้อม PIN)
            $digitalSignature = null;
            if ($userId) {
                require_once __DIR__ . '/Signature.php';
                $sig = new Signature($this->pdo);
                $sigResult = $sig->sign($userId, $contentHash, $pin);
                if ($sigResult['success']) {
                    $digitalSignature = $sigResult['signature'];
                }
            }

            // publish ข้อมูลเข้า MultiChain
            $blockchainData = json_encode([
                'doc_id' => $documentId,
                'doc_no' => $doc['document_number'],
                'action' => $action,
                'signed_by' => $signedBy,
                'signed_by_user_id' => $userId,
                'content_hash' => $contentHash,
                'file_hash' => $fileHash,
                'digital_signature' => $digitalSignature ? true : false,
                'timestamp' => date('c')
            ]);

            $result = $this->blockchain->publishStream($doc['document_number'], $blockchainData);

            if (isset($result['error'])) {
                return ['success' => false, 'error' => $result['error']];
            }

            $txid = is_string($result) ? $result : ($result['txid'] ?? $result);

            // UPDATE documents table
            $update = $this->pdo->prepare("
                UPDATE documents SET
                    blockchain_txid = ?,
                    blockchain_hash = ?,
                    blockchain_time = NOW(),
                    blockchain_status = 'RECORDED'
                WHERE id = ?
            ");
            $update->execute([$txid, $contentHash, $documentId]);

            // INSERT blockchain_logs
            $log = $this->pdo->prepare("
                INSERT INTO blockchain_logs 
                (document_id, document_no, action, signed_by, blockchain_hash, blockchain_txid, file_hash, digital_signature, signed_by_user_id)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)
            ");
            $log->execute([
                $documentId,
                $doc['document_number'],
                $action,
                $signedBy,
                $contentHash,
                $txid,
                $fileHash,
                $digitalSignature,
                $userId
            ]);

            return [
                'success' => true,
                'txid' => $txid,
                'hash' => $contentHash,
                'file_hash' => $fileHash,
                'digital_signature' => $digitalSignature ? true : false
            ];

        } catch (Exception $e) {
            return ['success' => false, 'error' => $e->getMessage()];
        }
    }

    /**
     * บันทึกเอกสารไปยัง Blockchain พร้อม Digital Signature
     * 
     * @param int $documentId - ID ของเอกสาร
     * @param string $action - การกระทำ (create, approve, sign, reject)
     * @param string $signedBy - ชื่อผู้ลงนาม
     * @param int|null $userId - ID ผู้ลงนาม (สำหรับ Digital Signature)
     * @param string|null $filePath - Path ไฟล์แนบ (ถ้ามี)
     * @return array - [success: bool, txid: string, hash: string, error: string]
     */
    public function publishDocument($documentId, $action, $signedBy, $filePath = null, $userId = null)
    {
        try {
            // (1) ดึงข้อมูลเอกสารจาก DB
            $stmt = $this->pdo->prepare("SELECT * FROM documents WHERE id = ?");
            $stmt->execute([$documentId]);
            $doc = $stmt->fetch(PDO::FETCH_ASSOC);

            if (!$doc) {
                return ['success' => false, 'error' => 'ไม่พบเอกสาร'];
            }

            // (2) คำนวณ hash
            $contentHash = hash(
                'sha256',
                $doc['document_number'] .
                $doc['title'] .
                $doc['content'] .
                $action .
                $signedBy .
                date('Y-m-d H:i:s')
            );

            // (2.1) คำนวณ hash ของไฟล์ (ถ้ามี)
            $fileHash = null;
            if ($filePath && file_exists($filePath)) {
                $fileHash = hash_file('sha256', $filePath);
            }

            // (2.2) สร้าง Digital Signature (ถ้ามี userId)
            $digitalSignature = null;
            if ($userId) {
                require_once __DIR__ . '/Signature.php';
                $sig = new Signature($this->pdo);
                $sigResult = $sig->sign($userId, $contentHash);
                if ($sigResult['success']) {
                    $digitalSignature = $sigResult['signature'];
                }
            }

            // (3) publish ข้อมูลเข้า MultiChain
            $blockchainData = json_encode([
                'doc_id' => $documentId,
                'doc_no' => $doc['document_number'],
                'action' => $action,
                'signed_by' => $signedBy,
                'signed_by_user_id' => $userId,
                'content_hash' => $contentHash,
                'file_hash' => $fileHash,
                'digital_signature' => $digitalSignature,
                'timestamp' => date('c')
            ]);

            $result = $this->blockchain->publishStream($doc['document_number'], $blockchainData);

            if (isset($result['error'])) {
                return ['success' => false, 'error' => $result['error']];
            }

            // $result is the txid directly after our fix
            $txid = is_string($result) ? $result : ($result['txid'] ?? $result);

            // (4) UPDATE documents table
            $update = $this->pdo->prepare("
                UPDATE documents SET
                    blockchain_txid = ?,
                    blockchain_hash = ?,
                    blockchain_time = NOW(),
                    blockchain_status = 'RECORDED'
                WHERE id = ?
            ");
            $update->execute([$txid, $contentHash, $documentId]);

            // (5) INSERT blockchain_logs with digital signature
            $log = $this->pdo->prepare("
                INSERT INTO blockchain_logs 
                (document_id, document_no, action, signed_by, blockchain_hash, blockchain_txid, file_hash, digital_signature, signed_by_user_id)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)
            ");
            $log->execute([
                $documentId,
                $doc['document_number'],
                $action,
                $signedBy,
                $contentHash,
                $txid,
                $fileHash,
                $digitalSignature,
                $userId
            ]);

            return [
                'success' => true,
                'txid' => $txid,
                'hash' => $contentHash,
                'file_hash' => $fileHash,
                'digital_signature' => $digitalSignature ? true : false
            ];

        } catch (Exception $e) {
            return ['success' => false, 'error' => $e->getMessage()];
        }
    }

    /**
     * ตรวจสอบความถูกต้องของเอกสาร
     * 
     * @param int $documentId - ID ของเอกสาร
     * @return array - [valid: bool, message: string, details: array]
     */
    public function verifyDocument($documentId)
    {
        $stmt = $this->pdo->prepare("SELECT * FROM documents WHERE id = ?");
        $stmt->execute([$documentId]);
        $doc = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$doc) {
            return ['valid' => false, 'message' => 'ไม่พบเอกสาร'];
        }

        if ($doc['blockchain_status'] !== 'RECORDED') {
            return [
                'valid' => false,
                'message' => 'เอกสารยังไม่ถูกบันทึกบน Blockchain',
                'status' => $doc['blockchain_status']
            ];
        }

        // ตรวจสอบไฟล์ (ถ้ามี)
        $fileValid = true;
        $fileMessage = '';

        if ($doc['file_path']) {
            $filePath = __DIR__ . '/../uploads/' . $doc['file_path'];

            if (file_exists($filePath)) {
                // ดึง file hash จาก blockchain_logs
                $logStmt = $this->pdo->prepare("
                    SELECT file_hash FROM blockchain_logs 
                    WHERE document_id = ? AND file_hash IS NOT NULL 
                    ORDER BY created_at DESC LIMIT 1
                ");
                $logStmt->execute([$documentId]);
                $logData = $logStmt->fetch(PDO::FETCH_ASSOC);

                if ($logData && $logData['file_hash']) {
                    $currentFileHash = hash_file('sha256', $filePath);

                    if ($currentFileHash !== $logData['file_hash']) {
                        $fileValid = false;
                        $fileMessage = 'ไฟล์ถูกแก้ไขหลังจากบันทึก Blockchain!';
                    } else {
                        $fileMessage = 'ไฟล์ไม่ถูกแก้ไข';
                    }
                }
            } else {
                $fileValid = false;
                $fileMessage = 'ไม่พบไฟล์';
            }
        }

        return [
            'valid' => $fileValid,
            'message' => $fileValid ? '✔ เอกสารถูกต้อง ไม่ถูกแก้ไข' : '❌ เอกสารถูกแก้ไข!',
            'blockchain_txid' => $doc['blockchain_txid'],
            'blockchain_hash' => $doc['blockchain_hash'],
            'blockchain_time' => $doc['blockchain_time'],
            'file_status' => $fileMessage
        ];
    }

    /**
     * ดึงประวัติ Blockchain ของเอกสาร
     * 
     * @param int $documentId - ID ของเอกสาร
     * @return array - รายการ Blockchain Log
     */
    public function getDocumentHistory($documentId)
    {
        $stmt = $this->pdo->prepare("
            SELECT * FROM blockchain_logs 
            WHERE document_id = ? 
            ORDER BY created_at ASC
        ");
        $stmt->execute([$documentId]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
}
?>