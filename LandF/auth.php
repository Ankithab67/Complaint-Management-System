<?php
// Simple auth helper (file-backed) for demo purposes
session_start();

define('USERS_FILE', __DIR__ . '/users.json');

function load_users(){
    if(!file_exists(USERS_FILE)){
        file_put_contents(USERS_FILE, json_encode([]));
    }
    $json = file_get_contents(USERS_FILE);
    $data = json_decode($json, true);
    if(!is_array($data)) $data = [];
    return $data;
}

function save_users($users){
    file_put_contents(USERS_FILE, json_encode($users, JSON_PRETTY_PRINT));
}

function find_user_by_email($email){
    $users = load_users();
    foreach($users as $u){
        if(strtolower($u['email']) === strtolower($email)) return $u;
    }
    return null;
}

function create_user($name, $email, $password){
    $users = load_users();
    if(find_user_by_email($email)) return false; // already exists
    $user = [
        'id' => uniqid('u', true),
        'name' => $name,
        'email' => $email,
        'password' => password_hash($password, PASSWORD_DEFAULT),
        'created_at' => date('c')
    ];
    $users[] = $user;
    save_users($users);
    return $user;
}

function login_user_session($user){
    // store minimal info in session
    $_SESSION['user'] = [
        'id' => $user['id'],
        'name' => $user['name'],
        'email' => $user['email'],
        'role' => $user['role'] ?? 'user'
    ];
}

function logout(){
    $_SESSION = [];
    if (ini_get("session.use_cookies")) {
        $params = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000,
            $params["path"], $params["domain"],
            $params["secure"], $params["httponly"]
        );
    }
    session_destroy();
}

function is_logged_in(){
    return !empty($_SESSION['user']);
}

function current_user(){
    // return session user, but refresh role from users.json so role changes take effect without re-login
    $sess = $_SESSION['user'] ?? null;
    if(!$sess) return null;
    $users = load_users();
    foreach($users as $u){
        if(isset($u['id']) && $u['id'] === ($sess['id'] ?? '')){
            // merge latest role and name (in case it changed)
            $sess['role'] = $u['role'] ?? ($sess['role'] ?? 'user');
            $sess['name'] = $u['name'] ?? $sess['name'];
            $_SESSION['user'] = $sess;
            return $sess;
        }
    }
    return $sess;
}

?>
