<?php
/**
 * LINE Notify Integration
 * ส่งการแจ้งเตือนผ่าน LINE เมื่อมีการลงนาม/อนุมัติเอกสาร
 */

class LineNotify
{
    private $pdo;
    // LINE Notify API URL
    private $apiUrl = 'https://notify-api.line.me/api/notify';

    // Default Token (ขององค์กร) - ตั้งค่าใน config.php
    private $defaultToken;

    public function __construct($pdo, $defaultToken = null)
    {
        $this->pdo = $pdo;
        $this->defaultToken = $defaultToken ?: (defined('LINE_NOTIFY_TOKEN') ? LINE_NOTIFY_TOKEN : null);
    }

    /**
     * ส่งข้อความแจ้งเตือน
     * @param string $message - ข้อความที่จะส่ง
     * @param string|null $token - LINE Token (ถ้าไม่ระบุจะใช้ Default)
     * @return array - [success: bool, message: string]
     */
    public function send($message, $token = null)
    {
        $token = $token ?: $this->defaultToken;

        if (!$token) {
            return ['success' => false, 'message' => 'ไม่มี LINE Token'];
        }

        $headers = [
            'Content-Type: application/x-www-form-urlencoded',
            'Authorization: Bearer ' . $token
        ];

        $data = ['message' => $message];

        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, $this->apiUrl);
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query($data));
        curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_TIMEOUT, 10);

        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        if ($httpCode === 200) {
            return ['success' => true, 'message' => 'ส่ง LINE แจ้งเตือนสำเร็จ'];
        } else {
            return ['success' => false, 'message' => "HTTP Error: $httpCode", 'response' => $response];
        }
    }

    /**
     * แจ้งเตือนการลงนาม/อนุมัติเอกสาร
     * @param array $doc - ข้อมูลเอกสาร
     * @param string $action - การกระทำ (อนุมัติ, ลงนาม, ปฏิเสธ)
     * @param string $signedBy - ชื่อผู้ลงนาม
     * @param int|null $notifyUserId - ID ผู้รับแจ้งเตือน (ถ้ามี LINE Token ส่วนตัว)
     * @return array
     */
    public function notifyDocumentAction($doc, $action, $signedBy, $notifyUserId = null)
    {
        // สร้างข้อความ
        $emoji = match ($action) {
            'อนุมัติ' => '✅',
            'ลงนาม' => '🔏',
            'ปฏิเสธ' => '❌',
            default => '📄'
        };

        $message = "\n{$emoji} {$action}เอกสารแล้ว\n" .
            "━━━━━━━━━━━━━━━\n" .
            "📋 เลขที่: {$doc['document_number']}\n" .
            "📝 เรื่อง: " . mb_substr($doc['title'], 0, 50) . "\n" .
            "👤 โดย: {$signedBy}\n" .
            "🕐 เวลา: " . date('d/m/Y H:i') . "\n" .
            "━━━━━━━━━━━━━━━\n" .
            "🔗 E-Saraban System";

        // ถ้ามี User ID ให้ดึง Token ส่วนตัว
        $token = $this->defaultToken;
        if ($notifyUserId) {
            $stmt = $this->pdo->prepare("SELECT line_token FROM users WHERE id = ?");
            $stmt->execute([$notifyUserId]);
            $userToken = $stmt->fetchColumn();
            if ($userToken) {
                $token = $userToken;
            }
        }

        return $this->send($message, $token);
    }

    /**
     * แจ้งเตือนกลุ่มหลายคน
     * @param array $doc - ข้อมูลเอกสาร
     * @param string $action - การกระทำ
     * @param string $signedBy - ผู้ลงนาม
     * @param array $userIds - รายการ User ID ที่จะแจ้งเตือน
     * @return array - ผลลัพธ์ของแต่ละ User
     */
    public function notifyMultipleUsers($doc, $action, $signedBy, $userIds)
    {
        $results = [];

        // ส่งไป Default Token ก่อน (กลุ่มหลัก)
        $results['default'] = $this->notifyDocumentAction($doc, $action, $signedBy);

        // ส่งไปแต่ละ User ที่มี Token ส่วนตัว
        foreach ($userIds as $userId) {
            $results["user_$userId"] = $this->notifyDocumentAction($doc, $action, $signedBy, $userId);
        }

        return $results;
    }
}
?>