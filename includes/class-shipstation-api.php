<?php
class ShipStation_API {
    private $key;
    private $secret;
    // private $base_url = 'https://docs.shipstation.com/_mock/openapi/';
    private $base_url = 'https://ssapi.shipstation.com/';
    
    public function __construct() {
        $this->key = get_option('shipstation_key');
        $this->secret = get_option('shipstation_secret');
    }
    
    private function request($endpoint, $method = 'GET', $data = null) {
        if (empty($this->key) || empty($this->secret)) {
            return new WP_Error('missing_credentials', 'ShipStation API credentials not configured');
        }
        
        $url = $this->base_url . $endpoint;
        
        $args = array(
            'method' => $method,
            'headers' => array(
                'Authorization' => 'Basic ' . base64_encode($this->key . ':' . $this->secret),
                'Content-Type' => 'application/json',
            ),
            'timeout' => 30, // Consider increasing this if experiencing frequent timeouts for large requests
        );
        
        if ($data && in_array($method, array('POST', 'PUT'))) {
            $args['body'] = json_encode($data);
        } elseif ($data && $method === 'GET') {
            $url .= '?' . http_build_query($data);
        }
        
        $response = wp_remote_request($url, $args);
        
        if (is_wp_error($response)) {
            // Log the full API response for debugging
            error_log('❌ ShipStation API Error: ' . $response->get_error_message());
            return $response;
        }
        
        $body = wp_remote_retrieve_body($response);
        $code = wp_remote_retrieve_response_code($response);
        
        if ($code >= 400) {
            // Log the full API response for debugging
            error_log('❌ ShipStation API Error: ' . $code . ' - ' . $body);
            return new WP_Error('api_error', 'ShipStation API Error: ' . $code . ' - ' . $body);
        }

        $decoded_body = json_decode($body, true);

        if (json_last_error() !== JSON_ERROR_NONE) {
            // Handle JSON decoding errors
            error_log('❌ ShipStation API returned invalid JSON: ' . json_last_error_msg() . ' Body: ' . $body);
            return new WP_Error('json_decode_error', 'ShipStation API returned invalid JSON: ' . json_last_error_msg() . ' Body: ' . $body);
        }
        
        return $decoded_body;
    }
    
    public function create_label_for_order($data) {
        return $this->request('orders/createlabelfororder', 'POST', $data);
    }
    
    // Order methods
    public function get_orders($params = array()) {
        return $this->request('orders', 'GET', $params);
    }
    
    public function get_order($order_id) {
        return $this->request('orders/' . $order_id);
    }
    
    public function create_order($data) {
        return $this->request('orders/createorder', 'POST', $data);
    }
    
    public function update_order($data) {
        return $this->request('orders/createorder', 'POST', $data); // ShipStation's API uses 'createorder' for both create/update based on existence
    }
    
    // Shipment methods
    public function get_shipments($params = array()) {
        return $this->request('shipments', 'GET', $params);
    }

    public function create_shipments($data) {
        // Validate required fields before making the API call
        $required_fields = ['carrierCode', 'serviceCode', 'packageCode', 'weight', 'shipTo'];
        foreach ($required_fields as $field) {
            if (!isset($data[$field])) {
                return new WP_Error('missing_data', 'Missing required field: ' . $field);
            }
        }
        
        // Correct endpoint to create a shipment and get a label
        return $this->request('shipments/createlabel', 'POST', $data);
    }
    
    public function create_label($data) {
        return $this->request('shipments/createlabel', 'POST', $data);
    }
    
    public function get_rates($data) {
        return $this->request('shipments/getrates', 'POST', $data);
    }
    
    public function void_label($shipment_id) {
        return $this->request('shipments/voidlabel', 'POST', array('shipmentId' => $shipment_id));
    }
    
    // Carrier methods
    public function get_carriers() {
        return $this->request('carriers');
    }
    
    public function get_carrier_packages($carrier_code) {
        return $this->request('carriers/getpackages', 'GET', array('carrierCode' => $carrier_code));
    }
    
    public function get_carrier_services($carrier_code) {
        return $this->request('carriers/getservices', 'GET', array('carrierCode' => $carrier_code));
    }
    
    // Store methods
    public function get_stores() {
        return $this->request('stores');
    }
    
    public function get_store($store_id) {
        return $this->request('stores/' . $store_id);
    }
    
    public function create_store($data) {
        return $this->request('stores', 'POST', $data);
    }
    
    public function update_store($store_id, $data) {
        return $this->request('stores/' . $store_id, 'PUT', $data);
    }
    
    // Warehouse methods
    public function get_warehouses() {
        return $this->request('warehouses');
    }
    
    public function get_warehouse($warehouse_id) {
        return $this->request('warehouses/' . $warehouse_id);
    }
    
    public function create_warehouse($data) {
        return $this->request('warehouses', 'POST', $data);
    }
    
    public function update_warehouse($warehouse_id, $data) {
        return $this->request('warehouses/' . $warehouse_id, 'PUT', $data);
    }
    
    // Product methods
    public function get_products($params = array()) {
        return $this->request('products', 'GET', $params);
    }
    
    public function get_product($product_id) {
        return $this->request('products/' . $product_id);
    }
    
    public function create_product($data) {
        return $this->request('products', 'POST', $data);
    }
    
    public function update_product($product_id, $data) {
        return $this->request('products/' . $product_id, 'PUT', $data);
    }
    
    // Webhook methods
    public function get_webhooks() {
        return $this->request('webhooks');
    }
    
    public function create_webhook($data) {
        return $this->request('webhooks', 'POST', $data);
    }
    
    public function update_webhook($webhook_id, $data) {
        return $this->request('webhooks/' . $webhook_id, 'PUT', $data);
    }
    
    public function delete_webhook($webhook_id) {
        return $this->request('webhooks/' . $webhook_id, 'DELETE');
    }
    
    // Account methods
    public function get_account() {
        return $this->request('accounts');
    }
    
    // Fulfillment methods
    public function get_fulfillments($params = array()) {
        return $this->request('fulfillments', 'GET', $params);
    }
    
    public function create_fulfillment($data) {
        return $this->request('fulfillments', 'POST', $data);
    }
}
?>
