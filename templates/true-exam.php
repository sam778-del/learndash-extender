<?php
if (!defined('ABSPATH')) {
    exit;
}

if (!is_user_logged_in()) {
    auth_redirect();
    exit;
}

$template_path = LD_INTERACTIVE_TRAINING_PLUGIN_DIR . 'templates/parts/';

include_once($template_path . 'extender-header.php');
?>

<div class="main_wrapper">
    <div class="custom_width">
        <div class="row justify-content-end">
            <div class="col-xl-3 sidebar_position">
                <?php include_once($template_path . 'extender-sidebar.php'); ?>
            </div>
            <div class="col-xl-9">
                <div class="road_training_wrapper default_wrapper">
                    <div class="text-center">
                        <h2 class="text02 font500">בחינות</h2>
                    </div>
                    <div class="row custom_row">
                    <div class="col-lg-4 custom_col font500">
                        <div class="search_item">
                            <button><img src="<?php echo LD_INTERACTIVE_TRAINING_PLUGIN_URL; ?>assets/img/icon10.svg" alt="icon10"></button>
                            <input type="text" id="search" placeholder="חיפוש נושא לימוד…"/>
                        </div>
                    </div>
                    <div class="col-lg-8 custom_col font500">
                        <nav>
                            <div class="nav true_exam" id="nav-tab" role="tablist">
                            <div class="nav-item">
                                <input type="radio" class="nav-input" id="filter-all" name="question-filter" value="all" checked>
                                <label for="filter-all">הכל</label>
                            </div>

                            <div class="nav-item">
                                <input type="radio" class="nav-input" id="filter-solved" name="question-filter" value="solved">
                                <label for="filter-solved">פתרתי</label>
                            </div>

                            <div class="nav-item">
                                <input type="radio" class="nav-input" id="filter-unsolved" name="question-filter" value="unsolved">
                                <label for="filter-unsolved">לא פתרתי</label>
                            </div>
                            </div>
                        </nav>
                    </div>
                    <div class="col-12 custom_col">
                        <div class="pratice_notice">
                            <div class="pratice_notice-icon">
                                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                    <circle cx="12" cy="12" r="10"></circle>
                                    <line x1="12" y1="16" x2="12" y2="12"></line>
                                    <line x1="12" y1="8" x2="12.01" y2="8"></line>
                                </svg>
                            </div>
                            <p class="pratice_notice-text">שימו לב: כל אשכול אימון ניתן לתרגול פעם אחת בלבד. בחרו בקפידה ותרגלו כשאתם מוכנים!</p>
                        </div>
                        <div class="tab-content" id="nav-tabContent">
                            <div class="tab-pane fade show active" id="nav-home02" role="tabpanel" aria-labelledby="nav-home-tab02">
                                <div class="row justify-content-center custom_row" id="exams-container">
                                    <div class="col-12 exam-loading-container">
                                        <div class="exam-spinner"></div>
                                        <p class="exam-loading-text">טוען בחינות...</p>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include_once($template_path . 'extender-footer.php'); ?>
<script>
jQuery(document).ready(function($) {
    let currentFilter = 'all';
    let currentSearch = '';
    let isLoading = false;

    function showLoading() {
        $('#exams-container').html(`
            <div class="col-12 exam-loading-container">
                <div class="exam-spinner"></div>
                <p class="exam-loading-text">טוען בחינות...</p>
            </div>
        `);
    }

    function loadExams() {
        if (isLoading) return;
        
        isLoading = true;
        showLoading();

        const params = new URLSearchParams({
            filter: currentFilter,
            search: currentSearch
        });

        $.ajax({
            url: ld_interactive_data.root + 'ld-exam/v1/exams?' + params.toString(),
            method: 'GET',
            beforeSend: function(xhr) {
                xhr.setRequestHeader('X-WP-Nonce', ld_interactive_data.nonce);
            },
            success: function(response) {
                if (response.success) {
                    renderExams(response.html, response.count);
                }
            },
            error: function(xhr, status, error) {
                console.error('Error loading exams:', error);
                $('#exams-container').html('<div class="col-12 text-center mt-4"><p>שגיאה בטעינת בחינות</p></div>');
            },
            complete: function() {
                isLoading = false;
            }
        });
    }

    function renderExams(html, count) {
        const container = $('#exams-container');
        
        if (count === 0 || !html) {
            container.html('<div class="col-12 text-center mt-4"><p>אין בחינות זמינות</p></div>');
            return;
        }

        container.html(html);
    }

    function filterExams() {
        loadExams();
    }

    $('input[name="question-filter"]').on('change', function() {
        currentFilter = $(this).val();
        filterExams();
    });

    $('#search').on('input', function() {
        currentSearch = $(this).val();
        filterExams();
    });

    loadExams();
});
</script>