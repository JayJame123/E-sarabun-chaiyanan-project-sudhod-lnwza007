<?php
require_once __DIR__ . '/../config.php';

class Blockchain
{
    private $rpcUser;
    private $rpcPass;
    private $rpcUrl;

    public function __construct()
    {
        $this->rpcUser = BC_RPC_USER;
        $this->rpcPass = BC_RPC_PASS;
        $this->rpcUrl = "http://" . BC_RPC_HOST . ":" . BC_RPC_PORT;
    }

    private function request($method, $params = [])
    {
        $data = json_encode([
            'method' => $method,
            'params' => $params,
            'id' => time(),
            'jsonrpc' => '2.0'
        ]);

        $ch = curl_init($this->rpcUrl);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_HTTPHEADER, ['Content-Type: application/json']);
        curl_setopt($ch, CURLOPT_USERPWD, "$this->rpcUser:$this->rpcPass");
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_POSTFIELDS, $data);
        curl_setopt($ch, CURLOPT_TIMEOUT, 5);

        $response = curl_exec($ch);

        if (curl_errno($ch)) {
            curl_close($ch);
            return ['error' => 'Curl error: ' . curl_error($ch)];
        }

        curl_close($ch);
        $decoded = json_decode($response, true);

        // Return result directly if successful, otherwise return error
        if (isset($decoded['result'])) {
            return $decoded['result'];
        } elseif (isset($decoded['error'])) {
            return ['error' => $decoded['error']['message'] ?? 'Unknown RPC error'];
        }
        return $decoded;
    }

    public function publishStream($key, $data)
    {
        $dataHex = bin2hex($data);
        return $this->request('publish', [BC_STREAM_NAME, $key, $dataHex]);
    }

    public function getStreamItems($count = 10)
    {
        return $this->request('liststreamitems', [BC_STREAM_NAME, false, $count]);
    }

    // Check if node is running
    public function getInfo()
    {
        return $this->request('getinfo');
    }
}
?>