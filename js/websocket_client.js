/**
 * WebSocket Client for Real-time Updates
 * Connects to WebSocket server for instant notifications
 */

class WebSocketClient {
    constructor(options = {}) {
        this.url = options.url || 'ws://localhost:8080';
        this.ownerId = options.ownerId || null;
        this.reconnectInterval = options.reconnectInterval || 5000;
        this.maxReconnectAttempts = options.maxReconnectAttempts || 10;
        this.reconnectAttempts = 0;
        this.connection = null;
        this.isConnected = false;
        this.messageHandlers = [];
        
        this.connect();
    }
    
    connect() {
        try {
            this.connection = new WebSocket(this.url);
            
            this.connection.onopen = () => {
                console.log('WebSocket connected');
                this.isConnected = true;
                this.reconnectAttempts = 0;
                
                // Register as owner if ownerId is provided
                if (this.ownerId) {
                    this.send({
                        type: 'register_owner',
                        owner_id: this.ownerId
                    });
                }
            };
            
            this.connection.onmessage = (event) => {
                try {
                    const data = JSON.parse(event.data);
                    this.handleMessage(data);
                } catch (error) {
                    console.error('Error parsing WebSocket message:', error);
                }
            };
            
            this.connection.onclose = () => {
                console.log('WebSocket disconnected');
                this.isConnected = false;
                this.reconnect();
            };
            
            this.connection.onerror = (error) => {
                console.error('WebSocket error:', error);
            };
            
        } catch (error) {
            console.error('Error creating WebSocket connection:', error);
            this.reconnect();
        }
    }
    
    reconnect() {
        if (this.reconnectAttempts < this.maxReconnectAttempts) {
            this.reconnectAttempts++;
            console.log(`Attempting to reconnect... (${this.reconnectAttempts}/${this.maxReconnectAttempts})`);
            
            setTimeout(() => {
                this.connect();
            }, this.reconnectInterval);
        } else {
            console.error('Max reconnection attempts reached');
        }
    }
    
    send(data) {
        if (this.connection && this.isConnected) {
            this.connection.send(JSON.stringify(data));
        } else {
            console.warn('WebSocket not connected, cannot send message');
        }
    }
    
    handleMessage(data) {
        console.log('WebSocket message received:', data);
        
        // Call all registered message handlers
        this.messageHandlers.forEach(handler => {
            try {
                handler(data);
            } catch (error) {
                console.error('Error in message handler:', error);
            }
        });
    }
    
    onMessage(handler) {
        this.messageHandlers.push(handler);
    }
    
    disconnect() {
        if (this.connection) {
            this.connection.close();
        }
    }
}

// Global WebSocket client instance
window.websocketClient = null;

// Initialize WebSocket client when DOM is ready
document.addEventListener('DOMContentLoaded', function() {
    // Only initialize if WebSocket is supported
    if (typeof WebSocket !== 'undefined') {
        const ownerId = window.ownerId || null;
        
        window.websocketClient = new WebSocketClient({
            url: 'ws://localhost:8080',
            ownerId: ownerId,
            reconnectInterval: 5000,
            maxReconnectAttempts: 10
        });
        
        // Handle revision approval messages
        window.websocketClient.onMessage((data) => {
            if (data.type === 'revision_approved') {
                console.log('Revision approved via WebSocket:', data);
                
                // Show notification
                if (window.realtimeUpdates) {
                    window.realtimeUpdates.showNotification(
                        'Revision Approved',
                        'Your property revision has been approved and changes are now live.',
                        'success'
                    );
                }
                
                // Trigger page updates
                if (window.realtimeUpdates) {
                    window.realtimeUpdates.triggerPageUpdate();
                }
            }
        });
    } else {
        console.warn('WebSocket not supported, falling back to polling');
    }
});

// Export for module use
if (typeof module !== 'undefined' && module.exports) {
    module.exports = WebSocketClient;
}
