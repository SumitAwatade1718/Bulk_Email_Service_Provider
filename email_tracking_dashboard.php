<?php
// ============================
// CSV Export functionality - MUST be at the very top
// ============================
require 'config.php';

if (isset($_GET['export']) && isset($_GET['fmt']) && strtolower($_GET['fmt']) === 'csv') {
    $filter = strtolower(trim($_GET['export'])); // all | sent | failed | all_failed
    if (!in_array($filter, ['all', 'sent', 'failed', 'all_failed'], true)) {
        $filter = 'all';
    }

    header('Content-Type: text/csv; charset=utf-8');
    $fileBase = 'email_log_' . $filter . '_' . date('Ymd_His') . '.csv';
    header('Content-Disposition: attachment; filename="' . $fileBase . '"');
    $out = fopen('php://output', 'w');

    // Get email log data
    $query = "SELECT email, date_sent, status FROM email_log ORDER BY date_sent DESC";
    $statement = $pdo->prepare($query);
    $statement->execute();
    $emails = $statement->fetchAll();

    $writeSection = function ($title, $rows) use ($out) {
        if ($title !== null) {
            fputcsv($out, [$title]);
        }
        fputcsv($out, ['Email', 'Date Sent', 'Status']);
        foreach ($rows as $r) {
            fputcsv($out, [
                (string)$r['email'],
                (string)$r['date_sent'],
                isset($r['status']) ? ucfirst((string)$r['status']) : ''
            ]);
        }
    };

    if ($filter === 'all_failed') {
        $allRows = $emails;
        $failedRows = array_values(array_filter($emails, function ($e) { return strtolower($e['status']) === 'failed'; }));
        $writeSection('All', $allRows);
        fputcsv($out, []); // blank line
        $writeSection('Failed', $failedRows);
    } else {
        $data = $emails;
        if ($filter === 'sent') {
            $data = array_values(array_filter($emails, function ($e) { return strtolower($e['status']) === 'sent'; }));
        } elseif ($filter === 'failed') {
            $data = array_values(array_filter($emails, function ($e) { return strtolower($e['status']) === 'failed'; }));
        }
        $writeSection(null, $data);
    }

    fclose($out);
    exit;
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <link rel="icon" href="https://cdn-icons-png.flaticon.com/512/281/281769.png" type="image/x-icon">
    <title>Email Tracking Dashboard</title>
    <link href="https://fonts.googleapis.com/icon?family=Material+Icons" rel="stylesheet">
    <meta content="width=device-width, initial-scale=1.0" name="viewport">
    <meta content="email, marketing, bulk email" name="keywords">
    <meta content="Professional bulk email marketing services" name="description">

    <!-- Favicon -->
    <link href="img/favicon.ico" rel="icon">

    <!-- Google Web Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;600&family=Roboto:wght@500;700&display=swap"
        rel="stylesheet">

    <!-- Icon Font Stylesheet -->
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.10.0/css/all.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.4.1/font/bootstrap-icons.css" rel="stylesheet">

    <!-- Libraries Stylesheet -->
    <link href="https://cdnjs.cloudflare.com/ajax/libs/animate.css/4.1.1/animate.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/OwlCarousel2/2.3.4/assets/owl.carousel.min.css" rel="stylesheet">
    <link
        href="https://cdnjs.cloudflare.com/ajax/libs/tempusdominus-bootstrap-4/5.1.2/css/tempusdominus-bootstrap-4.min.css"
        rel="stylesheet" />

    <!-- Customized Bootstrap Stylesheet -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.0.2/dist/css/bootstrap.min.css" rel="stylesheet">

    <style>
        :root {
            --primary: #218838;
            --secondary: #2b9242;
            --light: #f8f9fa;
            --dark: #212529;
        }
        
        /* Ensures the form container is centered */
        .login-section {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0, 0, 0, 0.7);
            z-index: 9999;
            /* Center the form */
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 20px;
            /* Prevents form from touching edges on small screens */
            overflow-y: auto;
            /* Allows scrolling if needed */
        }
        
        /* Styles for both login and registration forms */
        .login-form-container {
            background: white;
            border-radius: 15px;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.2);
            padding: 3rem;
            width: 100%;
            max-width: 450px;
            animation: fadeInDown 0.5s;
            z-index: 10000;
            margin: auto;
            /* Ensures centering */
        }

        .fw-medium {
            font-weight: 600 !important;
        }

        .back-to-top {
            position: fixed;
            display: none;
            right: 45px;
            bottom: 45px;
            z-index: 99;
        }

        /*** Spinner ***/
        #spinner {
            opacity: 0;
            visibility: hidden;
            transition: opacity .5s ease-out, visibility 0s linear .5s;
            z-index: 99999;
        }

        #spinner.show {
            transition: opacity .5s ease-out, visibility 0s linear 0s;
            visibility: visible;
            opacity: 1;
        }

        /*** Button ***/
        .btn {
            font-weight: 600;
            transition: .5s;
        }

        .btn.btn-primary,
        .btn.btn-secondary {
            color: #FFFFFF;
        }

        .btn-square {
            width: 38px;
            height: 38px;
        }

        .btn-sm-square {
            width: 32px;
            height: 32px;
        }

        .btn-lg-square {
            width: 48px;
            height: 48px;
        }

        .btn-square,
        .btn-sm-square,
        .btn-lg-square {
            padding: 0;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: normal;
        }

        /*** Navbar ***/
        .top-bar {
            height: 75px;
            padding: 0 4rem;
        }

        .nav-bar {
            position: relative;
            padding: 0 4.75rem;
            transition: .5s;
            z-index: 9999;
        }

        .nav-bar.sticky-top {
            position: sticky;
            top: 0;
            padding: 0;
            z-index: 9999;
            background: white;
            box-shadow: 0 2px 15px rgba(0, 0, 0, 0.1);
        }

        .navbar .dropdown-toggle::after {
            border: none;
            content: "\f107";
            font-family: "Font Awesome 5 Free";
            font-weight: 900;
            vertical-align: middle;
            margin-left: 8px;
        }

        .navbar-light .navbar-nav .nav-link {
            margin-right: 30px;
            padding: 25px 0;
            color: var(--dark);
            font-size: 15px;
            font-weight: 600;
            text-transform: uppercase;
            outline: none;
        }

        .navbar-light .navbar-nav .nav-link:hover,
        .navbar-light .navbar-nav .nav-link.active {
            color: var(--primary);
        }

        @media (max-width: 991.98px) {
            .nav-bar {
                padding: 0;
            }

            .navbar-light .navbar-nav .nav-link {
                margin-right: 0;
                padding: 10px 0;
            }

            .navbar-light .navbar-nav {
                margin-top: 1rem;
                padding-top: 1rem;
                border-top: 1px solid #EEEEEE;
            }
        }

        @media (min-width: 992px) {
            .navbar .nav-item .dropdown-menu {
                display: block;
                border: none;
                margin-top: 0;
                top: 150%;
                opacity: 0;
                visibility: hidden;
                transition: .5s;
            }

            .navbar .nav-item:hover .dropdown-menu {
                top: 100%;
                visibility: visible;
                transition: .5s;
                opacity: 1;
            }
        }

        /*** Header ***/
        .header-carousel .container,
        .page-header .container {
            position: relative;
            padding: 45px 0 45px 35px;
            border-left: 15px solid #FFFFFF;
        }

        .header-carousel .container::before,
        .header-carousel .container::after,
        .page-header .container::before,
        .page-header .container::after {
            position: absolute;
            content: "";
            top: 0;
            left: 0;
            width: 100px;
            height: 15px;
            background: #FFFFFF;
        }

        .header-carousel .container::after,
        .page-header .container::after {
            top: 100%;
            margin-top: -15px;
        }

        @media (max-width: 768px) {
            .header-carousel .owl-carousel-item {
                position: relative;
                min-height: 500px;
            }

            .header-carousel .owl-carousel-item img {
                position: absolute;
                width: 100%;
                height: 100%;
                object-fit: cover;
            }

            .header-carousel .owl-carousel-item h5,
            .header-carousel .owl-carousel-item p {
                font-size: 14px !important;
                font-weight: 400 !important;
            }

            .header-carousel .owl-carousel-item h1 {
                font-size: 30px;
                font-weight: 600;
            }
        }

        .header-carousel .owl-nav {
            position: absolute;
            top: 50%;
            right: 8%;
            transform: translateY(-50%);
            display: flex;
            flex-direction: column;
        }

        .header-carousel .owl-nav .owl-prev,
        .header-carousel .owl-nav .owl-next {
            margin: 7px 0;
            width: 45px;
            height: 45px;
            display: flex;
            align-items: center;
            justify-content: center;
            color: #FFFFFF;
            background: transparent;
            border: 1px solid #FFFFFF;
            border-radius: 45px;
            font-size: 22px;
            transition: .5s;
        }

        .header-carousel .owl-nav .owl-prev:hover,
        .header-carousel .owl-nav .owl-next:hover {
            background: var(--primary);
            border-color: var(--primary);
        }

        .page-header {
            background: linear-gradient(rgba(0, 0, 0, .4), rgba(0, 0, 0, .4)), url(../img/bg.jpg) center center no-repeat;
            background-size: cover;
        }

        .breadcrumb-item+.breadcrumb-item::before {
            color: var(--light);
        }

        /*** Facts ***/
        .fact {
            background: linear-gradient(rgba(0, 0, 0, .4), rgba(0, 0, 0, .4)), url(../img/bg.jpg) center center no-repeat;
            background-size: cover;
        }

        /*** Service ***/
        .service-item-top img {
            transition: .5s;
        }

        .service-item-top:hover img {
            transform: scale(1.1);
        }

        .service-carousel .owl-dots {
            margin-top: 24px;
            display: flex;
            align-items: flex-end;
            justify-content: center;
        }

        .service-carousel .owl-dot {
            position: relative;
            display: inline-block;
            margin: 0 5px;
            width: 15px;
            height: 15px;
            background: var(--primary);
            border: 5px solid var(--light);
            transition: .5s;
        }

        .service-carousel .owl-dot.active {
            background: var(--light);
            border-color: var(--primary);
        }

        /*** Video ***/
        .video {
            position: relative;
            padding: 8rem 0 12rem 0;
            background: linear-gradient(rgba(0, 0, 0, .4), rgba(0, 0, 0, .4)), url(https://images.pexels.com/photos/590041/pexels-photo-590041.jpeg) center center no-repeat;
            background-size: cover;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
        }

        .video h1 {
            color: white;
            font-size: 3rem;
            margin-bottom: 1rem;
        }

        .video h3 {
            color: white;
            font-size: 1.5rem;
        }

        .btn-play {
            position: relative;
            box-sizing: content-box;
            display: block;
            width: 32px;
            height: 44px;
            border-radius: 50%;
            border: none;
            outline: none;
            padding: 18px 20px 18px 28px;
            margin-bottom: 4rem;
            background: rgba(255, 255, 255, 0.2);
            cursor: pointer;
        }

        .btn-play:before {
            content: "";
            position: absolute;
            z-index: 0;
            left: 50%;
            top: 50%;
            transform: translateX(-50%) translateY(-50%);
            display: block;
            width: 100px;
            height: 100px;
            background: rgba(255, 255, 255, 0.3);
            border-radius: 50%;
            animation: pulse-border 1500ms ease-out infinite;
        }

        .btn-play:after {
            content: "";
            position: absolute;
            z-index: 1;
            left: 50%;
            top: 50%;
            transform: translateX(-50%) translateY(-50%);
            display: block;
            width: 80px;
            height: 80px;
            background: rgba(255, 255, 255, 0.5);
            border-radius: 50%;
            transition: all 200ms;
        }

        .btn-play span {
            display: block;
            position: relative;
            z-index: 3;
            width: 0;
            height: 0;
            border-left: 32px solid white;
            border-top: 22px solid transparent;
            border-bottom: 22px solid transparent;
            left: 50%;
            top: 50%;
            transform: translate(-50%, -50%);
        }

        @keyframes pulse-border {
            0% {
                transform: translateX(-50%) translateY(-50%) translateZ(0) scale(1);
                opacity: 1;
            }

            100% {
                transform: translateX(-50%) translateY(-50%) translateZ(0) scale(1.5);
                opacity: 0;
            }
        }

        #videoModal {
            z-index: 99999;
        }

        #videoModal .modal-dialog {
            position: relative;
            max-width: 800px;
            margin: 60px auto 0 auto;
        }

        #videoModal .modal-body {
            position: relative;
            padding: 0px;
        }

        #videoModal .close {
            position: absolute;
            width: 30px;
            height: 30px;
            right: 0px;
            top: -30px;
            z-index: 999;
            font-size: 30px;
            font-weight: normal;
            color: #FFFFFF;
            background: #000000;
            opacity: 1;
        }

        /*** Footer ***/
        .section-before-footer {
            margin-bottom: 50px;
            margin-top: 80px;
            padding: 50px 0;
        }
        .footer {
            background: linear-gradient(135deg, #2c3e50, #34495e);
            color: #ffffff;
            font-family: 'Poppins', sans-serif;
        }

        .footer-heading::after {
            content: '';
            position: absolute;
            bottom: -10px;
            left: 0;
            width: 50px;
            height: 3px;
            background: #3498db;
            border-radius: 2px;
        }

        .btn-social {
            width: 45px;
            height: 45px;
            border-radius: 50%;
            transition: all 0.3s ease;
            display: flex;
            align-items: center;
            justify-content: center;
            background: rgba(255,255,255,0.1);
            border: 1px solid rgba(255,255,255,0.2);
        }

        .btn-social:hover {
            background: #3498db;
            transform: translateY(-3px);
            border-color: #3498db;
        }

        .btn-social i {
            font-size: 1.2rem;
        }

        .link-hover {
            text-decoration: none;
            position: relative;
            transition: color 0.3s ease;
        }

        .link-hover::after {
            content: '';
            position: absolute;
            width: 0;
            height: 2px;
            bottom: 0;
            left: 0;
            background-color: #ffffff;
            transition: width 0.3s ease;
        }

        .link-hover:hover {
            color: #ffffff !important;
        }

        .link-hover:hover::after {
            width: 100%;
        }

        .copyright {
            font-size: 0.9rem;
            letter-spacing: 0.5px;
        }

        @media (max-width: 768px) {
            .footer-links {
                margin-bottom: 30px;
            }
            
            .footer-heading::after {
                width: 40px;
                bottom: -8px;
            }
        }

        .text-primary {
            color: #3498db !important;
        }

        .opacity-75 {
            opacity: 0.75;
        }

        /* Message Alert Styles */
        .alert-container {
            position: fixed;
            top: 0;
            left: 0;
            right: 0;
            z-index: 11000;
            padding: 15px;
            display: flex;
            justify-content: center;
            pointer-events: none;
        }

        .alert-box {
            max-width: 800px;
            width: 100%;
            animation: slideDown 0.5s ease-out;
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.15);
            pointer-events: auto;
            z-index: 12000;
        }

        @keyframes slideDown {
            from {
                transform: translateY(-100%);
                opacity: 0;
            }

            to {
                transform: translateY(0);
                opacity: 1;
            }
        }

        .alert-box .btn-close {
            padding: 0.75rem 1rem;
        }

        /* Existing CSS with some improvements */
        :root {
            --primary: #218838;
            --secondary: #2b9242;
            --light: #f8f9fa;
            --dark: #212529;
            --danger: #dc3545;
            --success: #28a745;
        }

        /* Add to existing .fw-medium class */
        .fw-medium {
            font-weight: 600 !important;
        }

        /* Add to existing back-to-top styles */
        .back-to-top {
            position: fixed;
            display: none;
            right: 45px;
            bottom: 45px;
            z-index: 99;
        }

        /* Add smooth transition for navbar when alerts are present */
        .nav-bar {
            transition: top 0.3s ease;
        }

        /* Adjust top-bar position when alerts are present */
        .has-alert .top-bar {
            margin-top: 60px;
        }

        .has-alert .nav-bar.sticky-top {
            top: 60px;
        }

        /* Add to existing spinner styles */
        #spinner {
            opacity: 0;
            visibility: hidden;
            transition: opacity .5s ease-out, visibility 0s linear .5s;
            z-index: 1000;
        }

        #spinner.show {
            transition: opacity .5s ease-out, visibility 0s linear 0s;
            visibility: visible;
            opacity: 1;
        }

        /* Add to existing button styles */
        .btn {
            font-weight: 600;
            transition: .5s;
        }

        .btn.btn-primary,
        .btn.btn-secondary {
            color: #FFFFFF;
        }

        /* Add to existing form control styles */
        .form-control:focus,
        .form-select:focus {
            border-color: var(--primary);
            box-shadow: 0 0 0 0.25rem rgba(33, 136, 56, 0.25);
        }

        /* Add to existing login modal styles */
        .login-section {
            background: rgba(0, 0, 0, 0.7);
            z-index: 9999;

        }

        .login-form-container {
            background: white;
            border-radius: 15px;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.2);
            animation: fadeInDown 0.5s;
            z-index: 10000;
        }

        @keyframes fadeInDown {
            from {
                opacity: 0;
                transform: translateY(-20px);
            }

            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        /* Add responsive adjustments */
        @media (max-width: 768px) {
            .alert-box {
                width: 95%;
            }

            .has-alert .top-bar {
                margin-top: 50px;
            }

            .has-alert .nav-bar.sticky-top {
                top: 50px;
            }
        }

        @media (max-width: 576px) {
            .alert-box {
                padding: 10px 15px;
            }

            .alert-box .btn-close {
                padding: 0.5rem;
            }
        }

        /* Custom styles for email service */
        .service-icon {
            font-size: 3rem;
            color: var(--primary);
            margin-bottom: 1.5rem;
        }

        .login-section {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0, 0, 0, 0.7);
            z-index: 9999;
            align-items: center;
            justify-content: center;
        }

        .login-form-container {
            background: white;
            border-radius: 15px;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.2);
            /* padding: 3rem; */
            width: 100%;
            max-width: 450px;
            animation: fadeInDown 0.5s;
            z-index: 10000;
            margin: 2rem auto;
            padding: 20px;
            border-radius: 5px;
            position: relative;
        }

        .user-info {
            display: none;
            color: white;
            margin-left: 15px;
        }

        .map-container {
            position: relative;
            overflow: hidden;
            padding-top: 56.25%;
            /* 16:9 Aspect Ratio */
        }

        .map-container iframe {
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            border: 0;
        }

        /* Animation for stats */
        .counter-value {
            font-size: 2.5rem;
            font-weight: bold;
            color: white;
        }

        html {
            scroll-behavior: smooth;
        }

        /* Dashboard specific styles */
        .dashboard-container {
            background: var(--light);
            min-height: 100vh;
            padding: 20px 0;
        }
        
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }
        
        .stat-card {
            background: white;
            padding: 30px;
            border-radius: 10px;
            text-align: center;
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
            border-left: 5px solid var(--primary);
            transition: transform 0.3s ease;
        }

        .stat-card:hover {
            transform: translateY(-5px);
        }
        
        .stat-number {
            font-size: 2.5em;
            font-weight: bold;
            color: var(--primary);
            margin-bottom: 10px;
        }
        
        .stat-label {
            color: var(--dark);
            font-size: 1.1em;
            font-weight: 600;
        }
        
        .table-container {
            background: white;
            border-radius: 10px;
            padding: 30px;
            margin-bottom: 30px;
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
        }
        
        .section-title {
            font-size: 1.5em;
            margin-bottom: 20px;
            color: var(--dark);
            border-bottom: 2px solid var(--primary);
            padding-bottom: 10px;
            font-weight: 700;
        }

        .action-buttons {
            display: flex;
            flex-wrap: wrap;
            gap: 10px;
            margin-bottom: 25px;
            padding: 20px;
            background: var(--light);
            border-radius: 10px;
            border-left: 5px solid var(--primary);
        }

        .performance-list, .time-insights {
            margin-top: 20px;
            background: var(--light);
            border-radius: 10px;
            padding: 20px;
        }

        .performance-item, .time-item {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 15px 20px;
            margin: 10px 0;
            background: white;
            border-radius: 8px;
            border-left: 4px solid var(--primary);
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
            transition: all 0.3s ease;
        }

        .performance-item:hover, .time-item:hover {
            transform: translateX(5px);
            box-shadow: 0 5px 20px rgba(0,0,0,0.1);
        }

        .campaign-name, .time-slot {
            font-weight: 700;
            color: var(--dark);
            font-size: 1.1em;
        }

        .performance-rate, .engagement-score {
            color: var(--primary);
            font-weight: 700;
            font-size: 1.1em;
        }

        .row {
            display: flex;
            gap: 20px;
        }

        .col-md-6 {
            flex: 1;
        }

        /* Responsive design */
        @media (max-width: 768px) {
            .stats-grid {
                grid-template-columns: 1fr;
                gap: 15px;
            }
            
            .table-container {
                padding: 20px 15px;
            }
            
            .action-buttons {
                flex-direction: column;
                align-items: stretch;
            }
            
            .btn {
                margin: 5px 0;
            }
        }
        
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(280px, 1fr));
            gap: 25px;
            padding: 40px 30px;
            background: #f8f9fa;
        }
        
        .stat-card {
            background: white;
            padding: 30px 25px;
            border-radius: 15px;
            text-align: center;
            border-left: 6px solid #667eea;
            box-shadow: 0 8px 25px rgba(0,0,0,0.08);
            transition: all 0.3s ease;
            position: relative;
            overflow: hidden;
        }
        
        .stat-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 4px;
            background: linear-gradient(90deg, #667eea, #764ba2);
        }
        
        .stat-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 15px 35px rgba(0,0,0,0.12);
        }
        
        .stat-number {
            font-size: 3em;
            font-weight: 800;
            color: #667eea;
            margin-bottom: 15px;
            text-shadow: 0 2px 4px rgba(102, 126, 234, 0.2);
        }
        
        .stat-label {
            color: #555;
            font-size: 1.1em;
            font-weight: 500;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }
        
        .table-container {
            padding: 40px 30px;
            background: white;
        }
        
        .section-title {
            font-size: 1.8em;
            margin-bottom: 25px;
            color: #333;
            border-bottom: 3px solid #667eea;
            padding-bottom: 15px;
            font-weight: 700;
            position: relative;
        }
        
        .section-title::after {
            content: '';
            position: absolute;
            bottom: -3px;
            left: 0;
            width: 50px;
            height: 3px;
            background: linear-gradient(90deg, #667eea, #764ba2);
        }
        
        table {
            width: 100%;
            border-collapse: collapse;
            background: white;
            border-radius: 15px;
            overflow: hidden;
            box-shadow: 0 10px 30px rgba(0,0,0,0.1);
            border: 1px solid #e9ecef;
        }
        
        th, td {
            padding: 18px 20px;
            text-align: left;
            border-bottom: 1px solid #f1f3f4;
        }
        
        th {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            font-weight: 700;
            font-size: 0.95em;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            text-shadow: 0 1px 2px rgba(0,0,0,0.2);
        }
        
        tr:hover {
            background: linear-gradient(90deg, #f8f9ff, #ffffff);
            transform: scale(1.01);
            transition: all 0.2s ease;
        }
        
        tr:nth-child(even) {
            background: #fafbfc;
        }
        
        .status-badge {
            padding: 5px 10px;
            border-radius: 20px;
            font-size: 0.8em;
            font-weight: bold;
        }
        
        .status-sent { background: #d4edda; color: #155724; }
        .status-opened { background: #cce5ff; color: #004085; }
        .status-failed { background: #f8d7da; color: #721c24; }
        
        .open-rate {
            font-weight: bold;
            color: #667eea;
        }
        
        .refresh-btn {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            border: none;
            padding: 15px 30px;
            border-radius: 30px;
            cursor: pointer;
            font-size: 1.1em;
            font-weight: 600;
            margin: 20px;
            transition: all 0.3s ease;
            box-shadow: 0 8px 25px rgba(102, 126, 234, 0.3);
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }
        
        .refresh-btn:hover {
            transform: translateY(-3px);
            box-shadow: 0 15px 35px rgba(102, 126, 234, 0.4);
        }
        
        .btn {
            padding: 12px 20px;
            margin: 8px;
            border: none;
            border-radius: 8px;
            cursor: pointer;
            font-size: 14px;
            font-weight: 600;
            transition: all 0.3s ease;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            box-shadow: 0 4px 15px rgba(0,0,0,0.1);
        }
        
        .btn-primary { 
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); 
            color: white; 
        }
        .btn-success { 
            background: linear-gradient(135deg, #28a745 0%, #20c997 100%); 
            color: white; 
        }
        .btn-info { 
            background: linear-gradient(135deg, #17a2b8 0%, #6f42c1 100%); 
            color: white; 
        }
        .btn-warning { 
            background: linear-gradient(135deg, #ffc107 0%, #fd7e14 100%); 
            color: white; 
        }
        .btn-secondary { 
            background: linear-gradient(135deg, #6c757d 0%, #495057 100%); 
            color: white; 
        }
        .btn-sm { 
            padding: 8px 16px; 
            font-size: 12px; 
        }
        
        .btn:hover { 
            transform: translateY(-3px); 
            box-shadow: 0 8px 25px rgba(0,0,0,0.2); 
        }
        
        .badge {
            padding: 4px 8px;
            border-radius: 12px;
            font-size: 12px;
            font-weight: bold;
        }
        
        .badge-success { background: #d4edda; color: #155724; }
        .badge-warning { background: #fff3cd; color: #856404; }
        .badge-danger { background: #f8d7da; color: #721c24; }
        
        .performance-list, .time-insights {
            margin-top: 15px;
        }
        
        .performance-item, .time-item {
            display: flex;
            justify-content: space-between;
            padding: 10px;
            margin: 5px 0;
            background: #f8f9fa;
            border-radius: 5px;
            border-left: 4px solid #667eea;
        }
        
        .campaign-name, .time-slot {
            font-weight: bold;
            color: #333;
        }
        
        .performance-rate, .engagement-score {
            color: #667eea;
            font-weight: bold;
        }
        
        .row {
            display: flex;
            gap: 20px;
        }
        
        .col-md-6 {
            flex: 1;
        }
        
        /* Action buttons container */
        .action-buttons {
            display: flex;
            flex-wrap: wrap;
            gap: 10px;
            margin-bottom: 25px;
            padding: 20px;
            background: linear-gradient(135deg, #f8f9fa 0%, #e9ecef 100%);
            border-radius: 10px;
            border-left: 5px solid #667eea;
        }
        
        /* Performance insights styling */
        .performance-list, .time-insights {
            margin-top: 20px;
            background: #f8f9fa;
            border-radius: 10px;
            padding: 20px;
        }
        
        .performance-item, .time-item {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 15px 20px;
            margin: 10px 0;
            background: white;
            border-radius: 8px;
            border-left: 4px solid #667eea;
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
            transition: all 0.3s ease;
        }
        
        .performance-item:hover, .time-item:hover {
            transform: translateX(5px);
            box-shadow: 0 5px 20px rgba(0,0,0,0.1);
        }
        
        .campaign-name, .time-slot {
            font-weight: 700;
            color: #333;
            font-size: 1.1em;
        }
        
        .performance-rate, .engagement-score {
            color: #667eea;
            font-weight: 700;
            font-size: 1.1em;
        }
        
        /* Responsive design */
        @media (max-width: 768px) {
            .stats-grid {
                grid-template-columns: 1fr;
                gap: 15px;
                padding: 20px 15px;
            }
            
            .table-container {
                padding: 20px 15px;
            }
            
            .header h1 {
                font-size: 2.2em;
            }
            
            .stat-number {
                font-size: 2.5em;
            }
            
            .action-buttons {
                flex-direction: column;
                align-items: stretch;
            }
            
            .btn {
                margin: 5px 0;
            }
        }
    </style>
</head>
<body>
    <!-- Alert Container -->
    <div class="alert-container" id="alert-container"></div>
    <!-- Spinner Start -->
    <div id="spinner"
        class="show bg-white position-fixed translate-middle w-100 vh-100 top-50 start-50 d-flex align-items-center justify-content-center">
        <div class="spinner-border text-primary" style="width: 3rem; height: 3rem;" role="status">
            <span class="sr-only">Loading...</span>
        </div>
    </div>
    <!-- Spinner End -->

    <!-- Topbar Start -->
    <div class="container-fluid bg-light d-none d-lg-block">
        <div class="row align-items-center top-bar">
            <div class="col-lg-3 col-md-12 text-center text-lg-start">
                <a href="index1.html" class="navbar-brand m-0 p-0">
                    <h1 class="text-primary m-0">Bulk Email Service</h1>
                </a>
            </div>
            <div class="col-lg-9 col-md-12 text-end">
                <div class="h-100 d-inline-flex align-items-center me-4">
                    <i class="fa fa-map-marker-alt text-primary me-2"></i>
                    <p class="m-0">Pandharpur, Maharashtra</p>
                </div>
                <div class="h-100 d-inline-flex align-items-center me-4">
                    <i class="far fa-envelope-open text-primary me-2"></i>
                    <p class="m-0">bulkemailservice1@gmail.com</p>
                </div>
                <div class="h-100 d-inline-flex align-items-center">
                    <a class="btn btn-sm-square bg-white text-primary me-1" href=""><i
                            class="fab fa-facebook-f"></i></a>
                    <a class="btn btn-sm-square bg-white text-primary me-1" href=""><i class="fab fa-twitter"></i></a>
                    <a class="btn btn-sm-square bg-white text-primary me-1" href=""><i
                            class="fab fa-linkedin-in"></i></a>
                    <a class="btn btn-sm-square bg-white text-primary me-0" href=""><i class="fab fa-instagram"></i></a>
                </div>
            </div>
        </div>
    </div>
    <!-- Topbar End -->

    <!-- Navbar Start -->
    <div class="container-fluid nav-bar bg-light">
        <nav class="navbar navbar-expand-lg navbar-light bg-white p-3 py-lg-0 px-lg-4">
            <a href="index1.html" class="navbar-brand d-flex align-items-center m-0 p-0 d-lg-none">
                <h1 class="text-primary m-0">Bulk Email</h1>
            </a>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarCollapse">
                <span class="fa fa-bars"></span>
            </button>
            <div class="collapse navbar-collapse" id="navbarCollapse">
                <div class="navbar-nav me-auto">
                    <a href="index1.html#home" class="nav-item nav-link">Home</a>
                    <a href="index1.html#about" class="nav-item nav-link">About</a>
                    <a href="index1.html#services" class="nav-item nav-link">Services</a>
                    <a href="email_tracking_dashboard.php" class="nav-item nav-link active">Tracking</a>
                    <a href="email_log_display.php" class="nav-item nav-link">Email Log</a>
                </div>
                <a href="main1.html" class="btn btn-outline-primary ms-lg-3"><i class="fas fa-paper-plane me-2"></i>Compose</a>
            </div>
        </nav>
    </div>
    <!-- Navbar End -->

    <!-- Dashboard Content Start -->
    <div class="container-xxl py-5">
    <div class="container">
            <div class="text-center mb-5">
                <h1 class="display-4 text-primary mb-3">📊 Email Tracking Dashboard</h1>
                <p class="fs-5 text-muted">Monitor your email campaign performance and open rates</p>
                <div class="d-flex justify-content-center gap-3 flex-wrap">
                    <button class="btn btn-primary btn-lg" onclick="location.reload()">
                        <i class="fas fa-sync-alt me-2"></i>Refresh Data
                    </button>
                    <a href="?export=all&fmt=csv" class="btn btn-success btn-lg">
                        <i class="fas fa-file-csv me-2"></i>CSV All
                    </a>
                    <a href="?export=all_failed&fmt=csv" class="btn btn-warning btn-lg">
                        <i class="fas fa-file-csv me-2"></i>CSV All+Failed
                    </a>
                    <a href="?export=sent&fmt=csv" class="btn btn-info btn-lg">
                        <i class="fas fa-file-csv me-2"></i>CSV Sent
                    </a>
                    <a href="?export=failed&fmt=csv" class="btn btn-danger btn-lg">
                        <i class="fas fa-file-csv me-2"></i>CSV Failed
                    </a>
                    <a href="main1.html" class="btn btn-secondary btn-lg">
                        <i class="fas fa-arrow-left me-2"></i>Go Back
                    </a>
                </div>
        </div>

        <?php
        try {
            // Get overall statistics
            $stats = [];
            
            // Total emails sent
            $stmt = $pdo->query("SELECT COUNT(*) as total FROM email_log WHERE status IN ('sent', 'opened')");
            $stats['total_sent'] = $stmt->fetch()['total'];
            
            // Total opens
            $stmt = $pdo->query("SELECT COUNT(*) as total FROM email_opens");
            $stats['total_opens'] = $stmt->fetch()['total'];
            
            // Unique opens
            $stmt = $pdo->query("SELECT COUNT(DISTINCT email_log_id) as total FROM email_opens");
            $stats['unique_opens'] = $stmt->fetch()['total'];
            
            // Open rate
            $stats['open_rate'] = $stats['total_sent'] > 0 ? round(($stats['unique_opens'] / $stats['total_sent']) * 100, 2) : 0;
            
            // Bounce rate (assuming bounced emails have status 'failed')
            $stmt = $pdo->query("SELECT COUNT(*) as bounced FROM email_log WHERE status = 'failed'");
            $bounced = $stmt->fetch()['bounced'];
            $stats['bounce_rate'] = $stats['total_sent'] > 0 ? round(($bounced / $stats['total_sent']) * 100, 2) : 0;
            
            // Unsubscribe count (assuming unsubscribes are tracked in email_log)
            $stmt = $pdo->query("SELECT COUNT(*) as unsubscribed FROM email_log WHERE status = 'unsubscribed'");
            $stats['unsubscribe_count'] = $stmt->fetch()['unsubscribed'];
            
            // Click count - check if email_opens table exists and has click data
            try {
                $stmt = $pdo->query("SELECT COUNT(*) as clicks FROM email_opens WHERE open_count > 1");
                $stats['click_count'] = $stmt->fetch()['clicks'];
            } catch (Exception $e) {
                $stats['click_count'] = 0;
            }
            
            // Average open time - calculate from time_spent or use open_count as proxy
            try {
                $stmt = $pdo->query("SELECT AVG(time_spent) as avg_time FROM email_opens WHERE time_spent > 0");
                $avg_time = $stmt->fetch()['avg_time'];
                if ($avg_time > 0) {
                    $stats['avg_open_time'] = round($avg_time, 1);
                } else {
                    // Fallback: use open_count as proxy (multiply by 2 for seconds)
                    $stmt = $pdo->query("SELECT AVG(open_count) as avg_opens FROM email_opens WHERE open_count > 0");
                    $avg_opens = $stmt->fetch()['avg_opens'];
                    $stats['avg_open_time'] = $avg_opens ? round($avg_opens * 2, 1) : 0;
                }
            } catch (Exception $e) {
                $stats['avg_open_time'] = 0;
            }
            
            // Recent campaigns - handle missing email_opens table
            try {
            $stmt = $pdo->query("
                SELECT 
                    se.id,
                    se.subject,
                    se.created_at,
                    se.processed_at,
                    COUNT(el.id) as emails_sent,
                        COALESCE(COUNT(eo.id), 0) as total_opens,
                        COALESCE(COUNT(DISTINCT eo.email_log_id), 0) as unique_opens,
                    CASE 
                            WHEN COUNT(el.id) > 0 THEN ROUND((COALESCE(COUNT(DISTINCT eo.email_log_id), 0) / COUNT(el.id)) * 100, 2)
                        ELSE 0 
                    END as open_rate
                FROM scheduled_emails se
                LEFT JOIN email_log el ON se.id = el.scheduled_email_id AND el.status IN ('sent', 'opened')
                LEFT JOIN email_opens eo ON el.id = eo.email_log_id
                WHERE se.status IN ('sent', 'partial')
                GROUP BY se.id
                ORDER BY se.created_at DESC
                LIMIT 10
            ");
            $campaigns = $stmt->fetchAll();
            } catch (Exception $e) {
                // Fallback if email_opens table doesn't exist
                $stmt = $pdo->query("
                    SELECT 
                        se.id,
                        se.subject,
                        se.created_at,
                        se.processed_at,
                        COUNT(el.id) as emails_sent,
                        0 as total_opens,
                        0 as unique_opens,
                        0 as open_rate
                    FROM scheduled_emails se
                    LEFT JOIN email_log el ON se.id = el.scheduled_email_id AND el.status IN ('sent', 'opened')
                    WHERE se.status IN ('sent', 'partial')
                    GROUP BY se.id
                    ORDER BY se.created_at DESC
                    LIMIT 10
                ");
                $campaigns = $stmt->fetchAll();
            }
            
            // Recent opens - handle missing email_opens table
            try {
            $stmt = $pdo->query("
                SELECT 
                        se.subject,
                        el.email AS recipient_email,
                        MAX(eo.opened_at) AS last_opened_at,
                        COUNT(eo.id) AS open_count,
                        SUBSTRING_INDEX(GROUP_CONCAT(eo.ip_address ORDER BY eo.opened_at DESC), ',', 1) AS last_ip_address
                FROM email_opens eo
                JOIN email_log el ON eo.email_log_id = el.id
                JOIN scheduled_emails se ON el.scheduled_email_id = se.id
                    GROUP BY eo.email_log_id
                    ORDER BY last_opened_at DESC
                LIMIT 20
            ");
            $recent_opens = $stmt->fetchAll();
            } catch (Exception $e) {
                // Fallback if email_opens table doesn't exist
                $recent_opens = [];
            }
            
            // Recent emails from email_log table (including direct sends from main.html)
            $stmt = $pdo->query("
                SELECT 
                    el.email,
                    el.date_sent,
                    el.status,
                    el.subject,
                    el.content,
                    'Direct Send' as source,
                    el.id as email_log_id,
                    COALESCE(eo.open_count, 0) as open_count,
                    COALESCE(eo.last_opened_at, NULL) as last_opened_at,
                    COALESCE(eo.time_spent, 0) as time_spent
                FROM email_log el
                LEFT JOIN (
                    SELECT 
                        email_log_id,
                        MAX(open_count) as open_count,
                        MAX(opened_at) as last_opened_at,
                        AVG(time_spent) as time_spent
                    FROM email_opens 
                    GROUP BY email_log_id
                ) eo ON el.id = eo.email_log_id
                WHERE el.scheduled_email_id IS NULL
                ORDER BY el.date_sent DESC 
                LIMIT 20
            ");
            $recent_emails = $stmt->fetchAll();
            
        } catch (Exception $e) {
            echo "<div style='padding: 30px; color: red;'>Error loading data: " . $e->getMessage() . "</div>";
        }
        ?>

            <!-- Stats Section -->
            <div class="row g-4 mb-5">
                <div class="col-lg-3 col-md-6">
                    <div class="bg-light p-4 text-center rounded">
                        <div class="d-flex align-items-center justify-content-center mb-3">
                            <i class="fas fa-envelope fa-2x text-primary me-3"></i>
                            <div>
                                <h2 class="text-primary mb-0"><?= number_format($stats['total_sent']) ?></h2>
                                <p class="text-muted mb-0">Total Emails Sent</p>
            </div>
            </div>
            </div>
                </div>
                <div class="col-lg-3 col-md-6">
                    <div class="bg-light p-4 text-center rounded">
                        <div class="d-flex align-items-center justify-content-center mb-3">
                            <i class="fas fa-eye fa-2x text-primary me-3"></i>
                            <div>
                                <h2 class="text-primary mb-0"><?= number_format($stats['unique_opens']) ?></h2>
                                <p class="text-muted mb-0">Unique Opens</p>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col-lg-3 col-md-6">
                    <div class="bg-light p-4 text-center rounded">
                        <div class="d-flex align-items-center justify-content-center mb-3">
                            <i class="fas fa-chart-line fa-2x text-primary me-3"></i>
                            <div>
                                <h2 class="text-primary mb-0"><?= $stats['open_rate'] ?>%</h2>
                                <p class="text-muted mb-0">Open Rate</p>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col-lg-3 col-md-6">
                    <div class="bg-light p-4 text-center rounded">
                        <div class="d-flex align-items-center justify-content-center mb-3">
                            <i class="fas fa-clock fa-2x text-primary me-3"></i>
                            <div>
                                <h2 class="text-primary mb-0"><?= $stats['avg_open_time'] ?>s</h2>
                                <p class="text-muted mb-0">Avg. Open Time</p>
                            </div>
                        </div>
                    </div>
            </div>
        </div>


            <!-- Engagement Analytics Section -->
            <div class="bg-white rounded shadow-sm p-4 mb-5">
                <div class="d-flex justify-content-between align-items-center mb-4">
                    <h3 class="text-primary mb-0">👁️ Email Engagement Analytics</h3>
                    <div>
                        <button class="btn btn-primary me-2" onclick="exportData('opens')">
                            <i class="fas fa-download me-2"></i>Export Opens
                        </button>
                        <button class="btn btn-secondary me-2" onclick="showDeviceAnalytics()">
                            <i class="fas fa-mobile-alt me-2"></i>Device Analytics
                        </button>
                        <button class="btn btn-info" onclick="showTimeAnalytics()">
                            <i class="fas fa-clock me-2"></i>Time Analytics
                        </button>
                    </div>
                </div>
                <div class="table-responsive">
                    <table class="table table-hover">
                        <thead class="table-primary">
                    <tr>
                        <th>Email Subject</th>
                        <th>Recipient</th>
                        <th>Opened At</th>
                        <th>Opens Count</th>
                        <th>IP Address</th>
                                <th>Device</th>
                                <th>Engagement</th>
                    </tr>
                </thead>
                <tbody>
                            <?php if (!empty($recent_opens)): ?>
                    <?php foreach ($recent_opens as $open): ?>
                    <tr>
                        <td><?= htmlspecialchars($open['subject']) ?></td>
                        <td><?= htmlspecialchars($open['recipient_email']) ?></td>
                                    <td><?= date('M j, Y H:i:s', strtotime($open['last_opened_at'])) ?></td>
                                    <td><span class="badge bg-info"><?= (int)$open['open_count'] ?></span></td>
                                    <td><?= htmlspecialchars($open['last_ip_address']) ?></td>
                                    <td><i class="fas fa-mobile-alt text-primary"></i> Mobile</td>
                                    <td><span class="badge bg-success">High</span></td>
                    </tr>
                    <?php endforeach; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="7" class="text-center py-4 text-muted">
                                        <i class="fas fa-chart-line fa-3x mb-3 d-block"></i>
                                        <p class="mb-0">No email opens tracked yet. <a href="main1.html" class="text-primary">Send your first email</a> to start tracking engagement.</p>
                                    </td>
                                </tr>
                            <?php endif; ?>
                </tbody>
            </table>
        </div>
        </div>

            <!-- Recent Emails from Main.html Section -->
            <div class="row g-4 mb-5">
                <div class="col-12">
                    <div class="bg-white rounded shadow-sm p-4">
                        <div class="d-flex justify-content-between align-items-center mb-4">
                            <h4 class="text-primary mb-0">
                                <i class="fas fa-envelope me-2"></i>Recent Emails from Main.html
                                <small class="text-muted">(Newest emails appear at the top)</small>
                            </h4>
                            <div>
                                <button class="btn btn-primary me-2" onclick="exportData('recent_emails')">
                                    <i class="fas fa-download me-2"></i>Export Recent Emails
                                </button>
                                <button class="btn btn-secondary" onclick="refreshData()">
                                    <i class="fas fa-sync-alt me-2"></i>Refresh
                                </button>
                            </div>
                        </div>
                        <div class="table-responsive">
                            <table class="table table-hover">
                                <thead class="table-primary">
                                    <tr>
                                        <th>Email Address</th>
                                        <th>Subject</th>
                                        <th>Status</th>
                                        <th>Date Sent</th>
                                        <th>Opened</th>
                                        <th>Open Count</th>
                                        <th>Time Spent</th>
                                        <th>Source</th>
                                        <th>Content Preview</th>
                    </tr>
                </thead>
                <tbody>
                                    <?php if (!empty($recent_emails)): ?>
                                        <?php foreach ($recent_emails as $email): ?>
                                        <tr>
                                            <td><?= htmlspecialchars($email['email']) ?></td>
                                            <td>
                                                <?php if (!empty($email['subject'])): ?>
                                                    <?= htmlspecialchars($email['subject']) ?>
                                                <?php else: ?>
                                                    <span class="text-muted">(No subject)</span>
                                                <?php endif; ?>
                                            </td>
                                            <td>
                                                <?php if ($email['status'] === 'sent'): ?>
                                                    <span class="badge bg-success">Sent</span>
                                                <?php elseif ($email['status'] === 'failed'): ?>
                                                    <span class="badge bg-danger">Failed</span>
                                                <?php else: ?>
                                                    <span class="badge bg-warning"><?= ucfirst($email['status']) ?></span>
                                                <?php endif; ?>
                                            </td>
                                            <td><?= date('M j, Y H:i:s', strtotime($email['date_sent'])) ?></td>
                                            <td>
                                                <?php if ($email['open_count'] > 0): ?>
                                                    <span class="badge bg-success">
                                                        <i class="fas fa-eye me-1"></i>Opened
                                                    </span>
                                                <?php else: ?>
                                                    <span class="badge bg-secondary">
                                                        <i class="fas fa-eye-slash me-1"></i>Not Opened
                                                    </span>
                                                <?php endif; ?>
                                            </td>
                                            <td>
                                                <?php if ($email['open_count'] > 0): ?>
                                                    <span class="badge bg-primary"><?= (int)$email['open_count'] ?> times</span>
                                                <?php else: ?>
                                                    <span class="text-muted">0</span>
                                                <?php endif; ?>
                                            </td>
                                            <td>
                                                <?php if ($email['time_spent'] > 0): ?>
                                                    <span class="badge bg-info"><?= round($email['time_spent'], 1) ?>s</span>
                                                <?php else: ?>
                                                    <span class="text-muted">-</span>
                                                <?php endif; ?>
                                            </td>
                                            <td><span class="badge bg-info"><?= htmlspecialchars($email['source']) ?></span></td>
                                            <td><?= htmlspecialchars(substr($email['content'], 0, 50)) ?>...</td>
                    </tr>
                    <?php endforeach; ?>
                                    <?php else: ?>
                                        <tr>
                                            <td colspan="9" class="text-center py-4 text-muted">
                                                <i class="fas fa-envelope fa-3x mb-3 d-block"></i>
                                                <p class="mb-0">No recent emails found. <a href="main1.html" class="text-primary">Send your first email</a> to see it here.</p>
                                            </td>
                                        </tr>
                                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
                </div>
            </div>

            <!-- Performance Insights Section -->
            <div class="row g-4 mb-5">
                <div class="col-lg-6">
                    <div class="bg-white rounded shadow-sm p-4">
                        <h4 class="text-primary mb-4">📈 Top Performing Campaigns</h4>
                        <div class="list-group list-group-flush">
                            <div class="list-group-item d-flex justify-content-between align-items-center">
                                <div>
                                    <h6 class="mb-1">Newsletter #1</h6>
                                    <small class="text-muted">Latest campaign</small>
                                </div>
                                <span class="badge bg-success rounded-pill">85% Open Rate</span>
                            </div>
                            <div class="list-group-item d-flex justify-content-between align-items-center">
                                <div>
                                    <h6 class="mb-1">Product Launch</h6>
                                    <small class="text-muted">Marketing campaign</small>
                                </div>
                                <span class="badge bg-success rounded-pill">72% Open Rate</span>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col-lg-6">
                    <div class="bg-white rounded shadow-sm p-4">
                        <h4 class="text-primary mb-4">⏰ Best Send Times</h4>
                        <div class="list-group list-group-flush">
                            <div class="list-group-item d-flex justify-content-between align-items-center">
                                <div>
                                    <h6 class="mb-1">9:00 AM - 11:00 AM</h6>
                                    <small class="text-muted">Morning hours</small>
                                </div>
                                <span class="badge bg-success rounded-pill">High Engagement</span>
                            </div>
                            <div class="list-group-item d-flex justify-content-between align-items-center">
                                <div>
                                    <h6 class="mb-1">2:00 PM - 4:00 PM</h6>
                                    <small class="text-muted">Afternoon hours</small>
                                </div>
                                <span class="badge bg-warning rounded-pill">Medium Engagement</span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <!-- Dashboard Content End -->

    <!-- Footer -->
    <footer style="background: linear-gradient(135deg, #2c3e50, #34495e);" class="wow fadeIn" data-wow-delay="0.4s">
        <div class="container py-5">
            <div class="row g-5">
                <!-- Company Info Column -->
                <div class="col-lg-4 col-md-6">
                    <div class="footer-links pe-lg-5">
                        <h4 class="text-white mb-4 position-relative footer-heading">Bulk Email Service</h4>
                        <p class="text-light opacity-75 mb-4">Professional email solutions for modern businesses. We help you connect with your audience effectively through powerful email marketing tools.</p>
                        <div class="social-links d-flex gap-3">
                            <a href="#" class="btn btn-social btn-lg btn-light btn-hover"><i class="fab fa-facebook-f"></i></a>
                            <a href="#" class="btn btn-social btn-lg btn-light btn-hover"><i class="fab fa-twitter"></i></a>
                            <a href="#" class="btn btn-social btn-lg btn-light btn-hover"><i class="fab fa-instagram"></i></a>
                            <a href="#" class="btn btn-social btn-lg btn-light btn-hover"><i class="fab fa-linkedin-in"></i></a>
                        </div>
                    </div>
                </div>

                <!-- Quick Links Column -->
                <div class="col-lg-2 col-md-6">
                    <div class="footer-links">
                        <h4 class="text-white mb-4 position-relative footer-heading">Quick Links</h4>
                        <ul class="list-unstyled">
                            <li><a href="index1.html#home" class="d-inline-block text-light link-hover py-1">Home</a></li>
                            <li><a href="index1.html#about" class="d-inline-block text-light link-hover py-1">About</a></li>
                            <li><a href="index1.html#services" class="d-inline-block text-light link-hover py-1">Services</a></li>
                            <li><a href="index1.html#contact" class="d-inline-block text-light link-hover py-1">Contact</a></li>
                        </ul>
                    </div>
                </div>

                <!-- Services Column -->
                <div class="col-lg-3 col-md-6">
                    <div class="footer-links">
                        <h4 class="text-white mb-4 position-relative footer-heading">Services</h4>
                        <ul class="list-unstyled">
                            <li><a href="#" class="d-inline-block text-light link-hover py-1">Bulk Email Marketing</a></li>
                            <li><a href="#" class="d-inline-block text-light link-hover py-1">Campaign Analytics</a></li>
                            <li><a href="#" class="d-inline-block text-light link-hover py-1">Email Templates</a></li>
                            <li><a href="#" class="d-inline-block text-light link-hover py-1">List Management</a></li>
                            <li><a href="#" class="d-inline-block text-light link-hover py-1">Email Security</a></li>
                        </ul>
                    </div>
                </div>

                <!-- Contact Info Column -->
                <div class="col-lg-3 col-md-6">
                    <div class="footer-links">
                        <h4 class="text-white mb-4 position-relative footer-heading">Contact Info</h4>
                        <ul class="list-unstyled text-light">
                            <li class="mb-3 d-flex align-items-center">
                                <i class="fas fa-map-marker-alt me-3 fa-lg text-primary"></i>
                                Pandharpur, Maharashtra
                            </li>
                            <li class="mb-3 d-flex align-items-center">
                                <i class="fas fa-envelope me-3 fa-lg text-primary"></i>
                                bulkemailservice1@gmail.com
                            </li>
                            <li class="mb-3 d-flex align-items-center">
                                <i class="fas fa-phone-alt me-3 fa-lg text-primary"></i>
                                +91 8767102098
                            </li>
                        </ul>
                    </div>
                </div>
            </div>

            <!-- Copyright Section -->
            <div class="copyright text-center mt-5 pt-4 border-top border-secondary">
                <p class="mb-0 text-light opacity-75">&copy; 2024 Bulk Email Service. All Rights Reserved.</p>
            </div>
        </div>
    </footer>

    <!-- Back to top button -->
    <a href="#" class="back-to-top"><i class="fas fa-arrow-up"></i></a>

    <!-- JavaScript Libraries -->
    <script src="https://cdnjs.cloudflare.com/ajax/libs/wow/1.1.2/wow.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/jquery/3.6.0/jquery.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.0.2/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/OwlCarousel2/2.3.4/owl.carousel.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/waypoints/4.0.1/jquery.waypoints.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/Counter-Up/1.0.0/jquery.counterup.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/moment.js/2.29.1/moment.min.js"></script>
    <script
        src="https://cdnjs.cloudflare.com/ajax/libs/tempusdominus-bootstrap-4/5.1.2/js/tempusdominus-bootstrap-4.min.js"></script>

    <script>
        // Initialize WOW.js for animations
        new WOW().init();

        // Hide spinner when page is loaded
        $(document).ready(function () {
            $('#spinner').removeClass('show');
        });

        // Back to top button
        $(window).scroll(function () {
            if ($(this).scrollTop() > 300) {
                $('.back-to-top').fadeIn('slow');
            } else {
                $('.back-to-top').fadeOut('slow');
            }
        });

        $('.back-to-top').click(function (e) {
            e.preventDefault();
            $('html, body').animate({ scrollTop: 0 }, '300');
        });

        // Sticky Navbar
        $(window).scroll(function () {
            if ($(this).scrollTop() > 90) {
                $('.nav-bar').addClass('sticky-top shadow');
            } else {
                $('.nav-bar').removeClass('sticky-top shadow');
            }
        });

        // Export functionality
        function exportData(type) {
            if (type === 'campaigns') {
                // Export campaign data as CSV
                const data = <?= json_encode($campaigns ?? []) ?>;
                if (data.length === 0) {
                    alert('📭 No campaign data to export. Create some campaigns first!');
                    return;
                }
                const csv = convertToCSV(data);
                downloadCSV(csv, 'campaigns_export.csv');
            } else if (type === 'opens') {
                // Export opens data as CSV
                const data = <?= json_encode($recent_opens ?? []) ?>;
                if (data.length === 0) {
                    alert('📊 No email opens data to export. Send some emails first!');
                    return;
                }
                const csv = convertToCSV(data);
                downloadCSV(csv, 'opens_export.csv');
            } else if (type === 'recent_emails') {
                // Export recent emails data as CSV
                const data = <?= json_encode($recent_emails ?? []) ?>;
                if (data.length === 0) {
                    alert('📧 No recent emails to export. Send some emails first!');
                    return;
                }
                const csv = convertToCSV(data);
                downloadCSV(csv, 'recent_emails_export.csv');
            }
        }
        
        function convertToCSV(data) {
            if (data.length === 0) return '';
            
            const headers = Object.keys(data[0]);
            const csvContent = [
                headers.join(','),
                ...data.map(row => headers.map(header => `"${row[header] || ''}"`).join(','))
            ].join('\n');
            
            return csvContent;
        }
        
        function downloadCSV(csv, filename) {
            const blob = new Blob([csv], { type: 'text/csv' });
            const url = window.URL.createObjectURL(blob);
            const a = document.createElement('a');
            a.href = url;
            a.download = filename;
            a.click();
            window.URL.revokeObjectURL(url);
        }
        
        // Refresh data
        function refreshData() {
            location.reload();
        }
        
        // Show advanced analytics modal
        function showAnalytics() {
            alert('📈 Advanced Analytics:\n\n• Email performance trends\n• Recipient engagement patterns\n• Optimal send times\n• Device and location analytics\n• A/B testing results\n\nThis feature will show detailed analytics charts and insights.');
        }
        
        // Show device analytics
        function showDeviceAnalytics() {
            alert('📱 Device Analytics:\n\n• Mobile vs Desktop opens\n• Email client breakdown\n• Operating system distribution\n• Browser usage patterns\n\nTrack which devices your recipients use most.');
        }
        
        // Show time analytics
        function showTimeAnalytics() {
            alert('⏰ Time Analytics:\n\n• Best days to send emails\n• Optimal time slots\n• Time zone analysis\n• Engagement patterns by hour\n\nFind the perfect timing for your campaigns.');
        }
        
        // View campaign details
        function viewCampaignDetails(campaignId) {
            alert(`👁️ Campaign Details for ID: ${campaignId}\n\n• Detailed performance metrics\n• Recipient breakdown\n• Open timeline\n• Click tracking\n• Bounce analysis\n\nThis will show comprehensive campaign analytics.`);
        }
        
        // Duplicate campaign
        function duplicateCampaign(campaignId) {
            if (confirm(`📋 Duplicate Campaign ${campaignId}?\n\nThis will create a copy of the campaign for reuse.`)) {
                alert('Campaign duplicated successfully! Redirecting to compose page...');
                window.location.href = 'main1.html';
            }
        }
        
        // Auto-refresh every 30 seconds
        setInterval(function() {
            // Optional: Auto-refresh data
            // location.reload();
        }, 30000);
        
        // Add loading states
        function showLoading() {
            document.body.style.opacity = '0.7';
            document.body.style.pointerEvents = 'none';
        }
        
        function hideLoading() {
            document.body.style.opacity = '1';
            document.body.style.pointerEvents = 'auto';
        }
    </script>
</body>
</html>
