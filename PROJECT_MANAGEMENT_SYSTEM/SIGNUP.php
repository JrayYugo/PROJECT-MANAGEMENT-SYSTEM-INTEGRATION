<?php
session_start();

if (isset($_SESSION['logged_in']) && $_SESSION['logged_in'] === true) {
    header("Location: dash.php");
    exit();
}

error_reporting(E_ALL);
ini_set('display_errors', 1);

$error_message = '';
$success_message = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $conn = new mysqli('localhost', 'root', '', 'promanage');

    if ($conn->connect_error) {
        $error_message = "Connection failed: " . $conn->connect_error;
    } else {
        if (isset($_POST['name'], $_POST['username'], $_POST['password'])) {
            $name = trim($_POST['name']);
            $username = trim($_POST['username']);
            $password = password_hash($_POST['password'], PASSWORD_DEFAULT);

            if (empty($name) || empty($username) || empty($_POST['password'])) {
                $error_message = "Name, username and password are required.";
            } elseif (!preg_match('/^[a-zA-Z\s]{2,20}$/', $name)) {
                $error_message = "Name must be 2-20 characters and contain only letters and spaces.";
            } elseif (!preg_match('/^[a-zA-Z0-9_]{5,10}$/', $username)) {
                $error_message = "Username must be 5-10 characters and contain only letters, numbers, and underscores.";
            } elseif (!preg_match('/^(?=.*[a-z])(?=.*[A-Z])(?=.*\d)(?=.*[@$!%*?&])[A-Za-z\d@$!%*?&]{8,20}$/', $_POST['password'])) {
                $error_message = "Password must be 8-20 characters with uppercase, lowercase, number, and special character.";
            } else {
                $check_stmt = $conn->prepare("SELECT id FROM users WHERE username = ?");
                $check_stmt->bind_param("s", $username);
                $check_stmt->execute();
                $check_result = $check_stmt->get_result();

                if ($check_result->num_rows > 0) {
                    $error_message = "Username already exists. Please choose a different username.";
                } else {
                    // Insert user with name also populating first_name field
                    $stmt = $conn->prepare("INSERT INTO users (name, username, password, first_name) VALUES (?, ?, ?, ?)");

                    if ($stmt === false) {
                        $error_message = "Prepare failed: " . $conn->error;
                    } else {
                        $stmt->bind_param("ssss", $name, $username, $password, $name);

                        if ($stmt->execute()) {
                            $success_message = "Account created successfully! Redirecting to login...";
                            header("refresh:2;url=LOGIN.php");
                        } else {
                            $error_message = "Error: " . $stmt->error;
                        }

                        $stmt->close();
                    }
                }
                $check_stmt->close();
            }
        } else {
            $error_message = "All required fields must be filled.";
        }
        $conn->close();
    }
}
?>
<!doctype html>
<html lang="en">
 <head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1" />
  <title>Sign Up</title>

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
      padding: 1.5rem 2rem 2rem; /* Reduced vertical padding */
      border-radius: 20px;
      box-shadow: 0 12px 30px rgba(0, 0, 0, 0.12);
      text-align: center;
      z-index: 1;
    }

    h2 {
      font-size: 2rem;  /* Smaller heading */
      font-weight: 600;
      margin-bottom: 0.4rem;
      color: #0f3d3e;
    }

    p {
      color: #53636d;
      margin-bottom: 1.5rem; /* Reduced bottom margin */
      font-size: 1rem; /* Smaller paragraph */
      font-weight: 500;
    }

    .form-group {
      position: relative;
      margin-bottom: 1.5rem;
      text-align: left;
    }

    input[type="text"],
    input[type="password"] {
      width: 100%;
      padding: 0.6rem 3rem 0.6rem 1.25rem; /* Smaller vertical padding */
      border: 2px solid #d2e6df;
      border-radius: 15px;
      background-color: #e6f7f1;
      color: #0f3d3e;
      font-size: 1rem; /* Smaller font size */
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

    /* Icon inside input */
    .form-group .fa-icon {
      position: absolute;
      right: 1rem;
      top: 50%;
      transform: translateY(-50%);
      color: #92b8af;
      font-size: 1.2rem;
      pointer-events: none;
      transition: all 0.3s ease;
      z-index: 2;
    }

    .form-group.has-error .fa-user {
      transform: translateY(-100%);
    }

    .form-group.has-error .fa-user-circle {
      transform: translateY(-100%);
    }

    .form-group.has-error #password + .fa-lock {
      transform: translateY(-155%);
    }

    .form-group.has-error #confirmPassword + .fa-lock {
      transform: translateY(-135%);
    }

 
    input:focus + .fa-icon {
      color: #35d3a3;
    }

    .field-error {
      color: #e04f5f;
      font-size: 0.8rem;
      margin-top: 0.25rem;
      display: block;
      position: relative;
      z-index: 1;
    }

    .btn {
      background: linear-gradient(135deg, #27c5a0, #14bb84);
      color: white;
      border: none;
      padding: 0.8rem 0; /* Smaller button height */
      font-size: 1rem; /* Smaller font */
      width: 100%;
      border-radius: 15px;
      cursor: pointer;
      transition: background 0.4s ease, box-shadow 0.3s ease, transform 0.2s ease;
      font-weight: 600;
      box-shadow: 0 5px 15px #14bb8433;
    }

    .btn:hover {
      background: linear-gradient(135deg, #14bb84, #0f8862);
      box-shadow: 0 8px 20px #14bb8455;
      transform: translateY(-3px);
    }
    .error {
      color: #e04f5f;
      font-size: 0.9rem;
      margin-top: 0.35rem;
      display: none;
      font-weight: 600;
    }

    /* Red border on error */
    input.error-input {
      border-color: #e04f5f !important;
      background-color: #fdecec !important;
      box-shadow: 0 0 8px #e04f5f88 !important;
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

    /* Link for existing users */
    .existing-account {
      margin-top: 1.75rem;
      font-size: 0.95rem;
      color: #53636d;
      font-weight: 500;
    }

    .existing-account a {
      color: #35d3a3;
      text-decoration: none;
      font-weight: 600;
      transition: color 0.3s ease;
    }

    .existing-account a:hover {
      color: #14bb84;
      text-decoration: underline;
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

    .success-message {
      background-color: #d4edda;
      color: #155724;
      border: 1px solid #c3e6cb;
    }

    @media (min-width: 768px) {
      .container {
        max-width: 480px;
        padding: 2rem 2.5rem 2.5rem; /* Adjusted for larger screens */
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

      .btn {
        font-size: 1.1rem;
        padding: 1rem 0;
      }

      .error {
        font-size: 1rem;
      }
    }
  </style>
 </head>
 <body>
  <div class="container">
   <h2>Sign Up</h2>
   <p>Create Your Account!</p>

   <?php if (!empty($error_message)): ?>
     <div class="message error-message"><?php echo htmlspecialchars($error_message); ?></div>
   <?php endif; ?>

   <?php if (!empty($success_message)): ?>
     <div class="message success-message"><?php echo htmlspecialchars($success_message); ?></div>
   <?php endif; ?>

   <form id="signupForm" action="SIGNUP.php" method="POST" novalidate>
     <div class="form-group">
       <input type="text" id="name" name="name" placeholder="Name" required autocomplete="name" pattern="[a-zA-Z\s]{2,20}" title="Name must be 2-20 characters and contain only letters and spaces" maxlength="20" value="<?php echo isset($_POST['name']) ? htmlspecialchars($_POST['name']) : ''; ?>" />
       <i class="fa fa-user fa-icon"></i>
     </div>
     <div class="form-group">
       <input type="text" id="username" name="username" placeholder="Username" required autocomplete="username" pattern="[a-zA-Z0-9_]{5,10}" title="Username must be 5-10 characters and contain only letters, numbers, and underscores" maxlength="10" value="<?php echo isset($_POST['username']) ? htmlspecialchars($_POST['username']) : ''; ?>" />
       <i class="fa fa-user-circle fa-icon"></i>
     </div>
     <div class="form-group">
       <input type="password" id="password" name="password" placeholder="Password" required autocomplete="new-password" pattern="(?=.*[a-z])(?=.*[A-Z])(?=.*\d)(?=.*[@$!%*?&])[A-Za-z\d@$!%*?&]{8,20}" title="Password must be 8-20 characters with uppercase, lowercase, number, and special character" maxlength="20" />
       <i class="fa fa-lock fa-icon"></i>
     </div>
     <div class="form-group">
       <input type="password" id="confirmPassword" placeholder="Confirm Password" required autocomplete="new-password" maxlength="20" />
       <i class="fa fa-lock fa-icon"></i>
       <div id="passwordError" class="error">Passwords do not match</div>
     </div>
     <button type="submit" class="btn">Create</button>
   </form>

   <div class="existing-account">
     Already have an account? <a href="LOGIN.php">Log in</a>
   </div>
  </div>

  <div class="footer-wave"></div>

  <script>
    const form = document.getElementById('signupForm');
    const nameField = document.getElementById('name');
    const usernameField = document.getElementById('username');
    const password = document.getElementById('password');
    const confirmPassword = document.getElementById('confirmPassword');
    const error = document.getElementById('passwordError');

    const nameRegex = /^[a-zA-Z\s]{2,20}$/;
    const usernameRegex = /^[a-zA-Z0-9_]{5,10}$/;
    const passwordRegex = /^(?=.*[a-z])(?=.*[A-Z])(?=.*\d)(?=.*[@$!%*?&])[A-Za-z\d@$!%*?&]{8,20}$/;

    function validateField(field, regex, errorMsg) {
      const isValid = regex.test(field.value);
      const formGroup = field.parentNode;

      if (!isValid && field.value.length > 0) {
        field.classList.add('error-input');
        formGroup.classList.add('has-error');
        showFieldError(field, errorMsg);
      } else {
        field.classList.remove('error-input');
        formGroup.classList.remove('has-error');
        hideFieldError(field);
      }
      return isValid;
    }

    function validateName(field) {
      const value = field.value;
      const formGroup = field.parentNode;
      let errors = [];

      if (value.length > 0) {
        if (value.length < 2) errors.push('at least 2 characters');
        if (value.length > 20) errors.push('maximum 20 characters');
        if (!/^[a-zA-Z\s]*$/.test(value)) errors.push('only letters and spaces');

        if (errors.length > 0) {
          field.classList.add('error-input');
          formGroup.classList.add('has-error');
          showFieldError(field, 'Name needs: ' + errors.join(', '));
          return false;
        }
      }

      field.classList.remove('error-input');
      formGroup.classList.remove('has-error');
      hideFieldError(field);
      return true;
    }

    function validateUsername(field) {
      const value = field.value;
      const formGroup = field.parentNode;
      let errors = [];

      if (value.length > 0) {
        if (value.length < 5) errors.push('at least 5 characters');
        if (value.length > 10) errors.push('maximum 10 characters');
        if (!/^[a-zA-Z0-9_]*$/.test(value)) errors.push('only letters, numbers, underscore');

        if (errors.length > 0) {
          field.classList.add('error-input');
          formGroup.classList.add('has-error');
          showFieldError(field, 'Username needs: ' + errors.join(', '));
          return false;
        }
      }

      field.classList.remove('error-input');
      formGroup.classList.remove('has-error');
      hideFieldError(field);
      return true;
    }

    function validatePassword(field) {
      const value = field.value;
      const formGroup = field.parentNode;
      let missing = [];

      if (value.length > 0) {
        if (value.length < 8) missing.push('at least 8 characters');
        if (value.length > 20) missing.push('maximum 20 characters');
        if (!/[a-z]/.test(value)) missing.push('lowercase letter');
        if (!/[A-Z]/.test(value)) missing.push('uppercase letter');
        if (!/\d/.test(value)) missing.push('number');
        if (!/[@$!%*?&]/.test(value)) missing.push('special character');

        if (missing.length > 0) {
          field.classList.add('error-input');
          formGroup.classList.add('has-error');
          showFieldError(field, 'Password needs: ' + missing.join(', '));
          return false;
        }
      }

      field.classList.remove('error-input');
      formGroup.classList.remove('has-error');
      hideFieldError(field);
      return true;
    }

    function showFieldError(field, message) {
      let errorDiv = field.parentNode.querySelector('.field-error');
      if (!errorDiv) {
        errorDiv = document.createElement('div');
        errorDiv.className = 'field-error';
        field.parentNode.appendChild(errorDiv);
      }
      errorDiv.textContent = message;
    }

    function hideFieldError(field) {
      const errorDiv = field.parentNode.querySelector('.field-error');
      if (errorDiv) {
        errorDiv.remove();
      }
    }

    nameField.addEventListener('input', () => {
      validateName(nameField);
    });

    usernameField.addEventListener('input', () => {
      validateUsername(usernameField);
    });

    password.addEventListener('input', () => {
      validatePassword(password);
    });

    form.addEventListener('submit', function (e) {
      const nameValid = validateName(nameField);
      const usernameValid = validateUsername(usernameField);
      const passwordValid = validatePassword(password);

      if (password.value !== confirmPassword.value) {
        error.style.display = 'block';
        confirmPassword.classList.add('error-input');
        confirmPassword.parentNode.classList.add('has-error');
        e.preventDefault();
        return;
      } else {
        error.style.display = 'none';
        confirmPassword.classList.remove('error-input');
        confirmPassword.parentNode.classList.remove('has-error');
      }

      if (!nameValid || !usernameValid || !passwordValid) {
        e.preventDefault();
      }
    });

    confirmPassword.addEventListener('input', () => {
      if (confirmPassword.value === password.value) {
        error.style.display = 'none';
        confirmPassword.classList.remove('error-input');
        confirmPassword.parentNode.classList.remove('has-error');
      } else if (confirmPassword.value.length > 0) {
        error.style.display = 'block';
        confirmPassword.classList.add('error-input');
        confirmPassword.parentNode.classList.add('has-error');
      }
    });

    // Auto-redirect script for success message
    <?php if (!empty($success_message)): ?>
    setTimeout(function() {
      window.location.href = 'LOGIN.php';
    }, 2000);
    <?php endif; ?>
  </script>
 </body>
</html>
