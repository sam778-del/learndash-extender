<?php

if (!defined('ABSPATH')) {
    exit;
}

function ld_interactive_get_current_page() {
    if (is_page('learndash-extender')) {
        $user_statistic = get_query_var('user_statistic');
        $study_legislation = get_query_var('study_legislation');
        
        if ($user_statistic === 'user-statistic') {
            return 'user-statistic';
        }
        
        if ($study_legislation === 'study-legislation') {
            return 'study-legislation';
        }
        
        return 'learndash-extender';
    }
    
    $page_map = [
        'study-legislation' => 'study-legislation',
        'user-statistic'    => 'user-statistic',
        'true-exam'         => 'true-exam',
        'assignments'       => 'assignments',
    ];
    
    foreach ($page_map as $slug => $identifier) {
        if (is_page($slug)) {
            return $identifier;
        }
    }
    
    return '';
}

function ld_interactive_is_admin() {
    return current_user_can('administrator');
}

function ld_interactive_get_nav_items($current_page, $is_admin) {
    $items = [
        [
            'id'     => 'study-legislation',
            'url'    => home_url('/study-legislation/'),
            'icon'   => 'icon02.png',
            'label'  => 'לימוד חקיקה',
            'active' => $current_page === 'study-legislation',
        ],
        [
            'id'     => 'learndash-extender',
            'url'    => home_url('/learndash-extender/'),
            'icon'   => 'icon03.png',
            'label'  => 'אימונים מסכמים',
            'active' => $current_page === 'learndash-extender',
        ],
        [
            'id'     => 'true-exam',
            'url'    => home_url('/true-exam/'),
            'icon'   => 'icon04.png',
            'label'  => 'בחינות',
            'active' => $current_page === 'true-exam',
        ],
        [
            'id'       => 'user-statistic',
            'url'      => home_url('/user-statistic/'),
            'icon'     => 'icon05.png',
            'label'    => 'סטטיסטיקה',
            'active'   => $current_page === 'user-statistic',
            // 'requires' => 'admin',
        ],
        [
            'id'     => 'assignments',
            'url'    => home_url('/assignments/'),
            'icon'   => 'icon06.png',
            'label'  => 'מטלות הניסוח שלי',
            'active' => $current_page === 'assignments',
        ],
    ];
    
    if (!$is_admin) {
        $items = array_filter($items, function($item) {
            return !isset($item['requires']) || $item['requires'] !== 'admin';
        });
    }
    
    return $items;
}

function ld_interactive_render_nav_item($item) {
    $icon_url = LD_INTERACTIVE_TRAINING_PLUGIN_URL . 'assets/img/' . esc_attr($item['icon']);
    $active_class = $item['active'] ? 'active' : '';
    $class = trim("text01 {$active_class}");
    
    printf(
        '<li><a class="%s" href="%s"><img src="%s" alt="%s" loading="lazy"> %s</a></li>',
        esc_attr($class),
        esc_url($item['url']),
        esc_url($icon_url),
        esc_attr($item['id']),
        esc_html($item['label'])
    );
}

$current_page = ld_interactive_get_current_page();
$is_admin = ld_interactive_is_admin();
$nav_items = ld_interactive_get_nav_items($current_page, $is_admin);
$logout_url = wp_logout_url(home_url());
$logout_icon = LD_INTERACTIVE_TRAINING_PLUGIN_URL . 'assets/img/icon09.png';
?>

<nav class="sidebar_wrap" role="navigation" aria-label="<?php esc_attr_e('Main Navigation', 'ld-interactive-training'); ?>">
    <ul>
        <?php foreach ($nav_items as $item) : ?>
            <?php ld_interactive_render_nav_item($item); ?>
        <?php endforeach; ?>
    </ul>
    
    <ul>
        <li>
            <a class="text01" href="<?php echo esc_url($logout_url); ?>">
                <img src="<?php echo esc_url($logout_icon); ?>" alt="logout" loading="lazy">
                <?php esc_html_e('התנתקות', 'ld-interactive-training'); ?>
            </a>
        </li>
    </ul>
</nav>