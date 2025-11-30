<?php
session_start();

// Redirect if logged in
if (isset($_SESSION['user_role'])) {
    header("Location: dashboard.php");
    exit();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>AUXIN | Intelligent Equipment Reservation System</title>
<link rel="stylesheet" href="css/style.css">
<style>
    /* --- AUXIN Landing Page Style --- */
    :root {
        --primary-color: #00ffcc; /* Teal accent */
        --dark-bg1: #001f1f;
        --dark-bg2: #004d4d;
        --text-light: #fff;
        --text-medium: #cfcfcf;
        --text-dark: #000;
        --header-height: 70px; /* --- NEW: Define header height --- */
    }

    body {
        margin: 0;
        padding: 0;
        font-family: 'Poppins', sans-serif;
        background: linear-gradient(135deg, var(--dark-bg1), var(--dark-bg2));
        color: var(--text-light);
        overflow-x: hidden;
        padding-top: var(--header-height); /* --- NEW: Prevent header overlap --- */
    }

    header {
        display: flex;
        justify-content: space-between;
        align-items: center;
        padding: 1rem 3rem; /* --- MODIFIED: Use rem --- */
        background: rgba(0, 0, 0, 0.3);
        backdrop-filter: blur(8px);
        position: fixed;
        top: 0;
        left: 0;
        width: 100%;
        z-index: 1000;
        border-bottom: 1px solid rgba(255, 255, 255, 0.1);
        height: var(--header-height); /* --- NEW --- */
        transition: padding 0.3s ease; /* --- NEW --- */
    }

    header h1 {
        font-size: 1.8rem;
        color: var(--primary-color);
        letter-spacing: 1px;
    }

    /* --- MODIFIED: Navigation styles for mobile --- */
    nav {
        display: flex; /* Default for desktop */
    }
    nav a {
        color: var(--text-light);
        text-decoration: none;
        margin: 0 1.2rem;
        font-weight: 500;
        transition: color 0.3s;
    }
    nav a:hover, nav a:focus { /* --- MODIFIED: Added focus style --- */
        color: var(--primary-color);
        outline: none; /* --- NEW: Remove default focus outline if styling focus --- */
    }

    /* --- NEW: Hamburger Menu Button --- */
    .menu-toggle {
        display: none; /* Hidden on desktop */
        background: none;
        border: none;
        color: var(--primary-color);
        font-size: 2rem;
        cursor: pointer;
        z-index: 1001; /* Above nav */
    }


    /* Hero Section */
    .hero {
        min-height: calc(100vh - var(--header-height)); /* --- MODIFIED: Adjust height considering header --- */
        display: flex;
        flex-direction: column;
        justify-content: center;
        align-items: center;
        text-align: center;
        padding: 4rem 2rem 2rem 2rem; /* --- MODIFIED: Add more top padding --- */
        background: linear-gradient(135deg, var(--dark-bg1), var(--dark-bg2)); /* Redundant? Body has it */
    }

    .hero h2 {
        font-size: 2.8rem;
        margin-bottom: 1rem;
        color: var(--primary-color);
        letter-spacing: 1px;
    }

    .hero p {
        max-width: 600px;
        color: var(--text-medium);
        font-size: 1.1rem;
        margin-bottom: 2rem;
        line-height: 1.6; /* --- NEW: Improve readability --- */
    }

    .hero-buttons {
        display: flex;
        gap: 1rem;
        flex-wrap: wrap; /* --- NEW: Allow buttons to wrap --- */
        justify-content: center; /* --- NEW: Center buttons when wrapped --- */
    }

    .btn {
        padding: 12px 24px;
        border-radius: 8px;
        border: none;
        font-weight: 600;
        cursor: pointer;
        font-size: 1rem;
        text-decoration: none; /* --- NEW: Ensure links styled as buttons look right --- */
        display: inline-block; /* --- NEW: Ensure links styled as buttons behave --- */
        transition: transform 0.3s, background 0.3s, color 0.3s, border-color 0.3s; /* --- MODIFIED: Added transitions --- */
    }
     /* --- NEW: Add focus styles mirroring hover --- */
    .btn:focus {
        outline: 2px solid var(--primary-color);
        outline-offset: 2px;
    }

    .btn-primary {
        background: linear-gradient(90deg, var(--primary-color), #00b894);
        color: var(--text-dark);
    }
    .btn-primary:hover, .btn-primary:focus {
        background: linear-gradient(90deg, #00b894, var(--primary-color));
        transform: scale(1.05);
    }

    .btn-outline {
        background: transparent;
        border: 2px solid var(--primary-color);
        color: var(--primary-color);
    }
    .btn-outline:hover, .btn-outline:focus {
        background: var(--primary-color);
        color: var(--text-dark);
        transform: scale(1.05);
    }

    /* Features Section */
    section.features {
        padding: 5rem 2rem;
        text-align: center;
        background: rgba(255, 255, 255, 0.03);
    }

    section.features h3 {
        font-size: 2rem;
        color: var(--primary-color);
        margin-bottom: 3rem; /* --- MODIFIED: Increased margin --- */
    }

    .feature-grid {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(280px, 1fr)); /* --- MODIFIED: Slightly larger min size --- */
        gap: 2rem;
        max-width: 1100px; /* --- MODIFIED: Wider grid allowed --- */
        margin: 0 auto;
    }

    .feature {
        background: rgba(255, 255, 255, 0.05);
        border-radius: 12px;
        padding: 2rem 1.5rem; /* --- MODIFIED: Adjusted padding --- */
        box-shadow: 0 4px 15px rgba(0, 255, 204, 0.05); /* --- MODIFIED: Softer shadow --- */
        transition: transform 0.3s, box-shadow 0.3s;
        text-align: left; /* --- NEW: Align text left within feature --- */
    }

    .feature:hover {
        transform: translateY(-5px);
        box-shadow: 0 8px 25px rgba(0, 255, 204, 0.1); /* --- MODIFIED: Softer hover shadow --- */
    }

    .feature h4 {
        color: var(--primary-color);
        margin-bottom: 1rem;
        font-size: 1.2rem; /* --- NEW --- */
    }

    .feature p {
        color: var(--text-medium);
        font-size: 0.95rem;
        line-height: 1.6; /* --- NEW --- */
    }

    /* Footer */
    footer {
        text-align: center;
        padding: 2rem;
        background: rgba(0, 0, 0, 0.3);
        color: #aaa;
        font-size: 0.9rem;
        margin-top: auto; /* --- NEW: Helps push footer down in flex body --- */
    }

    /* --- RESPONSIVE STYLES --- */

    /* Tablets and Larger Phones */
    @media (max-width: 992px) {
        header {
            padding: 1rem 2rem; /* --- MODIFIED --- */
        }
        nav a {
            margin: 0 0.8rem; /* --- MODIFIED --- */
        }
        .hero h2 {
            font-size: 2.5rem; /* --- MODIFIED --- */
        }
        .hero p {
            font-size: 1rem; /* --- MODIFIED --- */
        }
        section.features {
            padding: 4rem 1.5rem; /* --- MODIFIED --- */
        }
        .feature-grid {
             gap: 1.5rem; /* --- MODIFIED --- */
        }
    }

    /* Smaller Tablets and Phones */
    @media (max-width: 768px) {
        :root {
            --header-height: 60px; /* --- NEW: Smaller header on mobile --- */
        }
        header {
            padding: 0.8rem 1rem; /* --- MODIFIED --- */
             /* Remove justify-content to allow toggle on left */
             justify-content: flex-end; /* Push nav/logo to right */
             position: relative; /* Needed for absolute positioning of nav */
        }
        header h1 {
            font-size: 1.5rem; /* --- MODIFIED --- */
             position: absolute; /* Center the logo */
             left: 50%;
             transform: translateX(-50%);
             top: 50%;
             transform: translateY(-50%) translateX(-50%);
        }

        .menu-toggle {
            display: block; /* Show hamburger */
             order: -1; /* Place hamburger button first */
             margin-right: auto; /* Push logo/nav away */
        }
        nav {
            /* --- NEW: Mobile Nav Styling --- */
            display: none; /* Hide nav by default */
            flex-direction: column;
            position: absolute;
            top: var(--header-height); /* Position below header */
            left: 0;
            width: 100%;
            background: rgba(0, 0, 0, 0.8); /* Dark background for dropdown */
            backdrop-filter: blur(5px);
            padding: 1rem 0;
            border-top: 1px solid rgba(255, 255, 255, 0.1);
        }
        nav.active { /* --- NEW: Class added by JS to show menu --- */
            display: flex;
        }
        nav a {
            margin: 0; /* Remove horizontal margin */
            padding: 0.8rem 1.5rem; /* Add padding for touch targets */
            text-align: center;
            border-bottom: 1px solid rgba(255, 255, 255, 0.05); /* Separator lines */
        }
         nav a:last-child {
             border-bottom: none;
         }

        .hero {
            min-height: calc(100vh - var(--header-height));
            padding: 5rem 1rem 2rem 1rem; /* --- MODIFIED --- */
        }
        .hero h2 {
            font-size: 2rem; /* --- MODIFIED --- */
        }
        .hero p {
            font-size: 0.95rem; /* --- MODIFIED --- */
        }
         .hero-buttons {
             flex-direction: column; /* Stack buttons vertically */
             width: 100%;
             max-width: 300px; /* Limit button width */
             gap: 0.8rem;
         }
         .btn {
             width: 100%; /* Make buttons full width in column */
         }

        section.features {
            padding: 3rem 1rem; /* --- MODIFIED --- */
        }
        section.features h3 {
            font-size: 1.8rem; /* --- MODIFIED --- */
        }
        .feature-grid {
            grid-template-columns: 1fr; /* Stack features */
        }
        .feature {
             text-align: center; /* Center text in stacked features */
        }
    }
</style>
</head>
<body>
    <header>
        <h1>AUXIN</h1>
        <nav>
            <a href="#features">Features</a>
            <a href="login.php">Login</a>
            <a href="signup.php">Sign Up</a>
        </nav>
    </header>

    <section class="hero">
        <h2>Smarter Equipment Reservation, Simplified.</h2>
        <p>Empowering laboratories and institutions with an intelligent, real-time reservation system for equipment management and monitoring.</p>
        <div class="hero-buttons">
            <a href="signup.php" class="btn btn-primary">Get Started</a>
            <a href="login.php" class="btn btn-outline">Login</a>
        </div>
    </section>

    <section id="features" class="features">
        <h3>Why Choose AUXIN?</h3>
        <div class="feature-grid">
            <div class="feature">
                <h4>🔒 Secure Access</h4>
                <p>Role-based authentication ensures safe and private access for admins and users.</p>
            </div>
            <div class="feature">
                <h4>⚙️ Smart Reservation</h4>
                <p>Reserve lab equipment with ease and avoid scheduling conflicts with our optimized system.</p>
            </div>
            <div class="feature">
                <h4>📊 Real-time Dashboard</h4>
                <p>Monitor equipment usage, availability, and statistics through a clean and interactive dashboard.</p>
            </div>
            <div class="feature">
                <h4>💡 Modern Interface</h4>
                <p>Experience a seamless, intuitive, and visually stunning UI built for productivity.</p>
            </div>
        </div>
    </section>

    <footer>
        <p>© <?php echo date('Y'); ?> AUXIN. All Rights Reserved.</p>
    </footer>
</body>
</html>
