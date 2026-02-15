# Kobciye School System - Documentation

## Database Relationships
The database uses normalized tables to store School data.
1. **users**: Central authentication table.
   - `user_id` is the primary key.
   - `role` ('admin', 'teacher', 'student') determines access.
2. **teachers** & **students**:
   - Both link to `users` via `user_id` (One-to-One).
   - This allows them to log in.
3. **classes**:
   - Stores class names (e.g. Form One) and Sections.
   - `students` link to `classes` via `class_id` (Many-to-One).
4. **subjects**:
   - List of all subjects taught.
5. **teacher_classes**:
   - Junction table linking `teachers`, `classes`, and `subjects`.
   - Represents "Teacher X teaches Subject Y to Class Z".
6. **exams**, **attendance**, **payments**:
   - All link to `students` via `student_id`.
   - `exams` also links to `subjects`.

## How to Modify the System

### Modifying Finances
To modify or add features to the Finance module, edit the file:
`admin/finance.php`

**Step-by-Step Guide:**
1. Open `admin/finance.php`.
2. **To Add a New Field**:
   - Locate the HTML `<form>` inside the "Payment Modal".
   - Add your new `<input>` field.
   - In the PHP section at the top (`if (isset($_POST['add_payment']))`), add the new variable to capture `$_POST['your_field_name']`.
   - You will likely need to update the `payments` table in the database to store this new data.

3. **To Change Logic**:
   - Pagination or filtering logic is in the PHP block where `$pdo->query(...)` is called.
   - Modify the SQL query to filter by date, amount, etc.

### Adding Features to Dashboard
To add a new card to the admin dashboard:
1. Open `admin/dashboard.php`.
2. Copy one of the `col-md-3` blocks inside `<div class="row g-4 mb-4">`.
3. Change the Title and the SQL query inside the PHP tags to count whatever you need.

### CSS Changes
Edit `assets/css/style.css` to change colors, fonts, or layout styles globally.

## Setup
1. Import `database.sql` into your MySQL server.
2. Update `config/db_connect.php` with your database credentials.
3. Login using `admin` / `admin123`.

