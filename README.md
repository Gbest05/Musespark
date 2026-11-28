# MuseSpark

Smart Campus Information Services Portal & AI Assistant built with PHP, MySQL, Bootstrap 5, and Google Gemini API.

## Features

- **Campus AI Assistant (`/assistant/`)**
  - Powered by Google Gemini API with live campus database grounding (FAQs, Knowledge Base, Announcements, Academic Calendar, Courses, Course Guide, Examination Info, Departments, and Lecturers).
  - Automatic 503/429 model failover and local campus database fallback when offline or unconfigured.
  - Supports both Server-Side PHP cURL mode and Browser-Side Direct Fetch mode (compatible with InfinityFree shared hosting).
  - Multi-turn conversation history for logged-in students and guest demo mode.
- **Student Portal (`/student/`)**
  - Announcements, academic calendar, course catalog & registration guide, examination schedules, FAQs, and profile management.
- **Admin Portal (`/admin/`)**
  - Manage departments, students, courses, exams, calendar, announcements, FAQs, knowledge base, support tickets, testimonials, chat audit logs, CSV imports, branding/theme colors, and Gemini AI API settings.

## Local Setup (XAMPP)

1. Place the project in `c:\xampp\htdocs\musespark`.
2. Import `database/schema.sql` into MySQL.
3. Verify database credentials in `config/db.php`.
4. (Optional) Configure your Google Gemini API key via **Admin Panel -> System Settings** or `config/ai.php`.
5. Open `http://localhost/musespark/`.
