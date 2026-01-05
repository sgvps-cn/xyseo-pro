<?php
defined('ABSPATH') || exit;

if (!interface_exists('XYSEO_Pro_Module_Interface')) {

    interface XYSEO_Pro_Module_Interface {
        
        public function initialize();
        
        public function activate();
        
        public function deactivate();
        
        public function get_info();
        
        public function get_version();
        
        public function get_dependencies();
        
        public function is_ready();
        
        public function get_setting($key = null, $default = null);
        
        public function update_setting($key, $value);
        
        public function get_errors();
        
        public function clear_errors();
    }
}

if (!interface_exists('XYSEO_Pro_Module_Listener_Interface')) {

    interface XYSEO_Pro_Module_Listener_Interface {
        
        public function on_event($event, $data);
        
        public function get_listened_events();
    }
}

if (!interface_exists('XYSEO_Pro_Module_Data_Provider_Interface')) {

    interface XYSEO_Pro_Module_Data_Provider_Interface {
        
        public function provide_data($key);
        
        public function get_provided_data();
    }
}

if (!interface_exists('XYSEO_Pro_Module_API_Interface')) {

    interface XYSEO_Pro_Module_API_Interface {
        
        public function call($method, $args = array());
        
        public function get_api_methods();
    }
}
