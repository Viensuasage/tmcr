<?php
session_start();
require 'db_connect.php';

if (!isset($_SESSION['user_id']) || !in_array($_SESSION['user_role'], ['superadmin', 'admin'])) {
    header("Location: index.php");
    exit;
}

// Set page title for the header
$page_title = "Land Assessment Level Demo";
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
        
        <div class="alert alert-info">
          <h4><i class="fas fa-info-circle"></i> How Land Assessment Levels Work</h4>
          <p>When you choose <strong>"Land"</strong> as the Kind in <code>add_assessment.php</code>, the system will automatically display the correct assessment level percentage based on your selected classification.</p>
        </div>

        <!-- Land Assessment Level Table -->
        <div class="card card-info">
          <div class="card-header">
            <h3 class="card-title">
              <i class="fas fa-map"></i> Land Assessment Level Reference Table
            </h3>
          </div>
          <div class="card-body">
            <div class="table-responsive">
              <table class="table table-bordered table-striped">
                <thead class="thead-dark">
                  <tr>
                    <th>Property Classification</th>
                    <th>Market Value Range</th>
                    <th>Assessment Level</th>
                    <th>Example Calculation</th>
                  </tr>
                </thead>
                <tbody>
                  <tr>
                    <td><strong>Residential</strong></td>
                    <td>All Values</td>
                    <td><span class="badge badge-success">9%</span></td>
                    <td>₱500,000 × 9% = ₱45,000</td>
                  </tr>
                  <tr>
                    <td><strong>Agricultural</strong></td>
                    <td>All Values</td>
                    <td><span class="badge badge-success">22%</span></td>
                    <td>₱500,000 × 22% = ₱110,000</td>
                  </tr>
                  <tr>
                    <td><strong>Commercial</strong></td>
                    <td>All Values</td>
                    <td><span class="badge badge-success">23%</span></td>
                    <td>₱500,000 × 23% = ₱115,000</td>
                  </tr>
                  <tr>
                    <td><strong>Industrial</strong></td>
                    <td>All Values</td>
                    <td><span class="badge badge-success">23%</span></td>
                    <td>₱500,000 × 23% = ₱115,000</td>
                  </tr>
                  <tr>
                    <td><strong>Mineral</strong></td>
                    <td>All Values</td>
                    <td><span class="badge badge-success">20%</span></td>
                    <td>₱500,000 × 20% = ₱100,000</td>
                  </tr>
                  <tr>
                    <td><strong>Timber Land</strong></td>
                    <td>All Values</td>
                    <td><span class="badge badge-success">20%</span></td>
                    <td>₱500,000 × 20% = ₱100,000</td>
                  </tr>
                </tbody>
              </table>
            </div>
          </div>
        </div>

        <!-- Step-by-Step Demo -->
        <div class="card card-primary">
          <div class="card-header">
            <h3 class="card-title">
              <i class="fas fa-play-circle"></i> Step-by-Step Demo
            </h3>
          </div>
          <div class="card-body">
            <div class="row">
              <div class="col-md-6">
                <h5><i class="fas fa-list-ol"></i> Steps in add_assessment.php:</h5>
                <ol>
                  <li><strong>Select Kind:</strong> Choose "Land"</li>
                  <li><strong>Select Class:</strong> Choose any classification (e.g., "Residential")</li>
                  <li><strong>Enter Area:</strong> Input area in square meters</li>
                  <li><strong>Enter Unit Value:</strong> Input unit value per sq.m</li>
                  <li><strong>System Calculates:</strong> Market Value = Area × Unit Value</li>
                  <li><strong>System Looks Up:</strong> Assessment Level from database</li>
                  <li><strong>System Displays:</strong> Assessment Level percentage automatically</li>
                </ol>
              </div>
              <div class="col-md-6">
                <h5><i class="fas fa-calculator"></i> Example:</h5>
                <div class="alert alert-light">
                  <strong>Input:</strong><br>
                  • Kind: <span class="badge badge-info">Land</span><br>
                  • Class: <span class="badge badge-info">Residential</span><br>
                  • Area: <span class="badge badge-info">100 sq.m</span><br>
                  • Unit Value: <span class="badge badge-info">₱5,000/sq.m</span><br><br>
                  
                  <strong>Calculation:</strong><br>
                  • Market Value: 100 × ₱5,000 = <span class="badge badge-success">₱500,000</span><br>
                  • Assessment Level: <span class="badge badge-success">9%</span> (from database)<br>
                  • Assessment Value: ₱500,000 × 9% = <span class="badge badge-success">₱45,000</span>
                </div>
              </div>
            </div>
          </div>
        </div>

        <!-- Test Results -->
        <div class="card card-success">
          <div class="card-header">
            <h3 class="card-title">
              <i class="fas fa-check-circle"></i> Database Test Results
            </h3>
          </div>
          <div class="card-body">
            <?php
            try {
                $landTests = [
                    ['land', 'residential', 100000],
                    ['land', 'agricultural', 500000],
                    ['land', 'commercial', 1000000],
                    ['land', 'industrial', 2000000],
                    ['land', 'mineral', 300000],
                    ['land', 'timber land', 400000]
                ];
                
                echo "<div class='row'>";
                foreach ($landTests as $test) {
                    $kind = $test[0];
                    $propertyClass = $test[1];
                    $marketValue = $test[2];
                    
                    $stmt = $pdo->prepare("
                        SELECT assessment_level, min_value, max_value, kind, property_type
                        FROM assessment_levels 
                        WHERE LOWER(kind) = LOWER(?) 
                        AND LOWER(property_type) = LOWER(?)
                        AND ? BETWEEN min_value AND max_value 
                        AND effectivity_year = 2025
                        ORDER BY assessment_level DESC 
                        LIMIT 1
                    ");
                    
                    $stmt->execute([$kind, $propertyClass, $marketValue]);
                    $result = $stmt->fetch(PDO::FETCH_ASSOC);
                    
                    echo "<div class='col-md-6 mb-2'>";
                    if ($result) {
                        echo "<div class='alert alert-success'>";
                        echo "<strong>✅ {$propertyClass}</strong><br>";
                        echo "Market Value: ₱" . number_format($marketValue) . "<br>";
                        echo "Assessment Level: <strong>" . ($result['assessment_level'] * 100) . "%</strong>";
                        echo "</div>";
                    } else {
                        echo "<div class='alert alert-danger'>";
                        echo "<strong>❌ {$propertyClass}</strong><br>";
                        echo "Market Value: ₱" . number_format($marketValue) . "<br>";
                        echo "Assessment Level: <strong>Not Found</strong>";
                        echo "</div>";
                    }
                    echo "</div>";
                }
                echo "</div>";
                
            } catch (PDOException $e) {
                echo "<div class='alert alert-danger'>❌ Error: " . $e->getMessage() . "</div>";
            }
            ?>
          </div>
        </div>

        <div class="text-center mt-3">
          <a href="add_assessment.php" class="btn btn-primary btn-lg">
            <i class="fas fa-plus"></i> Try It Now - Add Assessment
          </a>
          <a href="assessment_levels.php" class="btn btn-info btn-lg">
            <i class="fas fa-table"></i> View Assessment Levels
          </a>
        </div>

      </div>
    </div>
  </section>
</div>

<?php include 'includes/footer.php'; ?>
