<?php
session_start();
require 'db_connect.php';

// Allow superadmin, admin, and operator to access (operators have full functionality except assessment level modifications)
if (!isset($_SESSION['user_id']) || !in_array($_SESSION['user_role'], ['superadmin', 'computer_operator'])) {
    header("Location: index.php");
    exit;
}

// Fetch owners for dropdown
$owners = $pdo->query("SELECT Owner_ID, Fname, Mname, Lname FROM owner ORDER BY Lname ASC")->fetchAll(PDO::FETCH_ASSOC);

$selectedOwnerId = $_GET['owner_id'] ?? null;

$transactions = [];
if ($selectedOwnerId) {
    $stmt = $pdo->prepare("SELECT * FROM transactions WHERE owner_id = ? ORDER BY created_at DESC");
    $stmt->execute([$selectedOwnerId]);
    $transactions = $stmt->fetchAll(PDO::FETCH_ASSOC);
}

// Set page title for the header
$page_title = "Owner Tax Transactions";
?>

<?php include 'includes/header.php'; ?>

<!-- Include the sidebar -->
<?php include 'includes/sidebar.php'; ?>

<!-- Content Wrapper -->
<div class="content-wrapper">
  <!-- Content Header -->
  <section class="content-header">
    <div class="container-fluid">
      <div class="row mb-2">
        <div class="col-sm-6">
          <h1 class="page-title"><?php echo $page_title; ?></h1>
        </div>
        <div class="col-sm-6">
          <ol class="breadcrumb float-sm-right">
            <li class="breadcrumb-item"><a href="dashboard.php">Home</a></li>
            <li class="breadcrumb-item active"><?php echo $page_title; ?></li>
          </ol>
        </div>
      </div>
    </div>
  </section>

  <!-- Main content -->
  <section class="content">
    <div class="container-fluid">
      <div class="main-content">
        <div class="card">
          <div class="card-header">Select Owner</div>
          <div class="card-body">
            <form method="get">
              <div class="form-group">
                <label>Owner:</label>
                <select name="owner_id" class="form-control" required>
                  <option value="">-- Select Owner --</option>
                  <?php foreach ($owners as $o): ?>
                    <option value="<?= $o['Owner_ID'] ?>" <?= ($selectedOwnerId == $o['Owner_ID']) ? 'selected' : '' ?>>
                      <?= htmlspecialchars("{$o['Fname']} {$o['Mname']} {$o['Lname']}") ?>
                    </option>
                  <?php endforeach; ?>
                </select>
              </div>
              <button class="btn btn-primary">View Transactions</button>
            </form>

            <?php if ($selectedOwnerId && $transactions): ?>
              <h4 class="mt-4">Transactions for Selected Owner</h4>
              <table class="table table-bordered">
                <thead>
                  <tr>
                    <th>#</th>
                    <th>Tax Year</th>
                    <th>Total Due (₱)</th>
                    <th>Date Saved</th>
                  </tr>
                </thead>
                <tbody>
                  <?php foreach ($transactions as $i => $t): ?>
                    <tr>
                      <td><?= $i + 1 ?></td>
                      <td><?= htmlspecialchars($t['tax_year']) ?></td>
                      <td>₱<?= isset($t['total_due']) ? number_format($t['total_due'], 2) : '0.00' ?></td>
                      <td><?= date("F d, Y h:i A", strtotime($t['created_at'])) ?></td>
                    </tr>
                  <?php endforeach; ?>
                </tbody>
              </table>
            <?php elseif ($selectedOwnerId): ?>
              <div class="alert alert-warning mt-4">No transactions found for this owner.</div>
            <?php endif; ?>

          </div>
        </div>
      </div>
    </div>
  </section>
</div>

<?php include 'includes/footer.php'; ?>
