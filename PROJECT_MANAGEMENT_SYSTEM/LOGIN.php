<?php
session_start();
require_once 'login_logger.php';

if (isset($_SESSION['logged_in']) && $_SESSION['logged_in'] === true) {
    header("Location: dash.php");
    exit();
}

$error_message = '';

// Handle Google OAuth callback
if (isset($_GET['code'])) {
    handleGoogleCallback($_GET['code']);
}

// Handle regular login
if ($_SERVER['REQUEST_METHOD'] === 'POST' && !isset($_POST['google_login'])) {
    $conn = new mysqli('localhost', 'root', '', 'promanage');

    if ($conn->connect_error) {
        $error_message = "Connection failed: " . $conn->connect_error;
    } else {
        $username = isset($_POST['username']) ? trim($_POST['username']) : '';
        $password = isset($_POST['password']) ? $_POST['password'] : '';
        $remember_me = isset($_POST['remember']) && $_POST['remember'] === 'on';

        if (empty($username) || empty($password)) {
            $error_message = "Please fill in all fields.";
        } else {
            $stmt = $conn->prepare("SELECT id, name, username, email, password, role FROM users WHERE username = ?");
            $stmt->bind_param("s", $username);

            $stmt->execute();
            $result = $stmt->get_result();

            if ($row = $result->fetch_assoc()) {
                if (password_verify($password, $row['password'])) {
                    $_SESSION['user_id'] = $row['id'];
                    $_SESSION['name'] = $row['name'];
                    $_SESSION['username'] = $row['username'];
                    $_SESSION['email'] = $row['email'];
                    $_SESSION['role'] = $row['role'] ?? 'user';
                    $_SESSION['logged_in'] = true;

                    // Log the successful login
                    logUserLogin($row['id'], $conn);

                    // Handle Remember Me functionality
                    if ($remember_me) {
                        setRememberMeToken($row['id'], $conn);
                    }

                    // Role-based redirection
                    if ($_SESSION['role'] === 'admin') {
                        header("Location: ADMINN.php");
                    } else {
                        header("Location: dash.php");
                    }
                    exit();
                } else {
                    $error_message = "Invalid password.";
                }
            } else {
                $error_message = "User not found.";
            }

            $stmt->close();
        }
        $conn->close();
    }
}

/**
 * Handle Google OAuth callback
 */
function handleGoogleCallback($code) {
    // Google OAuth configuration
    $client_id = 'YOUR_GOOGLE_CLIENT_ID'; // Replace with your Google Client ID
    $client_secret = 'YOUR_GOOGLE_CLIENT_SECRET'; // Replace with your Google Client Secret
    $redirect_uri = 'http://localhost/your-project/LOGIN.php'; // Replace with your actual redirect URI

    // Exchange authorization code for access token
    $token_url = 'https://oauth2.googleapis.com/token';
    $token_data = [
        'code' => $code,
        'client_id' => $client_id,
        'client_secret' => $client_secret,
        'redirect_uri' => $redirect_uri,
        'grant_type' => 'authorization_code'
    ];

    $token_options = [
        'http' => [
            'header' => "Content-type: application/x-www-form-urlencoded\r\n",
            'method' => 'POST',
            'content' => http_build_query($token_data)
        ]
    ];

    $token_context = stream_context_create($token_options);
    $token_response = file_get_contents($token_url, false, $token_context);
    $token_info = json_decode($token_response, true);

    if (isset($token_info['access_token'])) {
        // Get user information from Google
        $user_info_url = 'https://www.googleapis.com/oauth2/v2/userinfo?access_token=' . $token_info['access_token'];
        $user_info_response = file_get_contents($user_info_url);
        $user_info = json_decode($user_info_response, true);

        if ($user_info && isset($user_info['email'])) {
            // Process Google user login
            processGoogleUser($user_info);
        }
    }
}

/**
 * Process Google user login/registration
 */
function processGoogleUser($user_info) {
    $conn = new mysqli('localhost', 'root', '', 'promanage');
    
    if ($conn->connect_error) {
        global $error_message;
        $error_message = "Connection failed: " . $conn->connect_error;
        return;
    }

    $email = $user_info['email'];
    $name = $user_info['name'] ?? '';
    $google_id = $user_info['id'] ?? '';

    // Check if user already exists
    $stmt = $conn->prepare("SELECT id, name, username, email, role FROM users WHERE email = ? OR google_id = ?");
    $stmt->bind_param("ss", $email, $google_id);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($row = $result->fetch_assoc()) {
        // User exists, log them in
        $_SESSION['user_id'] = $row['id'];
        $_SESSION['name'] = $row['name'];
        $_SESSION['username'] = $row['username'];
        $_SESSION['email'] = $row['email'];
        $_SESSION['role'] = $row['role'] ?? 'user';
        $_SESSION['logged_in'] = true;

        // Log the successful login
        logUserLogin($row['id'], $conn);
    } else {
        // Create new user
        $username = generateUsernameFromEmail($email);
        $role = 'user';
        
        $insert_stmt = $conn->prepare("INSERT INTO users (name, username, email, google_id, role, password, created_at) VALUES (?, ?, ?, ?, ?, '', NOW())");
        $insert_stmt->bind_param("sssss", $name, $username, $email, $google_id, $role);
        
        if ($insert_stmt->execute()) {
            $user_id = $conn->insert_id;
            
            $_SESSION['user_id'] = $user_id;
            $_SESSION['name'] = $name;
            $_SESSION['username'] = $username;
            $_SESSION['email'] = $email;
            $_SESSION['role'] = $role;
            $_SESSION['logged_in'] = true;

            // Log the successful login
            logUserLogin($user_id, $conn);
        }
        $insert_stmt->close();
    }

    $stmt->close();
    $conn->close();

    // Redirect based on role
    if ($_SESSION['role'] === 'admin') {
        header("Location: ADMINN.php");
    } else {
        header("Location: dash.php");
    }
    exit();
}

/**
 * Generate username from email
 */
function generateUsernameFromEmail($email) {
    $username = explode('@', $email)[0];
    $username = preg_replace('/[^a-zA-Z0-9_]/', '', $username);
    
    // Check if username already exists and modify if needed
    $conn = new mysqli('localhost', 'root', '', 'promanage');
    $counter = 1;
    $original_username = $username;
    
    while (true) {
        $stmt = $conn->prepare("SELECT id FROM users WHERE username = ?");
        $stmt->bind_param("s", $username);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if ($result->num_rows === 0) {
            break;
        }
        
        $username = $original_username . $counter;
        $counter++;
        $stmt->close();
    }
    
    $conn->close();
    return $username;
}

/**
 * Get Google OAuth URL
 */
function getGoogleAuthUrl() {
    $client_id = 'YOUR_GOOGLE_CLIENT_ID'; // Replace with your Google Client ID
    $redirect_uri = 'http://localhost/your-project/LOGIN.php'; // Replace with your actual redirect URI
    $scope = 'email profile';
    
    $params = [
        'client_id' => $client_id,
        'redirect_uri' => $redirect_uri,
        'scope' => $scope,
        'response_type' => 'code',
        'access_type' => 'online'
    ];
    
    return 'https://accounts.google.com/o/oauth2/auth?' . http_build_query($params);
}

/**
 * Set Remember Me Token for persistent login
 */
function setRememberMeToken($user_id, $conn) {
    try {
        // Generate a cryptographically secure random token
        $token = bin2hex(random_bytes(32)); // 64 character hex string
        $token_hash = password_hash($token, PASSWORD_DEFAULT);

        // Set expiration to 30 days from now
        $expires_at = date('Y-m-d H:i:s', strtotime('+30 days'));

        // First, clean up any existing tokens for this user
        $cleanup_stmt = $conn->prepare("DELETE FROM remember_tokens WHERE user_id = ?");
        $cleanup_stmt->bind_param("i", $user_id);
        $cleanup_stmt->execute();
        $cleanup_stmt->close();

        // Insert new remember token
        $stmt = $conn->prepare("INSERT INTO remember_tokens (user_id, token_hash, expires_at, created_at) VALUES (?, ?, ?, NOW())");
        $stmt->bind_param("iss", $user_id, $token_hash, $expires_at);

        if ($stmt->execute()) {
            // Set secure HTTP-only cookie
            $cookie_options = [
                'expires' => strtotime('+30 days'),
                'path' => '/',
                'domain' => '',
                'secure' => false, // Set to true if using HTTPS
                'httponly' => true,
                'samesite' => 'Strict'
            ];

            setcookie('remember_token', $token, $cookie_options);
            error_log("Remember me token set for user_id: $user_id");
        } else {
            error_log("Failed to set remember me token for user_id: $user_id - " . $stmt->error);
        }

        $stmt->close();

    } catch (Exception $e) {
        error_log("Remember me token error: " . $e->getMessage());
    }
}

/**
 * Check if remember me token is valid and auto-login user
 */
function checkRememberMeToken() {
    if (!isset($_COOKIE['remember_token'])) {
        return false;
    }

    $token = $_COOKIE['remember_token'];
    $conn = new mysqli('localhost', 'root', '', 'promanage');

    if ($conn->connect_error) {
        return false;
    }

    try {
        // Get all valid tokens for verification
        $stmt = $conn->prepare("
            SELECT rt.user_id, rt.token_hash, u.name, u.username, u.email, u.role
            FROM remember_tokens rt
            JOIN users u ON rt.user_id = u.id
            WHERE rt.expires_at > NOW()
        ");

        $stmt->execute();
        $result = $stmt->get_result();

        while ($row = $result->fetch_assoc()) {
            if (password_verify($token, $row['token_hash'])) {
                // Valid token found, auto-login user
                $_SESSION['user_id'] = $row['user_id'];
                $_SESSION['name'] = $row['name'];
                $_SESSION['username'] = $row['username'];
                $_SESSION['email'] = $row['email'];
                $_SESSION['role'] = $row['role'] ?? 'user';
                $_SESSION['logged_in'] = true;

                // Log the auto-login
                logUserLogin($row['user_id'], $conn);

                $stmt->close();
                $conn->close();
                return true;
            }
        }

        $stmt->close();

        // Clean up expired tokens
        $cleanup_stmt = $conn->prepare("DELETE FROM remember_tokens WHERE expires_at <= NOW()");
        $cleanup_stmt->execute();
        $cleanup_stmt->close();

    } catch (Exception $e) {
        error_log("Remember me check error: " . $e->getMessage());
    }

    $conn->close();
    return false;
}

// Check for remember me token if user is not already logged in
if (!isset($_SESSION['logged_in']) || $_SESSION['logged_in'] !== true) {
    if (checkRememberMeToken()) {
        // User was auto-logged in, redirect based on role
        if ($_SESSION['role'] === 'admin') {
            header("Location: ADMINN.php");
        } else {
            header("Location: dash.php");
        }
        exit();
    }
}
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1" />
  <title>Login</title>

  <!-- Poppins font from Google Fonts -->
  <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;600&display=swap" rel="stylesheet" />

  <!-- Font Awesome CDN for icons -->
  <link
    rel="stylesheet"
    href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css"
    crossorigin="anonymous"
    referrerpolicy="no-referrer"
  />

  <style>
    * {
      box-sizing: border-box;
      font-family: 'Poppins', sans-serif;
    }

    body {
      margin: 0;
      padding: 0;
      background: #f4f9f6;
      display: flex;
      flex-direction: column;
      align-items: center;
      justify-content: center;
      min-height: 100vh;
      background-image: linear-gradient(to top, #e6fff8 80%, #35d3a3 95%);
      position: relative;
      color: #253238;
    }

    .container {
      width: 100%;
      max-width: 420px;
      background: #ffffff;
      padding: 1.5rem 2rem 2rem;
      border-radius: 20px;
      box-shadow: 0 12px 30px rgba(0, 0, 0, 0.12);
      text-align: center;
      z-index: 1;
    }

    h2 {
      font-size: 2rem;
      font-weight: 600;
      margin-bottom: 0.4rem;
      color: #0f3d3e;
    }

    p {
      color: #53636d;
      margin-bottom: 1.5rem;
      font-size: 1rem;
      font-weight: 500;
    }

    .form-group {
      position: relative;
      margin-bottom: 1rem;
      text-align: left;
    }

    input[type="text"],
    input[type="password"] {
      width: 100%;
      padding: 0.6rem 3rem 0.6rem 1.25rem;
      border: 2px solid #d2e6df;
      border-radius: 15px;
      background-color: #e6f7f1;
      color: #0f3d3e;
      font-size: 1rem;
      transition: border-color 0.3s ease, box-shadow 0.3s ease;
      font-weight: 500;
    }

    input::placeholder {
      color: #92b8af;
      font-weight: 400;
    }

    input:focus {
      outline: none;
      border-color: #35d3a3;
      box-shadow: 0 0 8px #35d3a3aa;
      background-color: #d7f2e8;
    }

    /* Icons inside inputs */
    .form-group .fa-icon {
      position: absolute;
      right: 1rem;
      top: 50%;
      transform: translateY(-50%);
      color: #92b8af;
      font-size: 1.2rem;
      pointer-events: none;
      transition: color 0.3s ease;
    }

    input:focus + .fa-icon {
      color: #35d3a3;
    }

    .btn {
      background: linear-gradient(135deg, #27c5a0, #14bb84);
      color: white;
      border: none;
      padding: 0.8rem 0;
      font-size: 1rem;
      width: 100%;
      border-radius: 15px;
      cursor: pointer;
      transition: background 0.4s ease, box-shadow 0.3s ease, transform 0.2s ease;
      font-weight: 600;
      box-shadow: 0 5px 15px #14bb8433;
      margin-bottom: 1rem;
    }

    .btn:hover {
      background: linear-gradient(135deg, #14bb84, #0f8862);
      box-shadow: 0 8px 20px #14bb8455;
      transform: translateY(-3px);
    }

    /* Google Sign-In Button */
    .google-btn {
      background: #ffffff;
      color: #757575;
      border: 2px solid #d2e6df;
      padding: 0.8rem 0;
      font-size: 1rem;
      width: 100%;
      border-radius: 15px;
      cursor: pointer;
      transition: all 0.3s ease;
      font-weight: 600;
      display: flex;
      align-items: center;
      justify-content: center;
      gap: 0.5rem;
      text-decoration: none;
      margin-bottom: 1rem;
    }

    .google-btn:hover {
      background: #f8f9fa;
      border-color: #35d3a3;
      color: #35d3a3;
      transform: translateY(-2px);
      box-shadow: 0 5px 15px rgba(53, 211, 163, 0.2);
    }

    .google-icon {
      width: 20px;
      height: 20px;
      background-image: url('data:image/svg+xml;base64,PHN2ZyB3aWR0aD0iMTgiIGhlaWdodD0iMTgiIHZpZXdCb3g9IjAgMCAxOCAxOCIgeG1sbnM9Imh0dHA6Ly93d3cudzMub3JnLzIwMDAvc3ZnIj4KICA8ZyBmaWxsPSJub25lIiBmaWxsLXJ1bGU9ImV2ZW5vZGQiPgogICAgPHBhdGggZD0iTTE3LjYgOS4ySDkuMnYzLjRoNC42QzEzLjMgMTQuMiAxMS42IDE1IDkuNyAxNWMtMy4yIDAtNS44LTIuNi01LjgtNS44czIuNi01LjggNS44LTUuOGMxLjUgMCAyLjkuNiAzLjkgMS42TDE2IDJjLTEuOC0xLjgtNC0yLjgtNi42LTIuOC0zLjkgMC03IDMuMS03IDcuNSAwIDQuNCAzLjEgNy41IDcgNy41IDMuOCAwIDcuMS0yLjggNy4xLTcuNSAwLS41LS4xLTEtLjItMS41eiIgZmlsbD0iIzQ4NWE5NiIvPgogICAgPHBhdGggZD0iTTExIDExaDRsMS0zLjVIMTFzMCAzLjUgMCAzLjV6IiBmaWxsPSIjZWE0MzM1Ii8+CiAgICA8cGF0aCBkPSJNOS43IDE0YzEuOSAwIDMuNi0uOCA0LjUtMi4yTDEyIDEwLjVjLS44LjgtMi4xIDEuMi0zLjMgMS4ycy0yLjUtLjQtMy4zLTEuMkw0IDEyLjNjMS4yIDIgMy4yIDMuMiA1LjcgMy4yeiIgZmlsbD0iIzM0YTg1MyIvPgogICAgPHBhdGggZD0iTTMuNyA3LjJsMS4zIDJjLjUtMS4yIDEuNS0yIDMuNy0yaDMuNXYtM2gtMy41Yy0yLjUgMC00LjUgMS4yLTUgMy4yeiIgZmlsbD0iI2ZiYmMwNSIvPgogIDwvZz4KICA8L3N2Zz4K');
      background-size: contain;
      background-repeat: no-repeat;
      background-position: center;
    }

    .divider {
      display: flex;
      align-items: center;
      margin: 1.5rem 0;
      color: #92b8af;
      font-size: 0.9rem;
      font-weight: 500;
    }

    .divider::before,
    .divider::after {
      content: '';
      flex: 1;
      height: 1px;
      background: #d2e6df;
    }

    .divider span {
      padding: 0 1rem;
    }

    .options {
      display: flex;
      justify-content: space-between;
      align-items: center;
      margin-bottom: 1.5rem;
      font-size: 0.9rem;
      color: #53636d;
      font-weight: 500;
    }

    .options label {
      display: flex;
      align-items: center;
      gap: 6px;
      cursor: pointer;
      user-select: none;
    }

    .options input[type="checkbox"] {
      width: 16px;
      height: 16px;
      border-radius: 5px;
      border: 2px solid #35d3a3;
      cursor: pointer;
      appearance: none;
      background-color: #e6f7f1;
      transition: background-color 0.3s ease, border-color 0.3s ease;
      position: relative;
    }

    .options input[type="checkbox"]:checked {
      background-color: #35d3a3;
      border-color: #35d3a3;
    }

    .options input[type="checkbox"]:checked::after {
      content: "\f00c"; /* FontAwesome check */
      font-family: "Font Awesome 6 Free";
      font-weight: 900;
      position: absolute;
      top: 1px;
      left: 3px;
      font-size: 11px;
      color: white;
    }

    .options a {
      color: #35d3a3;
      text-decoration: none;
      font-weight: 600;
      transition: color 0.3s ease;
    }

    .options a:hover {
      color: #14bb84;
      text-decoration: underline;
    }

    .footer-wave {
      position: absolute;
      bottom: 0;
      width: 100%;
      height: 70px;
      background: linear-gradient(to right, #35d3a3, #1dd89c);
      clip-path: ellipse(70% 100% at 50% 100%);
      z-index: 0;
    }

    /* Message styles */
    .message {
      padding: 0.8rem;
      border-radius: 10px;
      margin-bottom: 1rem;
      font-weight: 500;
      text-align: center;
    }

    .error-message {
      background-color: #fdecec;
      color: #e04f5f;
      border: 1px solid #e04f5f;
    }

    @media (min-width: 768px) {
      .container {
        max-width: 480px;
        padding: 2rem 2.5rem 2.5rem;
      }

      h2 {
        font-size: 2.4rem;
      }

      p {
        font-size: 1.1rem;
      }

      input[type="text"],
      input[type="password"] {
        font-size: 1.1rem;
        padding: 0.8rem 3.5rem 0.8rem 1.5rem;
      }

      .btn,
      .google-btn {
        font-size: 1.1rem;
        padding: 1rem 0;
      }
    }
  </style>
</head>
<body>
  <div class="container">
    <h2>Sign in</h2>
    <p>Start managing your projects</p>

    <?php if (!empty($error_message)): ?>
      <div class="message error-message"><?php echo htmlspecialchars($error_message); ?></div>
    <?php endif; ?>

    <!-- Google Sign-In Button -->
    <a href="<?php echo getGoogleAuthUrl(); ?>" class="google-btn">
      <div class="google-icon"></div>
      Continue with Google
    </a>

    <div class="divider">
      <span>or</span>
    </div>

    <form id="loginForm" action="LOGIN.php" method="POST" novalidate>
      <div class="form-group">
        <input type="text" id="login" name="username" placeholder="Username" required autocomplete="username" value="<?php echo isset($_POST['username']) ? htmlspecialchars($_POST['username']) : ''; ?>" />
        <i class="fa fa-user fa-icon"></i>
      </div>
      <div class="form-group">
        <input type="password" id="loginPassword" name="password" placeholder="Password" required autocomplete="current-password" />
        <i class="fa fa-lock fa-icon"></i>
      </div>
      <div class="options">
        <label><input type="checkbox" id="remember" name="remember" /> Remember me</label>
        <a href="SIGNUP.php">Create Account</a>
      </div>
      <button type="submit" class="btn">Login</button>
    </form>
  </div>

  <div class="footer-wave"> </div>

  <script>
    const loginForm = document.getElementById('loginForm');
    loginForm.addEventListener('submit', function (e) {
      const user = document.getElementById('login').value.trim();
      const pass = document.getElementById('loginPassword').value.trim();

      if (!user || !pass) {
        e.preventDefault();
        alert("Please fill in all fields.");
      }
    });
  </script>
</body>
</html>