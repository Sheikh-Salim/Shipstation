<?php
/**
 * Plugin Name: ShipStation Integration
 * Description: Full ShipStation API integration for orders, shipments, labels, rates, webhooks, inventory, stores, carriers, warehouses.
 * Version: 1.0
 * Author: Your Name
 */

if ( ! defined( 'ABSPATH' ) ) exit;

// Define plugin constants
define('SHIPSTATION_PLUGIN_PATH', plugin_dir_path(__FILE__));
define('SHIPSTATION_PLUGIN_URL', plugin_dir_url(__FILE__));

// Load required files early
// This ensures that all main classes are available throughout the WordPress lifecycle
require_once SHIPSTATION_PLUGIN_PATH . 'includes/class-shipstation-api.php';
require_once SHIPSTATION_PLUGIN_PATH . 'includes/class-shipstation-settings.php';
require_once SHIPSTATION_PLUGIN_PATH . 'includes/class-shipstation-shortcodes.php';
require_once SHIPSTATION_PLUGIN_PATH . 'includes/class-shipstation-webhooks.php';
require_once SHIPSTATION_PLUGIN_PATH . 'includes/class-shipstation-admin.php';


// Main plugin class
class ShipStation_Integration {
    
    public function __construct() {
        add_action('init', array($this, 'init'));
        register_activation_hook(__FILE__, array($this, 'activate'));
        register_deactivation_hook(__FILE__, array($this, 'deactivate'));

        // Register AJAX action for creating orders
        add_action('wp_ajax_shipstation_create_order', array($this, 'handle_create_order_ajax'));
        add_action('wp_ajax_nopriv_shipstation_create_order', array($this, 'handle_create_order_ajax'));

        // Register AJAX action for getting rates
        add_action('wp_ajax_shipstation_get_rates', array($this, 'handle_get_rates_ajax'));
        add_action('wp_ajax_nopriv_shipstation_get_rates', array($this, 'handle_get_rates_ajax'));

        // Register AJAX action for creating labels
        add_action('wp_ajax_shipstation_create_label', array($this, 'handle_create_label_ajax'));
        add_action('wp_ajax_nopriv_shipstation_create_label', array($this, 'handle_create_label_ajax'));

        // Add this line in the __construct() method after the existing AJAX actions
        add_action('wp_ajax_shipstation_create_order_label', array($this, 'handle_create_order_label_ajax'));
        add_action('wp_ajax_nopriv_shipstation_create_order_label', array($this, 'handle_create_order_label_ajax'));

        add_action('wp_ajax_shipstation_create_shipment', array($this, 'handle_create_shipment_ajax'));
        add_action('wp_ajax_nopriv_shipstation_create_shipment', array($this, 'handle_create_shipment_ajax'));
        add_action('wp_enqueue_scripts', array($this, 'enqueue_scripts'));
        // Initialize shortcodes
        new ShipStation_Shortcodes();
    }
    public function enqueue_scripts(){

        wp_enqueue_style('shipstation-integration-style', plugin_dir_url(__FILE__) . 'frontend.css');
        wp_enqueue_script('shipstation-integration-script', plugin_dir_url(__FILE__) . 'frontend.js', array('jquery'), null, true);

        // Pass AJAX URL and nonce to script
        wp_localize_script('shipstation-integration-script', 'shipstation_frontend_ajax', array(
            'ajax_url' => admin_url('admin-ajax.php'),
            'create_shipment_nonce' => wp_create_nonce('shipstation_create_shipment_action'),
        ));
    }

    public function init() {
        new ShipStation_Settings();
        new ShipStation_Shortcodes();
        new ShipStation_Webhooks();
        new ShipStation_Admin();
    }
    
    public function activate() {
        add_option('shipstation_key', '');
        add_option('shipstation_secret', '');
        add_option('shipstation_webhook_url', '');
        add_option('shipstation_webhook_secret', wp_generate_password(32, false));
        flush_rewrite_rules();
    }
    
    public function deactivate() {
        flush_rewrite_rules();
    }

    /**
     * Handles the AJAX request for creating a ShipStation order.
     * (Your existing function, no changes needed here)
     */
    public function handle_create_order_ajax() {
        // Verify nonce for security
        if ( ! isset( $_POST['nonce'] ) || ! wp_verify_nonce( $_POST['nonce'], 'shipstation_create_order_action' ) ) {
            wp_send_json_error( array( 'message' => 'Security check failed.' ), 403 );
        }

        // Sanitize and validate input
        $order_data = array();
        $required_fields = array(
            'orderNumber', 'orderDate', 'customerName', 'address1', 'city', 'state', 'postalCode', 'country', 'total'
        );

        foreach ($required_fields as $field) {
            if (empty($_POST[$field])) {
                wp_send_json_error( array( 'message' => 'Missing required field: ' . $field ), 400 );
            }
            $order_data[$field] = sanitize_text_field($_POST[$field]);
        }

        // Prepare customer and address data
        $order_data['customer'] = array(
            'customerEmail' => sanitize_email($_POST['customerEmail']),
            'customerPhone' => sanitize_text_field($_POST['customerPhone']),
        );

        $order_data['billTo'] = array(
            'name' => $order_data['customerName'],
            'street1' => $order_data['address1'],
            'street2' => sanitize_text_field($_POST['address2']),
            'city' => $order_data['city'],
            'state' => $order_data['state'],
            'postalCode' => $order_data['postalCode'],
            'country' => strtoupper($order_data['country']),
            'phone' => $order_data['customer']['customerPhone'],
        );

        $order_data['shipTo'] = $order_data['billTo']; // For simplicity, shipping to the same address as billing

        // Prepare order items
        $items = array();
        if (isset($_POST['item_sku']) && is_array($_POST['item_sku'])) {
            foreach ($_POST['item_sku'] as $key => $sku) {
                if (empty($sku) || empty($_POST['item_name'][$key]) || empty($_POST['item_quantity'][$key]) || empty($_POST['item_price'][$key])) {
                    wp_send_json_error( array( 'message' => 'Missing required item details for item ' . ($key + 1) ), 400 );
                }
                $items[] = array(
                    'sku' => sanitize_text_field($sku),
                    'name' => sanitize_text_field($_POST['item_name'][$key]),
                    'quantity' => intval($_POST['item_quantity'][$key]),
                    'unitPrice' => floatval($_POST['item_price'][$key]),
                );
            }
        }
        $order_data['items'] = $items;

        // Convert total to float
        $order_data['orderTotal'] = floatval($order_data['total']);
        unset($order_data['total']); // Remove the temporary 'total' field

        // Add other necessary fields as per ShipStation API documentation
        $order_data['orderDate'] = date('Y-m-d\TH:i:s', strtotime($order_data['orderDate'])); // ShipStation expects ISO 8601
        $order_data['paymentDate'] = $order_data['orderDate']; // Assuming payment date is same as order date
        $order_data['orderStatus'] = 'awaiting_shipment'; // Default status

        // Initialize ShipStation API
        $api = new ShipStation_API();
        $result = $api->create_order($order_data);

        if (is_wp_error($result)) {
            wp_send_json_error( array( 'message' => $result->get_error_message() ), 500 );
        } else {
            wp_send_json_success( array( 'message' => 'Order created successfully! ShipStation Order ID: ' . esc_html($result['orderId']) . ' Order Number: ' . esc_html($result['orderNumber']), 'order' => $result ) );
        }
    }

  

    public function handle_get_rates_ajax() {
        // Verify nonce for security
        if (!isset($_POST['nonce']) || !wp_verify_nonce($_POST['nonce'], 'shipstation_rates_action')) {
            wp_send_json_error(array('message' => 'Security check failed.'), 403);
        }

        $api = new ShipStation_API();

        // Construct the rate_data array from $_POST, similar to rates_shortcode
        $rate_data = array(
            'carrierCode' => sanitize_text_field($_POST['carrier_code'] ?? 'stamps_com'), // Use a default if not provided
            'serviceCode' => null,
            'packageCode' => null,
            'fromPostalCode' => sanitize_text_field($_POST['from_zip']),
            'toState' => sanitize_text_field($_POST['to_state']),
            'toCountry' => sanitize_text_field($_POST['to_country']),
            'toPostalCode' => sanitize_text_field($_POST['to_zip']),
            'toCity' => sanitize_text_field($_POST['to_city']),
            'weight' => array(
                'value' => floatval($_POST['weight_value']),
                'units' => sanitize_text_field(strtolower($_POST['weight_unit']))
            ),
            'dimensions' => array(
                'units' => 'inches',
                'length' => floatval($_POST['length']),
                'width' => floatval($_POST['width']),
                'height' => floatval($_POST['height'])
            ),
            'confirmation' => 'none',
            'residential' => false
        );

        if (!empty($_POST['ship_from_id'])) {
            $rate_data['shipFromId'] = sanitize_text_field($_POST['ship_from_id']);
        }

        $rates = $api->get_rates($rate_data);

        if (is_wp_error($rates)) {
            wp_send_json_error(array('message' => $rates->get_error_message()), 500);
        } elseif (!empty($rates) && is_array($rates)) {
            // Build the HTML for the rates table to return as part of the JSON response
            ob_start();
            echo '<h4>Available Rates:</h4>';
            
            echo '<table class="wp-list-table widefat fixed striped rates-table">';
            echo '<thead><tr><th>Select</th><th>Service Code</th><th>Service Name</th><th>Shipment Cost</th></tr></thead>';
            echo '<tbody>';
            
            $rate_index = 0;
            foreach ($rates as $rate) {
                $cost = isset($rate['shipmentCost']) ? $rate['shipmentCost'] : (isset($rate['cost']) ? $rate['cost'] : 0.00);
                $formatted_cost = number_format($cost, 2);
                $service_name = isset($rate['serviceName']) ? $rate['serviceName'] : 'N/A';
                $service_code = isset($rate['serviceCode']) ? $rate['serviceCode'] : 'N/A';
                
                echo '<tr>';
                echo '<td><input type="checkbox" class="rate-checkbox" data-cost="' . esc_attr($cost) . '" data-service="' . esc_attr($service_name) . '" data-service-code="' . esc_attr($service_code) . '" id="rate_' . $rate_index . '"></td>';
                echo '<td>' . esc_html($service_code) . '</td>';
                echo '<td>' . esc_html($service_name) . '</td>';
                echo '<td>$' . esc_html($formatted_cost) . '</td>';
                echo '</tr>';
                $rate_index++;
            }
            echo '</tbody></table>';
            
            // Add the JavaScript for handling checkbox functionality
            echo '<script>
            jQuery(document).ready(function($) {
                // Initialize rate checkbox functionality after AJAX content loads
                setTimeout(function() {
                    initializeRateCheckboxes();
                }, 100);
                
                function initializeRateCheckboxes() {
                    // Handle rate checkbox changes within the modal
                    $(document).off("change.rates", ".rate-checkbox").on("change.rates", ".rate-checkbox", function() {
                        const totalField = $("#total");
                        
                        if (!totalField.length) {
                            console.warn("Total field not found");
                            return;
                        }

                        if ($(this).is(":checked")) {
                            // Uncheck all other checkboxes (single selection)
                            $(".rate-checkbox").not(this).prop("checked", false);
                            
                            // Set the selected rate cost to the total field
                            const selectedCost = $(this).data("cost");
                            const serviceName = $(this).data("service");
                            const serviceCode = $(this).data("service-code");
                            
                            totalField.val(parseFloat(selectedCost).toFixed(2));
                            
                            console.log("Selected rate:", serviceName, "(" + serviceCode + ")", "Cost:", selectedCost);
                            
                            // Add visual feedback
                            $(this).closest("tr").addClass("selected-rate");
                            $(".rate-checkbox").not(this).closest("tr").removeClass("selected-rate");
                            
                            // Add class to total field for styling
                            totalField.addClass("rate-selected");
                            
                            // Trigger change event on total field if needed for other functionality
                            totalField.trigger("change");
                            
                        } else {
                            // If unchecked, clear the total field
                            totalField.val("0.00");
                            $(this).closest("tr").removeClass("selected-rate");
                            totalField.removeClass("rate-selected");
                            totalField.trigger("change");
                        }
                    });
                    
                    // Optional: Allow clicking on the entire row to select the checkbox
                    $(document).off("click.rates", ".rates-table tbody tr").on("click.rates", ".rates-table tbody tr", function(e) {
                        // Don\'t trigger if clicking directly on the checkbox
                        if (!$(e.target).is("input[type=checkbox]")) {
                            const checkbox = $(this).find(".rate-checkbox");
                            checkbox.prop("checked", !checkbox.prop("checked")).trigger("change");
                        }
                    });
                }
            });
            </script>';
            
            // Add CSS styles for the rate selection
            echo '<style>
            .selected-rate {
                background-color: #e6f3ff !important;
                border: 2px solid #0073aa;
                transition: all 0.3s ease;
                box-shadow: 0 2px 5px rgba(0, 115, 170, 0.2);
            }

            .rate-checkbox {
                cursor: pointer;
                transform: scale(1.2);
            }

            .rates-table tbody tr:hover {
                background-color: #f0f8ff;
                cursor: pointer;
            }

            .rates-table tbody tr.selected-rate:hover {
                background-color: #d9edff;
            }

            .rates-table th:first-child {
                width: 60px;
                text-align: center;
            }

            .rates-table td:first-child {
                text-align: center;
            }

            #total.rate-selected {
                background-color: #e6f3ff;
                border-color: #0073aa;
                transition: all 0.3s ease;
            }
            </style>';
            
            $rates_html = ob_get_clean();

            wp_send_json_success(array(
                'message' => 'Rates retrieved successfully!', 
                'rates_html' => $rates_html,
                'rates_count' => count($rates)
            ));
        } else {
            wp_send_json_error(array('message' => 'No rates found for the given criteria. Please check your input parameters and ShipStation configuration.'), 404);
        }
    }


 

public function handle_create_label_ajax() {
    if (!isset($_POST['nonce']) || !wp_verify_nonce($_POST['nonce'], 'shipstation_create_label_action')) {
        wp_send_json_error(['message' => 'Security check failed.'], 403);
    }

    $api = new ShipStation_API();

    $required_fields = [
        'carrierCode', 'serviceCode', 'packageCode',
        'weight_value', 'weight_unit',
        'from_name', 'from_street1', 'from_city', 'from_state', 'from_postalCode', 'from_country',
        'to_name', 'to_street1', 'to_city', 'to_state', 'to_postalCode', 'to_country'
    ];

    foreach ($required_fields as $field) {
        if (empty($_POST[$field])) {
            wp_send_json_error(['message' => "Missing required field: $field"], 400);
        }
    }

    $carrierCode = sanitize_text_field($_POST['carrierCode']);
    $serviceCode = sanitize_text_field($_POST['serviceCode']);
    $packageCode = sanitize_text_field($_POST['packageCode']);
    $confirmation = sanitize_text_field($_POST['confirmation'] ?? 'none');
    $testLabel = true; // Force test label
    $residential = !empty($_POST['residential']);
    $shipDate = date('Y-m-d\TH:i:s', strtotime($_POST['shipDate'] ?? 'now'));

    $weight = [
        'value' => floatval($_POST['weight_value']),
        'units' => sanitize_text_field(strtolower($_POST['weight_unit']))
    ];

    $dimensions = null;
    $length = floatval($_POST['length'] ?? 0);
    $width = floatval($_POST['width'] ?? 0);
    $height = floatval($_POST['height'] ?? 0);
    if ($length > 0 && $width > 0 && $height > 0) {
        $dimensions = [
            'units' => 'inches',
            'length' => $length,
            'width' => $width,
            'height' => $height
        ];
    }

    // ✅ Add fallback phone if missing
    $shipFromPhone = sanitize_text_field($_POST['from_phone'] ?? '');
    if (empty($shipFromPhone)) $shipFromPhone = '5555555555';

    $shipFrom = [
        'name' => sanitize_text_field($_POST['from_name']),
        'company' => sanitize_text_field($_POST['from_company'] ?? ''),
        'street1' => sanitize_text_field($_POST['from_street1']),
        'street2' => sanitize_text_field($_POST['from_street2'] ?? ''),
        'city' => sanitize_text_field($_POST['from_city']),
        'state' => sanitize_text_field($_POST['from_state']),
        'postalCode' => sanitize_text_field($_POST['from_postalCode']),
        'country' => sanitize_text_field($_POST['from_country']),
        'phone' => $shipFromPhone,
        'residential' => false
    ];

    $shipTo = [
        'name' => sanitize_text_field($_POST['to_name']),
        'company' => sanitize_text_field($_POST['to_company'] ?? ''),
        'street1' => sanitize_text_field($_POST['to_street1']),
        'street2' => sanitize_text_field($_POST['to_street2'] ?? ''),
        'city' => sanitize_text_field($_POST['to_city']),
        'state' => sanitize_text_field($_POST['to_state']),
        'postalCode' => sanitize_text_field($_POST['to_postalCode']),
        'country' => sanitize_text_field($_POST['to_country']),
        'phone' => sanitize_text_field($_POST['to_phone'] ?? '5551231234'),
        'residential' => $residential
    ];

    $label_data = [
        'carrierCode' => $carrierCode,
        'serviceCode' => $serviceCode,
        'packageCode' => $packageCode,
        'confirmation' => $confirmation,
        'shipDate' => $shipDate,
        'testLabel' => $testLabel,
        'weight' => $weight,
        'shipFrom' => $shipFrom,
        'shipTo' => $shipTo
    ];

    if ($dimensions) {
        $label_data['dimensions'] = $dimensions;
    }

    error_log('✅ ShipStation Create Label Payload: ' . print_r($label_data, true));

    $result = $api->create_label($label_data);

    if (is_wp_error($result)) {
        error_log('❌ ShipStation Label Error: ' . $result->get_error_message());
        wp_send_json_error(['message' => $result->get_error_message()], 500);
    } elseif (!empty($result) && isset($result['labelData'])) {
        $label_url = 'data:application/pdf;base64,' . $result['labelData'];
        wp_send_json_success([
            'message' => 'Label created successfully! Shipment ID: ' . esc_html($result['shipmentId']) . '. Tracking Number: ' . esc_html($result['trackingNumber']),
            'label_url' => $label_url,
            'shipment_id' => $result['shipmentId'],
            'tracking_number' => $result['trackingNumber']
        ]);
    } else {
        error_log('❌ ShipStation Create Label: Unexpected API response: ' . print_r($result, true));
        wp_send_json_error(['message' => 'Failed to create label: Invalid or unexpected API response.'], 500);
    }
}

public function handle_create_order_label_ajax() {
    if (!isset($_POST['nonce']) || !wp_verify_nonce($_POST['nonce'], 'shipstation_create_order_label_action')) {
        wp_send_json_error(['message' => 'Security check failed.'], 403);
    }

    $api = new ShipStation_API();

    $required_fields = [
        'orderId', 'carrierCode', 'serviceCode', 'packageCode',
        'weight_value', 'weight_unit'
    ];

    foreach ($required_fields as $field) {
        if (empty($_POST[$field])) {
            wp_send_json_error(['message' => "Missing required field: $field"], 400);
        }
    }

    $orderId = intval($_POST['orderId']);
    $carrierCode = sanitize_text_field($_POST['carrierCode']);
    $serviceCode = sanitize_text_field($_POST['serviceCode']);
    $packageCode = sanitize_text_field($_POST['packageCode']);
    $confirmation = sanitize_text_field($_POST['confirmation'] ?? 'none');
    $testLabel = isset($_POST['testLabel']) ? (bool)$_POST['testLabel'] : true; // Default to test label
    $shipDate = date('Y-m-d', strtotime($_POST['shipDate'] ?? 'now'));

    $weight = [
        'value' => floatval($_POST['weight_value']),
        'units' => sanitize_text_field(strtolower($_POST['weight_unit']))
    ];

    // Optional dimensions
    $dimensions = null;
    $length = floatval($_POST['length'] ?? 0);
    $width = floatval($_POST['width'] ?? 0);
    $height = floatval($_POST['height'] ?? 0);
    if ($length > 0 && $width > 0 && $height > 0) {
        $dimensions = [
            'units' => 'inches',
            'length' => $length,
            'width' => $width,
            'height' => $height
        ];
    }

    // Optional insurance options
    $insuranceOptions = null;
    $insuranceProvider = sanitize_text_field($_POST['insuranceProvider'] ?? '');
    $insureShipment = isset($_POST['insureShipment']) ? (bool)$_POST['insureShipment'] : false;
    $insuredValue = floatval($_POST['insuredValue'] ?? 0);

    if ($insureShipment && $insuredValue > 0) {
        $insuranceOptions = [
            'provider' => $insuranceProvider ?: 'carrier',
            'insureShipment' => true,
            'insuredValue' => $insuredValue
        ];
    }

    // Build the label data payload
    $label_data = [
        'orderId' => $orderId,
        'carrierCode' => $carrierCode,
        'serviceCode' => $serviceCode,
        'packageCode' => $packageCode,
        'confirmation' => $confirmation === 'none' ? null : $confirmation,
        'shipDate' => $shipDate,
        'weight' => $weight,
        'testLabel' => $testLabel
    ];

    // Add optional fields if they exist
    if ($dimensions) {
        $label_data['dimensions'] = $dimensions;
    }

    if ($insuranceOptions) {
        $label_data['insuranceOptions'] = $insuranceOptions;
    }

    error_log('✅ ShipStation Create Order Label Payload: ' . print_r($label_data, true));

    $result = $api->create_label_for_order($label_data);

    if (is_wp_error($result)) {
        error_log('❌ ShipStation Order Label Error: ' . $result->get_error_message());
        wp_send_json_error(['message' => $result->get_error_message()], 500);
    } elseif (!empty($result) && isset($result['labelData'])) {
        // Return label data directly for download
        wp_send_json_success([
            'message' => 'Label created successfully for Order ID: ' . esc_html($orderId) . '. Shipment ID: ' . esc_html($result['shipmentId']) . '. Tracking Number: ' . esc_html($result['trackingNumber']),
            'label_data' => $result['labelData'],
            'label_type' => 'application/pdf', // ShipStation typically returns PDF labels
            'shipment_id' => $result['shipmentId'],
            'tracking_number' => $result['trackingNumber'],
            'order_id' => $orderId
        ]);
    } else {
        error_log('❌ ShipStation Create Order Label: Unexpected API response: ' . print_r($result, true));
        wp_send_json_error(['message' => 'Failed to create label: Invalid or unexpected API response.'], 500);
    }
}


/**
 * Handles the AJAX request for creating a ShipStation shipment.
 */
    public function handle_create_shipment_ajax() {
        // Verify nonce for security
        if (!isset($_POST['shipstation_create_shipment_nonce']) || !wp_verify_nonce($_POST['shipstation_create_shipment_nonce'], 'shipstation_create_shipment_action')) {
            wp_send_json_error(array('message' => 'Security check failed.'), 403);
        }

        // Sanitize and validate input
        $shipment_data = array(
            // Corrected keys to use camelCase as required by ShipStation API
            "carrierCode" => sanitize_text_field($_POST['carrier_code']),
            "serviceCode" => sanitize_text_field($_POST['service_code']),
            "packageCode" => sanitize_text_field($_POST['package_code']),
            "validateAddress" => "no_validation", // Corrected key to camelCase
            "externalShipmentId" => "manual_shipment_" . time(), // Corrected key to camelCase
            "shipTo" => array( // Corrected key to camelCase
                "name" => sanitize_text_field($_POST['shipto_name']),
                "email" => sanitize_email($_POST['shipto_email']),
                "companyName" => sanitize_text_field($_POST['shipto_company']), // Corrected key to camelCase
                "addressLine1" => sanitize_text_field($_POST['shipto_address1']), // Corrected key to camelCase
                "addressLine2" => sanitize_text_field($_POST['shipto_address2']), // Corrected key to camelCase
                "cityLocality" => sanitize_text_field($_POST['shipto_city_locality']), // Corrected key to camelCase
                "stateProvince" => sanitize_text_field($_POST['shipto_state_province']), // Corrected key to camelCase
                "postalCode" => sanitize_text_field($_POST['shipto_postal_code']), // Corrected key to camelCase
                "countryCode" => sanitize_text_field($_POST['shipto_country_code']), // Corrected key to camelCase
                "addressResidentialIndicator" => isset($_POST['shipto_residential']) ? "yes" : "no", // Corrected key to camelCase
                "instructions" => sanitize_text_field($_POST['shipto_instructions']),
            ),
            "shipFrom" => array( // Corrected key to camelCase
                "name" => sanitize_text_field($_POST['shipfrom_name']),
                "phone" => sanitize_text_field($_POST['shipfrom_phone']),
                "email" => sanitize_email($_POST['shipfrom_email']),
                "companyName" => sanitize_text_field($_POST['shipfrom_company']), // Corrected key to camelCase
                "addressLine1" => sanitize_text_field($_POST['shipfrom_address1']), // Corrected key to camelCase
                "addressLine2" => sanitize_text_field($_POST['shipfrom_address2']), // Corrected key to camelCase
                "cityLocality" => sanitize_text_field($_POST['shipfrom_city_locality']), // Corrected key to camelCase
                "stateProvince" => sanitize_text_field($_POST['shipfrom_state_province']), // Corrected key to camelCase
                "postalCode" => sanitize_text_field($_POST['shipfrom_postal_code']), // Corrected key to camelCase
                "countryCode" => sanitize_text_field($_POST['shipfrom_country_code']), // Corrected key to camelCase
                "instructions" => sanitize_text_field($_POST['shipfrom_instructions']),
            ),
            "packages" => array( // Corrected key to camelCase
                array(
                    "packageCode" => sanitize_text_field($_POST['package_code']), // Corrected key to camelCase
                    "packageName" => sanitize_text_field($_POST['package_name']), // Corrected key to camelCase
                    "weight" => array(
                        "value" => floatval($_POST['package_weight_value']),
                        "unit" => sanitize_text_field($_POST['package_weight_unit'])
                    ),
                    "dimensions" => array(
                        "unit" => "inch",
                        "length" => floatval($_POST['package_length']),
                        "width" => floatval($_POST['package_width']),
                        "height" => floatval($_POST['package_height'])
                    )
                )
            )
        );

        // Initialize ShipStation API and make the call
        $api = new ShipStation_API();
        // Pass the shipment data in a nested array for the API
        $result = $api->create_shipments(array('shipments' => array($shipment_data)));

        if (is_wp_error($result)) {
            wp_send_json_error(array('message' => $result->get_error_message()), 500);
        } else {
            // Note: The ShipStation API for /shipments/create returns an array of shipments
            // even if you only send one.
            $shipmentId = $result['shipments'][0]['shipmentId'] ?? 'N/A';
            $trackingNumber = $result['shipments'][0]['trackingNumber'] ?? 'N/A';
            wp_send_json_success(array(
                'message' => 'Shipment created successfully!',
                'response' => $result,
                'shipmentId' => $shipmentId,
                'trackingNumber' => $trackingNumber
            ));
        }
    }



}

// Initialize the plugin
new ShipStation_Integration();

// Enqueue admin scripts for the shortcode if needed (for ajaxurl and nonce)
// add_action('wp_enqueue_scripts', function() {
//     wp_enqueue_script('shipstation-frontend', SHIPSTATION_PLUGIN_URL . 'assets/frontend.js', array('jquery'), '1.0', true);
//     wp_localize_script('shipstation-frontend', 'shipstation_frontend_ajax', array(
//         'ajax_url' => admin_url('admin-ajax.php'),
//         'create_order_nonce' => wp_create_nonce('shipstation_create_order_action'),
//         'get_rates_nonce' => wp_create_nonce('shipstation_rates_action'),
//         'create_label_nonce' => wp_create_nonce('shipstation_create_label_action'),
//         'create_order_label_nonce' => wp_create_nonce('shipstation_create_order_label_action'), // Add this line
//         'create_shipment_nonce' => wp_create_nonce('shipstation_create_order_shipment_nonce'), // Add this line

//     ));
// });

// Enqueue admin scripts for the shortcode if needed (for ajaxurl and nonce)
add_action('wp_enqueue_scripts', function() {
    wp_enqueue_script('shipstation-frontend', SHIPSTATION_PLUGIN_URL . 'assets/frontend.js', array('jquery'), '1.0', true);
    wp_localize_script('shipstation-frontend', 'shipstation_frontend_ajax', array(
        'ajax_url' => admin_url('admin-ajax.php'),
        'create_order_nonce' => wp_create_nonce('shipstation_create_order_action'),
        'get_rates_nonce' => wp_create_nonce('shipstation_rates_action'),
        'create_label_nonce' => wp_create_nonce('shipstation_create_label_action'),
        'create_order_label_nonce' => wp_create_nonce('shipstation_create_order_label_action'),
        'create_shipment_nonce' => wp_create_nonce('shipstation_create_shipment_action'),
        'get_carriers_nonce' => wp_create_nonce('shipstation_get_carriers_action'), // New nonce
        'get_services_nonce' => wp_create_nonce('shipstation_get_services_action'), // New nonce
    ));
});
