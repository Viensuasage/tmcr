<?php
// session_start();

// // Redirect if already logged in
// if (isset($_SESSION['role'])) {
//     if ($_SESSION['role'] === 'superadmin') {
//         header("Location: dashboard.php");
//         exit;
//     } elseif ($_SESSION['role'] === 'admin') {
//         header("Location: dashboard.php");
//         exit;
//     } else {
//         header("Location: dashboard.php");
//         exit;
//     }
// }
// ?>

<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=5.0, user-scalable=yes">
  <meta name="apple-mobile-web-app-capable" content="yes">
  <meta name="mobile-web-app-capable" content="yes">
  <title>TMCR & GIS - Tax Mapping and Land Management System</title>
  <!-- AdminLTE 3 CSS (includes Bootstrap 4) -->
  <link rel="stylesheet" href="dist/css/adminlte.min.css">
  <link rel="stylesheet" href="plugins/fontawesome-free/css/all.min.css">
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
  <style>
    * {
      margin: 0;
      padding: 0;
      box-sizing: border-box;
    }

    body {
      font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
      background: #f8f9fa;
      margin: 0;
      padding: 0;
      color: #333;
      line-height: 1.6;
    }

    /* Header Styles */
    .navbar {
      background: rgba(255, 255, 255, 0.95);
      backdrop-filter: blur(10px);
      box-shadow: 0 2px 20px rgba(0, 0, 0, 0.1);
      padding: 1rem 0;
      position: fixed;
      top: 0;
      width: 100%;
      z-index: 1000;
      transition: all 0.3s ease;
    }

    .navbar-brand {
      font-weight: 700;
      font-size: 1.5rem;
      color: #2c3e50;
    }

    .nav-link {
      font-weight: 500;
      color: #2c3e50 !important;
      margin: 0 0.5rem;
      transition: color 0.3s ease;
    }

    .nav-link:hover {
      color: #3498db !important;
    }

    .btn-login {
      background: linear-gradient(45deg, #3498db, #2980b9);
      color: white;
      border: none;
      padding: 0.5rem 1.5rem;
      border-radius: 25px;
      font-weight: 600;
      transition: all 0.3s ease;
    }

    .btn-login:hover {
      transform: translateY(-2px);
      box-shadow: 0 5px 15px rgba(52, 152, 219, 0.4);
      color: white;
    }

    /* Hero Section */
    .hero-section {
      background: linear-gradient(135deg, #667eea 0%,rgb(80, 157, 216) 100%);
      padding: 80px 0 120px 0;
      text-align: center;
      position: relative;
      overflow: hidden;
    }

    .hero-bg {
      position: absolute;
      top: 0;
      left: 0;
      width: 100%;
      height: 120%;
      background: url('dist/img/firstpage.png') no-repeat center center;
      background-size: 150% auto;
      background-position: center center;
      opacity: 0.3;
    }

    .hero-content {
      position: relative;
      z-index: 2;
      text-align: center;
      color: white;
      padding: 2rem 0;
    }

    .hero-title {
      font-size: 48px;
      font-weight: 700;
      color: white;
      margin-bottom: 20px;
      line-height: 1.2;
    }

    .hero-subtitle {
      font-size: 20px;
      color: rgba(255, 255, 255, 0.9);
      margin-bottom: 40px;
      max-width: 600px;
      margin-left: auto;
      margin-right: auto;
    }

    .hero-buttons {
      display: flex;
      gap: 20px;
      justify-content: center;
      flex-wrap: wrap;
    }

    .btn-hero {
      padding: 15px 30px;
      border: none;
      border-radius: 6px;
      font-size: 16px;
      font-weight: 600;
      cursor: pointer;
      transition: all 0.2s ease;
      text-decoration: none;
      display: inline-block;
    }

    .btn-primary-hero {
      background: #ff6b35;
      color: white;
    }

    .btn-primary-hero:hover {
      background: #e55a2b;
      transform: translateY(-1px);
      box-shadow: 0 2px 8px rgba(0,0,0,0.15);
    }

    .btn-secondary-hero {
      background: transparent;
      color: white;
      border: 2px solid white;
    }

    .btn-secondary-hero:hover {
      background: white;
      color: #667eea;
      transform: translateY(-1px);
      box-shadow: 0 2px 8px rgba(0,0,0,0.15);
    }

    .btn-outline-hero {
      background: transparent;
      color: #667eea;
      border: 2px solid #667eea;
    }

    .btn-outline-hero:hover {
      background: #667eea;
      color: white;
      transform: translateY(-1px);
      box-shadow: 0 2px 8px rgba(102, 126, 234, 0.3);
    }

    /* Features Section */
    .features-section {
      padding: 40px 0;
      background: white;
      position: relative;
      z-index: 1;
    }

    .section-title {
      text-align: center;
      font-size: 36px;
      font-weight: 600;
      color: #333;
      margin-bottom: 30px;
    }

    /* Extended background for System Features */
    .features-section::before {
      content: '';
      position: absolute;
      top: -50px;
      left: 0;
      width: 100%;
      height: 200px;
      background: url('dist/img/firstpage.png') no-repeat center center;
      background-size: 150% auto;
      background-position: center center;
      opacity: 0.1;
      z-index: -1;
    }

    .feature-card {
      background: white;
      border: 1px solid #dee2e6;
      border-radius: 8px;
      padding: 30px;
      text-align: center;
      box-shadow: 0 2px 10px rgba(0,0,0,0.1);
      transition: all 0.2s ease;
    }

    .feature-card:hover {
      transform: translateY(-5px);
      box-shadow: 0 4px 20px rgba(0,0,0,0.15);
    }

    .feature-icon {
      width: 80px;
      height: 80px;
      background: #f8f9fa;
      border-radius: 50%;
      display: flex;
      align-items: center;
      justify-content: center;
      margin: 0 auto 20px;
      font-size: 32px;
      color: #007bff;
    }

    .feature-title {
      font-size: 24px;
      font-weight: 600;
      color: #333;
      margin-bottom: 15px;
    }

    .feature-description {
      color: #6c757d;
      line-height: 1.6;
      margin: 0;
    }

    /* About Section */
    .about-section {
      padding: 5rem 0;
      background: white;
    }

    .about-content {
      display: flex;
      align-items: center;
      gap: 3rem;
    }

    .about-text {
      flex: 1;
    }

    .about-image {
      flex: 1;
      text-align: center;
    }

    .about-image img {
      max-width: 100%;
      border-radius: 15px;
      box-shadow: 0 10px 30px rgba(0, 0, 0, 0.1);
    }

    /* Contact Section */
    .contact-section {
      padding: 5rem 0;
      background: linear-gradient(135deg, #2c3e50 0%, #34495e 100%);
      color: white;
    }

    .contact-info {
      background: rgba(255, 255, 255, 0.1);
      border-radius: 15px;
      padding: 2rem;
      margin-bottom: 2rem;
      backdrop-filter: blur(10px);
      border: 1px solid rgba(255, 255, 255, 0.2);
    }

    .contact-item {
      display: flex;
      align-items: center;
      gap: 1rem;
      margin-bottom: 1rem;
    }

    .contact-icon {
      width: 40px;
      height: 40px;
      background: rgba(255, 255, 255, 0.2);
      border-radius: 50%;
      display: flex;
      align-items: center;
      justify-content: center;
      color: white;
    }

    /* Footer */
    .footer {
      background: #333;
      color: white;
      padding: 40px 0;
      text-align: center;
    }

    .footer-content {
      max-width: 1200px;
      margin: 0 auto;
      padding: 0 20px;
    }

    .footer h3 {
      color: #007bff;
      margin-bottom: 20px;
    }

    .footer p {
      color: #bdc3c7;
      margin-bottom: 20px;
    }

    .footer-links {
      display: flex;
      gap: 20px;
      justify-content: center;
      flex-wrap: wrap;
    }

    .footer-links a {
      color: #007bff;
      text-decoration: none;
      transition: color 0.2s ease;
    }

    .footer-links a:hover {
      color: #0056b3;
    }

    .footer-bottom {
      border-top: 1px solid #34495e;
      padding-top: 1rem;
      text-align: center;
      color: #95a5a6;
    }

    /* Responsive Design - Enhanced for Mobile */
    @media (max-width: 768px) {
      body {
        font-size: 14px;
      }

      .navbar {
        padding: 0.5rem 0;
      }

      .navbar-brand {
        font-size: 1.2rem;
      }

      .navbar-toggler {
        border: 2px solid rgba(0, 0, 0, 0.1);
        padding: 0.5rem;
      }

      .hero-section {
        padding: 60px 0 80px 0;
      }

      .hero-title {
        font-size: 2rem;
        padding: 0 15px;
      }
      
      .hero-subtitle {
        font-size: 1rem;
        padding: 0 15px;
      }
      
      .hero-buttons {
        flex-direction: column;
        align-items: stretch;
        padding: 0 15px;
      }
      
      .btn-hero {
        width: 100%;
        margin-bottom: 10px;
      }
      
      .features-section {
        padding: 30px 0;
      }

      .feature-card {
        margin-bottom: 15px;
      }

      .about-content {
        flex-direction: column;
        text-align: center;
      }

      .about-section {
        padding: 30px 0;
      }

      .contact-section {
        padding: 30px 0;
      }
      
      .section-title {
        font-size: 1.75rem;
      }

      .footer {
        padding: 30px 0;
      }

      .footer-links {
        flex-direction: column;
        gap: 10px;
      }
    }

    /* Extra small devices */
    @media (max-width: 480px) {
      .hero-title {
        font-size: 1.5rem;
      }

      .hero-subtitle {
        font-size: 0.875rem;
      }

      .navbar-brand {
        font-size: 1rem;
      }

      .feature-card {
        padding: 20px 15px;
      }

      .feature-icon {
        width: 60px;
        height: 60px;
        font-size: 24px;
      }

      .feature-title {
        font-size: 1.1rem;
      }
    }

    /* Animations */
    .fade-in {
      opacity: 0;
      transform: translateY(30px);
      transition: all 0.6s ease;
    }

    .fade-in.visible {
      opacity: 1;
      transform: translateY(0);
    }
  </style>
</head>
<body>
  <!-- Navigation -->
  <nav class="navbar navbar-expand-lg">
    <div class="container">
      <a class="navbar-brand" href="#" style="position: absolute; left: 0; margin-left: 0;">
        <i class="fas fa-map-marked-alt mr-2"></i>TMCR & GIS
      </a>
      <button class="navbar-toggler" type="button" data-toggle="collapse" data-target="#navbarNav">
        <span class="navbar-toggler-icon"></span>
      </button>
      <div class="collapse navbar-collapse" id="navbarNav">
        <ul class="navbar-nav ml-auto">
          <li class="nav-item">
            <a class="nav-link" href="#home">Home</a>
          </li>
          <li class="nav-item">
            <a class="nav-link" href="#features">Features</a>
          </li>
          <li class="nav-item">
            <a class="nav-link" href="#about">About</a>
          </li>
          <li class="nav-item">
            <a class="nav-link" href="#contact">Contact</a>
          </li>
          <li class="nav-item">
            <a href="login.php" class="btn btn-login">Login</a>
          </li>
        </ul>
      </div>
    </div>
  </nav>

  <!-- Hero Section -->
  <section id="home" class="hero-section">
    <div class="hero-bg"></div>
    <div class="container">
      <div class="hero-content">
        <h1 class="hero-title">TMCR & GIS Integration</h1>
        <p class="hero-subtitle">Tax Mapping and Land Management System</p>
        <div class="hero-buttons">
          <a href="owner_auth.php?fresh=1" class="btn btn-hero btn-secondary-hero">
            <i class="fas fa-home mr-2"></i> Property Owner Signup
          </a>
        </div>
      </div>
    </div>
  </section>

  <!-- Features Section -->
  <section id="features" class="features-section">
    <div class="container">
      <h2 class="section-title">System Features</h2>
      <div class="row g-4">
        <div class="col-lg-4 col-md-6">
          <div class="feature-card fade-in">
            <div class="feature-icon">
              <i class="fas fa-map"></i>
            </div>
            <h4 class="feature-title">GIS Mapping</h4>
            <p class="feature-description">Advanced Geographic Information System for precise property mapping and spatial analysis.</p>
          </div>
        </div>
        <div class="col-lg-4 col-md-6">
          <div class="feature-card fade-in">
            <div class="feature-icon">
              <i class="fas fa-calculator"></i>
            </div>
            <h4 class="feature-title">Tax Computation</h4>
            <p class="feature-description">Automated tax calculation system with assessment levels and rate management.</p>
          </div>
        </div>
        <div class="col-lg-4 col-md-6">
          <div class="feature-card fade-in">
            <div class="feature-icon">
              <i class="fas fa-users"></i>
            </div>
            <h4 class="feature-title">Owner Management</h4>
            <p class="feature-description">Comprehensive property owner database with co-ownership support.</p>
          </div>
        </div>
        <div class="col-lg-4 col-md-6">
          <div class="feature-card fade-in">
            <div class="feature-icon">
              <i class="fas fa-building"></i>
            </div>
            <h4 class="feature-title">Property Registration</h4>
            <p class="feature-description">Streamlined property registration for land, buildings, and machinery.</p>
          </div>
        </div>
        <div class="col-lg-4 col-md-6">
          <div class="feature-card fade-in">
            <div class="feature-icon">
              <i class="fas fa-chart-line"></i>
            </div>
            <h4 class="feature-title">Assessment Management</h4>
            <p class="feature-description">Dynamic assessment level management with classification systems.</p>
          </div>
        </div>
        <div class="col-lg-4 col-md-6">
          <div class="feature-card fade-in">
            <div class="feature-icon">
              <i class="fas fa-shield-alt"></i>
            </div>
            <h4 class="feature-title">Security & Access Control</h4>
            <p class="feature-description">Role-based access control with superadmin and operator privileges.</p>
          </div>
        </div>
      </div>
    </div>
  </section>

  <!-- About Section -->
  <section id="about" class="about-section">
    <div class="container">
      <div class="row align-items-center">
        <div class="col-lg-6">
          <h2 class="section-title text-start">About Our System</h2>
          <p class="lead mb-4">The TMCR & GIS Integration System is a comprehensive solution designed to modernize tax mapping and land management operations.</p>
          <p class="mb-4">Our system integrates cutting-edge GIS technology with robust tax computation algorithms to provide accurate property assessments and efficient land management capabilities.</p>
          <div class="row g-3">
            <div class="col-6">
              <div class="d-flex align-items-center">
                <i class="fas fa-check-circle text-success me-2"></i>
                <span>Real-time Updates</span>
              </div>
            </div>
            <div class="col-6">
              <div class="d-flex align-items-center">
                <i class="fas fa-check-circle text-success me-2"></i>
                <span>Data Accuracy</span>
              </div>
            </div>
            <div class="col-6">
              <div class="d-flex align-items-center">
                <i class="fas fa-check-circle text-success me-2"></i>
                <span>User-Friendly</span>
              </div>
            </div>
            <div class="col-6">
              <div class="d-flex align-items-center">
                <i class="fas fa-check-circle text-success me-2"></i>
                <span>24/7 Support</span>
              </div>
            </div>
          </div>
        </div>
        <div class="col-lg-6">
          <div class="about-image">
            <img src="dist/img/firstpage.png" alt="System Overview" class="img-fluid">
          </div>
        </div>
      </div>
    </div>
  </section>

  <!-- Contact Section -->
  <section id="contact" class="contact-section">
    <div class="container">
      <h2 class="section-title text-white">Contact Information</h2>
      <div class="row">
        <div class="col-lg-8 mx-auto">
          <div class="contact-info">
            <div class="contact-item">
              <div class="contact-icon">
                <i class="fas fa-map-marker-alt"></i>
              </div>
              <div>
                <strong>Address:</strong><br>
                City Hall, Bago City, Negros Occidental, Philippines
              </div>
            </div>
            <div class="contact-item">
              <div class="contact-icon">
                <i class="fas fa-phone"></i>
              </div>
              <div>
                <strong>Phone:</strong><br>
                +63 (34) 123-4567
              </div>
            </div>
            <div class="contact-item">
              <div class="contact-icon">
                <i class="fas fa-envelope"></i>
              </div>
              <div>
                <strong>Email:</strong><br>
                info@bagocity.gov.ph
              </div>
            </div>
            <div class="contact-item">
              <div class="contact-icon">
                <i class="fas fa-clock"></i>
              </div>
              <div>
                <strong>Office Hours:</strong><br>
                Monday - Friday: 8:00 AM - 5:00 PM
              </div>
            </div>
          </div>
        </div>
      </div>
    </div>
  </section>

  <!-- Footer -->
  <footer class="footer">
    <div class="container">
      <div class="footer-content">
        <div class="footer-section">
          <h5>TMCR & GIS System</h5>
          <p>Advanced tax mapping and land management solution for modern municipalities.</p>
          <div class="social-links mt-3">
            <a href="#" class="me-3"><i class="fab fa-facebook"></i></a>
            <a href="#" class="me-3"><i class="fab fa-twitter"></i></a>
            <a href="#" class="me-3"><i class="fab fa-linkedin"></i></a>
          </div>
        </div>
        <div class="footer-section">
          <h5>Quick Links</h5>
          <a href="#home">Home</a>
          <a href="#features">Features</a>
          <a href="#about">About</a>
          <a href="#contact">Contact</a>
        </div>
        <div class="footer-section">
          <h5>Services</h5>
          <a href="#">Property Registration</a>
          <a href="#">Tax Assessment</a>
          <a href="#">GIS Mapping</a>
          <a href="#">Owner Management</a>
        </div>
        <div class="footer-section">
          <h5>Support</h5>
          <a href="#">Help Center</a>
          <a href="#">Documentation</a>
          <a href="#">Training</a>
          <a href="#">Contact Support</a>
        </div>
      </div>
      <div class="footer-bottom">
        <p>&copy; 2024 TMCR & GIS System. All rights reserved. | Bago City Government</p>
      </div>
    </div>
  </footer>

  <!-- Bootstrap JS -->
  <!-- AdminLTE 3 JS (includes Bootstrap 4) -->
  <script src="dist/js/adminlte.min.js"></script>
  
  <!-- Custom Scripts -->
  <script>
    // Smooth scrolling for navigation links
    document.querySelectorAll('a[href^="#"]').forEach(anchor => {
      anchor.addEventListener('click', function (e) {
        e.preventDefault();
        const target = document.querySelector(this.getAttribute('href'));
        if (target) {
          target.scrollIntoView({
            behavior: 'smooth',
            block: 'start'
          });
        }
      });
    });

    // Fade-in animation on scroll
    const observerOptions = {
      threshold: 0.1,
      rootMargin: '0px 0px -50px 0px'
    };

    const observer = new IntersectionObserver((entries) => {
      entries.forEach(entry => {
        if (entry.isIntersecting) {
          entry.target.classList.add('visible');
        }
      });
    }, observerOptions);

    document.querySelectorAll('.fade-in').forEach(el => {
      observer.observe(el);
    });

    // Navbar background change on scroll
    window.addEventListener('scroll', () => {
      const navbar = document.querySelector('.navbar');
      if (window.scrollY > 100) {
        navbar.style.background = 'rgba(255, 255, 255, 0.98)';
        navbar.style.boxShadow = '0 2px 20px rgba(0, 0, 0, 0.15)';
      } else {
        navbar.style.background = 'rgba(255, 255, 255, 0.95)';
        navbar.style.boxShadow = '0 2px 20px rgba(0, 0, 0, 0.1)';
      }
    });
  </script>
  
  <!-- Bootstrap 4 JavaScript -->
  <script src="https://cdn.jsdelivr.net/npm/jquery@3.6.0/dist/jquery.min.js"></script>
  <script src="https://cdn.jsdelivr.net/npm/bootstrap@4.6.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
