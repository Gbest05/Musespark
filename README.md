# MuseSpark

Smart Campus Information Services Portal & AI Assistant built with PHP, MySQL/TiDB, Bootstrap 5, and Google Gemini API.

## Features

- **Campus AI Assistant (`/assistant/`)**
  - Powered by Google Gemini API with live campus database grounding (FAQs, Knowledge Base, Announcements, Academic Calendar, Courses, Course Guide, Examination Info, Departments, and Lecturers).
  - Automatic 503/429 model failover (`gemini-3.5-flash-lite`, `gemini-3.8-flash`, `gemini-4-hydrogen`) and local campus database fallback when offline or unconfigured.
  - Supports both Server-Side PHP cURL mode (recommended on Render/VPS/XAMPP) and Browser-Side Direct Fetch mode (for restricted free hosts).
  - Multi-turn conversation history for logged-in students and guest demo mode.
- **Student Portal (`/student/`)**
  - Announcements, academic calendar, course catalog & registration guide, examination schedules, FAQs, and profile management.
- **Admin Portal (`/admin/`)**
  - Manage departments, students, courses, exams, calendar, announcements, FAQs, knowledge base, support tickets, testimonials, chat audit logs, CSV imports, branding/theme colors, and Gemini AI API settings.

## Local Setup (XAMPP)

1. Place the project in `c:\xampp\htdocs\musespark`.
2. Import `database/tidb_schema.sql` (or `database/schema.sql`) into MySQL.
3. Verify database credentials in `config/db.php` (defaults to `127.0.0.1`, `root`, empty password when env vars are unset).
4. Configure your Google Gemini API key via **Admin Panel -> System Settings** or `config/ai.php`.
5. Open `http://localhost/musespark/`.

## Free Cloud Deployment (Render + TiDB Serverless)

1. **Create Free Database on TiDB Cloud (`tidbcloud.com`):**
   - Create a free **Serverless** cluster (no credit card required).
   - Open the TiDB Cloud **SQL Editor** (or connect via MySQL client) and run `database/tidb_schema.sql`.
   - Copy your connection details (**Host**, **Port `4000`**, **User**, **Password**).
2. **Deploy Web Service on Render (`render.com`):**
   - Connect your GitHub repository (`https://github.com/Gbest05/Musespark.git`) -> **New Web Service** (or **New Blueprint** using `render.yaml`) with **Docker** runtime on the **Free** plan.
   - Add these **Environment Variables** in Render:
     - `DB_HOST` = your TiDB host
     - `DB_PORT` = `4000`
     - `DB_NAME` = `musespark`
     - `DB_USER` = your TiDB username
     - `DB_PASS` = your TiDB password
     - `DB_SSL` = `true`
     - `GEMINI_API_KEY` = your Google AI Studio Gemini API key
     - `GEMINI_DEFAULT_MODEL` = `gemini-3.5-flash-lite`
3. Deploy and log into `/admin/login.php` (`admin` / `AdminPass123!`) — change the default admin password immediately in production.
