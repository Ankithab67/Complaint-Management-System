<?php
// Enable error reporting for debugging
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Initialize the sessionimage.png
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once "path_config.php";
require_once "config.php";

// Create a log file for debugging
function writeLog($message) {
    $log = fopen("register_log.txt", "a");
    fwrite($log, date('[Y-m-d H:i:s] ') . $message . "\n");
    fclose($log);
}

// Initialize variables
$username = $password = $confirm_password = $email = "";
$username_err = $password_err = $confirm_password_err = $email_err = "";
$error = "";

if($_SERVER["REQUEST_METHOD"] == "POST"){
    try {
        // Validate username
        if(empty(trim($_POST["username"]))){
            throw new Exception("Please enter a username.");
        } else{
            $sql = "SELECT id FROM users WHERE username = ?";
            if($stmt = mysqli_prepare($conn, $sql)){
                mysqli_stmt_bind_param($stmt, "s", $param_username);
                $param_username = trim($_POST["username"]);
                if(mysqli_stmt_execute($stmt)){
                    mysqli_stmt_store_result($stmt);
                    if(mysqli_stmt_num_rows($stmt) == 1){
                        throw new Exception("This username is already taken.");
                    } else{
                        $username = trim($_POST["username"]);
                    }
                }
                mysqli_stmt_close($stmt);
            }
        }
        
        // Validate email
        if(empty(trim($_POST["email"]))){
            throw new Exception("Please enter an email.");
        } elseif(!filter_var(trim($_POST["email"]), FILTER_VALIDATE_EMAIL)){
            throw new Exception("Please enter a valid email address.");
        } else{
            $email = trim($_POST["email"]);
        }
        
        // Validate password
        if(empty(trim($_POST["password"]))){
            throw new Exception("Please enter a password.");
        } elseif(strlen(trim($_POST["password"])) < 6){
            throw new Exception("Password must have at least 6 characters.");
        } else{
            $password = trim($_POST["password"]);
        }
        
        // Validate confirm password
        if(empty(trim($_POST["confirm_password"]))){
            throw new Exception("Please confirm password.");
        } else{
            $confirm_password = trim($_POST["confirm_password"]);
            if($password != $confirm_password){
                throw new Exception("Password did not match.");
            }
        }
        
        // If no errors, proceed with registration
        $sql = "INSERT INTO users (username, password, email, role) VALUES (?, ?, ?, ?)";
        if($stmt = mysqli_prepare($conn, $sql)){
            mysqli_stmt_bind_param($stmt, "ssss", $param_username, $param_password, $param_email, $param_role);
            
            $param_username = $username;
            $param_password = password_hash($password, PASSWORD_DEFAULT);
            $param_email = $email;
            $param_role = $_POST["role"];
            
            if(mysqli_stmt_execute($stmt)){
                $user_id = mysqli_insert_id($conn);
                
                // Clear any existing session
                session_unset();
                session_destroy();
                session_start();
                
                // Set session variables
                $_SESSION["loggedin"] = true;
                $_SESSION["id"] = $user_id;
                $_SESSION["username"] = $username;
                $_SESSION["role"] = $param_role;
                
                writeLog("Registration successful - Username: " . $username . ", ID: " . $user_id);
                
                mysqli_stmt_close($stmt);
                mysqli_close($conn);
                
                // Ensure clean output buffer
                ob_clean();
                
                // Redirect to dashboard
                header("location: " . DASHBOARD_URL);
                exit();
            } else {
                throw new Exception("Something went wrong. Please try again later.");
            }
        }
        mysqli_stmt_close($stmt);
        
    } catch (Exception $e) {
        $error = $e->getMessage();
        writeLog("Registration error: " . $error);
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sign Up - Complaint Management System</title>
    <link rel="stylesheet" href="https://stackpath.bootstrapcdn.com/bootstrap/4.5.2/css/bootstrap.min.css">
    <link rel="stylesheet" href="styles.css">
</head>
<body>
    <div class="auth-container">
        <div class="auth-card">
            <h2>Sign Up</h2>
            <?php 
            if(!empty($error)) {
                echo '<div class="invalid-feedback d-block text-center mb-4">' . htmlspecialchars($error) . '</div>';
            }
            ?>
            <form action="<?php echo htmlspecialchars($_SERVER["PHP_SELF"]); ?>" method="post">
                <div class="form-group">
                    <label>Username</label>
                    <input type="text" 
                           name="username" 
                           class="form-control <?php echo (!empty($username_err)) ? 'is-invalid' : ''; ?>" 
                           placeholder="Enter username"
                           value="<?php echo $username; ?>"
                           autocomplete="username">
                    <?php if(!empty($username_err)): ?>
                        <div class="invalid-feedback"><?php echo $username_err; ?></div>
                    <?php endif; ?>
                </div>

                <div class="form-group">
                    <label>Email</label>
                    <input type="email" 
                           name="email" 
                           class="form-control <?php echo (!empty($email_err)) ? 'is-invalid' : ''; ?>" 
                           placeholder="Enter email"
                           value="<?php echo $email; ?>"
                           autocomplete="email">
                    <?php if(!empty($email_err)): ?>
                        <div class="invalid-feedback"><?php echo $email_err; ?></div>
                    <?php endif; ?>
                </div>

                <div class="form-group">
                    <label>Role</label>
                    <select name="role" class="form-control" required>
                        <option value="student" selected>Student</option>
                        <option value="committee">Committee Member</option>
                    </select>
                </div>

                <div class="form-group">
                    <label>Password</label>
                    <input type="password" 
                           name="password" 
                           class="form-control <?php echo (!empty($password_err)) ? 'is-invalid' : ''; ?>" 
                           placeholder="Enter password"
                           autocomplete="new-password">
                    <?php if(!empty($password_err)): ?>
                        <div class="invalid-feedback"><?php echo $password_err; ?></div>
                    <?php endif; ?>
                </div>

                <div class="form-group">
                    <label>Confirm Password</label>
                    <input type="password" 
                           name="confirm_password" 
                           class="form-control <?php echo (!empty($confirm_password_err)) ? 'is-invalid' : ''; ?>" 
                           placeholder="Confirm password"
                           autocomplete="new-password">
                    <?php if(!empty($confirm_password_err)): ?>
                        <div class="invalid-feedback"><?php echo $confirm_password_err; ?></div>
                    <?php endif; ?>
                </div>

                <button type="submit" class="btn btn-primary">Create Account</button>
                
                <p>Already have an account? <a href="<?php echo LOGIN_URL; ?>">Login here</a></p>
            </form>
        </div>
    </div>

    <script src="https://code.jquery.com/jquery-3.5.1.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/@popperjs/core@2.5.4/dist/umd/popper.min.js"></script>
    <script src="https://stackpath.bootstrapcdn.com/bootstrap/4.5.2/js/bootstrap.min.js"></script>
</body>
</html> 