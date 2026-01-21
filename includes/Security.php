<?php
require_once __DIR__ . '/../config.php';

class Security
{
    private $key;
    private $method;

    public function __construct()
    {
        $this->key = ENCRYPTION_KEY;
        $this->method = ENCRYPTION_METHOD;
    }

    public function encrypt($data)
    {
        if (empty($data))
            return $data;

        $ivLength = openssl_cipher_iv_length($this->method);
        $iv = openssl_random_pseudo_bytes($ivLength);

        $encrypted = openssl_encrypt($data, $this->method, $this->key, 0, $iv);

        // Return IV + Encrypted Data (Base64 encoded)
        return base64_encode($iv . $encrypted);
    }

    public function decrypt($data)
    {
        if (empty($data))
            return $data;

        $data = base64_decode($data);
        $ivLength = openssl_cipher_iv_length($this->method);

        $iv = substr($data, 0, $ivLength);
        $encrypted = substr($data, $ivLength);

        return openssl_decrypt($encrypted, $this->method, $this->key, 0, $iv);
    }
}
?>