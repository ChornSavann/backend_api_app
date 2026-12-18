-- 1. ផ្នែក (Departments)
CREATE TABLE departments (
    dept_id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    dept_name VARCHAR(100) NOT NULL,
    manager_id INT UNSIGNED NULL,
    description TEXT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    deleted_at TIMESTAMP NULL DEFAULT NULL
);

-- 2. តួនាទី (Positions)
CREATE TABLE positions (
    position_id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    title VARCHAR(100) NOT NULL,
    dept_id INT UNSIGNED NOT NULL,
    min_salary DECIMAL(10, 2) DEFAULT 0.00,
    max_salary DECIMAL(10, 2) DEFAULT 0.00,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    deleted_at TIMESTAMP NULL DEFAULT NULL,
    FOREIGN KEY (dept_id) REFERENCES departments(dept_id)
);

-- 3. វេនធ្វើការ (Shifts)
CREATE TABLE shifts (
    shift_id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    shift_name VARCHAR(100) NOT NULL,
    start_time TIME NOT NULL,
    end_time TIME NOT NULL,
    grace_minutes INT DEFAULT 15,
    break_minutes INT DEFAULT 60,
    is_active TINYINT(1) DEFAULT 1,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    deleted_at TIMESTAMP NULL DEFAULT NULL
);

-- 4. បុគ្គលិក (Employees)
CREATE TABLE employees (
    emp_id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id INT UNSIGNED NULL COMMENT 'ភ្ជាប់ជាមួយ users.id បើមានគណនី Login',
    emp_code VARCHAR(30) UNIQUE NOT NULL COMMENT 'ឧ. EMP-001',
    full_name_en VARCHAR(150) NOT NULL,
    full_name_kh
    gender ENUM('male', 'female', 'other') DEFAULT 'male',
    dob DATE NULL,
    phone VARCHAR(30) NULL,
    national_id VARCHAR(50) NULL,
    address TEXT NULL,
    photo VARCHAR(255) NULL,
    dept_id INT UNSIGNED NULL,
    position_id INT UNSIGNED NULL,
    shift_id INT UNSIGNED NULL,
    join_date DATE NOT NULL,
    base_salary DECIMAL(10, 2) NOT NULL DEFAULT 0.00,
    status ENUM('active', 'probation', 'suspended', 'resigned') DEFAULT 'active',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    deleted_at TIMESTAMP NULL DEFAULT NULL,
    FOREIGN KEY (dept_id) REFERENCES departments(dept_id) ON DELETE SET NULL,
    FOREIGN KEY (position_id) REFERENCES positions(position_id) ON DELETE SET NULL,
    FOREIGN KEY (shift_id) REFERENCES shifts(shift_id) ON DELETE SET NULL
);

-- 5. វត្តមានប្រចាំថ្ងៃ (Attendance Logs)
CREATE TABLE attendance_logs (
    log_id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    emp_id INT UNSIGNED NOT NULL,
    shift_id INT UNSIGNED NULL,
    date DATE NOT NULL,
    clock_in DATETIME NULL,
    clock_out DATETIME NULL,
    work_hours DECIMAL(5, 2) DEFAULT 0.00,
    late_minutes INT DEFAULT 0,
    ot_hours DECIMAL(5, 2) DEFAULT 0.00,
    status ENUM('present', 'late', 'absent', 'leave', 'holiday') DEFAULT 'present',
    check_in_method ENUM('manual', 'pos_shift', 'qr') DEFAULT 'manual',
    note VARCHAR(255) NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY unique_emp_date (emp_id, date),
    FOREIGN KEY (emp_id) REFERENCES employees(emp_id) ON DELETE CASCADE,
    FOREIGN KEY (shift_id) REFERENCES shifts(shift_id) ON DELETE SET NULL
);

-- 6. សំណើថែមម៉ោង (Overtime Requests)
CREATE TABLE overtime_requests (
    ot_id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    emp_id INT UNSIGNED NOT NULL,
    date DATE NOT NULL,
    ot_hours DECIMAL(5, 2) NOT NULL,
    ot_rate DECIMAL(3, 1) NOT NULL DEFAULT 1.5 COMMENT '1.5 ថ្ងៃធម្មតា, 2.0 ថ្ងៃបុណ្យ/អាទិត្យ',
    reason TEXT NULL,
    status ENUM('pending', 'approved', 'rejected') DEFAULT 'pending',
    approved_by INT UNSIGNED NULL,
    approved_at TIMESTAMP NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (emp_id) REFERENCES employees(emp_id) ON DELETE CASCADE
);

-- 7. សំណើសុំច្បាប់ (Leave Requests)
CREATE TABLE leave_requests (
    leave_id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    emp_id INT UNSIGNED NOT NULL,
    leave_type ENUM('annual', 'sick', 'unpaid', 'maternity', 'other') NOT NULL DEFAULT 'annual',
    start_date DATE NOT NULL,
    end_date DATE NOT NULL,
    days DECIMAL(4, 1) NOT NULL,
    is_paid TINYINT(1) DEFAULT 1,
    reason TEXT NULL,
    status ENUM('pending', 'approved', 'rejected') DEFAULT 'pending',
    approved_by INT UNSIGNED NULL,
    approved_at TIMESTAMP NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (emp_id) REFERENCES employees(emp_id) ON DELETE CASCADE
);

-- 8. សមតុល្យថ្ងៃឈប់សម្រាកប្រចាំឆ្នាំ (Leave Balances)
CREATE TABLE leave_balances (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    emp_id INT UNSIGNED NOT NULL,
    year YEAR NOT NULL,
    annual_quota DECIMAL(4, 1) DEFAULT 18.0,
    used_days DECIMAL(4, 1) DEFAULT 0.0,
    remaining_days DECIMAL(4, 1) DEFAULT 18.0,
    sick_quota DECIMAL(4, 1) DEFAULT 7.0,
    sick_used DECIMAL(4, 1) DEFAULT 0.0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY unique_emp_year (emp_id, year),
    FOREIGN KEY (emp_id) REFERENCES employees(emp_id) ON DELETE CASCADE
);

-- 9. ថ្ងៃបុណ្យជាតិ (Public Holidays)
CREATE TABLE public_holidays (
    holiday_id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    holiday_date DATE NOT NULL UNIQUE,
    holiday_name VARCHAR(150) NOT NULL,
    year YEAR NOT NULL,
    is_paid TINYINT(1) DEFAULT 1,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

-- 10. បញ្ជីបើកប្រាក់ខែ (Payroll Records)
CREATE TABLE payroll_records (
    payroll_id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    emp_id INT UNSIGNED NOT NULL,
    payroll_month VARCHAR(7) NOT NULL COMMENT 'ទម្រង់ YYYY-MM ឧ. 2026-12',
    working_days INT DEFAULT 26,
    present_days DECIMAL(4, 1) DEFAULT 0.0,
    absent_days DECIMAL(4, 1) DEFAULT 0.0,
    base_salary DECIMAL(10, 2) NOT NULL DEFAULT 0.00,
    ot_pay DECIMAL(10, 2) NOT NULL DEFAULT 0.00,
    allowances DECIMAL(10, 2) NOT NULL DEFAULT 0.00,
    deductions DECIMAL(10, 2) NOT NULL DEFAULT 0.00 COMMENT 'កាត់លុយយឺត/អវត្តមាន',
    tax_nssf DECIMAL(10, 2) NOT NULL DEFAULT 0.00 COMMENT 'ពន្ធលើប្រាក់បៀវត្ស និង ប.ស.ស',
    net_pay DECIMAL(10, 2) NOT NULL DEFAULT 0.00,
    status ENUM('draft', 'approved', 'paid') DEFAULT 'draft',
    payment_method ENUM('cash', 'aba', 'wing', 'bank_transfer') NULL,
    paid_at TIMESTAMP NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY unique_emp_month (emp_id, payroll_month),
    FOREIGN KEY (emp_id) REFERENCES employees(emp_id) ON DELETE CASCADE
);