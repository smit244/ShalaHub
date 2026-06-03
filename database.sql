CREATE TABLE schools (
    id INT AUTO_INCREMENT PRIMARY KEY,
    school_name VARCHAR(255),
    school_code VARCHAR(50) UNIQUE,
    email VARCHAR(255),
    phone VARCHAR(20),
    address TEXT,
    logo VARCHAR(255),
    status ENUM('active','inactive') DEFAULT 'active',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);
CREATE TABLE users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    school_id INT NULL,
    role ENUM(
        'super_admin',
        'school_admin',
        'teacher',
        'office_executive',
        'student'
    ),
    name VARCHAR(255),
    email VARCHAR(255) UNIQUE,
    password VARCHAR(255),
    mobile VARCHAR(20),
    status ENUM('active','inactive') DEFAULT 'active',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);
CREATE TABLE academic_years (
    id INT AUTO_INCREMENT PRIMARY KEY,
    school_id INT,
    year_name VARCHAR(100),
    start_date DATE,
    end_date DATE,
    status ENUM('active','inactive')
);
CREATE TABLE classes (
    id INT AUTO_INCREMENT PRIMARY KEY,
    school_id INT,
    class_name VARCHAR(100)
);
CREATE TABLE sections (
    id INT AUTO_INCREMENT PRIMARY KEY,
    class_id INT,
    section_name VARCHAR(50)
);
CREATE TABLE subjects (
    id INT AUTO_INCREMENT PRIMARY KEY,
    school_id INT,
    subject_name VARCHAR(100),
    subject_code VARCHAR(50)
);
CREATE TABLE students (
    id INT AUTO_INCREMENT PRIMARY KEY,
    school_id INT,
    admission_no VARCHAR(100),
    roll_no VARCHAR(50),
    first_name VARCHAR(100),
    last_name VARCHAR(100),
    gender ENUM('Male','Female','Other'),
    dob DATE,
    mobile VARCHAR(20),
    email VARCHAR(255),
    address TEXT,
    class_id INT,
    section_id INT,
    parent_name VARCHAR(255),
    parent_mobile VARCHAR(20),
    photo VARCHAR(255),
    status ENUM('active','inactive')
);
CREATE TABLE student_documents (
    id INT AUTO_INCREMENT PRIMARY KEY,
    student_id INT,
    document_name VARCHAR(255),
    file_path VARCHAR(255),
    uploaded_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);
CREATE TABLE teachers (
    id INT AUTO_INCREMENT PRIMARY KEY,
    school_id INT,
    employee_id VARCHAR(100),
    full_name VARCHAR(255),
    mobile VARCHAR(20),
    email VARCHAR(255),
    qualification VARCHAR(255),
    joining_date DATE,
    photo VARCHAR(255)
);
CREATE TABLE teacher_subjects (
    id INT AUTO_INCREMENT PRIMARY KEY,
    teacher_id INT,
    class_id INT,
    subject_id INT
);
CREATE TABLE attendance_students (
    id INT AUTO_INCREMENT PRIMARY KEY,
    student_id INT,
    attendance_date DATE,
    status ENUM('Present','Absent','Leave')
);
CREATE TABLE attendance_teachers (
    id INT AUTO_INCREMENT PRIMARY KEY,
    teacher_id INT,
    attendance_date DATE,
    status ENUM('Present','Absent','Leave')
);
CREATE TABLE timetable (
    id INT AUTO_INCREMENT PRIMARY KEY,
    class_id INT,
    section_id INT,
    subject_id INT,
    teacher_id INT,
    day_name VARCHAR(20),
    start_time TIME,
    end_time TIME
);
CREATE TABLE homework (
    id INT AUTO_INCREMENT PRIMARY KEY,
    class_id INT,
    section_id INT,
    subject_id INT,
    teacher_id INT,
    title VARCHAR(255),
    description TEXT,
    due_date DATE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);
CREATE TABLE assignments (
    id INT AUTO_INCREMENT PRIMARY KEY,
    class_id INT,
    section_id INT,
    subject_id INT,
    teacher_id INT,
    title VARCHAR(255),
    description TEXT,
    due_date DATE
);
CREATE TABLE study_materials (
    id INT AUTO_INCREMENT PRIMARY KEY,
    class_id INT,
    subject_id INT,
    title VARCHAR(255),
    file_path VARCHAR(255),
    uploaded_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);
CREATE TABLE exams (
    id INT AUTO_INCREMENT PRIMARY KEY,
    school_id INT,
    exam_name VARCHAR(255),
    start_date DATE,
    end_date DATE
);
CREATE TABLE exam_subjects (
    id INT AUTO_INCREMENT PRIMARY KEY,
    exam_id INT,
    class_id INT,
    subject_id INT,
    max_marks INT,
    passing_marks INT
);
CREATE TABLE marks (
    id INT AUTO_INCREMENT PRIMARY KEY,
    exam_id INT,
    student_id INT,
    subject_id INT,
    marks_obtained DECIMAL(5,2)
);
CREATE TABLE fee_structure (
    id INT AUTO_INCREMENT PRIMARY KEY,
    school_id INT,
    class_id INT,
    fee_name VARCHAR(255),
    amount DECIMAL(10,2)
);
CREATE TABLE fee_payments (
    id INT AUTO_INCREMENT PRIMARY KEY,
    student_id INT,
    fee_structure_id INT,
    amount DECIMAL(10,2),
    payment_date DATE,
    payment_mode VARCHAR(50),
    receipt_no VARCHAR(100)
);
CREATE TABLE notices (
    id INT AUTO_INCREMENT PRIMARY KEY,
    school_id INT,
    title VARCHAR(255),
    description TEXT,
    publish_date DATE
);
CREATE TABLE certificates (
    id INT AUTO_INCREMENT PRIMARY KEY,
    student_id INT,
    certificate_type ENUM(
        'Bonafide',
        'Leaving',
        'Character'
    ),
    issue_date DATE,
    file_path VARCHAR(255)
);
CREATE TABLE subscriptions (
    id INT AUTO_INCREMENT PRIMARY KEY,
    school_id INT,
    plan_name VARCHAR(100),
    start_date DATE,
    end_date DATE,
    amount DECIMAL(10,2),
    status ENUM('active','expired')
);
CREATE TABLE support_tickets (
    id INT AUTO_INCREMENT PRIMARY KEY,
    school_id INT,
    subject VARCHAR(255),
    description TEXT,
    status ENUM('open','closed','pending')
);
CREATE TABLE activity_logs (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT,
    action TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);
CREATE TABLE sms_logs (
    id INT AUTO_INCREMENT PRIMARY KEY,
    school_id INT,
    message TEXT,
    sent_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);
CREATE TABLE email_logs (
    id INT AUTO_INCREMENT PRIMARY KEY,
    school_id INT,
    subject VARCHAR(255),
    message TEXT,
    sent_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);
CREATE TABLE whatsapp_logs (
    id INT AUTO_INCREMENT PRIMARY KEY,
    school_id INT,
    message TEXT,
    sent_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);
CREATE TABLE plans (
    id INT AUTO_INCREMENT PRIMARY KEY,
    plan_name VARCHAR(100),
    monthly_price DECIMAL(10,2),
    yearly_price DECIMAL(10,2),
    max_students INT,
    max_teachers INT,
    features TEXT
);
