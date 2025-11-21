<?php
/**
 * WebSocket-based Real-time Notifications
 * Provides WebSocket server for instant updates
 */

// This is a simple WebSocket implementation using Ratchet
// You'll need to install Ratchet: composer require cboden/ratchet

use Ratchet\MessageComponentInterface;
use Ratchet\ConnectionInterface;
use Ratchet\Server\IoServer;
use Ratchet\Http\HttpServer;
use Ratchet\WebSocket\WsServer;

class RevisionNotificationServer implements MessageComponentInterface {
    protected $clients;
    protected $ownerConnections;

    public function __construct() {
        $this->clients = new \SplObjectStorage;
        $this->ownerConnections = [];
    }

    public function onOpen(ConnectionInterface $conn) {
        $this->clients->attach($conn);
        echo "New connection! ({$conn->resourceId})\n";
    }

    public function onMessage(ConnectionInterface $from, $msg) {
        $data = json_decode($msg, true);
        
        if ($data && isset($data['type'])) {
            switch ($data['type']) {
                case 'register_owner':
                    $this->ownerConnections[$data['owner_id']] = $from;
                    echo "Owner {$data['owner_id']} registered for notifications\n";
                    break;
                    
                case 'ping':
                    $from->send(json_encode(['type' => 'pong']));
                    break;
            }
        }
    }

    public function onClose(ConnectionInterface $conn) {
        $this->clients->detach($conn);
        
        // Remove from owner connections
        foreach ($this->ownerConnections as $ownerId => $connection) {
            if ($connection === $conn) {
                unset($this->ownerConnections[$ownerId]);
                break;
            }
        }
        
        echo "Connection {$conn->resourceId} has disconnected\n";
    }

    public function onError(ConnectionInterface $conn, \Exception $e) {
        echo "An error has occurred: {$e->getMessage()}\n";
        $conn->close();
    }

    /**
     * Broadcast revision approval to all connected clients
     */
    public function broadcastRevisionApproved($revisionData) {
        $message = json_encode([
            'type' => 'revision_approved',
            'data' => $revisionData,
            'timestamp' => date('Y-m-d H:i:s')
        ]);

        foreach ($this->clients as $client) {
            $client->send($message);
        }
    }

    /**
     * Notify specific owner about their revision approval
     */
    public function notifyOwner($ownerId, $message) {
        if (isset($this->ownerConnections[$ownerId])) {
            $this->ownerConnections[$ownerId]->send(json_encode($message));
        }
    }
}

// WebSocket server setup (run this as a separate process)
if (php_sapi_name() === 'cli') {
    $server = IoServer::factory(
        new HttpServer(
            new WsServer(
                new RevisionNotificationServer()
            )
        ),
        8080
    );

    echo "WebSocket server running on port 8080\n";
    $server->run();
}
?>
