-- MuseSpark Complete Schema & Seed Data (TiDB Serverless & MySQL 8+ Compatible)
-- Safe to run directly in TiDB Cloud SQL Editor or mysql CLI.

CREATE DATABASE IF NOT EXISTS musespark
  DEFAULT CHARACTER SET utf8mb4
  DEFAULT COLLATE utf8mb4_unicode_ci;

USE musespark;

-- 1. departments
CREATE TABLE IF NOT EXISTS departments (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(255) NOT NULL,
    code VARCHAR(50) NOT NULL UNIQUE,
    head_of_department VARCHAR(255) DEFAULT NULL,
    email VARCHAR(255) DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 2. admin
CREATE TABLE IF NOT EXISTS admin (
    id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(100) NOT NULL UNIQUE,
    email VARCHAR(255) NOT NULL UNIQUE,
    password_hash VARCHAR(255) NOT NULL,
    full_name VARCHAR(255) NOT NULL,
    role VARCHAR(50) DEFAULT 'admin',
    profile_pic VARCHAR(255) DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 3. students
CREATE TABLE IF NOT EXISTS students (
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

-- 4. announcements
CREATE TABLE IF NOT EXISTS announcements (
    id INT AUTO_INCREMENT PRIMARY KEY,
    title VARCHAR(255) NOT NULL,
    content TEXT NOT NULL,
    target_audience ENUM('all', 'department') DEFAULT 'all',
    department_id INT DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (department_id) REFERENCES departments(id) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 5. faq
CREATE TABLE IF NOT EXISTS faq (
    id INT AUTO_INCREMENT PRIMARY KEY,
    question TEXT NOT NULL,
    answer TEXT NOT NULL,
    category VARCHAR(100) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 6. knowledge_base
CREATE TABLE IF NOT EXISTS knowledge_base (
    id INT AUTO_INCREMENT PRIMARY KEY,
    title VARCHAR(255) NOT NULL,
    content TEXT NOT NULL,
    category VARCHAR(100) NOT NULL,
    tags VARCHAR(255) DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 7. conversations
CREATE TABLE IF NOT EXISTS conversations (
    id INT AUTO_INCREMENT PRIMARY KEY,
    student_id INT DEFAULT NULL,
    title VARCHAR(255) DEFAULT 'New Conversation',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (student_id) REFERENCES students(id) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 8. chatbot_responses
CREATE TABLE IF NOT EXISTS chatbot_responses (
    id INT AUTO_INCREMENT PRIMARY KEY,
    conversation_id INT NOT NULL,
    sender ENUM('student', 'bot') NOT NULL,
    message TEXT NOT NULL,
    rating TINYINT DEFAULT NULL CHECK (rating IN (1, -1)),
    rating_feedback TEXT DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (conversation_id) REFERENCES conversations(id) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 9. feedback
CREATE TABLE IF NOT EXISTS feedback (
    id INT AUTO_INCREMENT PRIMARY KEY,
    student_id INT DEFAULT NULL,
    rating TINYINT NOT NULL CHECK (rating BETWEEN 1 AND 5),
    comments TEXT DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (student_id) REFERENCES students(id) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 10. lecturers
CREATE TABLE IF NOT EXISTS lecturers (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(255) NOT NULL,
    email VARCHAR(255) NOT NULL UNIQUE,
    department_id INT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (department_id) REFERENCES departments(id) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 11. settings
CREATE TABLE IF NOT EXISTS settings (
    setting_key VARCHAR(100) PRIMARY KEY,
    setting_value TEXT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 12. academic_calendar
CREATE TABLE IF NOT EXISTS academic_calendar (
    id INT AUTO_INCREMENT PRIMARY KEY,
    date_range VARCHAR(255) NOT NULL,
    title VARCHAR(255) NOT NULL,
    description TEXT NOT NULL,
    color_class VARCHAR(50) DEFAULT 'bg-teal',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 13. course_guide
CREATE TABLE IF NOT EXISTS course_guide (
    id INT AUTO_INCREMENT PRIMARY KEY,
    step_number INT NOT NULL,
    title VARCHAR(255) NOT NULL,
    description TEXT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 14. courses
CREATE TABLE IF NOT EXISTS courses (
    id INT AUTO_INCREMENT PRIMARY KEY,
    course_code VARCHAR(50) NOT NULL UNIQUE,
    course_name VARCHAR(255) NOT NULL,
    department_id INT NOT NULL,
    credits INT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (department_id) REFERENCES departments(id) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 15. examination_info
CREATE TABLE IF NOT EXISTS examination_info (
    id INT AUTO_INCREMENT PRIMARY KEY,
    course_code VARCHAR(50) NOT NULL,
    module_title VARCHAR(255) NOT NULL,
    exam_date VARCHAR(255) NOT NULL,
    venue VARCHAR(255) NOT NULL,
    status VARCHAR(50) DEFAULT 'Confirmed',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 16. support_tickets
CREATE TABLE IF NOT EXISTS support_tickets (
    id INT AUTO_INCREMENT PRIMARY KEY,
    full_name VARCHAR(255) NOT NULL,
    email VARCHAR(255) NOT NULL,
    subject VARCHAR(255) NOT NULL,
    message TEXT NOT NULL,
    status VARCHAR(50) DEFAULT 'open',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 17. testimonials
CREATE TABLE IF NOT EXISTS testimonials (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(255) NOT NULL,
    quote TEXT NOT NULL,
    role_designation VARCHAR(255) NOT NULL,
    icon_class VARCHAR(100) DEFAULT 'fas fa-user-graduate',
    bg_color_class VARCHAR(50) DEFAULT 'bg-teal',
    image_path VARCHAR(255) DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ================= SEED DATA =================

INSERT IGNORE INTO departments (id, name, code, head_of_department, email) VALUES
(1, 'Computer Science & Engineering', 'CSE', 'Dr. Sarah Connor', 'cse.hod@university.edu'),
(2, 'Electrical & Electronics Engineering', 'EEE', 'Prof. James Maxwell', 'eee.hod@university.edu'),
(3, 'Mechanical Engineering', 'ME', 'Dr. Tony Stark', 'me.hod@university.edu'),
(4, 'Business Administration', 'BA', 'Prof. Peter Drucker', 'ba.hod@university.edu');

-- Default Admin Password: AdminPass123! (Change after first login)
INSERT IGNORE INTO admin (id, username, email, password_hash, full_name, role) VALUES
(1, 'admin', 'admin@musespark.edu', '$2y$10$N4CIEAOlROQCfTrgqTV3FeVKBgIY1FM4n6XQ5ZaBXKiRbZHDoY5v.', 'Admin System Director', 'administrator');

-- Default Student Password: StudentPass123!
INSERT IGNORE INTO students (id, student_number, full_name, email, password_hash, department_id, enrollment_year, status) VALUES
(1, 'STU1001', 'John Doe', 'john.doe@student.edu', '$2y$10$JAOF1zLhvrbkbJdTbcmElOCGU1luQXhsWWidEAg3XNmCULoASyJbm', 1, 2024, 'active'),
(2, 'STU1002', 'Jane Smith', 'jane.smith@student.edu', '$2y$10$JAOF1zLhvrbkbJdTbcmElOCGU1luQXhsWWidEAg3XNmCULoASyJbm', 2, 2023, 'active'),
(3, 'STU1003', 'Alice Brown', 'alice.brown@student.edu', '$2y$10$JAOF1zLhvrbkbJdTbcmElOCGU1luQXhsWWidEAg3XNmCULoASyJbm', 4, 2025, 'active');

INSERT IGNORE INTO announcements (id, title, content, target_audience, department_id) VALUES
(1, 'Welcome to the New Academic Semester', 'Welcome back students! The semester registration portal is open until June 30th. Ensure you clear all outstanding fees prior to registering classes.', 'all', NULL),
(2, 'CSE Department Board Meeting and Guest Lecture', 'All Computer Science seniors are requested to attend the guest lecture on Cloud Architecture at Block C, Seminar Hall on Friday, June 19th at 10:00 AM.', 'department', 1),
(3, 'Examination Fee Guidelines', 'Final exams will commence on July 14th. The examination timetable has been updated. Please download it from the portal and print your admit card by July 5th.', 'all', NULL);

INSERT IGNORE INTO faq (id, question, answer, category) VALUES
(1, 'How do I reset my portal password?', 'To reset your student portal password, click on the "Forgot Password" link on the login page or contact the IT Helpdesk at support@musespark.edu.', 'Account'),
(2, 'How can I register for courses?', 'Go to the Student Portal, click on "Course Registration Guide" in the menu, read the academic rules, and submit your registration form online before the deadline.', 'Academics'),
(3, 'Where is the main library located?', 'The Central Library is located in Block L, right next to the Student Union Center. It is open Monday to Friday from 8:00 AM to 10:00 PM, and Saturdays from 9:00 AM to 5:00 PM.', 'Campus Facilities'),
(4, 'What is the minimum GPA requirement to avoid academic probation?', 'Students must maintain a Cumulative Grade Point Average (CGPA) of at least 2.00. Falling below 2.00 will place the student on academic probation for the subsequent semester.', 'Academics'),
(5, 'How do I pay my tuition fees?', 'Tuition fees can be paid via the online payment gateway on the portal (VISA, MasterCard, or NetBanking) or physically at the Bursary counter in Block A.', 'Finance');

INSERT IGNORE INTO knowledge_base (id, title, content, category, tags) VALUES
(1, 'Course Registration Guidelines', 'Every semester, students must register for their courses within the first two weeks of class. The maximum load per semester is 21 credit units, and the minimum is 12 credit units. Pre-requisite courses must be cleared before enrolling in advanced modules. Late registration incurs a fine of $50.', 'Academics', 'registration, courses, credits'),
(2, 'Bursary and Tuition Fee Policy', 'Tuition fees are structured based on credit hours. Fees are due in full by week 4 of the semester. Installment payment plans are available upon request and must be approved by the Dean of Students. Refund policies allow 100% refund in week 1, 50% refund in week 2, and no refund thereafter.', 'Finance', 'fees, bursary, payment, refund'),
(3, 'Central Library Rules and Hours', 'The Central Library is located at Block L. It houses over 150,000 physical volumes and provides digital access to major IEEE, Springer, and ACM journals. Borrowing limit: 5 books for undergraduates for a period of 14 days. A fine of $0.50 per day is charged for late returns. Food is strictly prohibited.', 'Facilities', 'library, books, study'),
(4, 'CSE Department Directory and Faculty', 'The Computer Science & Engineering department office is located in Block C, 3rd Floor. Head of Department: Dr. Sarah Connor. Contacts: phone (+123 456 789), email (cse.hod@university.edu). Office hours for student inquiries: Tuesday and Thursday, 2:00 PM to 4:00 PM.', 'Departments', 'cse, computer science, faculty, advisor'),
(5, 'Campus Medical Clinic Services', 'The Campus Health Clinic is located in Block H, Ground Floor. It provides basic consultation, emergency first aid, immunizations, and mental health counseling. Medical consultations are free for all registered students showing a valid student ID. Operating hours: 24/7 for emergencies.', 'Services', 'health, clinic, medical, doctor');

INSERT IGNORE INTO academic_calendar (id, date_range, title, description, color_class) VALUES
(1, 'June 1 - June 14, 2026', 'Standard Registration Period', 'Course selection and fee payments for all returning and newly admitted students.', 'bg-teal'),
(2, 'June 15, 2026', 'Commencement of Lectures', 'Academic lectures officially begin across all departments. Attendance tracking starts.', 'bg-teal'),
(3, 'June 15 - June 30, 2026', 'Late Registration & Add/Drop Period', 'Adding or dropping courses allowed. Late registration fees of $50 apply after June 15th.', 'bg-warning'),
(4, 'July 1 - July 5, 2026', 'Print Examination Admit Cards', 'Students must log in, complete registrations, and download/print their final examination admit cards.', 'bg-teal'),
(5, 'July 14 - July 24, 2026', 'Final Semester Examinations', 'Two weeks of examinations. Regular classes are suspended. Check your exam slots.', 'bg-primary'),
(6, 'July 31, 2026', 'Publication of Academic Results', 'All grades are finalized by department boards and published on the student portal.', 'bg-success');

INSERT IGNORE INTO course_guide (id, step_number, title, description) VALUES
(1, 1, 'Clear Outstanding Dues', 'Before you select modules, ensure all past tuition or library fines are fully cleared. Unpaid accounts will have registration holds.'),
(2, 2, 'Consult Academic Advisor', 'Meet with your supervisor to confirm that your selected modules align with your degree pathway and clear prerequisites.'),
(3, 3, 'Select Courses Online', 'Navigate to the registration console, check the timetables, select up to 21 credit hours, and click submit.'),
(4, 4, 'Print Confirmation', 'Save the PDF confirmation slip of your registered modules for physical submission to your department.');

INSERT IGNORE INTO courses (id, course_code, course_name, department_id, credits) VALUES
(1, 'CSC 302', 'Software Engineering Models', 1, 3),
(2, 'CSC 312', 'Database Management Systems', 1, 3),
(3, 'CSC 101', 'Introduction to Computing', 1, 3),
(4, 'CSC 405', 'Cloud Architecture and Security', 1, 4),
(5, 'EEE 204', 'Electrical Circuits II', 2, 4),
(6, 'EEE 101', 'Basic Electrical Engineering', 2, 3),
(7, 'ME 201', 'Thermodynamics', 3, 3),
(8, 'BA 101', 'Principles of Management', 4, 3),
(9, 'BA 202', 'Financial Accounting', 4, 3);

INSERT IGNORE INTO examination_info (id, course_code, module_title, exam_date, venue, status) VALUES
(1, 'CSC 302', 'Software Engineering Models', 'July 14, 2026 (9:00 AM)', 'Hall A, Block C', 'Confirmed'),
(2, 'CSC 312', 'Database Management Systems', 'July 16, 2026 (1:00 PM)', 'Hall B, Block C', 'Confirmed'),
(3, 'EEE 204', 'Electrical Circuits II', 'July 18, 2026 (9:00 AM)', 'General Auditorium', 'Confirmed'),
(4, 'MAT 202', 'Discrete Mathematics', 'July 22, 2026 (9:00 AM)', 'Auditorium Annex', 'Confirmed');

INSERT IGNORE INTO testimonials (id, name, quote, role_designation, icon_class, bg_color_class, image_path) VALUES
(1, 'Marcus Aurelius', 'MuseSpark saved me hours of waiting outside the CSE admin office. I asked for registration prerequisites and had my answer in a blink!', 'Sophomore, Computer Science', 'fa-solid fa-user-graduate', 'bg-teal', NULL),
(2, 'Dr. Sarah Connor', 'As a lecturer, my email inbox has cleared up. Students ask the AI Assistant basic FAQs first, letting us focus on deep educational counseling.', 'Head of CSE Department', 'fa-solid fa-chalkboard-user', 'bg-orange', NULL),
(3, 'Elena Rostova', 'The voice input and dark mode make it incredibly accessible when researching late at night. The visual aesthetics feel extremely premium.', 'Senior, Business Admin', 'fa-solid fa-user-graduate', 'bg-primary', NULL);

INSERT IGNORE INTO conversations (id, student_id, title) VALUES
(1, 1, 'GPA Requirements and Library'),
(2, 1, 'Course registration deadline');

INSERT IGNORE INTO chatbot_responses (id, conversation_id, sender, message, rating, rating_feedback) VALUES
(1, 1, 'student', 'What are the GPA requirements?', NULL, NULL),
(2, 1, 'bot', 'Students must maintain a Cumulative Grade Point Average (CGPA) of at least 2.00. If your CGPA falls below 2.00, you will be placed on academic probation.', 1, 'Helpful information'),
(3, 1, 'student', 'Where is the library located?', NULL, NULL),
(4, 1, 'bot', 'The Central Library is located in Block L, right next to the Student Union Center. It is open Monday to Friday from 8:00 AM to 10:00 PM, and Saturdays from 9:00 AM to 5:00 PM.', 1, 'Thanks!'),
(5, 2, 'student', 'when does registration end?', NULL, NULL),
(6, 2, 'bot', 'According to announcements, the semester registration portal is open until June 30th. Please make sure to clear all outstanding fees prior to registering classes.', NULL, NULL);

INSERT IGNORE INTO feedback (id, student_id, rating, comments) VALUES
(1, 1, 5, 'The MuseSpark chatbot answered all my registration questions instantly. Very cool design!'),
(2, 2, 4, 'Really clean student portal, but would love to have class timetables integrated directly.'),
(3, 3, 5, 'Highly responsive layout and extremely helpful AI assistant.');

INSERT IGNORE INTO settings (setting_key, setting_value) VALUES
('hero_title', 'Empowering Campus Knowledge'),
('hero_description', 'Meet MuseSpark Campus Assistant—the next-generation chatbot built to answer academic requirements, departmental announcements, schedules, policies, and clinic locations in real-time.'),
('features_title', 'A Smarter Campus Experience'),
('features_description', 'MuseSpark bridges the gap between students and complex academic directories, ensuring everyone gets help in seconds.'),
('gemini_model', 'gemini-3.5-flash-lite'),
('gemini_transport_mode', 'server');
