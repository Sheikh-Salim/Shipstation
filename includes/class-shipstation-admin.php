<?php

class ShipStation_Admin {
    
    public function __construct() {
        add_action('admin_enqueue_scripts', array($this, 'enqueue_admin_scripts'));
        add_action('wp_enqueue_scripts', array($this, 'enqueue_frontend_scripts'));
    }
    
    public function enqueue_admin_scripts($hook) {
        if (strpos($hook, 'shipstation') !== false) {
            wp_enqueue_style('shipstation-admin', SHIPSTATION_PLUGIN_URL . 'assets/admin.css');
            wp_enqueue_script('shipstation-admin', SHIPSTATION_PLUGIN_URL . 'assets/admin.js', array('jquery'), '1.0', true);
        }
    }
    
    public function enqueue_frontend_scripts() {
        wp_enqueue_style('shipstation-frontend', SHIPSTATION_PLUGIN_URL . 'assets/frontend.css');
        wp_enqueue_script('shipstation-frontend', SHIPSTATION_PLUGIN_URL . 'assets/frontend.js', array('jquery'), '1.0', true);
    }
}

?>