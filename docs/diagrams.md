# E-Saraban System Diagrams

## 1. Use Case Diagram

```mermaid
flowchart TB
    subgraph Actors
        Staff[👤 Staff]
        Boss[👔 Boss/Admin]
        System[🤖 System]
    end

    subgraph UC_Document["📄 Document Management"]
        UC1[Register Document]
        UC2[View Documents]
        UC3[Upload Attachment]
        UC4[Search Documents]
    end

    subgraph UC_Approval["✅ Document Processing"]
        UC5[Approve Document]
        UC6[Sign Document]
        UC7[Reject Document]
        UC8[Enter PIN]
    end

    subgraph UC_Blockchain["⛓️ Blockchain & Security"]
        UC9[Record to Blockchain]
        UC10[Verify Document]
        UC11[Create Digital Signature]
        UC12[View Blockchain History]
    end

    subgraph UC_Leave["📅 Leave System"]
        UC13[Request Leave]
        UC14[View Leave History]
        UC15[Approve Leave]
    end

    subgraph UC_Notification["📱 Notifications"]
        UC16[Send LINE Notify]
        UC17[View Notifications]
    end

    subgraph UC_Profile["👤 User Management"]
        UC18[Login/Logout]
        UC19[Set PIN]
        UC20[Set LINE Token]
    end

    %% Staff connections
    Staff --> UC1
    Staff --> UC2
    Staff --> UC3
    Staff --> UC4
    Staff --> UC13
    Staff --> UC14
    Staff --> UC17
    Staff --> UC18
    Staff --> UC19
    Staff --> UC20

    %% Boss connections
    Boss --> UC1
    Boss --> UC2
    Boss --> UC5
    Boss --> UC6
    Boss --> UC7
    Boss --> UC10
    Boss --> UC12
    Boss --> UC15
    Boss --> UC18
    Boss --> UC19
    Boss --> UC20

    %% Include relationships
    UC5 -.->|include| UC8
    UC6 -.->|include| UC8
    UC6 -.->|include| UC11
    UC5 -.->|include| UC9
    UC6 -.->|include| UC9
    UC1 -.->|include| UC9
    UC5 -.->|include| UC16
    UC6 -.->|include| UC16

    %% System auto
    System --> UC9
    System --> UC11
    System --> UC16
```

---

## 2. ER Diagram

```mermaid
erDiagram
    USERS {
        int id PK
        varchar username UK
        varchar password_hash
        varchar full_name
        enum role "admin/staff/boss"
        varchar signing_pin
        varchar line_token
        timestamp created_at
    }

    USER_KEYS {
        int id PK
        int user_id FK
        text public_key
        text private_key "Encrypted with PIN"
        timestamp created_at
    }

    DOCUMENTS {
        int id PK
        varchar document_number UK
        enum doc_type "internal/external/command"
        enum secret_level "normal/confidential/top_secret"
        text title "Encrypted AES-256"
        text sender "Encrypted"
        text receiver "Encrypted"
        text content "Encrypted"
        varchar file_path
        enum status "draft/registered/approved/rejected"
        int current_holder FK
        enum blockchain_status "PENDING/RECORDED/VERIFIED"
        varchar blockchain_txid
        varchar blockchain_hash
        timestamp blockchain_time
        int created_by FK
        timestamp created_at
    }

    BLOCKCHAIN_LOGS {
        int id PK
        int document_id FK
        varchar document_no
        varchar action "create/approve/sign/reject"
        varchar signed_by
        int signed_by_user_id FK
        varchar blockchain_hash "SHA-256"
        varchar blockchain_txid
        varchar file_hash
        text digital_signature "RSA-2048"
        timestamp created_at
    }

    LEAVE_REQUESTS {
        int id PK
        int user_id FK
        enum leave_type "sick/personal/vacation"
        date start_date
        date end_date
        text reason "Encrypted"
        enum status "pending/approved/rejected"
        timestamp created_at
    }

    AUDIT_LOGS {
        int id PK
        int user_id FK
        varchar action
        varchar resource_type
        int resource_id
        text details
        varchar ip_address
        timestamp created_at
    }

    NOTIFICATIONS {
        int id PK
        int user_id FK
        text message
        boolean is_read
        timestamp created_at
    }

    %% Relationships
    USERS ||--o{ DOCUMENTS : "creates"
    USERS ||--o| USER_KEYS : "has"
    USERS ||--o{ LEAVE_REQUESTS : "submits"
    USERS ||--o{ AUDIT_LOGS : "generates"
    USERS ||--o{ NOTIFICATIONS : "receives"
    DOCUMENTS ||--o{ BLOCKCHAIN_LOGS : "has"
    USERS ||--o{ BLOCKCHAIN_LOGS : "signs"
```

---

## 3. Simplified Use Case Table

| Actor          | Use Cases                                                                       |
| -------------- | ------------------------------------------------------------------------------- |
| **Staff**      | ลงทะเบียนเอกสาร, ดูเอกสาร, ยื่นใบลา, ดูประวัติ, ตั้งค่า PIN/LINE                |
| **Boss/Admin** | ทุกอย่างของ Staff + อนุมัติ/ลงนาม/ปฏิเสธเอกสาร, ตรวจสอบ Blockchain, อนุมัติใบลา |
| **System**     | บันทึก Blockchain อัตโนมัติ, สร้าง Digital Signature, ส่ง LINE Notify           |

---

## 4. Entity Summary

| Entity              | Description        | Key Fields                              |
| ------------------- | ------------------ | --------------------------------------- |
| **users**           | ผู้ใช้ระบบ         | id, username, role, signing_pin         |
| **user_keys**       | RSA Key Pair       | public_key, private_key (encrypted)     |
| **documents**       | เอกสารสารบรรณ      | document_number, title, blockchain_hash |
| **blockchain_logs** | ประวัติ Blockchain | action, txid, digital_signature         |
| **leave_requests**  | ใบลา               | leave_type, status                      |
| **audit_logs**      | Log การใช้งาน      | action, ip_address                      |
| **notifications**   | การแจ้งเตือน       | message, is_read                        |

---

## คัดลอกไปใช้

📋 Copy โค้ด Mermaid ด้านบนไปวางที่:

- **mermaid.live** - [https://mermaid.live](https://mermaid.live)
- **draw.io** - Insert > Advanced > Mermaid
- **Notion** - `/mermaid` block
