<?php

if (!defined('ABSPATH')) {
    exit;
}

class LD_WooCommerce_Integration {
    private $user_id;

    public function __construct($user_id = null) {
        $this->user_id = $user_id ?: get_current_user_id();
        self::init_hooks();
    }

    public static function init_hooks() {
        add_action('woocommerce_order_status_completed', [__CLASS__, 'add_user_to_groups_on_order_complete']);
    }

    public static function add_user_to_groups_on_order_complete($order_id) {
        $order = wc_get_order($order_id);
        if (!$order) {
            return;
        }

        $customer_id = $order->get_customer_id();
        if (!$customer_id) {
            return;
        }

        foreach ($order->get_items() as $item) {
            $product_id = $item->get_product_id();
            $group_ids = get_post_meta($product_id, '_related_group', true);

            if (empty($group_ids) || !is_array($group_ids)) {
                continue;
            }

            foreach ($group_ids as $group_id) {
                self::add_user_to_group($customer_id, $group_id);
            }
        }
    }

    private static function add_user_to_group($user_id, $group_id) {
        $group = get_post($group_id);

        if (!$group || $group->post_type !== 'groups') {
            return;
        }

        if (function_exists('ld_update_group_access')) {
            ld_update_group_access($user_id, $group_id, false);
        }
    }

    public function get_user_groups() {
        if (!$this->user_id || !function_exists('learndash_get_users_group_ids')) {
            return [];
        }

        return learndash_get_users_group_ids($this->user_id);
    }

    public function user_has_group_full_access() {
        if (!$this->user_id) {
            return false;
        }

        $user_groups = $this->get_user_groups();

        foreach ($user_groups as $group_id) {
            if ($this->is_full_access_group($group_id)) {
                return true;
            }
        }

        return false;
    }

    public function is_group_full_access($group_id) {
        return $this->is_full_access_group($group_id);
    }

    private function is_full_access_group($group_id) {
        foreach ($this->get_group_full_access_candidates($group_id) as $candidate) {
            if ($this->is_truthy($candidate)) {
                return true;
            }
        }

        return false;
    }

    public function get_group_full_access_debug_values($group_id) {
        return $this->get_group_full_access_candidates($group_id);
    }

    private function get_group_full_access_candidates($group_id) {
        $group_id = absint($group_id);
        if ($group_id <= 0) {
            return [];
        }

        $candidates = [];

        if (function_exists('get_field')) {
            $candidates['acf_post'] = get_field('group_full_access', $group_id);
            $candidates['acf_group_prefix'] = get_field('group_full_access', 'group_' . $group_id);
            $candidates['acf_term_prefix'] = get_field('group_full_access', 'term_' . $group_id);
        }

        $candidates['post_meta'] = get_post_meta($group_id, 'group_full_access', true);
        $candidates['post_meta_ref'] = get_post_meta($group_id, '_group_full_access', true);

        if (function_exists('get_term_meta')) {
            $candidates['term_meta'] = get_term_meta($group_id, 'group_full_access', true);
            $candidates['term_meta_ref'] = get_term_meta($group_id, '_group_full_access', true);
        }

        return $candidates;
    }

    private function is_truthy($value) {
        if (is_bool($value)) {
            return $value;
        }

        if (is_numeric($value)) {
            return (int) $value === 1;
        }

        if (is_string($value)) {
            return in_array(strtolower(trim($value)), ['1', 'true', 'yes', 'on'], true);
        }

        return !empty($value);
    }

    private function normalize_course_ids($courses) {
        $normalized = [];
        foreach ((array) $courses as $course_item) {
            $course_id = 0;

            if (is_numeric($course_item)) {
                $course_id = absint($course_item);
            } elseif (is_object($course_item) && isset($course_item->ID)) {
                $course_id = absint($course_item->ID);
            } elseif (is_array($course_item)) {
                if (isset($course_item['ID'])) {
                    $course_id = absint($course_item['ID']);
                } elseif (isset($course_item['id'])) {
                    $course_id = absint($course_item['id']);
                }
            }

            if ($course_id > 0) {
                $normalized[] = $course_id;
            }
        }

        return array_values(array_unique($normalized));
    }

    private function get_all_course_ids() {
        return get_posts([
            'post_type' => 'sfwd-courses',
            'post_status' => ['publish', 'private'],
            'posts_per_page' => -1,
            'fields' => 'ids',
        ]);
    }
    

    public function get_user_full_access_courses() {
        if (!$this->user_id) {
            return [];
        }

        $user_groups = $this->get_user_groups();
        $has_full_access_group = false;

        foreach ($user_groups as $group_id) {
            if ($this->is_full_access_group($group_id)) {
                $has_full_access_group = true;
            }
        }

        if ($has_full_access_group) {
            return $this->normalize_course_ids($this->get_all_course_ids());
        }

        return [];
    }

    private function deduplicate_courses($courses) {
        return array_unique($courses, SORT_REGULAR);
    }

    public function user_has_access_to_course($course_id) {
        $all_course_access = $this->get_user_full_access_courses();
        return in_array((int) $course_id, $all_course_access, true);
    }

    private function group_contains_course($group_id, $course_id) {
        $group_course_ids = learndash_get_group_courses_list($group_id);
        return is_array($group_course_ids) && in_array($course_id, $group_course_ids);
    }

    public static function check_course_access($course_id, $redirect_url = null) {
        $user_id = get_current_user_id();

        if (!$user_id) {
            return false;
        }

        if (LD_Extender_Data::user_has_privileged_role($user_id)) {
            return true;
        }

        if (!LD_Extender_Data::user_is_restricted_role($user_id)) {
            return true;
        }

        $woo_integration = new self($user_id);
        return $woo_integration->user_has_access_to_course($course_id);
    }

    public static function can_access_assignments($user_id = null) {
        $user_id = $user_id ?: get_current_user_id();

        if (!$user_id) {
            return false;
        }

        if (LD_Extender_Data::user_has_privileged_role($user_id)) {
            return true;
        }

        if (!LD_Extender_Data::user_is_restricted_role($user_id)) {
            return true;
        }

        $woo_integration = new self($user_id);
        return $woo_integration->user_has_group_full_access();
    }

    public static function render_access_denied_page($redirect_url = null) {
        $redirect_url = $redirect_url ?: home_url('/learndash-extender/');

        include LD_INTERACTIVE_TRAINING_PLUGIN_DIR . 'templates/parts/extender-header.php';

        self::render_access_denied_content($redirect_url);

        include LD_INTERACTIVE_TRAINING_PLUGIN_DIR . 'templates/parts/extender-footer.php';
        exit;
    }

    private static function render_access_denied_content($redirect_url) {
        ?>
        <div class="access-denied-wrapper">
            <div class="access-denied-box">
                <div class="access-denied-icon">
                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="#ffffff" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <circle cx="12" cy="12" r="10"></circle>
                        <line x1="4.93" y1="4.93" x2="19.07" y2="19.07"></line>
                    </svg>
                </div>
                <h2 class="access-denied-title">אין לך גישה לעמוד זה</h2>
                <p class="access-denied-message">האימונית אינה כלולה בחבילה שלך.</p>
                <p class="access-denied-submessage">לצפייה בתוכן זה, יש לרכוש גישה לאימונית.</p>
                <a href="<?php echo esc_url($redirect_url); ?>" class="access-denied-btn">
                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <line x1="19" y1="12" x2="5" y2="12"></line>
                        <polyline points="12 19 5 12 12 5"></polyline>
                    </svg>
                    חזרה לעמוד הראשי
                </a>
            </div>
        </div>
        <?php
        self::render_redirect_script($redirect_url);
    }

    private static function render_redirect_script($redirect_url) {
        ?>
        <script>
        (function() {
            const REDIRECT_DELAY = 5;
            let countdown = REDIRECT_DELAY;
            const countdownElement = document.getElementById('redirect-countdown');
            const redirectUrl = <?php echo json_encode($redirect_url); ?>;

            const timer = setInterval(() => {
                countdown--;

                if (countdownElement) {
                    countdownElement.textContent = countdown;
                }

                if (countdown <= 0) {
                    clearInterval(timer);
                    window.location.href = redirectUrl;
                }
            }, 1000);
        })();
        </script>
        <?php
    }
}
