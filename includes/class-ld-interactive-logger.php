<?php
class LD_Interactive_Logger {
    private static $log_file;
    private static $enabled = true;
    
    public static function init() {
        self::$log_file = LD_INTERACTIVE_TRAINING_PLUGIN_DIR . 'debug.log';
        
        if (!file_exists(dirname(self::$log_file))) {
            mkdir(dirname(self::$log_file), 0755, true);
        }
    }
    
    public static function log($message, $context = array()) {
        if (!self::$enabled) {
            return;
        }
        
        if (is_array($message) || is_object($message)) {
            $message = print_r($message, true);
        }
        
        $timestamp = current_time('mysql');
        $formatted_message = "[{$timestamp}] {$message}";
        
        if (!empty($context)) {
            $context_string = print_r($context, true);
            $formatted_message .= " Context: {$context_string}";
        }
        
        file_put_contents(self::$log_file, $formatted_message . PHP_EOL, FILE_APPEND);
    }
    
    public static function enable() {
        self::$enabled = true;
    }
    
    public static function disable() {
        self::$enabled = false;
    }
    
    public static function clear() {
        if (file_exists(self::$log_file)) {
            file_put_contents(self::$log_file, '');
        }
    }
    
    public static function get_log_content() {
        if (file_exists(self::$log_file)) {
            return file_get_contents(self::$log_file);
        }
        return '';
    }
}

LD_Interactive_Logger::init();

function ld_log($message, $context = array()) {
    LD_Interactive_Logger::log($message, $context);
}