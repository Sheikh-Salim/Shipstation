<?php
class ShipStation_Webhooks {
    
    public function __construct() {
        add_action('rest_api_init', array($this, 'register_webhook_endpoints'));
        add_action('admin_init', array($this, 'setup_webhook_if_needed'));
    }
    
    public function register_webhook_endpoints() {
        register_rest_route('shipstation/v1', '/webhook', array(
            'methods' => 'POST',
            'callback' => array($this, 'handle_webhook'),
            'permission_callback' => array($this, 'verify_webhook_signature'), // Use custom permission callback for security
        ));
    }
    
    /**
     * Verifies the ShipStation webhook signature.
     * This is a critical security measure.
     */
    public function verify_webhook_signature($request) {
        $ss_signature = $request->get_header('x-shipstation-hmac-sha256');
        $body = $request->get_body(); // Get the raw request body
        $webhook_secret = get_option('shipstation_webhook_secret');

        if (empty($ss_signature) || empty($webhook_secret)) {
            error_log('ShipStation Webhook: Missing signature or secret.');
            return new WP_Error('rest_forbidden', 'Webhook verification failed: Missing signature or secret.', array('status' => 401));
        }

        // Compute the HMAC signature
        $computed_signature = base64_encode(hash_hmac('sha256', $body, $webhook_secret, true));

        if (hash_equals($ss_signature, $computed_signature)) {
            return true; // Signature matches, allow access
        } else {
            error_log('ShipStation Webhook: Signature mismatch.');
            return new WP_Error('rest_forbidden', 'Webhook verification failed: Invalid signature.', array('status' => 401));
        }
    }
    
    public function handle_webhook($request) {
        $body = $request->get_json_params();
        
        // Log the webhook data for debugging
        error_log('ShipStation Webhook Received: ' . print_r($body, true));
        
        // Process different webhook types
        if (isset($body['resource_type'])) {
            switch ($body['resource_type']) {
                case 'ORDER_NOTIFY':
                    $this->handle_order_webhook($body);
                    break;
                case 'SHIP_NOTIFY':
                    $this->handle_shipment_webhook($body);
                    break;
                case 'ITEM_ORDER_NOTIFY':
                    $this->handle_item_order_webhook($body);
                    break;
                case 'ITEM_SHIP_NOTIFY':
                    $this->handle_item_ship_webhook($body);
                    break;
                default:
                    error_log('ShipStation Webhook: Unknown resource_type - ' . $body['resource_type']);
                    break;
            }
        } else {
            error_log('ShipStation Webhook: Missing resource_type in payload.');
        }
        
        // Fire WordPress action for other plugins to hook into
        do_action('shipstation_webhook_received', $body);
        
        // ShipStation expects a 200 OK response, but the body can be empty or a simple success message.
        // Returning an array for REST API makes it automatically JSON encoded.
        return new WP_REST_Response(array('success' => true, 'message' => 'Webhook received successfully.'), 200);
    }
    
    private function handle_order_webhook($data) {
        // Handle order notifications - add your custom logic here
        // Example: update order status in WooCommerce
        do_action('shipstation_order_webhook', $data);
    }
    
    private function handle_shipment_webhook($data) {
        // Handle shipment notifications - add your custom logic here
        do_action('shipstation_shipment_webhook', $data);
    }
    
    private function handle_item_order_webhook($data) {
        // Handle item order notifications - add your custom logic here
        do_action('shipstation_item_order_webhook', $data);
    }
    
    private function handle_item_ship_webhook($data) {
        // Handle item ship notifications - add your custom logic here
        do_action('shipstation_item_ship_webhook', $data);
    }
    
    public function setup_webhook_if_needed() {
        // Only attempt to set up if API credentials are present
        $api_key = get_option('shipstation_key');
        $api_secret = get_option('shipstation_secret');
        $webhook_secret = get_option('shipstation_webhook_secret'); // Ensure webhook secret exists

        if (empty($api_key) || empty($api_secret) || empty($webhook_secret)) {
            // Credentials not set, cannot auto-setup webhook
            return;
        }

        $webhook_url = get_option('shipstation_webhook_url');

        // Only try to update the option if it's empty and we haven't tried recently
        if (empty($webhook_url) && false === get_transient('shipstation_webhook_setup_attempt')) {
            $webhook_url_generated = rest_url('shipstation/v1/webhook');
            update_option('shipstation_webhook_url', $webhook_url_generated);
            // Set a transient to prevent trying again for 12 hours
            set_transient('shipstation_webhook_setup_attempt', true, 12 * HOUR_IN_SECONDS);

            // Note: Auto-registration with ShipStation API can be problematic (duplicates).
            // It's generally better to inform the user to manually set it up using the provided URL and secret.
            // If you wanted to attempt auto-registration, you'd call ShipStation_API()->create_webhook() here,
            // but ensure your logic handles existing webhooks to avoid duplicates.
        }
    }
}
?>