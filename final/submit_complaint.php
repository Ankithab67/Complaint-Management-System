<?php
require_once "config.php";
require_once "session.php";

// Create upload directory if it doesn't exist
$upload_dir = "uploads/complaints/";
if (!file_exists($upload_dir)) {
    mkdir($upload_dir, 0777, true);
}

// Process form submission
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $subject = mysqli_real_escape_string($conn, $_POST['subject']);
    $description = mysqli_real_escape_string($conn, $_POST['description']);
    $category_id = mysqli_real_escape_string($conn, $_POST['category_id']);
    $location = mysqli_real_escape_string($conn, $_POST['location']);
    $priority = mysqli_real_escape_string($conn, $_POST['priority']);
    
    // Get department ID based on category
    $dept_query = "SELECT department_id FROM complaint_categories WHERE id = ?";
    $stmt = mysqli_prepare($conn, $dept_query);
    mysqli_stmt_bind_param($stmt, "i", $category_id);
    mysqli_stmt_execute($stmt);
    $dept_result = mysqli_stmt_get_result($stmt);
    $department_id = mysqli_fetch_assoc($dept_result)['department_id'];
    
    // Insert complaint
    $sql = "INSERT INTO complaints (subject, description, user_id, category_id, department_id, location, priority, status, created_at) 
            VALUES (?, ?, ?, ?, ?, ?, ?, 'pending', NOW())";
    
    $stmt = mysqli_prepare($conn, $sql);
    mysqli_stmt_bind_param($stmt, "ssiiiis", $subject, $description, $_SESSION['id'], $category_id, $department_id, $location, $priority);
    
    if (mysqli_stmt_execute($stmt)) {
        $complaint_id = mysqli_insert_id($conn);
        
        // Handle file uploads
        if (isset($_FILES['files'])) {
            $files = $_FILES['files'];
            
            for ($i = 0; $i < count($files['name']); $i++) {
                if ($files['error'][$i] == 0) {
                    $file_name = $files['name'][$i];
                    $file_tmp = $files['tmp_name'][$i];
                    $file_type = $files['type'][$i];
                    
                    // Generate unique filename
                    $unique_name = uniqid() . '_' . $file_name;
                    $file_path = $upload_dir . $unique_name;
                    
                    if (move_uploaded_file($file_tmp, $file_path)) {
                        $sql = "INSERT INTO complaint_files (complaint_id, file_name, file_path, file_type, uploaded_by) 
                                VALUES (?, ?, ?, ?, ?)";
                        $stmt = mysqli_prepare($conn, $sql);
                        mysqli_stmt_bind_param($stmt, "isssi", $complaint_id, $file_name, $file_path, $file_type, $_SESSION['id']);
                        mysqli_stmt_execute($stmt);
                    }
                }
            }
        }
        
        header("location: dashboard.php?success=1");
        exit();
    } else {
        $error = "Something went wrong. Please try again later.";
    }
}

// Get main categories
$categories_query = "SELECT c1.id, c1.name, c2.id as sub_id, c2.name as sub_name 
                    FROM complaint_categories c1 
                    LEFT JOIN complaint_categories c2 ON c2.parent_id = c1.id 
                    WHERE c1.parent_id IS NULL 
                    ORDER BY c1.name, c2.name";
$categories_result = mysqli_query($conn, $categories_query);

$categories = [];
while ($row = mysqli_fetch_assoc($categories_result)) {
    if (!isset($categories[$row['id']])) {
        $categories[$row['id']] = [
            'name' => $row['name'],
            'subcategories' => []
        ];
    }
    if ($row['sub_id']) {
        $categories[$row['id']]['subcategories'][] = [
            'id' => $row['sub_id'],
            'name' => $row['sub_name']
        ];
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Submit Complaint - College Complaint Management System</title>
    <link rel="stylesheet" href="https://stackpath.bootstrapcdn.com/bootstrap/4.5.2/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.3/css/all.min.css">
    <style>
        .preview-image {
            max-width: 100px;
            max-height: 100px;
            margin: 5px;
        }
        #imagePreview {
            display: flex;
            flex-wrap: wrap;
            gap: 10px;
            margin-top: 10px;
        }
        .preview-container {
            position: relative;
            display: inline-block;
        }
        .remove-image {
            position: absolute;
            top: -5px;
            right: -5px;
            background: red;
            color: white;
            border-radius: 50%;
            padding: 2px 6px;
            cursor: pointer;
        }
    </style>
</head>
<body>
    <?php include 'header.php'; ?>
    
    <div class="container mt-5">
        <h2>Submit a New Complaint</h2>
        <?php if(isset($error)) { ?>
            <div class="alert alert-danger"><?php echo $error; ?></div>
        <?php } ?>
        
        <form action="<?php echo htmlspecialchars($_SERVER["PHP_SELF"]); ?>" method="post" enctype="multipart/form-data">
            <div class="form-group">
                <label>Subject</label>
                <input type="text" name="subject" class="form-control" required>
            </div>
            
            <div class="form-group">
                <label>Category</label>
                <select name="category_id" class="form-control" required>
                    <option value="">Select Category</option>
                    <?php foreach ($categories as $cat_id => $category): ?>
                        <optgroup label="<?php echo htmlspecialchars($category['name']); ?>">
                            <?php foreach ($category['subcategories'] as $subcategory): ?>
                                <option value="<?php echo $subcategory['id']; ?>">
                                    <?php echo htmlspecialchars($subcategory['name']); ?>
                                </option>
                            <?php endforeach; ?>
                        </optgroup>
                    <?php endforeach; ?>
                </select>
            </div>
            
            <div class="form-group">
                <label>Location</label>
                <input type="text" name="location" class="form-control" required 
                       placeholder="e.g., Room 101, Library 2nd Floor, etc.">
            </div>
            
            <div class="form-group">
                <label>Priority</label>
                <select name="priority" class="form-control" required>
                    <option value="low">Low</option>
                    <option value="medium" selected>Medium</option>
                    <option value="high">High</option>
                </select>
            </div>
            
            <div class="form-group">
                <label>Description</label>
                <textarea name="description" class="form-control" rows="5" required></textarea>
            </div>
            
            <div class="form-group">
                <label>Attach Files (Images/Documents)</label>
                <input type="file" name="files[]" class="form-control-file" multiple 
                       accept="image/*,.pdf,.doc,.docx" onchange="previewImages(this)">
                <small class="form-text text-muted">
                    You can upload multiple files. Supported formats: Images, PDF, DOC, DOCX
                </small>
                <div id="imagePreview"></div>
            </div>
            
            <button type="submit" class="btn btn-primary">Submit Complaint</button>
            <a href="dashboard.php" class="btn btn-secondary">Cancel</a>
        </form>
    </div>
    
    <script src="https://code.jquery.com/jquery-3.5.1.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/@popperjs/core@2.5.4/dist/umd/popper.min.js"></script>
    <script src="https://stackpath.bootstrapcdn.com/bootstrap/4.5.2/js/bootstrap.min.js"></script>
    
    <script>
    function previewImages(input) {
        const preview = document.getElementById('imagePreview');
        preview.innerHTML = '';
        
        if (input.files) {
            Array.from(input.files).forEach((file, index) => {
                if (file.type.startsWith('image/')) {
                    const reader = new FileReader();
                    reader.onload = function(e) {
                        const container = document.createElement('div');
                        container.className = 'preview-container';
                        
                        const img = document.createElement('img');
                        img.src = e.target.result;
                        img.className = 'preview-image';
                        
                        const removeBtn = document.createElement('span');
                        removeBtn.className = 'remove-image';
                        removeBtn.innerHTML = '×';
                        removeBtn.onclick = function() {
                            container.remove();
                            // Create a new FileList without the removed file
                            const dt = new DataTransfer();
                            const { files } = input;
                            for (let i = 0; i < files.length; i++) {
                                if (index !== i)
                                    dt.items.add(files[i]);
                            }
                            input.files = dt.files;
                        };
                        
                        container.appendChild(img);
                        container.appendChild(removeBtn);
                        preview.appendChild(container);
                    }
                    reader.readAsDataURL(file);
                } else {
                    const container = document.createElement('div');
                    container.className = 'preview-container';
                    container.innerHTML = `
                        <div class="file-preview">
                            <i class="far fa-file"></i> ${file.name}
                        </div>
                    `;
                    preview.appendChild(container);
                }
            });
        }
    }
    </script>
</body>
</html> 