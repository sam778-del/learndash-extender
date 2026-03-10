<?php
add_filter(
    'learndash_settings_fields',
    function ( $setting_option_fields = array(), $settings_metabox_key = '' ) {
        if ( 'learndash-quiz-access-settings' === $settings_metabox_key ) {
            $post_id = get_the_ID();
            
            $quiz_instructions = get_post_meta( $post_id, 'custom_quiz_instructions', true );
            if ( empty( $quiz_instructions ) ) {
                $quiz_instructions = '
                    <li>1. יהיו לך רק 15 שניות לכל שאלה.</li>
                    <li>2. לאחר שתבחר את התשובה שלך, לא ניתן לבטל אותה.</li>
                    <li>3. אתה לא יכול לבחור שום אפשרות ברגע שהזמן עובר.</li>
                    <li>4. אתה לא יכול לצאת מהחידון בזמן שאתה משחק.</li>
                    <li>5. תקבל נקודות על בסיס התשובות הנכונות שלך.</li>
                ';
            }
            
            $time_per_question = get_post_meta( $post_id, 'time_per_question', true );
            if ( empty( $time_per_question ) ) {
                $time_per_question = 15;
            }

            if ( ! isset( $setting_option_fields['custom_quiz_instructions'] ) ) {
                $setting_option_fields['custom_quiz_instructions'] = array(
                    'name'      => 'custom_quiz_instructions',
                    'label'     => 'Quiz Instructions',
                    'type'      => 'wpeditor',
                    'value'     => $quiz_instructions,
                    'default'   => '',
                    'help_text' => 'Enter custom instructions for the quiz. HTML is allowed.',
                );
            }
            
            if ( ! isset( $setting_option_fields['time_per_question'] ) ) {
                $setting_option_fields['time_per_question'] = array(
                    'name'      => 'time_per_question',
                    'label'     => 'Time per Question (Seconds)',
                    'type'      => 'number',
                    'value'     => $time_per_question,
                    'default'   => 15,
                    'help_text' => 'Number of seconds allowed for each question (default: 15)',
                    'min'       => 5,
                    'max'       => 300,
                    'class'     => '-small',
                );
            }
        }

        return $setting_option_fields;
    },
    30,
    2
);

add_filter(
    'learndash_metabox_save_fields',
    function( $post_id, $post, $update ) {
        if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) {
            return $post_id;
        }
        
        if ( $post->post_type != 'sfwd-quiz' ) {
            return $post_id;
        }
        
        if ( isset( $_POST['custom_quiz_instructions'] ) ) {
            update_post_meta( $post_id, 'custom_quiz_instructions', wp_kses_post( $_POST['custom_quiz_instructions'] ) );
        }

        if ( isset( $_POST['time_per_question'] ) ) {
            $time_per_question = intval( $_POST['time_per_question'] );
            $time_per_question = max( 5, min( 300, $time_per_question ) );
            update_post_meta( $post_id, 'time_per_question', $time_per_question );
        }
        
        return $post_id;
    },
    50,
    3
);