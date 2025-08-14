<?php

class ShipStation_Shortcodes {

    public function __construct() {
        add_shortcode('ss_orders', array($this, 'orders_shortcode'));
        add_shortcode('ss_rates', array($this, 'rates_shortcode'));
        add_shortcode('ss_carriers', array($this, 'carriers_shortcode'));
        add_shortcode('ss_stores', array($this, 'stores_shortcode'));
        add_shortcode('ss_warehouses', array($this, 'warehouses_shortcode'));
        add_shortcode('ss_products', array($this, 'products_shortcode'));
        add_shortcode('ss_create_order', array($this, 'create_order_shortcode')); // New shortcode for creating orders
        add_shortcode('ss_create_label', array($this, 'create_label_shortcode'));
        add_shortcode('ss_create_order_label', array($this, 'create_order_label_shortcode'));
        add_shortcode('ss_create_shipment', array($this, 'create_shipment_shortcode'));
    }

    public function create_order_label_shortcode($atts) {
        ob_start(); ?>
        <div class="shipstation-create-order-label">
            <h2>Create Label for Existing Order</h2>
            <form id="shipstation-create-order-label-form" class="shipstation-form">
                <?php wp_nonce_field('shipstation_create_order_label_action', 'shipstation_create_order_label_nonce'); ?>

                <h4>Order Information</h4>

                <div class="form-field">
                    <label>ShipStation Order ID:</label>
                    <input type="number" name="orderId" class="regular-text" placeholder="e.g., 93348442" required />
                    <small>Enter the ShipStation Order ID (not the order number)</small>
                </div>

                <h4>Shipping Details</h4>

                <div class="form-field">
                    <label>Carrier Code:</label>
                    <select name="carrierCode" required>
                        <option value="">Select Carrier</option>
                        <option value="stamps_com">Stamps.com (USPS)</option>
                        <option value="fedex">FedEx</option>
                        <option value="ups">UPS</option>
                        <option value="dhl_express">DHL Express</option>
                        <option value="ontrac">OnTrac</option>
                    </select>
                </div>

                <div class="form-field">
                    <label>Service Code:</label>
                    <input type="text" name="serviceCode" class="regular-text" placeholder="e.g., fedex_2day, usps_priority_mail" required />
                    <small>Service code for the selected carrier</small>
                </div>

                <div class="form-field">
                    <label>Package Code:</label>
                    <select name="packageCode" required>
                        <option value="package">Package</option>
                        <option value="letter">Letter</option>
                        <option value="large_envelope_or_flat">Large Envelope/Flat</option>
                        <option value="thick_envelope">Thick Envelope</option>
                        <option value="parcel">Parcel</option>
                        <option value="flat_rate_envelope">Flat Rate Envelope</option>
                        <option value="flat_rate_legal_envelope">Flat Rate Legal Envelope</option>
                        <option value="flat_rate_padded_envelope">Flat Rate Padded Envelope</option>
                        <option value="flat_rate_gift_card_envelope">Flat Rate Gift Card Envelope</option>
                        <option value="flat_rate_window_envelope">Flat Rate Window Envelope</option>
                        <option value="flat_rate_cardboard_envelope">Flat Rate Cardboard Envelope</option>
                        <option value="small_flat_rate_envelope">Small Flat Rate Envelope</option>
                        <option value="small_flat_rate_box">Small Flat Rate Box</option>
                        <option value="medium_flat_rate_box">Medium Flat Rate Box</option>
                        <option value="large_flat_rate_box">Large Flat Rate Box</option>
                        <option value="regional_rate_box_a">Regional Rate Box A</option>
                        <option value="regional_rate_box_b">Regional Rate Box B</option>
                        <option value="large_package">Large Package</option>
                        <option value="oversized_package">Oversized Package</option>
                    </select>
                </div>

                <div class="form-field">
                    <label>Confirmation:</label>
                    <select name="confirmation">
                        <option value="none">None</option>
                        <option value="delivery">Delivery Confirmation</option>
                        <option value="signature">Signature Required</option>
                        <option value="adult_signature">Adult Signature Required</option>
                        <option value="direct_signature">Direct Signature Required</option>
                    </select>
                </div>

                <div class="form-field">
                    <label>Ship Date:</label>
                    <input type="date" name="shipDate" value="<?php echo date('Y-m-d'); ?>" />
                </div>

                <div class="form-field">
                    <label>
                        <input type="checkbox" name="testLabel" value="1" checked /> Test Label
                    </label>
                    <small>Uncheck for production labels (will be charged)</small>
                </div>

                <h4>Package Details</h4>

                <div class="form-field">
                    <label>Weight:</label>
                    <input type="number" name="weight_value" step="0.1" value="1.0" required />
                    <select name="weight_unit">
                        <option value="ounces">Ounces</option>
                        <option value="pounds" selected>Pounds</option>
                        <option value="grams">Grams</option>
                        <option value="kilograms">Kilograms</option>
                    </select>
                </div>

                <div class="form-field">
                    <label>Dimensions (inches) - Optional:</label><br />
                    <input type="number" name="length" step="0.1" placeholder="Length" />
                    <input type="number" name="width" step="0.1" placeholder="Width" />
                    <input type="number" name="height" step="0.1" placeholder="Height" />
                </div>

                <h4>Insurance Options (Optional)</h4>

                <div class="form-field">
                    <label>
                        <input type="checkbox" name="insureShipment" value="1" /> Insure Shipment
                    </label>
                </div>

                <div class="form-field">
                    <label>Insurance Provider:</label>
                    <select name="insuranceProvider">
                        <option value="carrier">Carrier</option>
                        <option value="shipsurance">Shipsurance</option>
                    </select>
                </div>

                <div class="form-field">
                    <label>Insured Value ($):</label>
                    <input type="number" name="insuredValue" step="0.01" placeholder="0.00" />
                </div>

                <p style="margin-top: 20px;">
                    <input type="submit" class="button button-primary" value="Create Label for Order" />
                </p>
            </form>
            <div id="create-order-label-results" class="shipstation-results"></div>
        </div>
        <?php return ob_get_clean();
    }

    public function create_label_shortcode($atts) {
        ob_start(); ?>
        <div class="shipstation-create-label">
            <h2>Create Shipping Label (Manual)</h2>
            <form id="shipstation-create-label-form" class="shipstation-form">
                <?php wp_nonce_field('shipstation_create_label_action', 'shipstation_create_label_nonce'); ?>

                <h4>Shipment Details</h4>

                <div class="form-field">
                    <label>Carrier Code:</label>
                    <input type="text" name="carrierCode" class="regular-text" value="stamps_com" required />
                </div>

                <div class="form-field">
                    <label>Service Code:</label>
                    <input type="text" name="serviceCode" class="regular-text" value="usps_priority_mail" required />
                </div>

                <div class="form-field">
                    <label>Package Code:</label>
                    <input type="text" name="packageCode" class="regular-text" value="package" required />
                </div>

                <div class="form-field">
                    <label>Confirmation:</label>
                    <select name="confirmation">
                        <option value="none">None</option>
                        <option value="delivery" selected>Delivery</option>
                        <option value="signature">Signature</option>
                    </select>
                </div>

                <div class="form-field">
                    <label>Ship Date:</label>
                    <input type="date" name="shipDate" value="<?php echo date('Y-m-d'); ?>" />
                </div>

                <div class="form-field">
                    <label>Test Label?</label>
                    <input type="checkbox" name="testLabel" value="1" />
                </div>

                <h4>Package Specs</h4>

                <div class="form-field">
                    <label>Weight:</label>
                    <input type="number" name="weight_value" step="0.1" value="1.0" required />
                    <select name="weight_unit">
                        <option value="ounces">Ounces</option>
                        <option value="pounds">Pounds</option>
                        <option value="grams">Grams</option>
                        <option value="kilograms">Kilograms</option>
                    </select>
                </div>

                <div class="form-field">
                    <label>Dimensions (inches):</label><br />
                    <input type="number" name="length" step="0.1" placeholder="Length" />
                    <input type="number" name="width" step="0.1" placeholder="Width" />
                    <input type="number" name="height" step="0.1" placeholder="Height" />
                </div>

                <h4>Ship From Address</h4>

                <div class="form-field">
                    <input type="text" name="from_name" placeholder="Name" required />
                    <input type="text" name="from_company" placeholder="Company" />
                    <input type="text" name="from_street1" placeholder="Street 1" required />
                    <input type="text" name="from_street2" placeholder="Street 2" />
                    <input type="text" name="from_city" placeholder="City" required />
                    <input type="text" name="from_state" placeholder="State" required />
                    <input type="text" name="from_postalCode" placeholder="Postal Code" required />
                    <input type="text" name="from_country" placeholder="Country" value="US" required />
                    <input type="text" name="from_phone" placeholder="Phone" />
                </div>

                <h4>Ship To Address</h4>

                <div class="form-field">
                    <input type="text" name="to_name" placeholder="Name" required />
                    <input type="text" name="to_company" placeholder="Company" />
                    <input type="text" name="to_street1" placeholder="Street 1" required />
                    <input type="text" name="to_street2" placeholder="Street 2" />
                    <input type="text" name="to_city" placeholder="City" required />
                    <input type="text" name="to_state" placeholder="State" required />
                    <input type="text" name="to_postalCode" placeholder="Postal Code" required />
                    <input type="text" name="to_country" placeholder="Country" value="US" required />
                    <input type="text" name="to_phone" placeholder="Phone" />
                </div>

                <div class="form-field">
                    <label for="residential">
                        <input type="checkbox" name="residential" value="1" /> Residential Address
                    </label>
                </div>

                <p style="margin-top: 20px;">
                    <input type="submit" class="button button-primary" value="Create Label" />
                </p>
            </form>
            <div id="create-label-results" class="shipstation-results"></div>
        </div>
        <?php return ob_get_clean();
    }

    public function orders_shortcode($atts) {
        $atts = shortcode_atts(array(
            'limit' => 10, // Number of orders per page
            'status' => '',
            'paged' => 1,  // Default starting page
        ), $atts);

        // Get current page number from URL or shortcode attribute
        $current_page = isset($_GET['ss_page']) ? max(1, intval($_GET['ss_page'])) : max(1, intval($atts['paged']));
        $per_page = intval($atts['limit']);

        $api = new ShipStation_API();
        $params = array(
            'pageSize' => $per_page,
            'page' => $current_page,
        );

        if (!empty($atts['status'])) {
            $params['orderStatus'] = $atts['status'];
        }

        // Fetch orders from ShipStation API
        $orders_response = $api->get_orders($params); // Renamed to avoid conflict with $orders['orders']

        // For debugging purposes, print the full API response
        // echo '<pre>';
        // print_r($orders_response);
        // echo '</pre>';

        if (is_wp_error($orders_response)) {
            return 'Error: ' . $orders_response->get_error_message();
        }

        // Extract orders and pagination details from the API response
        $orders = isset($orders_response['orders']) ? $orders_response['orders'] : array();
        $total_pages = isset($orders_response['pages']) ? intval($orders_response['pages']) : 0;
        $total_results = isset($orders_response['totalResults']) ? intval($orders_response['totalResults']) : 0;

        if (empty($orders)) {
            return '<p>No orders found.</p>';
        }

        ob_start();
        ?>
        <div class="shipstation-orders">
            <table class="wp-list-table widefat fixed striped">
                <thead>
                    <tr>
                        <th>Order ID</th>
                        <th>Order Number</th>
                        <th>Status</th>
                        <th>Customer</th>
                        <th>Total</th>
                        <th>Date</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($orders as $order): ?>
                    <tr>
                        <td><?php echo esc_html($order['orderId']); ?></td>
                        <td><?php echo esc_html($order['orderNumber']); ?></td>
                        <td><?php echo esc_html($order['orderStatus']); ?></td>
                        <td><?php echo esc_html($order['billTo']['name']); ?></td>
                        <td><?php echo esc_html($order['orderTotal']); ?></td>
                        <td><?php echo esc_html(date('Y-m-d', strtotime($order['orderDate']))); ?></td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>

            <div class="shipstation-pagination">
                <?php
                // Get the current URL without the 'ss_page' query argument
                $current_url = remove_query_arg('ss_page', wp_doing_ajax() ? '' : esc_url(get_pagenum_link()));
                $base_url = add_query_arg('ss_page', '%#%', $current_url);

                // Display "Previous" button if not on the first page
                if ($current_page > 1) {
                    echo '<a href="' . esc_url(add_query_arg('ss_page', $current_page - 1, $current_url)) . '" class="button">Previous</a> ';
                }

                // Display numbered pagination if total_pages is available
                if ($total_pages > 1) {
                    echo paginate_links(array(
                        'base' => $base_url,
                        'format' => '?ss_page=%#%',
                        'current' => $current_page,
                        'total' => $total_pages,
                        'prev_text' => '&laquo;',
                        'next_text' => '&raquo;',
                        'type' => 'plain', // 'plain' returns HTML string directly
                    ));
                }

                // Display "Next" button if there are more pages
                if ($current_page < $total_pages) {
                    echo '<a href="' . esc_url(add_query_arg('ss_page', $current_page + 1, $current_url)) . '" class="button">Next</a>';
                }
                ?>
            </div>
        </div>
        <?php
        return ob_get_clean();
    }

    public function rates_shortcode($atts) {
   
        $atts = shortcode_atts(array(
            'ship_from_id' => '',    // Optional: Ship From ID for specific origin
            'from_zip' => '60601',   // Default 'From' ZIP code
            'to_zip' => '90405',     // Default 'To' ZIP code
            'to_country' => 'US',    // Default 'To' Country (2-letter ISO code)
            'to_state' => '',        // New attribute for 'To' State (optional, but good to include)
            'to_city' => '',         // New attribute for 'To' City (optional, but good to include)
            'weight_value' => '87',  // Default weight value
            'weight_unit' => 'ounces', // Default weight unit (lowercase, as per ShipStation usually prefers)
            'length' => '0',         // Default package length
            'width' => '0',          // Default package width
            'height' => '0',         // Default package height
            'carrier_code' => 'stamps_com', // Default carrier code, consider making this user-selectable
        ), $atts);

        // Start output buffering to capture HTML for the shortcode.
        ob_start();

        // Process form submission if 'get_rates' button is clicked.
        if (isset($_POST['get_rates'])) {
        // Nonce verification for CSRF protection.
        if (!isset($_POST['shipstation_rates_nonce']) || !wp_verify_nonce($_POST['shipstation_rates_nonce'], 'shipstation_rates_action')) {
            echo '<div class="error">Security check failed. Please try again.</div>';
        } else {
            // Instantiate the ShipStation API class.
            // This class is expected to handle API key and secret retrieval and Basic Auth encoding.
            $api = new ShipStation_API();

            // Construct the rate_data array based on the ShipStation API requirements.
            // Sanitize all input fields to prevent XSS and other vulnerabilities.
            $rate_data = array(
                'carrierCode' => sanitize_text_field($atts['carrier_code']), // Using the attribute, can be dynamic
                'serviceCode' => null, // Keep null if not specifying a particular service
                'packageCode' => null, // Keep null if not specifying a particular package type
                'fromPostalCode' => sanitize_text_field($_POST['from_zip']),
                'toState' => sanitize_text_field($_POST['to_state']), // Populate from form
                'toCountry' => sanitize_text_field($_POST['to_country']),
                'toPostalCode' => sanitize_text_field($_POST['to_zip']),
                'toCity' => sanitize_text_field($_POST['to_city']), // Populate from form
                'weight' => array(
                    'value' => floatval($_POST['weight_value']), // Ensure numeric value
                    'units' => sanitize_text_field(strtolower($_POST['weight_unit'])) // Convert to lowercase for consistency
                ),
                'dimensions' => array(
                    'units' => 'inches', // Hardcoded as per your form
                    'length' => floatval($_POST['length']),
                    'width' => floatval($_POST['width']),
                    'height' => floatval($_POST['height'])
                ),
                'confirmation' => 'none', // Hardcoded, could be made configurable
                'residential' => false // Hardcoded, could be made configurable
            );

            // Add shipFromId if provided in the form.
            if (!empty($_POST['ship_from_id'])) {
                $rate_data['shipFromId'] = sanitize_text_field($_POST['ship_from_id']);
            }

            // --- DEBUGGING OUTPUT (REMOVE IN PRODUCTION) ---
            echo '<div style="background: #f0f0f0; padding: 10px; margin: 10px 0; border-radius: 5px;">';
            echo '<strong>Request Data Sent to ShipStation:</strong><br>';
            echo '<pre>' . print_r($rate_data, true) . '</pre>';
            echo '</div>';
            // --------------------------------------------------

            // Make the API call to get rates.
            $rates = $api->get_rates($rate_data);

            // --- DEBUGGING OUTPUT (REMOVE IN PRODUCTION) ---
            echo '<div style="background: #f9f9f9; padding: 10px; margin: 10px 0; border-radius: 5px;">';
            echo '<strong>API Response from ShipStation:</strong><br>';
            echo '<pre>' . print_r($rates, true) . '</pre>';
            echo '</div>';
            // --------------------------------------------------

            // Handle API response.
            if (is_wp_error($rates)) {
                echo '<div class="error">Error: ' . $rates->get_error_message() . '</div>';
            } elseif (!empty($rates) && is_array($rates)) {
                echo '<h4>Available Rates:</h4>';
                // echo '<pre>RAW RATES: ' . print_r($rates, true) . '</pre>';
                echo '<table class="wp-list-table widefat fixed striped">'; // Added fixed striped classes for better WP styling
                echo '<thead><tr><th>Carrier</th><th>Service</th><th>Cost</th><th>Transit Days</th><th>Ship Date</th></tr></thead>'; // Added Ship Date
                echo '<tbody>';

                

                foreach ($rates as $rate) {
                    echo '<tr>';
                    echo '<td colspan="5"><pre>' . print_r($rate, true) . '</pre></td>';
                    echo '<td>' . esc_html(isset($rate['carrierCode']) ? $rate['carrierCode'] : 'N/A') . '</td>';
                    echo '<td>' . esc_html(isset($rate['serviceName']) ? $rate['serviceName'] : (isset($rate['serviceCode']) ? $rate['serviceCode'] : 'N/A')) . '</td>';
                    echo '<td>$' . esc_html(isset($rate['shipmentCost']) ? number_format($rate['shipmentCost'], 2) : (isset($rate['cost']) ? number_format($rate['cost'], 2) : '0.00')) . '</td>';
                    echo '<td>' . esc_html(isset($rate['transitDays']) ? $rate['transitDays'] : 'N/A') . '</td>';
                    echo '<td>' . esc_html(isset($rate['shipDate']) ? date('Y-m-d', strtotime($rate['shipDate'])) : 'N/A') . '</td>'; // Format Ship Date
                    echo '</tr>';
                }
                echo '</tbody></table>';
            } else {
                echo '<div class="error">No rates found for the given criteria. Please check your input parameters and ShipStation configuration.</div>';
            }
        }
        }

        // Include the CSS styles for the form.
        ?>
        <style>
            .shipstation-rates form {
                display: grid;
                grid-template-columns: repeat(2, 1fr);
                gap: 12px;
                margin-bottom: 20px;
                padding: 20px;
                border: 1px solid #ddd;
                border-radius: 5px;
                background-color: #f9f9f9;
            }

            .form-field label {
                display: block;
                margin-bottom: 5px;
                font-weight: bold;
            }

            .form-field input,
            .form-field select {
                width: calc(100% - 10px); /* Adjust for padding */
                padding: 8px;
                border: 1px solid #ccc;
                border-radius: 4px;
                box-sizing: border-box; /* Include padding and border in the element's total width and height */
            }

            .form-field input[type="submit"] {
                width: auto;
                padding: 10px 20px;
                cursor: pointer;
                background-color: #0073aa;
                color: white;
                border: none;
                border-radius: 4px;
                font-size: 16px;
            }

            .form-field input[type="submit"]:hover {
                background-color: #005177;
            }

            .error, .notice-error {
                background-color: #ffebe8;
                border-left: 4px solid #dd3d36;
                padding: 12px;
                margin: 10px 0;
                border-radius: 4px;
            }

            .wp-list-table {
                width: 100%;
                border-collapse: collapse;
                margin-top: 20px;
            }

            .wp-list-table th, .wp-list-table td {
                padding: 8px;
                border: 1px solid #ddd;
                text-align: left;
            }

            .wp-list-table th {
                background-color: #f5f5f5;
                font-weight: bold;
            }
        </style>

        <div class="shipstation-rates">
            <h3>Get Shipping Rates</h3>
            <form method="post">
                <?php wp_nonce_field('shipstation_rates_action', 'shipstation_rates_nonce'); ?>

                <div class="form-field">
                    <label for="ship_from_id">Ship From ID (optional):</label>
                    <input type="text" name="ship_from_id" id="ship_from_id" value="<?php echo esc_attr($atts['ship_from_id']); ?>" />
                </div>

                <div class="form-field">
                    <label for="from_zip">From ZIP:</label>
                    <input type="text" name="from_zip" id="from_zip" value="<?php echo esc_attr($atts['from_zip']); ?>" required />
                </div>

                <div class="form-field">
                    <label for="to_zip">To ZIP:</label>
                    <input type="text" name="to_zip" id="to_zip" value="<?php echo esc_attr($atts['to_zip']); ?>" required />
                </div>

                <div class="form-field">
                    <label for="to_country">To Country (2-letter ISO):</label>
                    <input type="text" name="to_country" id="to_country" value="<?php echo esc_attr($atts['to_country']); ?>" maxlength="2" required />
                </div>

                <div class="form-field">
                    <label for="to_state">To State (optional):</label>
                    <input type="text" name="to_state" id="to_state" value="<?php echo esc_attr($atts['to_state']); ?>" maxlength="2" />
                </div>

                <div class="form-field">
                    <label for="to_city">To City (optional):</label>
                    <input type="text" name="to_city" id="to_city" value="<?php echo esc_attr($atts['to_city']); ?>" />
                </div>

                <div class="form-field">
                    <label for="weight_value">Weight Value:</label>
                    <input type="number" name="weight_value" id="weight_value" value="<?php echo esc_attr($atts['weight_value']); ?>" step="0.1" required />
                </div>

                <div class="form-field">
                    <label for="weight_unit">Weight Unit:</label>
                    <select name="weight_unit" id="weight_unit">
                        <option value="ounces" <?php selected($atts['weight_unit'], 'ounces'); ?>>Ounces</option>
                        <option value="pounds" <?php selected($atts['weight_unit'], 'pounds'); ?>>Pounds</option>
                        <option value="grams" <?php selected($atts['weight_unit'], 'grams'); ?>>Grams</option>
                        <option value="kilograms" <?php selected($atts['weight_unit'], 'kilograms'); ?>>Kilograms</option>
                    </select>
                </div>

                <div class="form-field">
                    <label for="length">Length (inches):</label>
                    <input type="number" name="length" id="length" value="<?php echo esc_attr($atts['length']); ?>" step="0.1" required />
                </div>

                <div class="form-field">
                    <label for="width">Width (inches):</label>
                    <input type="number" name="width" id="width" value="<?php echo esc_attr($atts['width']); ?>" step="0.1" required />
                </div>

                <div class="form-field">
                    <label for="height">Height (inches):</label>
                    <input type="number" name="height" id="height" value="<?php echo esc_attr($atts['height']); ?>" step="0.1" required />
                </div>
                <div class="form-field">
                    <label for="reactangle">reactangle:</label>
                    <input type="number" name="reactangle" id="reactangle" value="<?php echo esc_attr($atts['reactangle']); ?>" step="0.1" required />
                </div>

                <?php /*
                // Optional: If you want to let the user select the carrier
                <div class="form-field">
                    <label for="carrier_code">Carrier:</label>
                    <select name="carrier_code" id="carrier_code">
                        <option value="stamps_com" <?php selected($atts['carrier_code'], 'stamps_com'); ?>>Stamps.com</option>
                        <option value="fedex" <?php selected($atts['carrier_code'], 'fedex');gle ?>>FedEx</option>
                        <option value="ups" <?php selected($atts['carrier_code'], 'ups'); ?>>UPS</option>
                        // Add more carriers as needed
                    </select>
                </div>
                */ ?>

                <div class="form-field" style="grid-column: span 2;">
                    <!-- <input type="submit" name="get_rates" class="button-primary" value="Get Rates" /> -->
                     <button type="button" name="get_rates" class="button-primary">Get Rates</button>
                </div>
            </form>
        </div>
        <?php
        // Return the buffered content.
        return ob_get_clean();
    }

    public function carriers_shortcode($atts) {
        $api = new ShipStation_API();
        $carriers = $api->get_carriers();

        if (is_wp_error($carriers)) {
            return 'Error: ' . $carriers->get_error_message();
        }

        ob_start();
        ?>
        <div class="shipstation-carriers">
            <table class="wp-list-table widefat fixed striped">
                <thead>
                    <tr>
                        <th>Carrier Name</th>
                        <th>Code</th>
                        <th>Account Number</th>
                        <th>Balance</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($carriers as $carrier): ?>
                    <tr>
                        <td><?php echo esc_html($carrier['name']); ?></td>
                        <td><?php echo esc_html($carrier['code']); ?></td>
                        <td><?php echo esc_html($carrier['accountNumber']); ?></td>
                        <td><?php echo esc_html($carrier['balance']); ?></td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?php
        return ob_get_clean();
    }

    public function stores_shortcode($atts) {
        $api = new ShipStation_API();
        $stores = $api->get_stores();

        if (is_wp_error($stores)) {
            return 'Error: ' . $stores->get_error_message();
        }

       
        ob_start();
        ?>
        <div class="shipstation-stores">
            <table class="wp-list-table widefat fixed striped">
                <thead>
                    <tr>
                        <th>Store Name</th>
                        <th>Store ID</th>
                        <th>Marketplace</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($stores as $store): ?>
                    <tr>
                        <td><?php echo esc_html($store['storeName']); ?></td>
                        <td><?php echo esc_html($store['storeId']); ?></td>
                        <td><?php echo esc_html($store['marketplaceId']); ?></td>
                        <td><?php echo esc_html($store['statusMappings'][0]['statusKey']); ?></td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?php
        return ob_get_clean();
    }

    public function warehouses_shortcode($atts) {
        $api = new ShipStation_API();
        $warehouses = $api->get_warehouses();

        if (is_wp_error($warehouses)) {
            return 'Error: ' . $warehouses->get_error_message();
        }

        ob_start();
        ?>
        <div class="shipstation-warehouses">
            <table class="wp-list-table widefat fixed striped">
                <thead>
                    <tr>
                        <th>Warehouse Name</th>
                        <th>Warehouse ID</th>
                        <th>Default</th>
                        <th>Address</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($warehouses as $warehouse): ?>
                    <tr>
                        <td><?php echo esc_html($warehouse['warehouseName']); ?></td>
                        <td><?php echo esc_html($warehouse['warehouseId']); ?></td>
                        <td><?php echo $warehouse['isDefault'] ? 'Yes' : 'No'; ?></td>
                        <td><?php echo esc_html($warehouse['originAddress']['city'] . ', ' . $warehouse['originAddress']['state']); ?></td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?php
        return ob_get_clean();
    }

    public function products_shortcode($atts) {
        $api = new ShipStation_API();
        $products = $api->get_products();

        if (is_wp_error($products)) {
            return 'Error: ' . $products->get_error_message();
        }

        if (empty($products['products'])) {
            return '<p>No products found.</p>';
        }

        ob_start();
        ?>
        <div class="shipstation-products">
            <table class="wp-list-table widefat fixed striped">
                <thead>
                    <tr>
                        <th>Product Name</th>
                        <th>SKU</th>
                        <th>Price</th>
                        <th>Weight</th>
                        <th>Active</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($products['products'] as $product): ?>
                    <tr>
                        <td><?php echo esc_html($product['name']); ?></td>
                        <td><?php echo esc_html($product['sku']); ?></td>
                        <td>$<?php echo esc_html($product['price']); ?></td>
                        <td><?php echo esc_html($product['weightOz']); ?> oz</td>
                        <td><?php echo $product['active'] ? 'Yes' : 'No'; ?></td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?php
        return ob_get_clean();
    }

    /**
     * Shortcode to display a form for creating a ShipStation order.
     * [ss_create_order]
     */
    public function create_order_shortcode($atts) {
        ob_start();
        ?>
        

          <div class="shipstation-create-order">
        <h2>Create New ShipStation Order</h2>
        <form id="shipstation-create-order-form" class="shipstation-form">
            <?php wp_nonce_field('shipstation_create_order_action', 'shipstation_create_order_nonce'); ?>
            
            <div class="form-field">
                <label for="orderNumber">Order Number:</label>
                <input type="text" id="orderNumber" name="orderNumber" class="regular-text" required />
            </div>
            
            <div class="form-field">
                <label for="orderDate">Order Date:</label>
                <input type="date" id="orderDate" name="orderDate" class="regular-text" value="<?php echo date('Y-m-d'); ?>" required />
            </div>
            
            <div class="form-field">
                <label for="customerName">Customer Name:</label>
                <input type="text" id="customerName" name="customerName" class="regular-text" required />
            </div>
            
            <div class="form-field">
                <label for="customerEmail">Customer Email:</label>
                <input type="email" id="customerEmail" name="customerEmail" class="regular-text" />
            </div>
            
            <div class="form-field">
                <label for="customerPhone">Customer Phone:</label>
                <input type="tel" id="customerPhone" name="customerPhone" class="regular-text" />
            </div>
            
            <div class="form-field">
                <label for="address1">Address Line 1:</label>
                <input type="text" id="address1" name="address1" class="regular-text" required />
            </div>
            
            <div class="form-field">
                <label for="address2">Address Line 2:</label>
                <input type="text" id="address2" name="address2" class="regular-text" />
            </div>
            
            <div class="form-field">
                <label for="city">City:</label>
                <input type="text" id="city" name="city" class="regular-text" required />
            </div>
            
            <div class="form-field">
                <label for="state">State/Province:</label>
                <input type="text" id="state" name="state" class="regular-text" required />
            </div>
            
            <div class="form-field">
                <label for="postalCode">Postal Code:</label>
                <input type="text" id="postalCode" name="postalCode" class="regular-text" required />
            </div>
            
            <div class="form-field">
                <label for="country">Country (2-letter ISO):</label>
                <input type="text" id="country" name="country" class="regular-text" value="US" required maxlength="2" />
            </div>
            
            <div class="form-field">
                <label for="total">Order Total:</label>
                <input type="number" id="total" name="total" class="regular-text"  required />
            </div>
            
            <div style="grid-column: span 2; " class="form-section">
                <h3>Order Items</h3>
                <div id="order-items-container">
                    <div class="order-item-row" style="margin-bottom: 10px; padding: 10px; border: 1px solid #eee; border-radius: 5px; display:grid; grid-template-columns: repeat(2, 1fr); gap: 12px;">
                        <div class="form-field">
                            <label>SKU:</label>
                            <input type="text" name="item_sku[]" required />
                        </div>
                        <div class="form-field">
                            <label>Product Name:</label>
                            <input type="text" id="item_name" name="item_name[]" required />
                        </div>
                        <div class="form-field">
                            <label>Quantity:</label>
                            <input type="number" name="item_quantity[]" min="1" required />
                        </div>
                        <div class="form-field">
                            <label>Unit Price:</label>
                            <input type="number" name="item_price[]"  required />
                        </div>
                        <!-- <button type="button" class="remove-item button button-secondary">Remove Item</button> -->
                    </div>
                </div>
                <!-- <button type="button" id="add-item" class="butt    on button-primary">Add Item</button> -->
            </div>
            
            <p>
                <input type="submit" class="button-primary" value="Create Order" />
            </p>
        </form>
        <div id="create-order-results" class="shipstation-results"></div>
        </div>
            <?php
            return ob_get_clean();
    }

    /**
 * Shortcode to display a form for creating a ShipStation shipment.
 *
 * Usage: [ss_create_shipment]
 */
    public function create_shipment_shortcode($atts){
        ob_start(); ?>
        <div class="shipstation-create-shipment">
            <h2>Create ShipStation Shipment</h2>
            <form id="shipstation-create-shipment-form" class="shipstation-form">
                <?php wp_nonce_field('shipstation_create_shipment_action', 'shipstation_create_shipment_nonce'); ?>

                <h4>Ship To Address</h4>
                <div class="form-field-group">
                    <input type="text" name="shipto_name" placeholder="Name" required />
                    <input type="text" name="shipto_company" placeholder="Company Name" />
                    <input type="text" name="shipto_address1" placeholder="Address Line 1" required />
                    <input type="text" name="shipto_address2" placeholder="Address Line 2" />
                    <input type="text" name="shipto_city_locality" placeholder="City" required />
                    <input type="text" name="shipto_state_province" placeholder="State/Province" required />
                    <input type="text" name="shipto_postal_code" placeholder="Postal Code" required />
                    <input type="text" name="shipto_country_code" placeholder="Country Code" value="US" required />
                    <input type="email" name="shipto_email" placeholder="Email" />
                    <input type="tel" name="shipto_phone" placeholder="Phone" />
                    <label><input type="checkbox" name="shipto_residential" value="yes"> Residential Address</label>
                    <textarea name="shipto_instructions" placeholder="Instructions"></textarea>
                </div>

                <h4>Ship From Address</h4>
                <div class="form-field-group">
                    <input type="text" name="shipfrom_name" placeholder="Name" required />
                    <input type="text" name="shipfrom_company" placeholder="Company Name" />
                    <input type="text" name="shipfrom_address1" placeholder="Address Line 1" required />
                    <input type="text" name="shipfrom_address2" placeholder="Address Line 2" />
                    <input type="text" name="shipfrom_city_locality" placeholder="City" required />
                    <input type="text" name="shipfrom_state_province" placeholder="State/Province" required />
                    <input type="text" name="shipfrom_postal_code" placeholder="Postal Code" required />
                    <input type="text" name="shipfrom_country_code" placeholder="Country Code" value="US" required />
                    <input type="email" name="shipfrom_email" placeholder="Email" />
                    <input type="tel" name="shipfrom_phone" placeholder="Phone" />
                    <textarea name="shipfrom_instructions" placeholder="Instructions"></textarea>
                </div>
                
                <h4>Shipping Options</h4>
               
                    
            <div class="form-field-group">
                <label>Carrier Code:</label>
                <input type="text" id="carrier-code" name="carrier_code" class="regular-text" value="stamps_com" required />
           
                <label>Service Code:</label>
                <input type="text" id="service-select" name="service_code" class="regular-text" value="usps_priority_mail" required />
            </div>

    

                <h4>Package Details</h4>
                <div class="form-field-group">
                    <input type="text" name="package_code" placeholder="Package Code" required value="package" />
                    <input type="text" name="package_name" placeholder="Package Name" />
                    <input type="number" name="package_weight_value" step="0.1" placeholder="Weight" required value="1.0" />
                    <select name="package_weight_unit">
                        <option value="pounds">Pounds</option>
                        <option value="ounces">Ounces</option>
                        <option value="grams">Grams</option>
                        <option value="kilograms">Kilograms</option>
                    </select>
                </div>
                <div class="form-field-group">
                    <label>Dimensions (inches):</label>
                    <input type="number" name="package_length" step="0.1" placeholder="Length" />
                    <input type="number" name="package_width" step="0.1" placeholder="Width" />
                    <input type="number" name="package_height" step="0.1" placeholder="Height" />
                </div>

                <p style="margin-top: 20px;">
                    <input type="submit" class="button button-primary" value="Create Shipment" />
                </p>
            </form>
            <div id="create-shipment-results" class="shipstation-results"></div>
        </div>
        <?php return ob_get_clean();
    }
}
?>