
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>OMMI's QUIZ</title>  <!-- Changed -->
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            color: white;
        }
        .container {
            max-width: 1200px;
            margin: 0 auto;
            padding: 0 20px;
        }
        nav {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 30px 0;
        }
        .logo {
            font-size: 2rem;
            font-weight: bold;
            display: flex;
            align-items: center;
            gap: 10px;
        }
        .nav-buttons {
            display: flex;
            gap: 15px;
        }
        .btn {
            padding: 12px 30px;
            border-radius: 50px;
            text-decoration: none;
            font-weight: 600;
            transition: all 0.3s;
            border: none;
            cursor: pointer;
        }
        .btn-outline {
            border: 2px solid white;
            color: white;
            background: transparent;
        }
        .btn-primary {
            background: white;
            color: #667eea;
        }
        .btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 10px 20px rgba(0,0,0,0.2);
        }
        .hero {
            display: flex;
            align-items: center;
            justify-content: center;
            min-height: 80vh;
            text-align: center;
        }
        .hero-content h1 {
            font-size: 3.5rem;
            margin-bottom: 20px;
        }
        .hero-content p {
            font-size: 1.2rem;
            margin-bottom: 30px;
            opacity: 0.9;
        }
        .btn-lg {
            padding: 15px 40px;
            font-size: 1.1rem;
        }
    </style>
</head>
<body>
    <div class="container">
        <nav>
            <div class="logo">
                <i class="fas fa-brain"></i>
                OMMI's QUIZ  <!-- Changed -->
            </div>
            <div class="nav-buttons">
                <?php if(isset($_SESSION['admin_id'])): ?>
                    <div style="background: rgba(255,255,255,0.1); padding: 10px 20px; border-radius: 50px;">
                        <span>Admin</span>
                        <a href="admin/dashboard.php" style="background: #3498db; color: white; padding: 8px 20px; border-radius: 50px; text-decoration: none; margin-left: 10px;">Dashboard</a>
                        <a href="admin/logout.php" style="background: #e74c3c; color: white; padding: 8px 20px; border-radius: 50px; text-decoration: none; margin-left: 10px;">Logout</a>
                    </div>
                <?php elseif(isset($_SESSION['user_id'])): ?>
                    <div style="background: rgba(255,255,255,0.1); padding: 10px 20px; border-radius: 50px;">
                        <span>Welcome</span>
                        <a href="user/dashboard.php" style="background: #3498db; color: white; padding: 8px 20px; border-radius: 50px; text-decoration: none; margin-left: 10px;">Dashboard</a>
                        <a href="user/logout.php" style="background: #e74c3c; color: white; padding: 8px 20px; border-radius: 50px; text-decoration: none; margin-left: 10px;">Logout</a>
                    </div>
                <?php else: ?>
                    <a href="user/login.php" class="btn btn-outline">Login</a>
                    <a href="user/register.php" class="btn btn-primary">Sign Up</a>
                <?php endif; ?>
            </div>
        </nav>

        <div class="hero">
            <div class="hero-content">
                <h1>Test Your Knowledge with OMMI's QUIZ</h1>  <!-- Changed -->
                <p>Challenge yourself with our interactive quizzes on History, Fun Fundamentals, and more!</p>
                <?php if(!isset($_SESSION['admin_id']) && !isset($_SESSION['user_id'])): ?>
                <a href="user/register.php" class="btn btn-primary btn-lg">Get Started Free</a>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</body>
</html>