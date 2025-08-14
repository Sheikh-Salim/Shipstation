<?php

class ShipStation_Settings {
    
    public function __construct() {
        add_action('admin_menu', array($this, 'add_menu_page'));
        add_action('admin_init', array($this, 'init_settings'));
    }
    
    public function add_menu_page() {
        add_menu_page(
            'ShipStation Settings',
            'ShipStation',
            'manage_options',
            'shipstation-settings',
            array($this, 'render_settings_page'),
            'dashicons-admin-generic',
            80
        );
        
        add_submenu_page(
            'shipstation-settings',
            'API Test',
            'API Test',
            'manage_options',
            'shipstation-test',
            array($this, 'render_test_page')
        );
    }
    
    public function init_settings() {
        register_setting('shipstation_settings', 'shipstation_key');
        register_setting('shipstation_settings', 'shipstation_secret');
        register_setting('shipstation_settings', 'shipstation_webhook_secret'); // Register new webhook secret option
        
        add_settings_section(
            'shipstation_api_section',
            'API Credentials',
            array($this, 'api_section_callback'),
            'shipstation_settings'
        );
        
        add_settings_field(
            'shipstation_key',
            'API Key',
            array($this, 'api_key_callback'),
            'shipstation_settings',
            'shipstation_api_section'
        );
        
        add_settings_field(
            'shipstation_secret',
            'API Secret',
            array($this, 'api_secret_callback'),
            'shipstation_settings',
            'shipstation_api_section'
        );

        add_settings_section(
            'shipstation_webhook_section',
            'Webhook Settings',
            array($this, 'webhook_section_callback'),
            'shipstation_settings'
        );

        add_settings_field(
            'shipstation_webhook_secret',
            'Webhook Secret (for verification)',
            array($this, 'webhook_secret_callback'),
            'shipstation_settings',
            'shipstation_webhook_section'
        );
    }
    
    public function api_section_callback() {
        echo '<p>Enter your ShipStation API credentials. You can find these in your ShipStation account under Settings > API Settings.</p>';
    }
    
    public function api_key_callback() {
        $value = get_option('shipstation_key');
        // Changed type to 'password' for better security
        echo '<input type="password" name="shipstation_key" value="' . esc_attr($value) . '" class="regular-text" />';
    }
    
    public function api_secret_callback() {
        $value = get_option('shipstation_secret');
        echo '<input type="password" name="shipstation_secret" value="' . esc_attr($value) . '" class="regular-text" />';
    }

    public function webhook_section_callback() {
        echo '<p>ShipStation sends data to your site via webhooks. Copy the Webhook URL and Secret below into your ShipStation Webhook settings.</p>';
        echo '<p><strong>Webhook URL:</strong> <code>' . esc_url(rest_url('shipstation/v1/webhook')) . '</code></p>';
    }

    public function webhook_secret_callback() {
        $value = get_option('shipstation_webhook_secret');
        echo '<input type="text" name="shipstation_webhook_secret" value="' . esc_attr($value) . '" class="regular-text" readonly />';
        echo '<p class="description">This secret is used to verify the authenticity of incoming webhooks. You must copy this into ShipStation\'s webhook settings.</p>';
    }
    
    public function render_settings_page() {
        ?>
        <div class="wrap">
            <h1>ShipStation Settings</h1>
            <form method="post" action="options.php">
                <?php
                settings_fields('shipstation_settings');
                do_settings_sections('shipstation_settings');
                submit_button();
                ?>
            </form>
        </div>
        <?php
    }
    
    public function render_test_page() {
        $api = new ShipStation_API();
        $test_result = '';
        
        // Add nonce check for the test connection form
        if (isset($_POST['test_connection']) && check_admin_referer('shipstation_test_connection_nonce', 'shipstation_test_connection_field')) {
            $result = $api->get_account();
            if (is_wp_error($result)) {
                $test_result = '<div class="notice notice-error"><p>Error: ' . $result->get_error_message() . '</p></div>';
            } else {
                $test_result = '<div class="notice notice-success"><p>Connection successful! Account: ' . esc_html($result['companyName']) . '</p></div>';
            }
        }
        
        ?>
        <div class="wrap">
            <h1>ShipStation API Test</h1>
            <?php echo $test_result; ?>
            <form method="post">
                <?php wp_nonce_field('shipstation_test_connection_nonce', 'shipstation_test_connection_field'); ?>
                <p>
                    <input type="submit" name="test_connection" class="button-primary" value="Test Connection" />
                </p>
            </form>
        </div>
        <?php
    }
}