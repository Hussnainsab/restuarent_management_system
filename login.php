<?php

session_start();

include 'includes/db_connect.php';
include 'includes/cors_handler.php';

$error = '';



if ($_SERVER['REQUEST_METHOD'] == 'POST') {

    $username = $_POST['username'];

    $password = $_POST['password'];



    if (empty($username) || empty($password)) {

        $error = 'Please fill in all fields.';

    } else {

        $stmt = $pdo->prepare("SELECT * FROM users WHERE username = :username");

        $stmt->execute(['username' => $username]);

        $user = $stmt->fetch();



        if ($user && password_verify($password, $user['password'])) {

            $_SESSION['user_id'] = $user['id'];

            $_SESSION['username'] = $user['username'];

            $_SESSION['full_name'] = $user['full_name'];

            $_SESSION['role'] = $user['role'];

            // Check if this is an API request
            if (isset($_SERVER['HTTP_ACCEPT']) && strpos($_SERVER['HTTP_ACCEPT'], 'application/json') !== false) {
                header('Content-Type: application/json');
                echo json_encode([
                    'success' => true,
                    'message' => 'Login successful',
                    'user' => [
                        'id' => $user['id'],
                        'username' => $user['username'],
                        'full_name' => $user['full_name'],
                        'role' => $user['role']
                    ]
                ]);
                exit();
            }

            header('Location: index.php');

            exit();

        } else {

            $error = 'Invalid username or password.';

        }

    }

    // Return JSON response for API requests
    if (isset($_SERVER['HTTP_ACCEPT']) && strpos($_SERVER['HTTP_ACCEPT'], 'application/json') !== false) {
        header('Content-Type: application/json');
        if ($error) {
            echo json_encode([
                'success' => false,
                'message' => $error
            ]);
        }
        exit();
    }

}

?>

<!DOCTYPE html>

<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Login | ALAM RMS</title>

    <link rel="stylesheet" href="assets/css/style.css">

    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">

    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@300;400;500;600;700&display=swap" rel="stylesheet">

    <style>

        body {

            display: flex;

            align-items: center;

            justify-content: center;

            background: linear-gradient(135deg, #1a1c23 0%, #121418 100%);

        }

        .login-card {

            background: rgba(37, 40, 54, 0.8);

            backdrop-filter: blur(20px);

            padding: 40px;

            border-radius: 24px;

            width: 100%;

            max-width: 400px;

            border: 1px solid rgba(255, 255, 255, 0.05);

            box-shadow: 0 25px 50px rgba(0,0,0,0.5);

        }

        .login-header {

            text-align: center;

            margin-bottom: 30px;

        }

        .login-header i {

            font-size: 48px;

            color: var(--accent);

            margin-bottom: 15px;

        }

        .login-header h1 {

            font-size: 24px;

            font-weight: 700;

        }

        .form-group {

            margin-bottom: 20px;

        }

        .form-group label {

            display: block;

            margin-bottom: 8px;

            color: var(--text-muted);

            font-size: 14px;

        }

        .form-group input {

            width: 100%;

            padding: 14px;

            background: rgba(255, 255, 255, 0.05);

            border: 1px solid var(--border-color);

            border-radius: 12px;

            color: #fff;

            outline: none;

            transition: all 0.3s;

        }

        .form-group input:focus {

            border-color: var(--accent);

            background: rgba(255, 255, 255, 0.1);

        }

        .error-msg {

            background: rgba(234, 124, 105, 0.1);

            color: var(--red);

            padding: 10px;

            border-radius: 8px;

            margin-bottom: 20px;

            font-size: 14px;

            text-align: center;

            border: 1px solid rgba(234, 124, 105, 0.2);

        }

        .login-btn {

            width: 100%;

            padding: 16px;

            background: var(--accent);

            color: #fff;

            border: none;

            border-radius: 12px;

            font-size: 16px;

            font-weight: 600;

            cursor: pointer;

            box-shadow: 0 10px 20px rgba(0, 209, 178, 0.2);

            transition: all 0.3s;

        }

        .login-btn:hover {

            transform: translateY(-2px);

            box-shadow: 0 15px 30px rgba(0, 209, 178, 0.3);

        }

    </style>

</head>

<body>

    <div class="login-card">

        <div class="login-header">

            <i class="fas fa-chart-bar"></i>

            <h1>Alam Cafe Login</h1>

            <p style="color: var(--text-muted); font-size: 14px;">Please enter your credentials</p>

        </div>



        <?php if ($error): ?>

            <div class="error-msg"><?php echo $error; ?></div>

        <?php endif; ?>



        <form action="" method="POST">

            <div class="form-group">

                <label>Username</label>

                <input type="text" name="username" placeholder="Enter username" required autofocus>

            </div>

            <div class="form-group">

                <label>Password</label>

                <input type="password" name="password" placeholder="Enter password" required>

            </div>

            <button type="submit" class="login-btn">Sign In</button>

        </form>

    </div>

</body>

</html>

