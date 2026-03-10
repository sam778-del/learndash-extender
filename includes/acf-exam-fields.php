<?php

if (!defined('ABSPATH')) {
    exit;
}

function ld_interactive_register_acf_fields() {
    if (function_exists('acf_add_local_field_group')) {
        acf_add_local_field_group(array(
            'key' => 'group_exam_legislation',
            'title' => 'קובץ חקיקה לבחינה',
            'fields' => array(
                array(
                    'key' => 'field_exam_legislation_file',
                    'label' => 'קובץ חקיקה',
                    'name' => 'exam_legislation_file',
                    'type' => 'file',
                    'instructions' => 'העלה את קובץ החקיקה לקורס הבחינה (PDF, DOC, DOCX)',
                    'required' => 0,
                    'return_format' => 'array',
                    'library' => 'all',
                    'mime_types' => 'pdf,doc,docx',
                ),
            ),
            'location' => array(
                array(
                    array(
                        'param' => 'post_type',
                        'operator' => '==',
                        'value' => 'sfwd-courses',
                    ),
                ),
            ),
            'menu_order' => 0,
            'position' => 'normal',
            'style' => 'default',
            'label_placement' => 'top',
            'instruction_placement' => 'label',
        ));

        acf_add_local_field_group(array(
            'key' => 'group_ld_group_access_settings',
            'title' => 'הגדרות גישה לקבוצה',
            'fields' => array(
                array(
                    'key' => 'field_group_full_access',
                    'label' => 'הפעל גישה מלאה לחברי הקבוצה',
                    'name' => 'group_full_access',
                    'type' => 'true_false',
                    'instructions' => 'אם מסומן, כל חברי הקבוצה יקבלו גישה מלאה לכל הקורסים במערכת.',
                    'required' => 0,
                    'default_value' => 0,
                    'ui' => 1,
                    'ui_on_text' => 'מופעל',
                    'ui_off_text' => 'כבוי',
                ),
            ),
            'location' => array(
                array(
                    array(
                        'param' => 'post_type',
                        'operator' => '==',
                        'value' => 'groups',
                    ),
                ),
            ),
            'menu_order' => -1,
            'position' => 'normal',
            'style' => 'default',
            'label_placement' => 'top',
            'instruction_placement' => 'label',
        ));
    }
}
add_action('acf/init', 'ld_interactive_register_acf_fields');

