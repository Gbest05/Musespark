DROP DATABASE IF EXISTS musespark;
CREATE DATABASE musespark;
USE musespark;

-- Table: departments
CREATE TABLE departments (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(255) NOT NULL,
    code VARCHAR(50) NOT NULL UNIQUE,
    head_of_department VARCHAR(255) DEFAULT NULL,
    email VARCHAR(255) DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Table: admin
CREATE TABLE admin (
    id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(100) NOT NULL UNIQUE,
    email VARCHAR(255) NOT NULL UNIQUE,
    password_hash VARCHAR(255) NOT NULL,
    full_name VARCHAR(255) NOT NULL,
    role VARCHAR(50) DEFAULT 'admin',
    profile_pic VARCHAR(255) DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Table: students
CREATE TABLE students (
    id INT AUTO_INCREMENT PRIMARY KEY,
    student_number VARCHAR(50) NOT NULL UNIQUE,
    full_name VARCHAR(255) NOT NULL,
    email VARCHAR(255) NOT NULL UNIQUE,
    password_hash VARCHAR(255) NOT NULL,
    department_id INT NOT NULL,
    enrollment_year INT NOT NULL,
    profile_pic VARCHAR(255) DEFAULT NULL,
    status ENUM('active', 'suspended', 'inactive') DEFAULT 'active',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (department_id) REFERENCES departments(id) ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Table: announcements
CREATE TABLE announcements (
    id INT AUTO_INCREMENT PRIMARY KEY,
    title VARCHAR(255) NOT NULL,
    content TEXT NOT NULL,
    target_audience ENUM('all', 'department') DEFAULT 'all',
    department_id INT DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (department_id) REFERENCES departments(id) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Table: faq
CREATE TABLE faq (
    id INT AUTO_INCREMENT PRIMARY KEY,
    question TEXT NOT NULL,
    answer TEXT NOT NULL,
    category VARCHAR(100) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Table: knowledge_base
CREATE TABLE knowledge_base (
    id INT AUTO_INCREMENT PRIMARY KEY,
    title VARCHAR(255) NOT NULL,
    content TEXT NOT NULL,
    category VARCHAR(100) NOT NULL,
    tags VARCHAR(255) DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Table: conversations
CREATE TABLE conversations (
    id INT AUTO_INCREMENT PRIMARY KEY,
    student_id INT DEFAULT NULL,
    title VARCHAR(255) DEFAULT 'New Conversation',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (student_id) REFERENCES students(id) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Table: chatbot_responses
CREATE TABLE chatbot_responses (
    id INT AUTO_INCREMENT PRIMARY KEY,
    conversation_id INT NOT NULL,
    sender ENUM('student', 'bot') NOT NULL,
    message TEXT NOT NULL,
    rating TINYINT DEFAULT NULL CHECK (rating IN (1, -1)), -- 1 = Thumbs Up, -1 = Thumbs Down
    rating_feedback TEXT DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (conversation_id) REFERENCES conversations(id) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Table: feedback
CREATE TABLE feedback (
    id INT AUTO_INCREMENT PRIMARY KEY,
    student_id INT DEFAULT NULL,
    rating TINYINT NOT NULL CHECK (rating BETWEEN 1 AND 5),
    comments TEXT DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (student_id) REFERENCES students(id) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Table: lecturers
CREATE TABLE lecturers (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(255) NOT NULL,
    email VARCHAR(255) NOT NULL UNIQUE,
    department_id INT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (department_id) REFERENCES departments(id) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Table: settings
CREATE TABLE settings (
    setting_key VARCHAR(100) PRIMARY KEY,
    setting_value TEXT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Seed departments
INSERT INTO departments (id, name, code, head_of_department, email) VALUES
(1, 'Computer Science & Engineering', 'CSE', 'Dr. Sarah Connor', 'cse.hod@university.edu'),
(2, 'Electrical & Electronics Engineering', 'EEE', 'Prof. James Maxwell', 'eee.hod@university.edu'),
(3, 'Mechanical Engineering', 'ME', 'Dr. Tony Stark', 'me.hod@university.edu'),
(4, 'Business Administration', 'BA', 'Prof. Peter Drucker', 'ba.hod@university.edu');

-- Seed admin
-- Default password: AdminPass123!
INSERT INTO admin (id, username, email, password_hash, full_name, role) VALUES
(1, 'admin', 'admin@musespark.edu', '$2y$10$N4CIEAOlROQCfTrgqTV3FeVKBgIY1FM4n6XQ5ZaBXKiRbZHDoY5v.', 'Admin System Director', 'administrator');

-- Seed students
-- Default password: StudentPass123!
INSERT INTO students (id, student_number, full_name, email, password_hash, department_id, enrollment_year, status) VALUES
(1, 'STU1001', 'John Doe', 'john.doe@student.edu', '$2y$10$JAOF1zLhvrbkbJdTbcmElOCGU1luQXhsWWidEAg3XNmCULoASyJbm', 1, 2024, 'active'),
(2, 'STU1002', 'Jane Smith', 'jane.smith@student.edu', '$2y$10$JAOF1zLhvrbkbJdTbcmElOCGU1luQXhsWWidEAg3XNmCULoASyJbm', 2, 2023, 'active'),
(3, 'STU1003', 'Alice Brown', 'alice.brown@student.edu', '$2y$10$JAOF1zLhvrbkbJdTbcmElOCGU1luQXhsWWidEAg3XNmCULoASyJbm', 4, 2025, 'active');

-- Seed announcements
INSERT INTO announcements (id, title, content, target_audience, department_id) VALUES
(1, 'Welcome to the New Academic Semester', 'Welcome back students! The semester registration portal is open until June 30th. Ensure you clear all outstanding fees prior to registering classes.', 'all', NULL),
(2, 'CSE Department Board Meeting and Guest Lecture', 'All Computer Science seniors are requested to attend the guest lecture on Cloud Architecture at Block C, Seminar Hall on Friday, June 19th at 10:00 AM.', 'department', 1),
(3, 'Examination Fee Guidelines', 'Final exams will commence on July 14th. The examination timetable has been updated. Please download it from the portal and print your admit card by July 5th.', 'all', NULL);

-- Seed FAQs
INSERT INTO faq (id, question, answer, category) VALUES
(1, 'How do I reset my portal password?', 'To reset your student portal password, click on the "Forgot Password" link on the login page or contact the IT Helpdesk at support@musespark.edu.', 'Account'),
(2, 'How can I register for courses?', 'Go to the Student Portal, click on "Course Registration Guide" in the menu, read the academic rules, and submit your registration form online before the deadline.', 'Academics'),
(3, 'Where is the main library located?', 'The Central Library is located in Block L, right next to the Student Union Center. It is open Monday to Friday from 8:00 AM to 10:00 PM, and Saturdays from 9:00 AM to 5:00 PM.', 'Campus Facilities'),
(4, 'What is the minimum GPA requirement to avoid academic probation?', 'Students must maintain a Cumulative Grade Point Average (CGPA) of at least 2.00. Falling below 2.00 will place the student on academic probation for the subsequent semester.', 'Academics'),
(5, 'How do I pay my tuition fees?', 'Tuition fees can be paid via the online payment gateway on the portal (VISA, MasterCard, or NetBanking) or physically at the Bursary counter in Block A.', 'Finance');

-- Seed Knowledge Base
INSERT INTO knowledge_base (id, title, content, category, tags) VALUES
(1, 'Course Registration Guidelines', 'Every semester, students must register for their courses within the first two weeks of class. The maximum load per semester is 21 credit units, and the minimum is 12 credit units. Pre-requisite courses must be cleared before enrolling in advanced modules. Late registration incurs a fine of $50.', 'Academics', 'registration, courses, credits'),
(2, 'Bursary and Tuition Fee Policy', 'Tuition fees are structured based on credit hours. Fees are due in full by week 4 of the semester. Installment payment plans are available upon request and must be approved by the Dean of Students. Refund policies allow 100% refund in week 1, 50% refund in week 2, and no refund thereafter.', 'Finance', 'fees, bursary, payment, refund'),
(3, 'Central Library Rules and Hours', 'The Central Library is located at Block L. It houses over 150,000 physical volumes and provides digital access to major IEEE, Springer, and ACM journals. Borrowing limit: 5 books for undergraduates for a period of 14 days. A fine of $0.50 per day is charged for late returns. Food is strictly prohibited.', 'Facilities', 'library, books, study'),
(4, 'CSE Department Directory and Faculty', 'The Computer Science & Engineering department office is located in Block C, 3rd Floor. Head of Department: Dr. Sarah Connor. Contacts: phone (+123 456 789), email (cse.hod@university.edu). Office hours for student inquiries: Tuesday and Thursday, 2:00 PM to 4:00 PM.', 'Departments', 'cse, computer science, faculty, advisor'),
(5, 'Campus Medical Clinic Services', 'The Campus Health Clinic is located in Block H, Ground Floor. It provides basic consultation, emergency first aid, immunizations, and mental health counseling. Medical consultations are free for all registered students showing a valid student ID. Operating hours: 24/7 for emergencies.', 'Services', 'health, clinic, medical, doctor');

-- Seed default conversations
INSERT INTO conversations (id, student_id, title) VALUES
(1, 1, 'GPA Requirements and Library'),
(2, 1, 'Course registration deadline');

-- Seed chatbot messages
INSERT INTO chatbot_responses (conversation_id, sender, message, rating, rating_feedback) VALUES
(1, 'student', 'What are the GPA requirements?', NULL, NULL),
(1, 'bot', 'Students must maintain a Cumulative Grade Point Average (CGPA) of at least 2.00. If your CGPA falls below 2.00, you will be placed on academic probation.', 1, 'Helpful information'),
(1, 'student', 'Where is the library located?', NULL, NULL),
(1, 'bot', 'The Central Library is located in Block L, right next to the Student Union Center. It is open Monday to Friday from 8:00 AM to 10:00 PM, and Saturdays from 9:00 AM to 5:00 PM.', 1, 'Thanks!'),
(2, 'student', 'when does registration end?', NULL, NULL),
(2, 'bot', 'According to announcements, the semester registration portal is open until June 30th. Please make sure to clear all outstanding fees prior to registering classes.', NULL, NULL);

-- Seed general platform feedback
INSERT INTO feedback (student_id, rating, comments) VALUES
(1, 5, 'The MuseSpark chatbot answered all my registration questions instantly. Very cool design!'),
(2, 4, 'Really clean student portal, but would love to have class timetables integrated directly.'),
(3, 5, 'Highly responsive layout and extremely helpful AI assistant.');

-- Seed landing page settings
INSERT INTO settings (setting_key, setting_value) VALUES 
('hero_title', 'Empowering Campus Knowledge'),
('hero_description', 'Meet MuseSpark Campus Assistant—the next-generation chatbot built to answer academic requirements, departmental announcements, schedules, policies, and clinic locations in real-time.'),
('features_title', 'A Smarter Campus Experience'),
('features_description', 'MuseSpark bridges the gap between students and complex academic directories, ensuring everyone gets help in seconds.');
