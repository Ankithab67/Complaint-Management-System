<?php
require_once "config.php";

// Create categories table
$sql = "CREATE TABLE IF NOT EXISTS complaint_categories (
    id INT PRIMARY KEY AUTO_INCREMENT,
    name VARCHAR(100) NOT NULL,
    parent_id INT DEFAULT NULL,
    description TEXT,
    department_id INT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (parent_id) REFERENCES complaint_categories(id) ON DELETE SET NULL
)";

if (mysqli_query($conn, $sql)) {
    echo "Categories table created successfully!<br>";
} else {
    echo "Error creating categories table: " . mysqli_error($conn) . "<br>";
}

// Create departments table
$sql = "CREATE TABLE IF NOT EXISTS departments (
    id INT PRIMARY KEY AUTO_INCREMENT,
    name VARCHAR(100) NOT NULL,
    head_name VARCHAR(100),
    contact_email VARCHAR(100),
    contact_phone VARCHAR(20),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
)";

if (mysqli_query($conn, $sql)) {
    echo "Departments table created successfully!<br>";
} else {
    echo "Error creating departments table: " . mysqli_error($conn) . "<br>";
}

// Create complaint_updates table
$sql = "CREATE TABLE IF NOT EXISTS complaint_updates (
    id INT PRIMARY KEY AUTO_INCREMENT,
    complaint_id INT NOT NULL,
    user_id INT NOT NULL,
    update_text TEXT NOT NULL,
    status VARCHAR(50),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (complaint_id) REFERENCES complaints(id) ON DELETE CASCADE,
    FOREIGN KEY (user_id) REFERENCES users(id)
)";

if (mysqli_query($conn, $sql)) {
    echo "Complaint updates table created successfully!<br>";
} else {
    echo "Error creating complaint updates table: " . mysqli_error($conn) . "<br>";
}

// Create complaint_files table
$sql = "CREATE TABLE IF NOT EXISTS complaint_files (
    id INT PRIMARY KEY AUTO_INCREMENT,
    complaint_id INT,
    update_id INT,
    file_name VARCHAR(255) NOT NULL,
    file_path VARCHAR(255) NOT NULL,
    file_type VARCHAR(100),
    uploaded_by INT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (complaint_id) REFERENCES complaints(id) ON DELETE CASCADE,
    FOREIGN KEY (update_id) REFERENCES complaint_updates(id) ON DELETE CASCADE,
    FOREIGN KEY (uploaded_by) REFERENCES users(id)
)";

if (mysqli_query($conn, $sql)) {
    echo "Complaint files table created successfully!<br>";
} else {
    echo "Error creating complaint files table: " . mysqli_error($conn) . "<br>";
}

// Modify complaints table to add category and department
$check_category = "SHOW COLUMNS FROM complaints LIKE 'category_id'";
$result = mysqli_query($conn, $check_category);

if (mysqli_num_rows($result) == 0) {
    $alter_table = "ALTER TABLE complaints 
                    ADD COLUMN category_id INT AFTER user_id,
                    ADD COLUMN department_id INT AFTER category_id,
                    ADD COLUMN location VARCHAR(255) AFTER description,
                    ADD FOREIGN KEY (category_id) REFERENCES complaint_categories(id),
                    ADD FOREIGN KEY (department_id) REFERENCES departments(id)";
    
    if (mysqli_query($conn, $alter_table)) {
        echo "Complaints table updated successfully!<br>";
    } else {
        echo "Error updating complaints table: " . mysqli_error($conn) . "<br>";
    }
}

// Insert default departments
$departments = [
    ['name' => 'Maintenance', 'head_name' => 'Maintenance Head', 'contact_email' => 'maintenance@college.edu'],
    ['name' => 'IT Services', 'head_name' => 'IT Head', 'contact_email' => 'it@college.edu'],
    ['name' => 'Student Services', 'head_name' => 'Student Services Head', 'contact_email' => 'studentservices@college.edu'],
    ['name' => 'Administration', 'head_name' => 'Admin Head', 'contact_email' => 'admin@college.edu'],
    ['name' => 'Campus Services', 'head_name' => 'Campus Services Head', 'contact_email' => 'campusservices@college.edu']
];

foreach ($departments as $dept) {
    $sql = "INSERT INTO departments (name, head_name, contact_email) 
            SELECT * FROM (SELECT '{$dept['name']}', '{$dept['head_name']}', '{$dept['contact_email']}') AS tmp 
            WHERE NOT EXISTS (
                SELECT name FROM departments WHERE name = '{$dept['name']}'
            ) LIMIT 1";
    mysqli_query($conn, $sql);
}

// Insert categories
$categories = [
    // Infrastructure
    ['name' => 'Infrastructure', 'description' => 'Building and facility maintenance issues', 'department' => 'Maintenance'],
    ['name' => 'Electrical Issues', 'parent' => 'Infrastructure', 'department' => 'Maintenance'],
    ['name' => 'Plumbing Problems', 'parent' => 'Infrastructure', 'department' => 'Maintenance'],
    ['name' => 'Building Maintenance', 'parent' => 'Infrastructure', 'department' => 'Maintenance'],
    ['name' => 'Air Conditioning/Heating', 'parent' => 'Infrastructure', 'department' => 'Maintenance'],
    ['name' => 'Furniture Repairs', 'parent' => 'Infrastructure', 'department' => 'Maintenance'],
    ['name' => 'Cleanliness Issues', 'parent' => 'Infrastructure', 'department' => 'Maintenance'],
    
    // Academic Facilities
    ['name' => 'Academic Facilities', 'description' => 'Issues related to academic resources and equipment', 'department' => 'IT Services'],
    ['name' => 'Laboratory Equipment', 'parent' => 'Academic Facilities', 'department' => 'IT Services'],
    ['name' => 'Computer/IT Issues', 'parent' => 'Academic Facilities', 'department' => 'IT Services'],
    ['name' => 'Library Services', 'parent' => 'Academic Facilities', 'department' => 'Administration'],
    ['name' => 'Classroom Facilities', 'parent' => 'Academic Facilities', 'department' => 'Maintenance'],
    ['name' => 'Projector/Smart Board', 'parent' => 'Academic Facilities', 'department' => 'IT Services'],
    ['name' => 'Internet Connectivity', 'parent' => 'Academic Facilities', 'department' => 'IT Services'],
    
    // Student Services
    ['name' => 'Student Services', 'description' => 'Issues related to student facilities and services', 'department' => 'Student Services'],
    ['name' => 'Hostel/Accommodation', 'parent' => 'Student Services', 'department' => 'Student Services'],
    ['name' => 'Canteen/Food Quality', 'parent' => 'Student Services', 'department' => 'Campus Services'],
    ['name' => 'Transportation', 'parent' => 'Student Services', 'department' => 'Campus Services'],
    ['name' => 'Sports Facilities', 'parent' => 'Student Services', 'department' => 'Campus Services'],
    ['name' => 'Medical Services', 'parent' => 'Student Services', 'department' => 'Student Services'],
    
    // Administrative
    ['name' => 'Administrative', 'description' => 'Administrative and documentation issues', 'department' => 'Administration'],
    ['name' => 'Fee Related', 'parent' => 'Administrative', 'department' => 'Administration'],
    ['name' => 'Document Requests', 'parent' => 'Administrative', 'department' => 'Administration'],
    ['name' => 'Registration Problems', 'parent' => 'Administrative', 'department' => 'Administration'],
    ['name' => 'Scholarship Issues', 'parent' => 'Administrative', 'department' => 'Administration'],
    
    // Campus Services
    ['name' => 'Campus Services', 'description' => 'General campus service issues', 'department' => 'Campus Services'],
    ['name' => 'Parking Issues', 'parent' => 'Campus Services', 'department' => 'Campus Services'],
    ['name' => 'Security Concerns', 'parent' => 'Campus Services', 'department' => 'Campus Services'],
    ['name' => 'WiFi Problems', 'parent' => 'Campus Services', 'department' => 'IT Services'],
    ['name' => 'Printing Services', 'parent' => 'Campus Services', 'department' => 'IT Services']
];

// First insert main categories
foreach ($categories as $category) {
    if (!isset($category['parent'])) {
        $sql = "INSERT INTO complaint_categories (name, description) 
                SELECT * FROM (SELECT '{$category['name']}', '{$category['description']}') AS tmp 
                WHERE NOT EXISTS (
                    SELECT name FROM complaint_categories WHERE name = '{$category['name']}'
                ) LIMIT 1";
        mysqli_query($conn, $sql);
    }
}

// Then insert sub-categories
foreach ($categories as $category) {
    if (isset($category['parent'])) {
        $sql = "INSERT INTO complaint_categories (name, parent_id, department_id) 
                SELECT '{$category['name']}', 
                       (SELECT id FROM complaint_categories WHERE name = '{$category['parent']}'),
                       (SELECT id FROM departments WHERE name = '{$category['department']}')
                WHERE NOT EXISTS (
                    SELECT name FROM complaint_categories WHERE name = '{$category['name']}'
                )";
        mysqli_query($conn, $sql);
    }
}

echo "Database update completed. <a href='dashboard.php'>Return to Dashboard</a>";
?> 