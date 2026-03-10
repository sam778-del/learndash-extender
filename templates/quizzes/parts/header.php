<?php
if (!defined('ABSPATH')) {
    exit;
}

$hide_header_attr = !empty($hide_header) ? ' hide_header="true"' : '';
echo do_shortcode('[ld_quiz_header quiz_title="' . esc_attr($quiz_title ?? '') . '"' . $hide_header_attr . ']');