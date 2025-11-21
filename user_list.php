<?php
session_start();
require 'db_connect.php';

if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'superadmin') {
    header("Location: index.php");
    exit;
}

if (isset($_GET['delete'])) {
    $stmt = $pdo->prepare("DELETE FROM admin WHERE id = ?");
    $stmt->execute([$_GET['delete']]);
    header("Location: user_list.php?success=User deleted successfully.");
    exit;
}

$search = $_GET['search'] ?? '';
$stmt = $pdo->prepare("SELECT * FROM admin WHERE full_name LIKE ? OR username LIKE ? ORDER BY id DESC");
$stmt->execute(["%$search%", "%$search%"]);
$users = $stmt->fetchAll();
?>


<?php 
$page_title = "User Management";
include 'includes/header.php'; 
?>
<body class="hold-transition sidebar-mini layout-fixed">
<div class="wrapper">
  <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" />
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/leaflet-draw@1.0.4/dist/leaflet.draw.css" />
  <style>
    :root {
      --primary-blue: #1e88e5;
      --light-blue: #90caf9;
      --sky-blue: #87CEEB;
      --light-yellow: #FFFACD;
      --gold: #FFD700;
      --light-gray: #f8f9fa;
    }
    
    body { 
      background: linear-gradient(to bottom, #f0f8ff, #e6f7ff);
      font-family: 'Source Sans Pro', sans-serif;
    }

    /* Non-scrollable Sidebar */
    .main-sidebar {
      overflow: hidden !important;
    }

    .main-sidebar .sidebar {
      overflow: visible !important;
    }
    
    .main-header, .main-sidebar, .main-footer { 
      background-color: var(--sky-blue) !important; 
      border-color: var(--light-blue);
    }
    
    .brand-link { 
      background-color: var(--primary-blue) !important; 
      color: white !important;
      border-bottom: 2px solid var(--gold);
    }
    
    .brand-link .brand-text { 
      font-weight: bold; 
      font-size: 1.2rem; 
      text-shadow: 1px 1px 2px rgba(0,0,0,0.2);
    }
    
    /* Sidebar: follow global uniform style */
    .nav-sidebar .nav-item>.nav-link { }
    .nav-sidebar .nav-item>.nav-link.active { 
      background-color: #007bff !important; 
      color: #ffffff !important; 
      box-shadow: none !important;
    }
    
    .info-box { 
      border-radius: 10px; 
      box-shadow: 0 4px 8px rgba(0,0,0,0.1);
      border: 1px solid rgba(0,0,0,0.05);
      transition: transform 0.3s, box-shadow 0.3s;
      background: white;
      overflow: hidden;
    }

    /* Global search button styling */
    .btn[type="submit"]:has(.fas.fa-search),
    .btn:has(.fas.fa-search),
    button:has(.fas.fa-search) {
        background-color: #007bff !important;
        border-color: #007bff !important;
        color: white !important;
        border-radius: 6px;
        padding: 8px 16px;
        font-weight: 500;
        transition: all 0.3s ease;
    }

    .btn[type="submit"]:has(.fas.fa-search):hover,
    .btn:has(.fas.fa-search):hover,
    button:has(.fas.fa-search):hover {
        background-color: #0056b3 !important;
        border-color: #0056b3 !important;
        color: white !important;
        transform: translateY(-1px);
        box-shadow: 0 2px 4px rgba(0, 123, 255, 0.3);
    }

    .btn[type="submit"]:has(.fas.fa-search) i,
    .btn:has(.fas.fa-search) i,
    button:has(.fas.fa-search) i {
        color: white !important;
        font-size: 1rem;
    }

    /* Global add button styling */
    .btn-success:has(.fas.fa-plus),
    .btn-success:has(.fas.fa-plus-circle),
    .btn-success:has(.fas.fa-user-plus),
    .btn-primary:has(.fas.fa-plus),
    .btn-primary:has(.fas.fa-plus-circle),
    .btn-primary:has(.fas.fa-user-plus),
    a.btn-success:has(.fas.fa-plus),
    a.btn-success:has(.fas.fa-plus-circle),
    a.btn-success:has(.fas.fa-user-plus),
    a.btn-primary:has(.fas.fa-plus),
    a.btn-primary:has(.fas.fa-plus-circle),
    a.btn-primary:has(.fas.fa-user-plus) {
        background-color: #28a745 !important;
        border-color: #28a745 !important;
        color: white !important;
        border-radius: 6px;
        padding: 8px 16px;
        font-weight: 500;
        transition: all 0.3s ease;
    }

    .btn-success:has(.fas.fa-plus):hover,
    .btn-success:has(.fas.fa-plus-circle):hover,
    .btn-success:has(.fas.fa-user-plus):hover,
    .btn-primary:has(.fas.fa-plus):hover,
    .btn-primary:has(.fas.fa-plus-circle):hover,
    .btn-primary:has(.fas.fa-user-plus):hover,
    a.btn-success:has(.fas.fa-plus):hover,
    a.btn-success:has(.fas.fa-plus-circle):hover,
    a.btn-success:has(.fas.fa-user-plus):hover,
    a.btn-primary:has(.fas.fa-plus):hover,
    a.btn-primary:has(.fas.fa-plus-circle):hover,
    a.btn-primary:has(.fas.fa-user-plus):hover {
        background-color: #218838 !important;
        border-color: #218838 !important;
        color: white !important;
        transform: translateY(-1px);
        box-shadow: 0 2px 4px rgba(40, 167, 69, 0.3);
    }

    .btn-success:has(.fas.fa-plus) i,
    .btn-success:has(.fas.fa-plus-circle) i,
    .btn-success:has(.fas.fa-user-plus) i,
    .btn-primary:has(.fas.fa-plus) i,
    .btn-primary:has(.fas.fa-plus-circle) i,
    .btn-primary:has(.fas.fa-user-plus) i,
    a.btn-success:has(.fas.fa-plus) i,
    a.btn-success:has(.fas.fa-plus-circle) i,
    a.btn-success:has(.fas.fa-user-plus) i,
    a.btn-primary:has(.fas.fa-plus) i,
    a.btn-primary:has(.fas.fa-plus-circle) i,
    a.btn-primary:has(.fas.fa-user-plus) i {
        color: white !important;
        font-size: 1rem;
    }
    
    .info-box:hover {
      transform: translateY(-5px);
      box-shadow: 0 8px 16px rgba(0,0,0,0.15);
    }
    
    .info-box-icon {
      display: flex;
      align-items: center;
      justify-content: center;
      font-size: 2rem;
      color: white;
    }
    
    .card {
      border-radius: 10px;
      box-shadow: 0 4px 8px rgba(0,0,0,0.05);
      border: none;
      overflow: hidden;
    }
    
    .card-header {
      background: linear-gradient(to right, var(--primary-blue), var(--sky-blue));
      color: white;
      font-weight: bold;
      border-radius: 10px 10px 0 0 !important;
    }
    
    .dashboard-title {
      color: var(--primary-blue);
      text-shadow: 1px 1px 2px rgba(0,0,0,0.1);
      border-bottom: 2px solid var(--light-yellow);
      padding-bottom: 10px;
      margin-bottom: 20px;
    }
    
    .stat-number {
      font-size: 2.5rem;
      font-weight: bold;
      color: var(--primary-blue);
    }
    
    .stat-label {
      font-size: 1rem;
      color: #555;
      font-weight: 600;
    }
    
    .progress {
      height: 8px;
      border-radius: 4px;
    }
    
    .recent-transaction {
      border-left: 3px solid var(--primary-blue);
      padding-left: 10px;
      margin-bottom: 15px;
      transition: all 0.3s;
    }
    
    .recent-transaction:hover {
      background-color: #e3f2fd;
      transform: translateX(5px);
    }
    
    .chart-container {
      background: white;
      border-radius: 10px;
      padding: 20px;
      box-shadow: 0 4px 8px rgba(0,0,0,0.05);
      height: 100%;
    }
    
    .system-status {
      display: flex;
      align-items: center;
      margin-bottom: 10px;
    }
    
    .status-indicator {
      width: 12px;
      height: 12px;
      border-radius: 50%;
      margin-right: 10px;
    }
    
    .status-online { background-color: #4CAF50; }
    .status-warning { background-color: #FFC107; }
    .status-offline { background-color: #F44336; }
    
    .quick-links {
      display: grid;
      grid-template-columns: repeat(2, 1fr);
      gap: 10px;
      margin-top: 20px;
    }
    
    .quick-link {
      background: white;
      border-radius: 8px;
      padding: 15px;
      text-align: center;
      box-shadow: 0 2px 4px rgba(0,0,0,0.05);
      transition: all 0.3s;
      border: 1px solid #e0e0e0;
    }
    
    .quick-link:hover {
      transform: translateY(-3px);
      box-shadow: 0 5px 15px rgba(0,0,0,0.1);
      border-color: var(--primary-blue);
    }
    
    .quick-link i {
      font-size: 1.8rem;
      color: var(--primary-blue);
      margin-bottom: 10px;
    }
    
    .quick-link span {
      display: block;
      font-weight: 600;
      color: #333;
    }
  </style>
</head>
<body class="hold-transition sidebar-mini layout-fixed">
<div class="wrapper">
<?php include 'includes/sidebar.php'; ?>



<div class="content-wrapper p-4">
    <section class="content-header">
        <h1>User List</h1>
    </section>

    <section class="content">
        <?php if (isset($_GET['success'])): ?>
            <div class="alert alert-success"><?= htmlspecialchars($_GET['success']) ?></div>
        <?php endif; ?>

        <form method="GET" class="mb-3">
            <div class="input-group">
                <input type="text" name="search" class="form-control" placeholder="Search..." value="<?= htmlspecialchars($search) ?>">
                                  <button class="btn btn-outline-secondary"><i class="fas fa-search"></i></button>
            </div>
        </form>

                 <a href="add_user.php" class="btn btn-primary mb-3"><i class="fas fa-plus"></i> Add New User</a>

        <div class="card">
            <div class="card-body p-0">
                <table class="table table-bordered table-striped">
                    <thead>
                        <tr>
                            <th>#</th>
                            <th>Full Name</th>
                            <th>Username</th>
                            <th>Email</th>
                            <th>Role</th>
                            <th>Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($users as $user): ?>
                            <tr>
                                <td><?= $user['id'] ?></td>
                                <td><?= htmlspecialchars($user['full_name']) ?></td>
                                <td><?= htmlspecialchars($user['username']) ?></td>
                                <td><?= htmlspecialchars($user['email']) ?></td>
                                <td><span class="badge badge-<?= $user['role'] === 'superadmin' ? 'danger' : 'info' ?>"><?= ucfirst($user['role']) ?></span></td>
                                <td>
                                    <?php if ($user['id'] != $_SESSION['user_id']): ?>
                                        <a href="?delete=<?= $user['id'] ?>" class="btn btn-danger btn-sm" onclick="return confirm('Delete this user?')"><i class="fas fa-trash"></i></a>
                                    <?php else: ?>
                                        <span class="text-muted">You</span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                        <?php if (empty($users)): ?>
                            <tr><td colspan="6" class="text-center">No users found.</td></tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </section>
</div>

</div> <!-- End content-wrapper -->
</div> <!-- End wrapper -->
</body>
<?php include 'includes/footer.php'; ?>
