<?php
if (!defined('ABSPATH')) {
    exit;
}

if (!is_user_logged_in()) {
    auth_redirect();
    exit;
}

require_once LD_INTERACTIVE_TRAINING_PLUGIN_DIR . 'includes/class-ld-extender-data.php';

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
                <div class="statistic_training_wrapper">
                    <div class="container">
                        <div class="diuni_training_wrap">
                            <div class="diuni_head_para">
                                <h2 class="text02 font700">סטטיסטיקה כללית</h2>
                            </div>
                            <nav>
                                <div class="nav default mt_15" id="nav-tab" role="tablist">
                                    <button class="font400" id="nav-home-tab03" data-toggle="tab"
                                        data-target="#nav-home03" data-type="study-legislation" type="button" role="tab"
                                        aria-controls="nav-home03" aria-selected="true">לימוד חקיקה</button>
                                    <button class="font400" id="nav-home-tab04" data-toggle="tab"
                                        data-target="#nav-home04" data-type="discussion-chapter" type="button" role="tab"
                                        aria-controls="nav-home04" aria-selected="false"> הפרק הדיוני</button>
                                    <button class="font400" id="nav-home-tab05" data-toggle="tab"
                                        data-target="#nav-home05" data-type="essential-chapter" type="button" role="tab"
                                        aria-controls="nav-home05" aria-selected="false"> הפרק המהותי</button>
                                    <button class="active font400" id="nav-home-tab06" data-toggle="tab"
                                        data-target="#nav-home06" data-type="exam" type="button" role="tab"
                                        aria-controls="nav-home06" aria-selected="false"> בחינות</button>
                                </div> 
                            </nav>
                            <div class="tab-content" id="nav-tabContent">
                                <div class="tab-pane fade" id="nav-home03" role="tabpanel"
                                    aria-labelledby="nav-home-tab03">
                                    <div class="loading-container">
                                        <div class="spinner-overlay text-center p-4">
                                            <div class="spinner-border text-primary" style="width: 3rem; height: 3rem;" role="status">
                                                <span class="sr-only">טוען...</span>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                                <div class="tab-pane fade" id="nav-home04" role="tabpanel" aria-labelledby="nav-home-tab04">
                                    <div id="tab-road-training-1">
                                        <div class="row statistic_top_boxes custom_row2" style="display:none">
                                            <div class="col-md-6 custom_col2 mb-3">
                                                <div class="statistic_box box_yellow">
                                                    <div class="stat_icon">
                                                        <div class="icon-with-line">
                                                            <svg xmlns="http://www.w3.org/2000/svg" width="48"
                                                                height="48" viewBox="0 0 48 48">
                                                                <g fill="none" stroke="currentColor"
                                                                    stroke-linecap="round" stroke-linejoin="round"
                                                                    stroke-width="3">
                                                                    <path
                                                                        d="M5 26c5.86-6.959 11.184-10.966 13.613-12.612c.794-.539 1.841-.363 2.444.383a95 95 0 0 1 3.31 4.377c.808 1.132 2.513 1.168 3.408.104C31.911 13.34 37.501 8.5 37.501 8.5" />
                                                                    <path
                                                                        d="M42.376 11.323c.664-3.235.657-6.087.601-7.43a.9.9 0 0 0-.869-.87a31.7 31.7 0 0 0-7.43.601c-.753.154-1.002 1.075-.46 1.618l6.54 6.54c.544.543 1.464.293 1.618-.459M5.267 44.96c-1.128-.037-1.992-.719-2.106-1.841C3.07 42.239 3 40.932 3 39s.072-3.24.16-4.119c.115-1.122.979-1.804 2.107-1.842C5.934 33.017 6.827 33 8 33s2.066.017 2.733.04c1.128.037 1.992.719 2.106 1.841c.09.88.161 2.187.161 4.119s-.072 3.24-.16 4.119c-.115 1.122-.979 1.804-2.107 1.842c-.668.022-1.56.039-2.733.039s-2.066-.017-2.733-.04m32.29-.026c-1.3-.08-2.203-1.018-2.297-2.317C35.132 40.856 35 37.667 35 32s.132-8.856.26-10.617c.094-1.299.997-2.238 2.297-2.317C38.187 19.027 38.99 19 40 19s1.813.027 2.443.066c1.3.08 2.203 1.018 2.297 2.317c.128 1.761.26 4.95.26 10.617s-.132 8.856-.26 10.617c-.094 1.299-.997 2.238-2.297 2.317c-.63.039-1.432.066-2.443.066c-1.01 0-1.813-.027-2.443-.066m-16.057.018c-1.264-.055-2.187-.9-2.293-2.16C19.098 41.494 19 39.386 19 36s.098-5.494.207-6.792c.106-1.26 1.029-2.105 2.292-2.16A57 57 0 0 1 24 27c1.042 0 1.862.02 2.5.048c1.264.055 2.187.9 2.293 2.16c.109 1.298.207 3.406.207 6.792s-.098 5.494-.207 6.792c-.106 1.26-1.029 2.105-2.292 2.16c-.639.028-1.459.048-2.501.048a58 58 0 0 1-2.5-.048" />
                                                                </g>
                                                            </svg>
                                                            <div class="svg-line"></div>
                                                        </div>
                                                    </div>
                                                    <div>
                                                        <div class="stat_number text-center font600" data-stat="my-average">0</div>
                                                        <div class="stat_text font600">הממוצע הכללי שלי</div>
                                                    </div>
                                                </div>
                                            </div>
                                            <div class="col-md-6 custom_col2 mb-3">
                                                <div class="statistic_box box_blue">
                                                    <div class="stat_icon">
                                                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 1200 1200"
                                                            width="58" height="48">
                                                            <g fill="none" stroke="currentColor" stroke-width="60"
                                                                stroke-linejoin="round" stroke-linecap="round">
                                                                <path
                                                                    d="M1119.213,1014.604H65.913c-8.789,0-15.911-7.126-15.911-15.915c0-8.789,7.122-15.915,15.911-15.915
                                                                h1053.301c8.789,0,15.911,7.126,15.911,15.915C1135.124,1007.478,1128.002,1014.604,1119.213,1014.604z" />
                                                                <path
                                                                    d="M1085.094,1061.933c-4.003,0-7.998-1.498-11.094-4.506c-6.3-6.127-6.446-16.199-0.315-22.503
                                                                l33.151-34.096l-33.781-39.063c-5.747-6.649-5.017-16.698,1.629-22.449c6.669-5.747,16.702-5.013,22.449,1.629l52.865,61.143
                                                                l-53.495,55.024C1093.384,1060.32,1089.243,1061.933,1085.094,1061.933z" />
                                                                <path
                                                                    d="M584.604,1150c-8.789,0-15.911-7.126-15.911-15.915V80.792c0-8.789,7.122-15.915,15.911-15.915
                                                                c8.789,0,15.911,7.126,15.911,15.915v1053.293C600.515,1142.874,593.393,1150,584.604,1150z" />
                                                                <path
                                                                    d="M537.286,130.822c-4.464,0-8.897-1.867-12.046-5.505c-5.747-6.649-5.017-16.698,1.629-22.449
                                                                L588.007,50l55.024,53.499c6.3,6.127,6.446,16.199,0.315,22.503c-6.131,6.3-16.203,6.442-22.503,0.315l-34.096-33.147
                                                                l-39.059,33.777C544.677,129.547,540.974,130.822,537.286,130.822z" />
                                                                <path
                                                                    d="M196.304,919.784c-3.895,0-7.798-1.417-10.863-4.287c-6.423-5.996-6.768-16.068-0.768-22.491
                                                                c102.879-110.143,147.931-238.94,195.617-375.301c12.477-35.667,25.376-72.552,39.428-109.314
                                                                c30.831-80.676,75.467-163.223,172.754-163.776c0.246,0,0.507,0,0.753,0c114.403,0,163.557,148.645,184.577,212.204
                                                                c10.141,30.673,19.176,61.408,27.911,91.129c25.353,86.212,49.292,167.641,97.893,245.628
                                                                c23.286,37.361,45.251,56.026,69.121,58.734c8.735,0.987,15.012,8.87,14.021,17.605c-0.991,8.735-8.912,15.024-17.601,14.017
                                                                c-45.075-5.109-74.407-44.41-92.554-73.524c-50.898-81.675-75.437-165.128-101.412-253.48
                                                                c-8.666-29.475-17.624-59.948-27.604-90.114c-29.325-88.67-73.37-190.374-154.369-190.374c-0.192,0-0.369,0-0.553,0.004
                                                                c-77.895,0.438-114.864,69.137-143.206,143.31c-13.89,36.335-26.713,73.001-39.113,108.461
                                                                c-48.831,139.61-94.951,271.48-202.401,386.518C204.801,918.086,200.552,919.784,196.304,919.784z" />
                                                            </g>
                                                        </svg>
                                                    </div>
                                                    <div>
                                                        <div class="stat_number text-center font600" data-stat="all-users-average">0</div>
                                                        <div class="stat_text font600">ציון התקן הממוצע</div>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                        <div class="loading-container">
                                            <div class="spinner-overlay text-center p-4">
                                                <div class="spinner-border text-primary" style="width: 3rem; height: 3rem;" role="status">
                                                    <span class="sr-only">טוען...</span>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                                <div class="tab-pane fade" id="nav-home05" role="tabpanel" aria-labelledby="nav-home-tab05">
                                    <div id="tab-road-training-2">
                                        <div class="row statistic_top_boxes custom_row2" style="display:none">
                                            <div class="col-md-6 custom_col2 mb-3">
                                                <div class="statistic_box box_yellow">
                                                    <div class="stat_icon">
                                                        <div class="icon-with-line">
                                                            <svg xmlns="http://www.w3.org/2000/svg" width="48"
                                                                height="48" viewBox="0 0 48 48">
                                                                <g fill="none" stroke="currentColor"
                                                                    stroke-linecap="round" stroke-linejoin="round"
                                                                    stroke-width="3">
                                                                    <path
                                                                        d="M5 26c5.86-6.959 11.184-10.966 13.613-12.612c.794-.539 1.841-.363 2.444.383a95 95 0 0 1 3.31 4.377c.808 1.132 2.513 1.168 3.408.104C31.911 13.34 37.501 8.5 37.501 8.5" />
                                                                    <path
                                                                        d="M42.376 11.323c.664-3.235.657-6.087.601-7.43a.9.9 0 0 0-.869-.87a31.7 31.7 0 0 0-7.43.601c-.753.154-1.002 1.075-.46 1.618l6.54 6.54c.544.543 1.464.293 1.618-.459M5.267 44.96c-1.128-.037-1.992-.719-2.106-1.841C3.07 42.239 3 40.932 3 39s.072-3.24.16-4.119c.115-1.122.979-1.804 2.107-1.842C5.934 33.017 6.827 33 8 33s2.066.017 2.733.04c1.128.037 1.992.719 2.106 1.841c.09.88.161 2.187.161 4.119s-.072 3.24-.16 4.119c-.115 1.122-.979 1.804-2.107 1.842c-.668.022-1.56.039-2.733.039s-2.066-.017-2.733-.04m32.29-.026c-1.3-.08-2.203-1.018-2.297-2.317C35.132 40.856 35 37.667 35 32s.132-8.856.26-10.617c.094-1.299.997-2.238 2.297-2.317C38.187 19.027 38.99 19 40 19s1.813.027 2.443.066c1.3.08 2.203 1.018 2.297 2.317c.128 1.761.26 4.95.26 10.617s-.132 8.856-.26 10.617c-.094 1.299-.997 2.238-2.297 2.317c-.63.039-1.432.066-2.443.066c-1.01 0-1.813-.027-2.443-.066m-16.057.018c-1.264-.055-2.187-.9-2.293-2.16C19.098 41.494 19 39.386 19 36s.098-5.494.207-6.792c.106-1.26 1.029-2.105 2.292-2.16A57 57 0 0 1 24 27c1.042 0 1.862.02 2.5.048c1.264.055 2.187.9 2.293 2.16c.109 1.298.207 3.406.207 6.792s-.098 5.494-.207 6.792c-.106 1.26-1.029 2.105-2.292 2.16c-.639.028-1.459.048-2.501.048a58 58 0 0 1-2.5-.048" />
                                                                </g>
                                                            </svg>
                                                            <div class="svg-line"></div>
                                                        </div>
                                                    </div>
                                                    <div>
                                                        <div class="stat_number text-center font600" data-stat="my-average">0</div>
                                                        <div class="stat_text font600">הממוצע הכללי שלי</div>
                                                    </div>
                                                </div>
                                            </div>
                                            <div class="col-md-6 custom_col2 mb-3">
                                                <div class="statistic_box box_blue">
                                                    <div class="stat_icon">
                                                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 1200 1200"
                                                            width="58" height="48">
                                                            <g fill="none" stroke="currentColor" stroke-width="60"
                                                                stroke-linejoin="round" stroke-linecap="round">
                                                                <path
                                                                    d="M1119.213,1014.604H65.913c-8.789,0-15.911-7.126-15.911-15.915c0-8.789,7.122-15.915,15.911-15.915
                                                                h1053.301c8.789,0,15.911,7.126,15.911,15.915C1135.124,1007.478,1128.002,1014.604,1119.213,1014.604z" />
                                                                <path
                                                                    d="M1085.094,1061.933c-4.003,0-7.998-1.498-11.094-4.506c-6.3-6.127-6.446-16.199-0.315-22.503
                                                                l33.151-34.096l-33.781-39.063c-5.747-6.649-5.017-16.698,1.629-22.449c6.669-5.747,16.702-5.013,22.449,1.629l52.865,61.143
                                                                l-53.495,55.024C1093.384,1060.32,1089.243,1061.933,1085.094,1061.933z" />
                                                                <path
                                                                    d="M584.604,1150c-8.789,0-15.911-7.126-15.911-15.915V80.792c0-8.789,7.122-15.915,15.911-15.915
                                                                c8.789,0,15.911,7.126,15.911,15.915v1053.293C600.515,1142.874,593.393,1150,584.604,1150z" />
                                                                <path
                                                                    d="M537.286,130.822c-4.464,0-8.897-1.867-12.046-5.505c-5.747-6.649-5.017-16.698,1.629-22.449
                                                                L588.007,50l55.024,53.499c6.3,6.127,6.446,16.199,0.315,22.503c-6.131,6.3-16.203,6.442-22.503,0.315l-34.096-33.147
                                                                l-39.059,33.777C544.677,129.547,540.974,130.822,537.286,130.822z" />
                                                                <path
                                                                    d="M196.304,919.784c-3.895,0-7.798-1.417-10.863-4.287c-6.423-5.996-6.768-16.068-0.768-22.491
                                                                c102.879-110.143,147.931-238.94,195.617-375.301c12.477-35.667,25.376-72.552,39.428-109.314
                                                                c30.831-80.676,75.467-163.223,172.754-163.776c0.246,0,0.507,0,0.753,0c114.403,0,163.557,148.645,184.577,212.204
                                                                c10.141,30.673,19.176,61.408,27.911,91.129c25.353,86.212,49.292,167.641,97.893,245.628
                                                                c23.286,37.361,45.251,56.026,69.121,58.734c8.735,0.987,15.012,8.87,14.021,17.605c-0.991,8.735-8.912,15.024-17.601,14.017
                                                                c-45.075-5.109-74.407-44.41-92.554-73.524c-50.898-81.675-75.437-165.128-101.412-253.48
                                                                c-8.666-29.475-17.624-59.948-27.604-90.114c-29.325-88.67-73.37-190.374-154.369-190.374c-0.192,0-0.369,0-0.553,0.004
                                                                c-77.895,0.438-114.864,69.137-143.206,143.31c-13.89,36.335-26.713,73.001-39.113,108.461
                                                                c-48.831,139.61-94.951,271.48-202.401,386.518C204.801,918.086,200.552,919.784,196.304,919.784z" />
                                                            </g>
                                                        </svg>
                                                    </div>
                                                    <div>
                                                        <div class="stat_number text-center font600" data-stat="all-users-average">0</div>
                                                        <div class="stat_text font600">ציון התקן הממוצע</div>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                        <div class="loading-container">
                                            <div class="spinner-overlay text-center p-4">
                                                <div class="spinner-border text-primary" style="width: 3rem; height: 3rem;" role="status">
                                                    <span class="sr-only">טוען...</span>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                                <div class="tab-pane fade show active" id="nav-home06" role="tabpanel" aria-labelledby="nav-home-tab06">
                                    <div id="tab-road-training-3">
                                        <div class="row statistic_top_boxes custom_row2" style="display:none">
                                            <div class="col-md-6 custom_col2 mb-3">
                                                <div class="statistic_box box_yellow">
                                                    <div class="stat_icon">
                                                        <div class="icon-with-line">
                                                            <svg xmlns="http://www.w3.org/2000/svg" width="48"
                                                                height="48" viewBox="0 0 48 48">
                                                                <g fill="none" stroke="currentColor"
                                                                    stroke-linecap="round" stroke-linejoin="round"
                                                                    stroke-width="3">
                                                                    <path
                                                                        d="M5 26c5.86-6.959 11.184-10.966 13.613-12.612c.794-.539 1.841-.363 2.444.383a95 95 0 0 1 3.31 4.377c.808 1.132 2.513 1.168 3.408.104C31.911 13.34 37.501 8.5 37.501 8.5" />
                                                                    <path
                                                                        d="M42.376 11.323c.664-3.235.657-6.087.601-7.43a.9.9 0 0 0-.869-.87a31.7 31.7 0 0 0-7.43.601c-.753.154-1.002 1.075-.46 1.618l6.54 6.54c.544.543 1.464.293 1.618-.459M5.267 44.96c-1.128-.037-1.992-.719-2.106-1.841C3.07 42.239 3 40.932 3 39s.072-3.24.16-4.119c.115-1.122.979-1.804 2.107-1.842C5.934 33.017 6.827 33 8 33s2.066.017 2.733.04c1.128.037 1.992.719 2.106 1.841c.09.88.161 2.187.161 4.119s-.072 3.24-.16 4.119c-.115 1.122-.979 1.804-2.107 1.842c-.668.022-1.56.039-2.733.039s-2.066-.017-2.733-.04m32.29-.026c-1.3-.08-2.203-1.018-2.297-2.317C35.132 40.856 35 37.667 35 32s.132-8.856.26-10.617c.094-1.299.997-2.238 2.297-2.317C38.187 19.027 38.99 19 40 19s1.813.027 2.443.066c1.3.08 2.203 1.018 2.297 2.317c.128 1.761.26 4.95.26 10.617s-.132 8.856-.26 10.617c-.094 1.299-.997 2.238-2.297 2.317c-.63.039-1.432.066-2.443.066c-1.01 0-1.813-.027-2.443-.066m-16.057.018c-1.264-.055-2.187-.9-2.293-2.16C19.098 41.494 19 39.386 19 36s.098-5.494.207-6.792c.106-1.26 1.029-2.105 2.292-2.16A57 57 0 0 1 24 27c1.042 0 1.862.02 2.5.048c1.264.055 2.187.9 2.293 2.16c.109 1.298.207 3.406.207 6.792s-.098 5.494-.207 6.792c-.106 1.26-1.029 2.105-2.292 2.16c-.639.028-1.459.048-2.501.048a58 58 0 0 1-2.5-.048" />
                                                                </g>
                                                            </svg>
                                                            <div class="svg-line"></div>
                                                        </div>
                                                    </div>
                                                    <div>
                                                        <div class="stat_number text-center font600" data-stat="my-average">0</div>
                                                        <div class="stat_text font600">הממוצע הכללי שלי</div>
                                                    </div>
                                                </div>
                                            </div>
                                            <div class="col-md-6 custom_col2 mb-3">
                                                <div class="statistic_box box_blue">
                                                    <div class="stat_icon">
                                                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 1200 1200"
                                                            width="58" height="48">
                                                            <g fill="none" stroke="currentColor" stroke-width="60"
                                                                stroke-linejoin="round" stroke-linecap="round">
                                                                <path
                                                                    d="M1119.213,1014.604H65.913c-8.789,0-15.911-7.126-15.911-15.915c0-8.789,7.122-15.915,15.911-15.915
                                                                h1053.301c8.789,0,15.911,7.126,15.911,15.915C1135.124,1007.478,1128.002,1014.604,1119.213,1014.604z" />
                                                                <path
                                                                    d="M1085.094,1061.933c-4.003,0-7.998-1.498-11.094-4.506c-6.3-6.127-6.446-16.199-0.315-22.503
                                                                l33.151-34.096l-33.781-39.063c-5.747-6.649-5.017-16.698,1.629-22.449c6.669-5.747,16.702-5.013,22.449,1.629l52.865,61.143
                                                                l-53.495,55.024C1093.384,1060.32,1089.243,1061.933,1085.094,1061.933z" />
                                                                <path
                                                                    d="M584.604,1150c-8.789,0-15.911-7.126-15.911-15.915V80.792c0-8.789,7.122-15.915,15.911-15.915
                                                                c8.789,0,15.911,7.126,15.911,15.915v1053.293C600.515,1142.874,593.393,1150,584.604,1150z" />
                                                                <path
                                                                    d="M537.286,130.822c-4.464,0-8.897-1.867-12.046-5.505c-5.747-6.649-5.017-16.698,1.629-22.449
                                                                L588.007,50l55.024,53.499c6.3,6.127,6.446,16.199,0.315,22.503c-6.131,6.3-16.203,6.442-22.503,0.315l-34.096-33.147
                                                                l-39.059,33.777C544.677,129.547,540.974,130.822,537.286,130.822z" />
                                                                <path
                                                                    d="M196.304,919.784c-3.895,0-7.798-1.417-10.863-4.287c-6.423-5.996-6.768-16.068-0.768-22.491
                                                                c102.879-110.143,147.931-238.94,195.617-375.301c12.477-35.667,25.376-72.552,39.428-109.314
                                                                c30.831-80.676,75.467-163.223,172.754-163.776c0.246,0,0.507,0,0.753,0c114.403,0,163.557,148.645,184.577,212.204
                                                                c10.141,30.673,19.176,61.408,27.911,91.129c25.353,86.212,49.292,167.641,97.893,245.628
                                                                c23.286,37.361,45.251,56.026,69.121,58.734c8.735,0.987,15.012,8.87,14.021,17.605c-0.991,8.735-8.912,15.024-17.601,14.017
                                                                c-45.075-5.109-74.407-44.41-92.554-73.524c-50.898-81.675-75.437-165.128-101.412-253.48
                                                                c-8.666-29.475-17.624-59.948-27.604-90.114c-29.325-88.67-73.37-190.374-154.369-190.374c-0.192,0-0.369,0-0.553,0.004
                                                                c-77.895,0.438-114.864,69.137-143.206,143.31c-13.89,36.335-26.713,73.001-39.113,108.461
                                                                c-48.831,139.61-94.951,271.48-202.401,386.518C204.801,918.086,200.552,919.784,196.304,919.784z" />
                                                            </g>
                                                        </svg>
                                                    </div>
                                                    <div>
                                                        <div class="stat_number text-center font600" data-stat="all-users-average">0</div>
                                                        <div class="stat_text font600">ציון התקן הממוצע</div>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                        <div class="loading-container">
                                            <div class="spinner-overlay text-center p-4">
                                                <div class="spinner-border text-primary" style="width: 3rem; height: 3rem;" role="status">
                                                    <span class="sr-only">טוען...</span>
                                                </div>
                                            </div>
                                        </div>
                                        <div class="statistic_filter_tabs text-center">
                                            <nav class="nav justify-content-center" id="filter-nav" role="tablist">
                                                <div class="nav-item">
                                                    <input class="nav-input" data-type="legal-drafting" type="radio" name="filter" id="filter-exam-1" value="1" checked="" data-bs-toggle="tab" data-bs-target="#tab-exam-1" role="tab" aria-controls="tab-exam-1" aria-selected="true">
                                                    <label class="nav-label font400" for="filter-exam-1">פרק הניסוח
                                                        המשפטי</label>
                                                </div>

                                                <div class="nav-item">
                                                    <input class="nav-input" data-type="exam-discussion-chapter" type="radio" name="filter" id="filter-exam-2" value="2" data-bs-toggle="tab" data-bs-target="#tab-exam-2" role="tab" aria-controls="tab-exam-2" aria-selected="false">
                                                    <label class="nav-label font400" for="filter-exam-2">הפרק
                                                        הדיוני</label>
                                                </div>

                                                <div class="nav-item">
                                                    <input class="nav-input" data-type="exam-essential-chapter" type="radio" name="filter" id="filter-exam-3" value="3" data-bs-toggle="tab" data-bs-target="#tab-exam-3" role="tab" aria-controls="tab-exam-3" aria-selected="false">
                                                    <label class="nav-label font400" for="filter-exam-3">הפרק
                                                        המהותי</label>
                                                </div>
                                            </nav>
                                            <div class="tab-content mt-3">
                                                <div class="tab-pane fade show active" id="tab-exam-1" role="tabpanel">
                                                    <h2 class="text02 text-right font500 mt_20">פרק הניסוח המשפטי</h2>
                                                    <div class="exam-subfilter-loading text-center p-4">
                                                        <div class="spinner-border text-primary" style="width: 3rem; height: 3rem;" role="status">
                                                            <span class="sr-only">טוען...</span>
                                                        </div>
                                                    </div>
                                                    <div class="exam-subfilter-data"></div>
                                                </div>
                                                <div class="tab-pane fade" id="tab-exam-2" role="tabpanel">
                                                    <h2 class="text02 text-right font500 mt_20">הפרק הדיוני</h2>
                                                    <div class="exam-subfilter-loading text-center p-4">
                                                        <div class="spinner-border text-primary" style="width: 3rem; height: 3rem;" role="status">
                                                            <span class="sr-only">טוען...</span>
                                                        </div>
                                                    </div>
                                                    <div class="exam-subfilter-data"></div>
                                                </div>
                                                <div class="tab-pane fade" id="tab-exam-3" role="tabpanel">
                                                    <h2 class="text02 text-right font500 mt_20">הפרק המהותי</h2>
                                                    <div class="exam-subfilter-loading text-center p-4">
                                                        <div class="spinner-border text-primary" style="width: 3rem; height: 3rem;" role="status">
                                                            <span class="sr-only">טוען...</span>
                                                        </div>
                                                    </div>
                                                    <div class="exam-subfilter-data"></div>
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
    </div>
</div>
<?php
include_once($template_path . 'extender-footer.php');
?>

<script>
    $(".search_item").hover(
        function changeOutput() {
            document.getElementById('search').value = "מוּצָר";
        }
    )

    $(document).ready(function () {
        let studyLegislationDataLoaded = false;

        function showSpinner(container) {
            $(container).find('.loading-container').show();
        }

        function hideSpinner(container) {
            $(container).find('.loading-container').remove();
        }

        function showError(container) {
            hideSpinner(container);
            $(container).prepend('<div class="alert alert-danger text-center p-4 mt-3">משהו השתבש, אנא נסה שוב מאוחר יותר</div>');
        }

        const loadedTabs = {};

        const tabConfig = {
            'study-legislation': {
                endpoint: 'study-legislation',
                responseKey: 'true_false_statistics_html',
                showStats: false
            },
            'discussion-chapter': {
                endpoint: 'road-training',
                responseKey: 'discussion_chapter_html',
                showStats: true
            },
            'essential-chapter': {
                endpoint: 'road-training',
                responseKey: 'essential_chapter_html',
                showStats: true
            },
            'exam': {
                endpoint: 'road-training',
                showStats: true
            }
        };

        function loadTabData($button) {
            const type = $button.data('type');
            if (!type || loadedTabs[type]) return;

            const config = tabConfig[type];
            if (!config) return;

            const targetSelector = $button.data('target');
            const $tabPane = $(targetSelector);
            const $container = $tabPane.find('[id^="tab-road-training"]');
            const $statBoxes = $container.find('.statistic_top_boxes');

            if (config.showStats) {
                $statBoxes.before('<div class="text-center spinner">טוען...</div>');
                $statBoxes.hide();
            }

            const url = config.endpoint === 'road-training'
                ? `${ld_interactive_data.root}ld-interactive/v1/${config.endpoint}?type=${encodeURIComponent(type)}`
                : `${ld_interactive_data.root}ld-interactive/v1/${config.endpoint}`;

            $.ajax({
                url: url,
                method: 'GET',
                beforeSend: function (xhr) {
                    xhr.setRequestHeader('X-WP-Nonce', ld_interactive_data.nonce);
                },
                success: function(response) {
                    if (response.status) {
                        if (config.showStats && response.my_overall_average) {
                            $container.find('[data-stat="my-average"]').text(response.my_overall_average.average);
                            $container.find('[data-stat="all-users-average"]').text(response.my_overall_average.average_standard_grade);
                            $statBoxes.show();
                        }
                        $('.spinner').remove();
                        $tabPane.find('.loading-container').replaceWith(response[config.responseKey]);
                        loadedTabs[type] = true;
                    } else {
                        $('.spinner').remove();
                        showError($tabPane);
                    }
                },
                error: function(err) {
                    console.log(err);
                    $('.spinner').remove();
                    showError($tabPane);
                }
            });
        }

        $('#nav-tab button[data-type]').on('click', function() {
            loadTabData($(this));
        });

        const $activeTab = $('#nav-tab .active');
        if ($activeTab.data('type')) {
            loadTabData($activeTab);
        }

        const loadedSubFilters = {};

        function loadExamSubFilterData($input) {
            const type = $input.data('type');
            const targetSelector = $input.data('bs-target');
            const $tabPane = $(targetSelector);
            const $loading = $tabPane.find('.exam-subfilter-loading');
            const $dataContainer = $tabPane.find('.exam-subfilter-data');

            if (loadedSubFilters[type]) {
                return;
            }

            $loading.show();
            $dataContainer.empty();

            const responseKey = 'exam_html';

            $.ajax({
                url: `${ld_interactive_data.root}ld-interactive/v1/road-training?type=${encodeURIComponent(type)}`,
                method: 'GET',
                beforeSend: function (xhr) {
                    xhr.setRequestHeader('X-WP-Nonce', ld_interactive_data.nonce);
                },
                success: function(response) {
                    $loading.hide();
                    if (response.status) {
                        $dataContainer.html(response[responseKey] || '');
                        loadedSubFilters[type] = true;
                    } else {
                        $dataContainer.html('<div class="alert alert-danger text-center p-4 mt-3">משהו השתבש, אנא נסה שוב מאוחר יותר</div>');
                    }
                },
                error: function(err) {
                    console.log(err);
                    $loading.hide();
                    $dataContainer.html('<div class="alert alert-danger text-center p-4 mt-3">משהו השתבש, אנא נסה שוב מאוחר יותר</div>');
                }
            });
        }

        $('.statistic_filter_tabs').each(function () {
            const $container = $(this);
            const $tabContent = $container.find('.tab-content');
            
            $container.find('input[name="filter"]').on('change', function () {
                const target = $(this).data('bs-target');
                $tabContent.find('.tab-pane').removeClass('show active');
                $tabContent.find(target).addClass('show active');
                loadExamSubFilterData($(this));
            });

            const $checkedInput = $container.find('input[name="filter"]:checked');
            if ($checkedInput.length && $checkedInput.data('type')) {
                loadExamSubFilterData($checkedInput);
            }
        });
    });
</script>