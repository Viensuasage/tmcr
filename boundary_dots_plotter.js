/**
 * Boundary Lines to Reference Dots Plotter
 * Converts bearing + distance inputs to visual reference dots on map
 */

class BoundaryDotsPlotter {
    constructor(map) {
        this.map = map;
        this.referenceDots = [];
        this.boundaryLines = [];
        this.startingPoint = null;
    }

    /**
     * Calculate coordinates from bearing and distance
     * @param {number} lat - Starting latitude
     * @param {number} lng - Starting longitude  
     * @param {number} bearing - Bearing in degrees (0-360)
     * @param {number} distance - Distance in meters
     * @returns {Object} {lat, lng} - End coordinates
     */
    calculateCoordinates(lat, lng, bearing, distance) {
        const R = 6371000; // Earth's radius in meters
        const lat1 = lat * Math.PI / 180;
        const lng1 = lng * Math.PI / 180;
        const bearingRad = bearing * Math.PI / 180;
        
        const lat2 = Math.asin(
            Math.sin(lat1) * Math.cos(distance / R) +
            Math.cos(lat1) * Math.sin(distance / R) * Math.cos(bearingRad)
        );
        
        const lng2 = lng1 + Math.atan2(
            Math.sin(bearingRad) * Math.sin(distance / R) * Math.cos(lat1),
            Math.cos(distance / R) - Math.sin(lat1) * Math.sin(lat2)
        );
        
        return {
            lat: lat2 * 180 / Math.PI,
            lng: lng2 * 180 / Math.PI
        };
    }

    /**
     * Parse bearing from text input
     * @param {string} bearingText - Text like "N 90° E" or "S 0° E"
     * @returns {number} - Bearing in degrees (0-360)
     */
    parseBearing(bearingText) {
        // Remove extra spaces and convert to uppercase
        const text = bearingText.replace(/\s+/g, ' ').toUpperCase().trim();
        
        // Pattern: N 90° E, S 0° E, etc.
        const match = text.match(/([NS])\s*(\d+(?:\.\d+)?)\s*°\s*([EW])/);
        if (!match) return 0;
        
        const [, direction1, degrees, direction2] = match;
        let bearing = parseFloat(degrees);
        
        // Convert to 0-360 degrees
        if (direction1 === 'N' && direction2 === 'E') {
            bearing = bearing; // N 90° E = 90°
        } else if (direction1 === 'S' && direction2 === 'E') {
            bearing = 180 - bearing; // S 0° E = 180°
        } else if (direction1 === 'S' && direction2 === 'W') {
            bearing = 180 + bearing; // S 90° W = 270°
        } else if (direction1 === 'N' && direction2 === 'W') {
            bearing = 360 - bearing; // N 0° W = 360°
        }
        
        return bearing;
    }

    /**
     * Parse distance from text input
     * @param {string} distanceText - Text like "40.00 m"
     * @returns {number} - Distance in meters
     */
    parseDistance(distanceText) {
        const match = distanceText.match(/(\d+(?:\.\d+)?)\s*m/);
        return match ? parseFloat(match[1]) : 0;
    }

    /**
     * Process boundary lines and plot reference dots
     * @param {string} referencePoint - Starting coordinates "lat, lng"
     * @param {Object} boundaryLines - Object with north, east, south, west lines
     */
    plotReferenceDots(referencePoint, boundaryLines) {
        // Clear existing dots
        this.clearReferenceDots();
        
        // Parse starting point
        const [startLat, startLng] = referencePoint.split(',').map(coord => parseFloat(coord.trim()));
        this.startingPoint = { lat: startLat, lng: startLng };
        
        // Plot starting point
        this.plotStartingPoint(startLat, startLng);
        
        // Process each boundary line
        const lines = [
            { name: 'North', data: boundaryLines.north },
            { name: 'East', data: boundaryLines.east },
            { name: 'South', data: boundaryLines.south },
            { name: 'West', data: boundaryLines.west }
        ];
        
        let currentLat = startLat;
        let currentLng = startLng;
        const corners = [{ lat: startLat, lng: startLng, name: 'START' }];
        
        // Calculate each corner
        lines.forEach((line, index) => {
            if (line.data) {
                const bearing = this.parseBearing(line.data);
                const distance = this.parseDistance(line.data);
                
                const endPoint = this.calculateCoordinates(currentLat, currentLng, bearing, distance);
                
                // Plot corner dot
                this.plotCornerDot(endPoint.lat, endPoint.lng, line.name, index + 1);
                
                // Plot boundary line
                this.plotBoundaryLine(currentLat, currentLng, endPoint.lat, endPoint.lng, line.name);
                
                // Update current position
                currentLat = endPoint.lat;
                currentLng = endPoint.lng;
                
                corners.push({
                    lat: endPoint.lat,
                    lng: endPoint.lng,
                    name: line.name,
                    bearing: bearing,
                    distance: distance
                });
            }
        });
        
        // Store corners for reference
        this.corners = corners;
        
        // Show summary
        this.showBoundarySummary(corners);
    }

    /**
     * Plot starting point
     */
    plotStartingPoint(lat, lng) {
        const startIcon = L.divIcon({
            html: `
                <div style="
                    background: #28a745;
                    color: white;
                    width: 20px;
                    height: 20px;
                    border-radius: 50%;
                    display: flex;
                    align-items: center;
                    justify-content: center;
                    font-size: 12px;
                    font-weight: bold;
                    border: 3px solid white;
                    box-shadow: 0 2px 6px rgba(0,0,0,0.3);
                ">S</div>
            `,
            iconSize: [20, 20],
            iconAnchor: [10, 10]
        });
        
        const startMarker = L.marker([lat, lng], { icon: startIcon })
            .bindPopup(`
                <div style="text-align: center; min-width: 150px;">
                    <h6 style="margin: 0 0 8px 0; color: #28a745;">🎯 STARTING POINT</h6>
                    <p style="margin: 3px 0;"><strong>Coordinates:</strong><br>${lat.toFixed(6)}, ${lng.toFixed(6)}</p>
                    <p style="margin: 8px 0 0 0; font-size: 11px; color: #666;">
                        <i class="fas fa-info-circle"></i> Begin drawing from here
                    </p>
                </div>
            `);
        
        this.referenceDots.push(startMarker);
        this.map.addLayer(startMarker);
    }

    /**
     * Plot corner dot
     */
    plotCornerDot(lat, lng, name, number) {
        const colors = ['#dc3545', '#007bff', '#ffc107', '#6f42c1'];
        const color = colors[(number - 1) % colors.length];
        
        const cornerIcon = L.divIcon({
            html: `
                <div style="
                    background: ${color};
                    color: white;
                    width: 18px;
                    height: 18px;
                    border-radius: 50%;
                    display: flex;
                    align-items: center;
                    justify-content: center;
                    font-size: 10px;
                    font-weight: bold;
                    border: 2px solid white;
                    box-shadow: 0 2px 4px rgba(0,0,0,0.3);
                ">${number}</div>
            `,
            iconSize: [18, 18],
            iconAnchor: [9, 9]
        });
        
        const cornerMarker = L.marker([lat, lng], { icon: cornerIcon })
            .bindPopup(`
                <div style="text-align: center; min-width: 150px;">
                    <h6 style="margin: 0 0 8px 0; color: ${color};">📍 CORNER ${number}</h6>
                    <p style="margin: 3px 0;"><strong>${name} Corner</strong></p>
                    <p style="margin: 3px 0;"><strong>Coordinates:</strong><br>${lat.toFixed(6)}, ${lng.toFixed(6)}</p>
                    <p style="margin: 8px 0 0 0; font-size: 11px; color: #666;">
                        <i class="fas fa-info-circle"></i> Reference point for drawing
                    </p>
                </div>
            `);
        
        this.referenceDots.push(cornerMarker);
        this.map.addLayer(cornerMarker);
    }

    /**
     * Plot boundary line
     */
    plotBoundaryLine(startLat, startLng, endLat, endLng, name) {
        const line = L.polyline([[startLat, startLng], [endLat, endLng]], {
            color: '#6c757d',
            weight: 2,
            opacity: 0.7,
            dashArray: '5, 5'
        });
        
        // Add midpoint label
        const midLat = (startLat + endLat) / 2;
        const midLng = (startLng + endLng) / 2;
        
        const labelIcon = L.divIcon({
            html: `
                <div style="
                    background: rgba(108, 117, 125, 0.9);
                    color: white;
                    padding: 2px 6px;
                    border-radius: 3px;
                    font-size: 10px;
                    font-weight: bold;
                    border: 1px solid white;
                ">${name}</div>
            `,
            iconSize: [60, 15],
            iconAnchor: [30, 7.5]
        });
        
        const labelMarker = L.marker([midLat, midLng], { icon: labelIcon });
        
        this.referenceDots.push(line);
        this.referenceDots.push(labelMarker);
        this.map.addLayer(line);
        this.map.addLayer(labelMarker);
    }

    /**
     * Show boundary summary
     */
    showBoundarySummary(corners) {
        const totalArea = this.calculatePolygonArea(corners);
        
        const summaryHtml = `
            <div style="background: #e3f2fd; border: 2px solid #2196f3; border-radius: 8px; padding: 15px; margin: 10px 0;">
                <h6 style="margin: 0 0 10px 0; color: #1976d2;">
                    <i class="fas fa-map-marked-alt"></i> Boundary Reference Dots Plotted
                </h6>
                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 10px; font-size: 12px;">
                    <div><strong>Starting Point:</strong> ${corners[0].lat.toFixed(6)}, ${corners[0].lng.toFixed(6)}</div>
                    <div><strong>Total Corners:</strong> ${corners.length}</div>
                    <div><strong>Calculated Area:</strong> ${totalArea.toFixed(2)} sq.m.</div>
                    <div><strong>Status:</strong> <span style="color: #28a745;">Ready for Drawing</span></div>
                </div>
                <p style="margin: 10px 0 0 0; font-size: 11px; color: #666;">
                    <i class="fas fa-info-circle"></i> Use the numbered dots as your drawing guide
                </p>
            </div>
        `;
        
        // Add summary to page
        const summaryContainer = document.getElementById('boundary-summary') || this.createSummaryContainer();
        summaryContainer.innerHTML = summaryHtml;
    }

    /**
     * Calculate polygon area
     */
    calculatePolygonArea(corners) {
        if (corners.length < 3) return 0;
        
        let area = 0;
        for (let i = 0; i < corners.length; i++) {
            const j = (i + 1) % corners.length;
            area += corners[i].lng * corners[j].lat;
            area -= corners[j].lng * corners[i].lat;
        }
        return Math.abs(area) / 2 * 111320 * 111320; // Convert to square meters
    }

    /**
     * Create summary container
     */
    createSummaryContainer() {
        const container = document.createElement('div');
        container.id = 'boundary-summary';
        container.style.position = 'fixed';
        container.style.top = '10px';
        container.style.right = '10px';
        container.style.zIndex = '1000';
        container.style.maxWidth = '300px';
        document.body.appendChild(container);
        return container;
    }

    /**
     * Clear all reference dots
     */
    clearReferenceDots() {
        this.referenceDots.forEach(dot => {
            this.map.removeLayer(dot);
        });
        this.referenceDots = [];
        
        const summaryContainer = document.getElementById('boundary-summary');
        if (summaryContainer) {
            summaryContainer.remove();
        }
    }

    /**
     * Get drawing guide instructions
     */
    getDrawingGuide() {
        if (!this.corners || this.corners.length < 2) {
            return "No boundary data available";
        }
        
        const instructions = [
            "🎯 DRAWING GUIDE:",
            "",
            "1. START at the GREEN dot (Starting Point)",
            "2. Follow the numbered dots in order:",
        ];
        
        this.corners.forEach((corner, index) => {
            if (index > 0) {
                instructions.push(`   ${index}. Go to ${corner.name} corner (${corner.lat.toFixed(6)}, ${corner.lng.toFixed(6)})`);
            }
        });
        
        instructions.push("");
        instructions.push("3. Connect the dots to form your property shape");
        instructions.push("4. The system will calculate the area automatically");
        
        return instructions.join("\n");
    }
}

// Usage example:
function plotBoundaryReferenceDots() {
    // Get reference point
    const referencePoint = document.getElementById('reference-point').value;
    if (!referencePoint) {
        alert('Please enter reference point coordinates first');
        return;
    }
    
    // Get boundary lines
    const boundaryLines = {
        north: document.getElementById('boundary-north').value,
        east: document.getElementById('boundary-east').value,
        south: document.getElementById('boundary-south').value,
        west: document.getElementById('boundary-west').value
    };
    
    // Initialize plotter
    if (!window.boundaryPlotter) {
        window.boundaryPlotter = new BoundaryDotsPlotter(map);
    }
    
    // Plot reference dots
    window.boundaryPlotter.plotReferenceDots(referencePoint, boundaryLines);
    
    // Show drawing guide
    const guide = window.boundaryPlotter.getDrawingGuide();
    console.log(guide);
    
    // Show notification
    showNotification('Reference dots plotted! Use them as your drawing guide.', 'success');
}

// Auto-plot when boundary lines change
function setupAutoPlotting() {
    const boundaryInputs = [
        'boundary-north',
        'boundary-east', 
        'boundary-south',
        'boundary-west'
    ];
    
    boundaryInputs.forEach(inputId => {
        const input = document.getElementById(inputId);
        if (input) {
            input.addEventListener('input', function() {
                // Auto-plot after a short delay
                setTimeout(() => {
                    if (window.boundaryPlotter) {
                        plotBoundaryReferenceDots();
                    }
                }, 500);
            });
        }
    });
}

// Initialize when page loads
document.addEventListener('DOMContentLoaded', function() {
    setupAutoPlotting();
});



