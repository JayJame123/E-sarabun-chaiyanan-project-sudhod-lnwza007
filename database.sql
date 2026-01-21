-- E-Saraban Database Schema with Full Blockchain Integration

CREATE TABLE IF NOT EXISTS users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(50) NOT NULL UNIQUE,
    password_hash VARCHAR(255) NOT NULL,
    full_name VARCHAR(100) NOT NULL,
    role ENUM('admin', 'staff', 'boss') DEFAULT 'staff',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS documents (
    id INT AUTO_INCREMENT PRIMARY KEY,
    document_number VARCHAR(50) NOT NULL UNIQUE,
    doc_type ENUM('internal', 'external', 'command') DEFAULT 'internal',
    secret_level ENUM('normal', 'confidential', 'top_secret') DEFAULT 'normal',
    title TEXT NOT NULL, -- Encrypted
    sender TEXT NOT NULL, -- Encrypted
    receiver TEXT NOT NULL, -- Encrypted
    content TEXT, -- Encrypted
    file_path VARCHAR(255),
    status ENUM('draft', 'registered', 'approved', 'rejected', 'archived') DEFAULT 'draft',
    current_holder INT, -- User ID currently holding the doc
    
    -- Blockchain Fields
    blockchain_status ENUM('PENDING', 'RECORDED', 'VERIFIED', 'FAILED') DEFAULT 'PENDING',
    blockchain_txid VARCHAR(255) NULL,
    blockchain_hash VARCHAR(64) NULL, -- SHA256 = 64 chars
    blockchain_time TIMESTAMP NULL,
    
    created_by INT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (created_by) REFERENCES users(id)
);

CREATE TABLE IF NOT EXISTS audit_logs (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT,
    action VARCHAR(50) NOT NULL,
    resource_type VARCHAR(50) NOT NULL, -- document, user, system
    resource_id INT,
    details TEXT,
    ip_address VARCHAR(45),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS notifications (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    message TEXT NOT NULL,
    is_read BOOLEAN DEFAULT FALSE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id)
);

CREATE TABLE IF NOT EXISTS leave_requests (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    leave_type ENUM('sick', 'personal', 'vacation') NOT NULL,
    start_date DATE NOT NULL,
    end_date DATE NOT NULL,
    reason TEXT, -- Encrypted
    status ENUM('pending', 'approved', 'rejected') DEFAULT 'pending',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id)
);

-- Blockchain Log Table (ประวัติ Blockchain สำหรับแต่ละ Action)
CREATE TABLE IF NOT EXISTS blockchain_logs (
    id INT AUTO_INCREMENT PRIMARY KEY,
    document_id INT NOT NULL,
    document_no VARCHAR(50) NOT NULL,
    action VARCHAR(50) NOT NULL, -- 'create', 'approve', 'sign', 'reject'
    signed_by VARCHAR(100) NOT NULL, -- ชื่อผู้ลงนาม
    blockchain_hash VARCHAR(64) NOT NULL, -- SHA256 Hash
    blockchain_txid VARCHAR(255) NOT NULL, -- Transaction ID จาก MultiChain
    file_hash VARCHAR(64) NULL, -- Hash ของไฟล์แนบ (ถ้ามี)
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (document_id) REFERENCES documents(id)
);

-- Index for faster queries
CREATE INDEX idx_doc_blockchain_status ON documents(blockchain_status);
CREATE INDEX idx_blockchain_log_doc ON blockchain_logs(document_id);
