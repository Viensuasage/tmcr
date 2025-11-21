/**
 * Real-time Updates Module
 * Handles automatic updates when revisions are approved
 */

class RealtimeUpdates {
    constructor(options = {}) {
        this.apiEndpoint = options.apiEndpoint || 'realtime_updates_api.php';
        this.updateInterval = options.updateInterval || 10000; // 10 seconds
        this.ownerId = options.ownerId || null;
        this.propertyId = options.propertyId || null;
        this.enabled = options.enabled !== false;
        this.lastUpdateTime = null;
        this.updateCallbacks = [];
        this.isUpdating = false;
        
        if (this.enabled) {
            this.startPolling();
        }
    }
    
    /**
     * Start polling for updates
     */
    startPolling() {
        if (this.updateIntervalId) {
            clearInterval(this.updateIntervalId);
        }
        
        this.updateIntervalId = setInterval(() => {
            this.checkForUpdates();
        }, this.updateInterval);
        
        console.log('Real-time updates started');
    }
    
    /**
     * Stop polling for updates
     */
    stopPolling() {
        if (this.updateIntervalId) {
            clearInterval(this.updateIntervalId);
            this.updateIntervalId = null;
        }
        console.log('Real-time updates stopped');
    }
    
    /**
     * Check for updates
     */
    async checkForUpdates() {
        if (this.isUpdating) return;
        
        this.isUpdating = true;
        
        try {
            const response = await fetch(`${this.apiEndpoint}?action=check_revision_updates&t=${Date.now()}`);
            const data = await response.json();
            
            if (data.success && data.updates && data.updates.length > 0) {
                this.handleUpdates(data.updates);
            }
        } catch (error) {
            console.error('Error checking for updates:', error);
        } finally {
            this.isUpdating = false;
        }
    }
    
    /**
     * Handle received updates
     */
    handleUpdates(updates) {
        console.log('Received updates:', updates);
        
        updates.forEach(update => {
            this.notifyCallbacks('revision_approved', update);
            
            // Show notification
            this.showNotification('Revision Approved', 
                `Property revision has been approved and changes are now live.`, 
                'success');
        });
        
        // Trigger page refresh or specific updates
        this.triggerPageUpdate();
    }
    
    /**
     * Get updated owner properties
     */
    async getOwnerProperties(ownerId) {
        try {
            const response = await fetch(`${this.apiEndpoint}?action=get_owner_properties&owner_id=${ownerId}&t=${Date.now()}`);
            const data = await response.json();
            
            if (data.success) {
                return data.properties;
            }
            return [];
        } catch (error) {
            console.error('Error fetching owner properties:', error);
            return [];
        }
    }
    
    /**
     * Get updated property details
     */
    async getPropertyDetails(propertyId) {
        try {
            const response = await fetch(`${this.apiEndpoint}?action=get_property_details&property_id=${propertyId}&t=${Date.now()}`);
            const data = await response.json();
            
            if (data.success) {
                return data.property;
            }
            return null;
        } catch (error) {
            console.error('Error fetching property details:', error);
            return null;
        }
    }
    
    /**
     * Get updated owner summary
     */
    async getOwnerSummary(ownerId) {
        try {
            const response = await fetch(`${this.apiEndpoint}?action=get_owner_summary&owner_id=${ownerId}&t=${Date.now()}`);
            const data = await response.json();
            
            if (data.success) {
                return data.owner;
            }
            return null;
        } catch (error) {
            console.error('Error fetching owner summary:', error);
            return null;
        }
    }
    
    /**
     * Register callback for updates
     */
    onUpdate(callback) {
        this.updateCallbacks.push(callback);
    }
    
    /**
     * Notify all callbacks
     */
    notifyCallbacks(type, data) {
        this.updateCallbacks.forEach(callback => {
            try {
                callback(type, data);
            } catch (error) {
                console.error('Error in update callback:', error);
            }
        });
    }
    
    /**
     * Trigger page update
     */
    triggerPageUpdate() {
        // Check if we're on a specific page and trigger appropriate updates
        const currentPage = window.location.pathname.split('/').pop();
        
        switch (currentPage) {
            case 'owner_properties.php':
                this.updateOwnerPropertiesPage();
                break;
            case 'owner_management.php':
                this.updateOwnerManagementPage();
                break;
            case 'property_management.php':
                this.updatePropertyManagementPage();
                break;
            case 'pending_revisions.php':
                this.updatePendingRevisionsPage();
                break;
        }
    }
    
    /**
     * Update owner properties page
     */
    async updateOwnerPropertiesPage() {
        if (!this.ownerId) return;
        
        try {
            const properties = await this.getOwnerProperties(this.ownerId);
            this.refreshPropertiesTable(properties);
        } catch (error) {
            console.error('Error updating owner properties page:', error);
        }
    }
    
    /**
     * Update owner management page
     */
    async updateOwnerManagementPage() {
        // Refresh the page or specific sections
        this.showRefreshPrompt('Owner data has been updated. Refresh to see changes?');
    }
    
    /**
     * Update property management page
     */
    async updatePropertyManagementPage() {
        // Refresh the page or specific sections
        this.showRefreshPrompt('Property data has been updated. Refresh to see changes?');
    }
    
    /**
     * Update pending revisions page
     */
    updatePendingRevisionsPage() {
        // Auto-refresh the page to show updated status
        setTimeout(() => {
            window.location.reload();
        }, 2000);
    }
    
    /**
     * Refresh properties table
     */
    refreshPropertiesTable(properties) {
        const tableBody = document.querySelector('#propertiesTable tbody');
        if (!tableBody) return;
        
        // Clear existing rows
        tableBody.innerHTML = '';
        
        // Add new rows
        properties.forEach((property, index) => {
            const row = this.createPropertyRow(property, index);
            tableBody.appendChild(row);
        });
        
        // Update statistics
        this.updateStatistics(properties);
    }
    
    /**
     * Create property row
     */
    createPropertyRow(property, index) {
        const row = document.createElement('tr');
        row.id = `property-${property.id}`;
        
        row.innerHTML = `
            <td style="white-space: nowrap;">${property.tdn || 'N/A'}</td>
            <td style="white-space: nowrap;">${property.Property_Identification_No || 'N/A'}</td>
            <td><strong>${property.owner_name || 'N/A'}</strong></td>
            <td><small>${this.getBarangayFromPIN(property.Property_Identification_No || '')}</small></td>
            <td><span class="badge badge-primary badge-custom">${property.Kind_of_Property || 'N/A'}</span></td>
            <td><span class="badge badge-info badge-custom">${property.Classification || 'N/A'}</span></td>
            <td>${Number(property.Area || 0).toLocaleString('en-US', {minimumFractionDigits: 2, maximumFractionDigits: 2})}</td>
            <td>₱${Number(property.unit_value || 0).toLocaleString('en-US', {minimumFractionDigits: 2, maximumFractionDigits: 2})}</td>
            <td><span class="badge badge-success badge-custom">Approved</span></td>
            <td>
                <button class="btn btn-sm btn-info" onclick="viewProperty(${property.id})">
                    <i class="fas fa-eye"></i> View
                </button>
            </td>
        `;
        
        return row;
    }
    
    /**
     * Update statistics
     */
    updateStatistics(properties) {
        const totalProperties = properties.length;
        const totalArea = properties.reduce((sum, p) => sum + (Number(p.Area) || 0), 0);
        const totalValue = properties.reduce((sum, p) => sum + (Number(p.unit_value) || 0), 0);
        
        // Update statistics cards
        const totalPropertiesEl = document.querySelector('.small-box .inner h3');
        if (totalPropertiesEl) {
            totalPropertiesEl.textContent = totalProperties;
        }
        
        const totalAreaEl = document.querySelector('.small-box .inner h3');
        if (totalAreaEl && totalAreaEl.nextElementSibling) {
            totalAreaEl.nextElementSibling.textContent = totalArea.toLocaleString('en-US', {minimumFractionDigits: 2, maximumFractionDigits: 2});
        }
        
        const totalValueEl = document.querySelector('.small-box .inner h3');
        if (totalValueEl && totalValueEl.nextElementSibling) {
            totalValueEl.nextElementSibling.textContent = '₱' + totalValue.toLocaleString('en-US', {minimumFractionDigits: 2, maximumFractionDigits: 2});
        }
    }
    
    /**
     * Get barangay from PIN
     */
    getBarangayFromPIN(pin) {
        const barangays = {
            '0001': 'POBLACION',
            '0002': 'ABUANAN',
            '0003': 'ALIANZA',
            '0004': 'ATIPULUAN',
            '0005': 'BACONG-MONTILLA',
            '0006': 'BAGROY',
            '0007': 'BALINGASAG',
            '0008': 'BINUBUHAN',
            '0009': 'BUSAY',
            '0010': 'CALUMANGAN',
            '0011': 'CARIDAD',
            '0012': 'DULAO',
            '0013': 'ILIJAN',
            '0014': 'LAG-ASAN',
            '0015': 'MA-AO BO',
            '0016': 'DON JORGE L. ARANETA',
            '0017': 'MAILUM',
            '0018': 'MALINGIN',
            '0019': 'NAPOLES',
            '0020': 'PACOL',
            '0021': 'SAGASA',
            '0022': 'SAMPINIT',
            '0023': 'TABUNAN',
            '0024': 'TALOC'
        };
        
        const parts = pin.split('-');
        if (parts.length >= 3) {
            const code = parts[2];
            return barangays[code] ? 'Brgy. ' + barangays[code] : 'N/A';
        }
        return 'N/A';
    }
    
    /**
     * Show notification
     */
    showNotification(title, message, type = 'info') {
        // Create notification element
        const notification = document.createElement('div');
        notification.className = `alert alert-${type} alert-dismissible fade show`;
        notification.style.cssText = `
            position: fixed;
            top: 20px;
            right: 20px;
            z-index: 9999;
            min-width: 300px;
            box-shadow: 0 4px 12px rgba(0,0,0,0.15);
        `;
        
        notification.innerHTML = `
            <button type="button" class="close" data-dismiss="alert" aria-label="Close">
                <span aria-hidden="true">&times;</span>
            </button>
            <h6><i class="fas fa-bell"></i> ${title}</h6>
            <p class="mb-0">${message}</p>
        `;
        
        document.body.appendChild(notification);
        
        // Auto-dismiss after 5 seconds
        setTimeout(() => {
            if (notification.parentNode) {
                notification.remove();
            }
        }, 5000);
    }
    
    /**
     * Show refresh prompt
     */
    showRefreshPrompt(message) {
        const refreshPrompt = document.createElement('div');
        refreshPrompt.className = 'alert alert-warning alert-dismissible fade show';
        refreshPrompt.style.cssText = `
            position: fixed;
            top: 20px;
            left: 50%;
            transform: translateX(-50%);
            z-index: 9999;
            min-width: 400px;
            text-align: center;
        `;
        
        refreshPrompt.innerHTML = `
            <button type="button" class="close" data-dismiss="alert" aria-label="Close">
                <span aria-hidden="true">&times;</span>
            </button>
            <h6><i class="fas fa-sync-alt"></i> Data Updated</h6>
            <p class="mb-2">${message}</p>
            <button class="btn btn-sm btn-primary" onclick="window.location.reload()">
                <i class="fas fa-refresh"></i> Refresh Now
            </button>
            <button class="btn btn-sm btn-secondary ml-2" onclick="this.closest('.alert').remove()">
                <i class="fas fa-times"></i> Dismiss
            </button>
        `;
        
        document.body.appendChild(refreshPrompt);
        
        // Auto-dismiss after 10 seconds
        setTimeout(() => {
            if (refreshPrompt.parentNode) {
                refreshPrompt.remove();
            }
        }, 10000);
    }
    
    /**
     * Destroy the instance
     */
    destroy() {
        this.stopPolling();
        this.updateCallbacks = [];
    }
}

// Global instance
window.realtimeUpdates = null;

// Initialize real-time updates when DOM is ready
document.addEventListener('DOMContentLoaded', function() {
    // Get owner ID from session or page data
    const ownerId = window.ownerId || null;
    const propertyId = window.propertyId || null;
    
    // Initialize real-time updates
    window.realtimeUpdates = new RealtimeUpdates({
        ownerId: ownerId,
        propertyId: propertyId,
        enabled: true,
        updateInterval: 10000 // 10 seconds
    });
    
    // Add update callbacks
    window.realtimeUpdates.onUpdate((type, data) => {
        console.log('Update received:', type, data);
        
        // Handle specific update types
        switch (type) {
            case 'revision_approved':
                console.log('Revision approved for owner:', data.owner_id);
                break;
        }
    });
    
    // Load WebSocket client for instant updates
    if (typeof WebSocket !== 'undefined') {
        const script = document.createElement('script');
        script.src = 'js/websocket_client.js';
        script.onload = function() {
            console.log('WebSocket client loaded');
        };
        document.head.appendChild(script);
    }
});

// Export for module use
if (typeof module !== 'undefined' && module.exports) {
    module.exports = RealtimeUpdates;
}
