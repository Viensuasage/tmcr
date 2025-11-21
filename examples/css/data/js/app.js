const map = L.map('map').setView([10.530, 122.840], 13);

// Base map layer
L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
  maxZoom: 19,
  attribution: '&copy; OpenStreetMap contributors'
}).addTo(map);

// Set map bounds within Bago City
const bagoBounds = L.latLngBounds(
  L.latLng(10.4200, 122.7800),
  L.latLng(10.6200, 122.9200)
);
map.setMaxBounds(bagoBounds);
map.setMinZoom(13);
map.on('drag', function () {
  map.panInsideBounds(bagoBounds, { animate: true });
});

// Load GeoJSON file
fetch('data/bago_barangays.geojson')
  .then(response => response.json())
  .then(data => {
    L.geoJSON(data, {
      style: {
        color: 'blue',
        weight: 2,
        fillColor: 'skyblue',
        fillOpacity: 0.4
      },
      onEachFeature: function (feature, layer) {
        if (feature.properties && feature.properties.barangay) {
          layer.bindPopup(`<strong>Barangay:</strong> ${feature.properties.barangay}`);
        }
      }
    }).addTo(map);
  })
  .catch(err => console.error('Error loading GeoJSON:', err));
