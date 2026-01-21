<?php
/**
 * Digital Signature Class (Production Version)
 * ระบบลายเซ็นดิจิทัลสำหรับ E-Saraban
 * ใช้ RSA Asymmetric Key + PIN Protection
 */

class Signature
{
    private $pdo;

    public function __construct($pdo)
    {
        $this->pdo = $pdo;
    }

    /**
     * ตั้งค่า PIN สำหรับลงนาม
     * @param int $userId
     * @param string $pin - PIN 6 หลัก
     * @return array
     */
    public function setPin($userId, $pin)
    {
        if (strlen($pin) < 4 || strlen($pin) > 8) {
            return ['success' => false, 'message' => 'PIN ต้อง 4-8 หลัก'];
        }

        // Hash PIN ด้วย bcrypt
        $hashedPin = password_hash($pin, PASSWORD_DEFAULT);

        $stmt = $this->pdo->prepare("UPDATE users SET signing_pin = ? WHERE id = ?");
        $stmt->execute([$hashedPin, $userId]);

        // ถ้ามี Key อยู่แล้ว ให้เข้ารหัส Private Key ด้วย PIN ใหม่
        $keyStmt = $this->pdo->prepare("SELECT private_key FROM user_keys WHERE user_id = ?");
        $keyStmt->execute([$userId]);
        $keyData = $keyStmt->fetch(PDO::FETCH_ASSOC);

        if ($keyData) {
            $encryptedPrivateKey = $this->encryptWithPin($keyData['private_key'], $pin);
            $updateKey = $this->pdo->prepare("UPDATE user_keys SET private_key = ? WHERE user_id = ?");
            $updateKey->execute([$encryptedPrivateKey, $userId]);
        }

        return ['success' => true, 'message' => 'ตั้งค่า PIN สำเร็จ'];
    }

    /**
     * ตรวจสอบ PIN
     * @param int $userId
     * @param string $pin
     * @return bool
     */
    public function verifyPin($userId, $pin)
    {
        $stmt = $this->pdo->prepare("SELECT signing_pin FROM users WHERE id = ?");
        $stmt->execute([$userId]);
        $hashedPin = $stmt->fetchColumn();

        if (!$hashedPin) {
            return false; // ยังไม่มี PIN
        }

        return password_verify($pin, $hashedPin);
    }

    /**
     * ตรวจสอบว่า User มี PIN หรือยัง
     * @param int $userId
     * @return bool
     */
    public function hasPin($userId)
    {
        $stmt = $this->pdo->prepare("SELECT signing_pin FROM users WHERE id = ?");
        $stmt->execute([$userId]);
        return $stmt->fetchColumn() !== null;
    }

    /**
     * เข้ารหัสข้อมูลด้วย PIN
     */
    private function encryptWithPin($data, $pin)
    {
        $key = hash('sha256', $pin, true);
        $iv = random_bytes(16);
        $encrypted = openssl_encrypt($data, 'AES-256-CBC', $key, 0, $iv);
        return base64_encode($iv . '::' . $encrypted);
    }

    /**
     * ถอดรหัสข้อมูลด้วย PIN
     */
    private function decryptWithPin($encryptedData, $pin)
    {
        $key = hash('sha256', $pin, true);
        $parts = explode('::', base64_decode($encryptedData), 2);
        if (count($parts) !== 2) {
            return false;
        }
        list($iv, $encrypted) = $parts;
        return openssl_decrypt($encrypted, 'AES-256-CBC', $key, 0, $iv);
    }

    /**
     * สร้าง Key Pair ใหม่สำหรับ User (พร้อมเข้ารหัสด้วย PIN)
     * @param int $userId
     * @param string|null $pin
     * @return array
     */
    public function generateKeyPair($userId, $pin = null)
    {
        try {
            // ตรวจสอบว่ามี Key อยู่แล้วหรือไม่
            $stmt = $this->pdo->prepare("SELECT id FROM user_keys WHERE user_id = ?");
            $stmt->execute([$userId]);
            if ($stmt->fetch()) {
                return ['success' => false, 'message' => 'User already has keys'];
            }

            // สร้าง RSA Key Pair (2048 bits)
            $config = [
                'private_key_bits' => 2048,
                'private_key_type' => OPENSSL_KEYTYPE_RSA,
            ];

            $keyPair = openssl_pkey_new($config);

            if (!$keyPair) {
                return ['success' => false, 'message' => 'Failed to generate key pair'];
            }

            // ดึง Private Key
            openssl_pkey_export($keyPair, $privateKey);

            // ดึง Public Key
            $keyDetails = openssl_pkey_get_details($keyPair);
            $publicKey = $keyDetails['key'];

            // เข้ารหัส Private Key ด้วย PIN (ถ้ามี)
            $storedPrivateKey = $privateKey;
            if ($pin) {
                $storedPrivateKey = $this->encryptWithPin($privateKey, $pin);
            }

            // บันทึกลง Database
            $stmt = $this->pdo->prepare("
                INSERT INTO user_keys (user_id, public_key, private_key, created_at)
                VALUES (?, ?, ?, NOW())
            ");
            $stmt->execute([$userId, $publicKey, $storedPrivateKey]);

            return ['success' => true, 'message' => 'Key pair generated successfully'];

        } catch (Exception $e) {
            return ['success' => false, 'message' => $e->getMessage()];
        }
    }

    /**
     * ลงนามดิจิทัลบนเอกสาร (ต้องใส่ PIN)
     * @param int $userId
     * @param string $data
     * @param string $pin - PIN สำหรับถอดรหัส Private Key
     * @return array
     */
    public function sign($userId, $data, $pin = null)
    {
        try {
            // ตรวจสอบ PIN (ถ้ามีการตั้งไว้)
            if ($this->hasPin($userId)) {
                if (!$pin) {
                    return ['success' => false, 'error' => 'กรุณาใส่ PIN', 'require_pin' => true];
                }
                if (!$this->verifyPin($userId, $pin)) {
                    return ['success' => false, 'error' => 'PIN ไม่ถูกต้อง', 'require_pin' => true];
                }
            }

            // ดึง Private Key ของ User
            $stmt = $this->pdo->prepare("SELECT private_key FROM user_keys WHERE user_id = ?");
            $stmt->execute([$userId]);
            $row = $stmt->fetch(PDO::FETCH_ASSOC);

            if (!$row) {
                // ถ้ายังไม่มี Key ให้สร้างใหม่
                $this->generateKeyPair($userId, $pin);
                $stmt->execute([$userId]);
                $row = $stmt->fetch(PDO::FETCH_ASSOC);
            }

            $privateKey = $row['private_key'];

            // ถอดรหัส Private Key ด้วย PIN (ถ้าเข้ารหัสไว้)
            if ($pin && strpos($privateKey, '-----BEGIN') === false) {
                $privateKey = $this->decryptWithPin($privateKey, $pin);
                if (!$privateKey) {
                    return ['success' => false, 'error' => 'ไม่สามารถถอดรหัส Private Key ได้'];
                }
            }

            // สร้าง Digital Signature
            $signature = '';
            $success = openssl_sign($data, $signature, $privateKey, OPENSSL_ALGO_SHA256);

            if (!$success) {
                return ['success' => false, 'error' => 'Failed to create signature'];
            }

            // Encode เป็น Base64 เพื่อจัดเก็บ
            $signatureBase64 = base64_encode($signature);

            return [
                'success' => true,
                'signature' => $signatureBase64
            ];

        } catch (Exception $e) {
            return ['success' => false, 'error' => $e->getMessage()];
        }
    }

    /**
     * ตรวจสอบลายเซ็นดิจิทัล
     */
    public function verify($userId, $data, $signatureBase64)
    {
        try {
            // ดึง Public Key ของ User
            $stmt = $this->pdo->prepare("SELECT public_key FROM user_keys WHERE user_id = ?");
            $stmt->execute([$userId]);
            $row = $stmt->fetch(PDO::FETCH_ASSOC);

            if (!$row) {
                return ['valid' => false, 'message' => 'ไม่พบ Public Key ของผู้ใช้นี้'];
            }

            $publicKey = $row['public_key'];
            $signature = base64_decode($signatureBase64);

            // ตรวจสอบลายเซ็น
            $result = openssl_verify($data, $signature, $publicKey, OPENSSL_ALGO_SHA256);

            if ($result === 1) {
                return ['valid' => true, 'message' => '✅ ลายเซ็นถูกต้อง'];
            } elseif ($result === 0) {
                return ['valid' => false, 'message' => '❌ ลายเซ็นไม่ถูกต้อง'];
            } else {
                return ['valid' => false, 'message' => 'เกิดข้อผิดพลาดในการตรวจสอบ'];
            }

        } catch (Exception $e) {
            return ['valid' => false, 'message' => $e->getMessage()];
        }
    }

    /**
     * ดึง Public Key ของ User (สำหรับแสดงผล)
     */
    public function getPublicKey($userId)
    {
        $stmt = $this->pdo->prepare("SELECT public_key FROM user_keys WHERE user_id = ?");
        $stmt->execute([$userId]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return $row ? $row['public_key'] : null;
    }

    /**
     * ตรวจสอบว่า User มี Key หรือยัง
     */
    public function hasKeys($userId)
    {
        $stmt = $this->pdo->prepare("SELECT id FROM user_keys WHERE user_id = ?");
        $stmt->execute([$userId]);
        return $stmt->fetch() !== false;
    }
}
?>