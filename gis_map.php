<?php
session_start();
require 'db_connect.php';

// Allow superadmin, admin, and operator to access
if (!isset($_SESSION['user_id']) || !in_array($_SESSION['user_role'], ['superadmin', 'computer_operator'])) {
    header("Location: index.php");
    exit;
}

// Set page title for the header
$page_title = "GIS Property Map";
?>

<?php include 'includes/header.php'; ?>

<!-- Include the sidebar -->
<?php include 'includes/sidebar.php'; ?>

<style>
.form-container {
    background: linear-gradient(135deg, #f5f7fa 0%, #c3cfe2 100%);
    min-height: 100vh;
    padding: 20px 0;
}

.form-card {
    background: white;
    border-radius: 20px;
    box-shadow: 0 20px 60px rgba(0, 0, 0, 0.1);
    overflow: hidden;
    margin: 0 auto;
    max-width: 1200px;
}

.form-header {
    background: linear-gradient(135deg, #007bff 0%, #0056b3 100%);
    color: white;
    padding: 20px;
    text-align: center;
    position: relative;
}

.form-header h1 {
    font-size: 2rem;
    font-weight: 700;
    margin: 0;
}

.form-header p {
    font-size: 1rem;
    margin: 8px 0 0 0;
    opacity: 0.9;
}

.form-body {
    padding: 25px;
}

.form-section {
    margin-bottom: 25px;
}

.section-title {
    font-size: 1.2rem;
    font-weight: 600;
    color: #333;
    margin-bottom: 20px;
    padding-bottom: 8px;
    border-bottom: 2px solid #e9ecef;
    position: relative;
}

.section-title::after {
    content: '';
    position: absolute;
    bottom: -2px;
    left: 0;
    width: 50px;
    height: 2px;
    background: linear-gradient(135deg, #007bff 0%, #0056b3 100%);
}

.form-row {
    display: grid;
    grid-template-columns: 1fr 1fr 1fr;
    gap: 20px;
    margin-bottom: 20px;
}

.form-group {
    margin-bottom: 20px;
}

.form-group.full-width {
    grid-column: 1 / -1;
}

.form-label {
    display: block;
    font-weight: 600;
    color: #333;
    margin-bottom: 8px;
    font-size: 0.95rem;
}

.form-label.required::after {
    content: ' *';
    color: #dc3545;
}

.form-control {
    width: 100%;
    padding: 12px 15px;
    border: 2px solid #e9ecef;
    border-radius: 10px;
    font-size: 0.95rem;
    transition: all 0.3s ease;
    background: #f8f9fa;
}

.form-control:focus {
    outline: none;
    border-color: #007bff;
    background: white;
    box-shadow: 0 0 0 3px rgba(0, 123, 255, 0.1);
    transform: translateY(-2px);
}

.input-group {
    position: relative;
}

.input-icon {
    position: absolute;
    left: 15px;
    top: 50%;
    transform: translateY(-50%);
    color: #007bff;
    font-size: 1.1rem;
    z-index: 2;
}

.input-group .form-control {
    padding-left: 45px;
}

.form-text {
    font-size: 0.85rem;
    color: #6c757d;
    margin-top: 5px;
}

.form-footer {
    background: #f8f9fa;
    padding: 20px 25px;
    border-top: 1px solid #e9ecef;
    display: flex;
    justify-content: space-between;
    align-items: center;
}

.btn {
    padding: 12px 30px;
    border-radius: 10px;
    font-weight: 600;
    font-size: 1rem;
    border: none;
    cursor: pointer;
    transition: all 0.3s ease;
    text-decoration: none;
    display: inline-flex;
    align-items: center;
    gap: 8px;
}

.btn-primary {
    background: linear-gradient(135deg, #007bff 0%, #0056b3 100%);
    color: white;
}

.btn-primary:hover {
    transform: translateY(-2px);
    box-shadow: 0 8px 25px rgba(0, 123, 255, 0.3);
    color: white;
    text-decoration: none;
}

.btn-secondary {
    background: #6c757d;
    color: white;
}

.btn-secondary:hover {
    background: #5a6268;
    transform: translateY(-2px);
    color: white;
    text-decoration: none;
}

.card-primary {
    border-color: #007bff;
}

.card-primary .card-header {
    background-color: #007bff;
    color: white;
}

.form-group label {
    font-weight: 600;
    color: #333;
}

.btn-block {
    width: 100%;
}

.table-responsive {
    border-radius: 8px;
    overflow: hidden;
}

.thead-dark th {
    background-color: #87CEEB !important;
    color: #333 !important;
    border-color: #e9ecef !important;
}

.table thead th {
    background-color: #87CEEB !important;
    color: #333 !important;
    border-color: #e9ecef !important;
}

.table thead.thead-dark th {
    background-color: #87CEEB !important;
    color: #333 !important;
    border-color: #e9ecef !important;
}

.section-info {
    background-color: #f8f9fa;
    border-left: 4px solid #007bff;
    padding: 15px;
    margin-bottom: 20px;
    border-radius: 4px;
}

#map { 
    height: 600px; 
    width: 100%;
    border-radius: 10px;
    border: 2px solid #e9ecef;
    background-color: #f8f9fa;
    position: relative;
    z-index: 1;
    min-height: 400px;
}

.map-container {
    position: relative;
    background: #f8f9fa;
    padding: 20px;
    border-radius: 10px;
    margin-top: 20px;
}

@media (max-width: 768px) {
    .form-row {
        grid-template-columns: 1fr;
        gap: 15px;
    }
    
    .form-body {
        padding: 20px;
    }
    
    .form-header {
        padding: 20px;
    }
    
    .form-header h1 {
        font-size: 1.8rem;
    }
    
    .form-footer {
        flex-direction: column;
        gap: 15px;
        align-items: stretch;
    }
    
    #map {
        height: 400px;
    }
}
</style>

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
      <div class="form-container">
        <div class="form-card">
          <div class="form-header">
            <h1><i class="fas fa-map-marked-alt"></i> GIS Property Map</h1>
            <p>Interactive map for viewing and managing property locations</p>
          </div>
          
          <div class="form-body">
            <!-- Barangay Filter Section -->
            <div class="form-section">
              <h5 class="section-title"><i class="fas fa-filter"></i> Filter by Barangay</h5>
              <div class="form-group">
                <form method="GET" class="form-inline">
                  <div class="input-group" style="max-width: 300px;">
                    <div class="input-icon">
                      <i class="fas fa-map-marker-alt"></i>
                    </div>
                    <select name="brgy" id="brgy" onchange="this.form.submit()" class="form-control">
                      <option value="">-- Show All Barangays --</option>
                      <option value="Abuanan" <?= ($_GET['brgy'] ?? '') == 'Abuanan' ? 'selected' : '' ?>>Abuanan</option>
                      <option value="Poblacion" <?= ($_GET['brgy'] ?? '') == 'Poblacion' ? 'selected' : '' ?>>Poblacion</option>
                      <option value="Ma-ao" <?= ($_GET['brgy'] ?? '') == 'Ma-ao' ? 'selected' : '' ?>>Ma-ao</option>
                    </select>
                  </div>
                </form>
              </div>
            </div>

            <!-- Map Section -->
            <div class="form-section">
              <h5 class="section-title"><i class="fas fa-map"></i> Interactive Property Map</h5>
              <div class="section-info">
                <i class="fas fa-info-circle"></i>
                <strong>Map Features:</strong> Use the drawing tools on the left to create new property boundaries. Click on existing properties to view details.
              </div>
                             <div class="map-container">
                 <div id="map"></div>
                 <div id="map-loading" style="position: absolute; top: 50%; left: 50%; transform: translate(-50%, -50%); z-index: 1000; background: white; padding: 20px; border-radius: 10px; box-shadow: 0 4px 12px rgba(0,0,0,0.15);">
                   <i class="fas fa-spinner fa-spin"></i> Loading map...
                 </div>
               </div>
            </div>
          </div>
        </div>
      </div>
    </div>
  </section>
</div>

<!-- jQuery -->
<script src="plugins/jquery/jquery.min.js"></script>
<!-- Bootstrap 4 -->
<script src="plugins/bootstrap/js/bootstrap.bundle.min.js"></script>
<!-- AdminLTE App -->
<script src="dist/js/adminlte.min.js"></script>
<!-- Leaflet JS -->
<script src="https://unpkg.com/leaflet/dist/leaflet.js"></script>
<script src="https://cdn.jsdelivr.net/npm/leaflet-draw@1.0.4/dist/leaflet.draw.js"></script>
<script src="https://cdn.jsdelivr.net/npm/leaflet-measure-path@2.1.3/leaflet-measure-path.js"></script>

<script>
    // Wait for page to load completely
    window.addEventListener('load', function() {
        // Simple map initialization
        var map = L.map('map').setView([10.5, 122.8], 13);
    
    // Use Esri World Street Map (very reliable)
    L.tileLayer('https://server.arcgisonline.com/ArcGIS/rest/services/World_Street_Map/MapServer/tile/{z}/{y}/{x}', {
        attribution: 'Tiles &copy; Esri &mdash; Source: Esri, DeLorme, NAVTEQ, USGS, Intermap, iPC, NRCAN, Esri Japan, METI, Esri China (Hong Kong), Esri (Thailand), TomTom, 2012',
        maxZoom: 19
    }).addTo(map);

    // Feature group for drawn items
    var drawnItems = new L.FeatureGroup();
    map.addLayer(drawnItems);

    // Draw control
    var drawControl = new L.Control.Draw({
        edit: { featureGroup: drawnItems },
        draw: {
            polygon: true,
            rectangle: true,
            circle: false,
            polyline: false,
            marker: true
        }
    });
    map.addControl(drawControl);

    // Measure path control
    map.addControl(new L.Control.MeasurePath({ showUnitControl: true }));

    // Handle drawn items
    map.on(L.Draw.Event.CREATED, function (e) {
        var layer = e.layer;
        drawnItems.addLayer(layer);

        const geojson = layer.toGeoJSON();
        const coords = geojson.geometry.coordinates;
        const area = L.GeometryUtil.geodesicArea(layer.getLatLngs()[0]);

        const popupContent = `
            <div class="property-popup">
                <h6><strong>New Property</strong></h6>
                <p><strong>Coordinates:</strong> ${JSON.stringify(coords)}</p>
                <p><strong>Area:</strong> ${area.toFixed(2)} sqm</p>
            </div>
        `;
        layer.bindPopup(popupContent).openPopup();
    });

    // Load property data
    let barangay = "<?= $_GET['brgy'] ?? '' ?>";
    let url = 'geojson/property_data.geojson';
    if (barangay) {
        url = `geojson/barangay_${barangay.toLowerCase().replace(/\s+/g, '_')}.geojson`;
    }

    fetch(url)
        .then(res => res.json())
        .then(data => {
            L.geoJSON(data, {
                style: function(feature) {
                    switch (feature.properties.classification) {
                        case 'Residential': return { color: 'blue', fillColor: 'blue', fillOpacity: 0.3, weight: 2 };
                        case 'Agricultural': return { color: 'green', fillColor: 'green', fillOpacity: 0.3, weight: 2 };
                        case 'Commercial': return { color: 'orange', fillColor: 'orange', fillOpacity: 0.3, weight: 2 };
                        default: return { color: 'gray', fillColor: 'gray', fillOpacity: 0.3, weight: 2 };
                    }
                },
                onEachFeature: function (feature, layer) {
                    let p = feature.properties;
                    layer.bindPopup(`
                        <div class="property-popup">
                            <h6><strong>Property Information</strong></h6>
                            <p><strong>PIN:</strong> ${p.PIN || 'N/A'}</p>
                            <p><strong>Owner:</strong> ${p.owner || 'N/A'}</p>
                            <p><strong>Area:</strong> ${p.area || 'N/A'} sqm</p>
                            <p><strong>Barangay:</strong> ${p.barangay || 'N/A'}</p>
                            <p><strong>Classification:</strong> ${p.classification || 'N/A'}</p>
                        </div>
                    `);
                }
            }).addTo(map);
        })
                 .catch(error => {
             console.log('Error loading property data:', error);
             // Add a default marker or message if no data is available
             L.marker([10.5, 122.8]).addTo(map)
                 .bindPopup('No property data available for this area')
                 .openPopup();
         });
         
         // Hide loading indicator after map loads
         setTimeout(function() {
             var loadingElement = document.getElementById('map-loading');
             if (loadingElement) {
                 loadingElement.style.display = 'none';
             }
         }, 3000);
         
         // Force map to refresh after a delay
         setTimeout(function() {
             map.invalidateSize();
         }, 1000);
     });
</script>

<?php include 'includes/footer.php'; ?>