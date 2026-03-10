<?php

defined( 'ABSPATH' ) || exit;

class LD_Extender_Data {

	private static array $course_cache = [];

	private static array $quiz_cache = [];

	private static ?bool $assignments_enabled = null;

	public function __construct() {
		$handler                  = new LD_True_Exam_Assignment();
		self::$assignments_enabled = $handler->assignments_exist();
	}

	public static function user_has_privileged_role( ?int $user_id = null ): bool {
		$user_id = $user_id ?? get_current_user_id();

		if ( ! $user_id ) {
			return false;
		}

		$user = get_userdata( $user_id );
		if ( ! $user ) {
			return false;
		}

		$privileged_roles = [ 'administrator', 'author', 'editor', 'group_leader' ];

		return (bool) array_intersect( $privileged_roles, (array) $user->roles );
	}

	public static function user_is_restricted_role( ?int $user_id = null ): bool {
		$user_id = $user_id ?? get_current_user_id();

		$user = get_userdata( $user_id );
		if ( ! $user ) {
			return false;
		}

		$restricted_roles = [ 'customer', 'trainee', 'subscriber' ];

		return (bool) array_intersect( $restricted_roles, (array) $user->roles );
	}

	private static function get_all_course_ids(): array {
		return get_posts( [
			'post_type'      => 'sfwd-courses',
			'post_status'    => [ 'publish', 'private' ],
			'posts_per_page' => -1,
			'fields'         => 'ids',
		] );
	}

	private static function get_accessible_course_ids( int $user_id ): array {
		if ( self::user_has_privileged_role( $user_id ) ) {
			return self::get_all_course_ids();
		}

		$payload = self::build_accessible_course_ids_payload( $user_id );

		return $payload['merged'];
	}

	private static function build_accessible_course_ids_payload( int $user_id ): array {
		$is_restricted = self::user_is_restricted_role( $user_id );
		$woo           = new LD_WooCommerce_Integration( $user_id );
		$has_full      = $woo->user_has_group_full_access();

		$learndash_courses = [];
		if ( ! $is_restricted && function_exists( 'learndash_user_get_enrolled_courses' ) ) {
			$learndash_courses = (array) learndash_user_get_enrolled_courses( $user_id );
		}

		$woo_courses = $has_full ? (array) $woo->get_user_full_access_courses() : [];
		$merged      = $is_restricted
			? self::normalize_course_ids( $woo_courses )
			: self::normalize_course_ids( array_merge( $learndash_courses, $woo_courses ) );

		return [
			'is_restricted' => $is_restricted,
			'has_full'      => $has_full,
			'learndash' => self::normalize_course_ids( $learndash_courses ),
			'woo'       => self::normalize_course_ids( $woo_courses ),
			'merged'    => $merged,
		];
	}

	public static function get_accessible_courses_debug_info( ?int $user_id = null ): array {
		$user_id = $user_id ?: get_current_user_id();

		if ( ! $user_id ) {
			return [
				'user_id' => 0,
				'error'   => 'No logged-in user',
			];
		}

		if ( self::user_has_privileged_role( $user_id ) ) {
			$all_ids = self::get_all_course_ids();

			return [
				'user_id'      => $user_id,
				'is_privileged'=> true,
				'learndash'    => [],
				'woo'          => [],
				'merged'       => self::normalize_course_ids( $all_ids ),
				'counts'       => [
					'learndash' => 0,
					'woo'       => 0,
					'merged'    => count( $all_ids ),
				],
				'courses'      => self::build_course_status_map( $all_ids ),
			];
		}

		$payload = self::build_accessible_course_ids_payload( $user_id );

		return [
			'user_id'       => $user_id,
			'is_privileged' => false,
			'is_restricted' => (bool) ( $payload['is_restricted'] ?? false ),
			'has_full'      => (bool) ( $payload['has_full'] ?? false ),
			'learndash'     => $payload['learndash'],
			'woo'           => $payload['woo'],
			'merged'        => $payload['merged'],
			'counts'        => [
				'learndash' => count( $payload['learndash'] ),
				'woo'       => count( $payload['woo'] ),
				'merged'    => count( $payload['merged'] ),
			],
			'courses'       => self::build_course_status_map( $payload['merged'] ),
		];
	}

	private static function build_course_status_map( array $course_ids ): array {
		$rows = [];
		foreach ( self::normalize_course_ids( $course_ids ) as $course_id ) {
			$course_post = get_post( $course_id );
			if ( ! $course_post ) {
				continue;
			}

			$rows[] = [
				'id'     => $course_id,
				'status' => $course_post->post_status,
				'title'  => $course_post->post_title,
			];
		}

		return $rows;
	}

	private static function normalize_course_ids( array $course_ids ): array {
		$normalized = [];

		foreach ( $course_ids as $course_item ) {
			$course_id = 0;

			if ( is_numeric( $course_item ) ) {
				$course_id = absint( $course_item );
			} elseif ( is_object( $course_item ) && isset( $course_item->ID ) ) {
				$course_id = absint( $course_item->ID );
			} elseif ( is_array( $course_item ) ) {
				if ( isset( $course_item['ID'] ) ) {
					$course_id = absint( $course_item['ID'] );
				} elseif ( isset( $course_item['id'] ) ) {
					$course_id = absint( $course_item['id'] );
				}
			}

			if ( $course_id > 0 ) {
				$normalized[] = $course_id;
			}
		}

		return array_values( array_unique( $normalized ) );
	}

	public static function get_all_courses(): array {
		return get_posts( [
			'post_type'      => 'sfwd-courses',
			'post_status'    => 'publish',
			'posts_per_page' => -1,
			'orderby'        => 'title',
			'order'          => 'ASC',
		] );
	}

	public static function get_user_courses(
		array $tag_filter = [],
		string $search = '',
		string $type = '',
		?int $user_id = null
	): array {
		$user_id = $user_id ?: get_current_user_id();

		$cache_key = 'ld_user_courses_'
			. $user_id . '_'
			. md5( serialize( $tag_filter ) ) . '_'
			. md5( $search ) . '_'
			. $type;

		if ( isset( self::$course_cache[ $cache_key ] ) ) {
			return self::$course_cache[ $cache_key ];
		}

		$course_ids      = self::get_accessible_course_ids( $user_id );
		$normalized_tags = self::normalize_tag_filter( $tag_filter );
		$courses         = [];

		foreach ( $course_ids as $course_id ) {
			$course = get_post( $course_id );
			if ( ! $course ) {
				continue;
			}

			if ( $search !== '' && stripos( $course->post_title, $search ) === false ) {
				continue;
			}

			$quizzes = self::get_course_quizzes( $course_id, $user_id, [], $type );
			if ( empty( $quizzes ) ) {
				continue;
			}

			$quizzes_filtered = self::filter_quizzes_by_tags( $quizzes, $normalized_tags );
			if ( empty( $quizzes_filtered ) ) {
				continue;
			}

			$tags = self::collect_quiz_tags( $quizzes_filtered );
			if ( empty( $tags ) ) {
				continue;
			}

			self::sort_quizzes_by_number( $quizzes_filtered );

			$course_data = [
				'id'        => $course_id,
				'title'     => $course->post_title,
				'permalink' => get_permalink( $course_id ),
				'quizzes'   => $quizzes_filtered,
			];

			if ( $type === 'exam' ) {
				$course_data['is_course_completed'] = self::all_quizzes_completed( $quizzes_filtered );
			}

			$courses[] = $course_data;
		}

		self::$course_cache[ $cache_key ] = $courses;

		return $courses;
	}

	public static function get_user_courses_with_quiz_progress( string $search = '' ): array {
		return array_values(
			array_filter(
				self::get_user_courses( [], $search ),
				static function ( array $course ): bool {
					foreach ( $course['quizzes'] as $quiz ) {
						$status = is_array( $quiz['status'] ) ? $quiz['status']['status'] : $quiz['status'];
						if ( in_array( $status, [ 'started', 'resumed', 'completed' ], true ) ) {
							return true;
						}
					}

					return false;
				}
			)
		);
	}

	public static function get_course_quizzes(
		int $course_id,
		?int $user_id = null,
		array $tag_filter = [],
		string $type = '',
		bool $apply_filter = false
	): array {
		$user_id   = $user_id ?? get_current_user_id();
		$cache_key = 'ld_course_quizzes_' . $course_id . '_' . $user_id . '_' . $type;

		if ( isset( self::$quiz_cache[ $cache_key ] ) ) {
			return self::$quiz_cache[ $cache_key ];
		}

		$quiz_posts      = self::get_quiz_posts( $course_id );
		$normalized_tags = self::normalize_tag_filter( $tag_filter );
		$quizzes         = [];
		$resolved_course = null;

		foreach ( $quiz_posts as $quiz_post ) {
			$quiz_id   = $quiz_post->ID;
			$quiz_type = get_post_meta( $quiz_id, 'quiz_type', true );

			if ( ! self::should_include_quiz( $quiz_type, $type ) ) {
				continue;
			}

			if ( $apply_filter && ! empty( $normalized_tags ) && ! self::quiz_matches_filter( $quiz_id, $normalized_tags ) ) {
				continue;
			}

			$resolved_course = $resolved_course
				?? ( get_post_meta( $quiz_id, 'course_id', true ) ?: $course_id );

			$quizzes[] = self::build_quiz_item( $quiz_post, $user_id );
		}

		if ( $type === 'exam' && self::$assignments_enabled && $resolved_course !== null ) {
			$quizzes = array_merge( self::get_course_assignments( $resolved_course ), $quizzes );
		}

		self::sort_quizzes_by_number( $quizzes );

		self::$quiz_cache[ $cache_key ] = $quizzes;

		return $quizzes;
	}

	public static function get_quiz_posts( int $course_id ): array {
		$query      = new WP_Query( self::build_quiz_query_args( $course_id ) );
		$quiz_posts = $query->posts;

		$steps_meta = get_post_meta( $course_id, 'ld_course_steps_arr_sfwd-quiz', false );

		if ( ! empty( $steps_meta ) ) {
			$existing_ids = array_column( $quiz_posts, 'ID' );

			foreach ( $steps_meta as $quiz_id ) {
				if ( in_array( (int) $quiz_id, $existing_ids, true ) ) {
					continue;
				}

				$post = get_post( $quiz_id );

				if (
					$post &&
					$post->post_type === 'sfwd-quiz' &&
					in_array( $post->post_status, [ 'publish', 'private' ], true )
				) {
					$quiz_posts[] = $post;
				}
			}
		}

		return $quiz_posts;
	}

	public static function get_course_quizzes_for_admin( int $course_id ): array {
		$quiz_posts = self::get_quiz_posts( $course_id );
		$quizzes    = [];

		foreach ( $quiz_posts as $quiz_post ) {
			$quiz_id = $quiz_post->ID;

			$quizzes[] = [
				'id'             => $quiz_id,
				'title'          => $quiz_post->post_title,
				'type'           => get_post_meta( $quiz_id, 'quiz_type', true ) ?: 'summary',
				'question_count' => self::get_quiz_total_questions( $quiz_id ),
				'tags'           => self::get_quiz_tags( $quiz_id ),
				'edit_link'      => get_edit_post_link( $quiz_id ),
				'permalink'      => get_permalink( $quiz_id ),
			];
		}

		self::sort_quizzes_by_number( $quizzes );

		return $quizzes;
	}

	private static function build_quiz_query_args( int $course_id ): array {
		return [
			'post_type'      => 'sfwd-quiz',
			'post_status'    => [ 'publish', 'private' ],
			'posts_per_page' => -1,
			'meta_query'     => [
				[
					'key'     => 'course_id',
					'value'   => $course_id,
					'compare' => '=',
				],
			],
			'orderby'        => 'menu_order',
			'order'          => 'ASC',
		];
	}

	private static function should_include_quiz( string $quiz_type, string $filter ): bool {
		if ( $filter === 'true_false' ) {
			return $quiz_type === 'true_false';
		}

		if ( $filter === 'exam' ) {
			return $quiz_type === 'exam';
		}

		if ( $filter === '' ) {
			return ! in_array( $quiz_type, [ 'true_false', 'exam' ], true );
		}

		return true;
	}

	private static function quiz_matches_filter( int $quiz_id, array $normalized_filter ): bool {
		$tags = array_map( 'trim', self::get_quiz_tags( $quiz_id ) );

		return (bool) array_intersect( $tags, $normalized_filter );
	}

	private static function build_quiz_item( WP_Post $quiz_post, int $user_id ): array {
		$quiz_id  = $quiz_post->ID;
		$progress = self::get_quiz_progress_status( $quiz_id, $user_id );

		return [
			'id'        => $quiz_id,
			'title'     => $quiz_post->post_title,
			'permalink' => get_permalink( $quiz_id ),
			'status'    => $progress,
			'score'     => ( $progress['score'] !== null && $progress['total_points'] !== null )
				? $progress['score'] . '/' . $progress['total_points']
				: null,
			'completed' => self::get_quiz_completed_questions( $quiz_id, $user_id ),
			'total'     => self::get_quiz_total_questions( $quiz_id ),
			'percentage' => self::get_quiz_percentage( $quiz_id, $user_id ),
			'image'     => self::get_quiz_image( $quiz_id ),
			'tags'      => self::get_quiz_tags( $quiz_id ),
		];
	}

	public static function get_course_assignments( int $course_id ): array {
		$handler     = new LD_True_Exam_Assignment();
		$user_answers = $handler->get_user_assignment_answers( $course_id );

		if ( empty( $user_answers ) ) {
			return [ self::get_default_assignment_item() ];
		}

		$items = array_filter(
			array_map(
				static fn( array $answer ) => self::build_assignment_item_from_answer( $answer, $handler ),
				$user_answers
			)
		);

		return ! empty( $items ) ? array_values( $items ) : [ self::get_default_assignment_item() ];
	}

	private static function build_assignment_item_from_answer(
		array $answer_data,
		LD_True_Exam_Assignment $handler
	): ?array {
		$assignment_id = (int) ( $answer_data['assignment_id'] ?? 0 );

		if ( $assignment_id === 0 ) {
			return null;
		}

		$assignment = $handler->get_assignment( $assignment_id );
		if ( ! $assignment ) {
			return null;
		}

		$total_questions = (int) ( $assignment['total_question'] ?? 20 );
		$status          = $answer_data['status'] ?? 'pending';
		$user_score      = isset( $answer_data['score'] ) ? (float) $answer_data['score'] : 0.0;

		return [
			'id'            => $assignment_id,
			'title'         => __( 'פרק הניסוח המשפטי', 'learndash-extender' ),
			'permalink'     => '#',
			'status'        => [
				'status'           => $status,
				'score'            => $user_score,
				'total_points'     => $total_questions,
				'statistic_ref_id' => null,
			],
			'score'         => $user_score . '/' . $total_questions,
			'completed'     => $total_questions,
			'total'         => $total_questions,
			'percentage'    => 100,
			'image'         => LD_INTERACTIVE_TRAINING_PLUGIN_URL . 'assets/img/road_training_img01.png',
			'tags'          => [ 'assignment' ],
			'is_assignment' => true,
			'assignment_id' => $assignment_id,
		];
	}

	private static function get_default_assignment_item(): array {
		return [
			'id'            => 'assignment_0',
			'title'         => __( 'פרק הניסוח', 'learndash-extender' ),
			'permalink'     => '#',
			'status'        => [
				'status'           => 'not-started',
				'score'            => null,
				'total_points'     => 20,
				'statistic_ref_id' => null,
			],
			'score'         => null,
			'completed'     => 0,
			'total'         => 20,
			'percentage'    => 0,
			'image'         => LD_INTERACTIVE_TRAINING_PLUGIN_URL . 'assets/img/road_training_img01.png',
			'tags'          => [ 'assignment' ],
			'is_assignment' => true,
			'assignment_id' => 0,
		];
	}

	public static function quizIsSubmitted( int $quiz_id, int $user_id ): bool {
		global $wpdb;

		$activity_table      = $wpdb->prefix . 'learndash_user_activity';
		$activity_meta_table = $wpdb->prefix . 'learndash_user_activity_meta';

		$activity_id = $wpdb->get_var( $wpdb->prepare(
			"SELECT activity_id FROM {$activity_table}
			 WHERE user_id = %d AND post_id = %d AND activity_type = 'quiz'
			 ORDER BY activity_id DESC LIMIT 1",
			$user_id,
			$quiz_id
		) );

		if ( ! $activity_id ) {
			return false;
		}

		$ref_id = (int) $wpdb->get_var( $wpdb->prepare(
			"SELECT activity_meta_value
			 FROM {$activity_meta_table}
			 WHERE activity_id = %d AND activity_meta_key = 'statistic_ref_id'
			 LIMIT 1",
			$activity_id
		) );

		return $ref_id !== 0;
	}

	public static function get_quiz_progress_status( int $quiz_id, int $user_id ): array {
		global $wpdb;

		$activity_table      = $wpdb->prefix . 'learndash_user_activity';
		$activity_meta_table = $wpdb->prefix . 'learndash_user_activity_meta';

		$default = [
			'status'           => 'not-started',
			'score'            => null,
			'total_points'     => null,
			'statistic_ref_id' => null,
		];

		$activity = $wpdb->get_row( $wpdb->prepare(
			"SELECT activity_id FROM {$activity_table}
			 WHERE user_id = %d AND post_id = %d AND activity_type = 'quiz'
			 ORDER BY activity_id DESC LIMIT 1",
			$user_id,
			$quiz_id
		) );

		if ( ! $activity ) {
			return $default;
		}

		$meta_rows = $wpdb->get_results( $wpdb->prepare(
			"SELECT activity_meta_key, activity_meta_value
			 FROM {$activity_meta_table}
			 WHERE activity_id = %d
			 AND activity_meta_key IN ('quiz_status','completed','started','score','total_points','statistic_ref_id')",
			$activity->activity_id
		), OBJECT_K );

		$result = array_merge( $default, [ 'status' => 'started' ] );

		if ( isset( $meta_rows['quiz_status'] ) ) {
			$result['status'] = $meta_rows['quiz_status']->activity_meta_value;
		} elseif ( isset( $meta_rows['completed'] ) ) {
			$result['status'] = 'completed';
		} elseif ( isset( $meta_rows['started'] ) ) {
			$result['status'] = 'started';
		}

		if ( isset( $meta_rows['score'] ) ) {
			$result['score'] = (int) $meta_rows['score']->activity_meta_value;
		}

		if ( isset( $meta_rows['total_points'] ) ) {
			$result['total_points'] = (int) $meta_rows['total_points']->activity_meta_value;
		}

		if (
			isset( $meta_rows['statistic_ref_id'] ) &&
			(int) $meta_rows['statistic_ref_id']->activity_meta_value !== 0
		) {
			$result['statistic_ref_id'] = (int) $meta_rows['statistic_ref_id']->activity_meta_value;
			$result['status']           = 'completed';
		} else {
			$result['statistic_ref_id'] = null;
			$result['status']           = 'not-completed';
		}

		return $result;
	}

	public static function get_quiz_completed_questions( int $quiz_id, int $user_id ): int {
		global $wpdb;

		$progress = $wpdb->get_var( $wpdb->prepare(
			"SELECT activity_meta_value
			 FROM {$wpdb->prefix}learndash_user_activity_meta
			 WHERE activity_id IN (
			     SELECT activity_id FROM {$wpdb->prefix}learndash_user_activity
			     WHERE user_id = %d AND post_id = %d AND activity_type = 'quiz'
			     ORDER BY activity_id DESC LIMIT 1
			 )
			 AND activity_meta_key = 'questions_completed'",
			$user_id,
			$quiz_id
		) );

		if ( $progress !== null ) {
			return (int) $progress;
		}

		$has_started = $wpdb->get_var( $wpdb->prepare(
			"SELECT activity_id FROM {$wpdb->prefix}learndash_user_activity
			 WHERE user_id = %d AND post_id = %d AND activity_type = 'quiz'
			 LIMIT 1",
			$user_id,
			$quiz_id
		) );

		return $has_started ? 1 : 0;
	}

	public static function get_quiz_total_questions( int $quiz_sfwd_post_id ): int {
		static $cache = [];

		if ( $quiz_sfwd_post_id <= 0 ) {
			return 0;
		}

		if ( isset( $cache[ $quiz_sfwd_post_id ] ) ) {
			return $cache[ $quiz_sfwd_post_id ];
		}

		$total = 0;

		if (
			function_exists( 'learndash_get_quiz_questions' ) &&
			class_exists( 'WpProQuiz_Model_QuestionMapper' )
		) {
			$questions_map = learndash_get_quiz_questions( $quiz_sfwd_post_id );

			if ( is_array( $questions_map ) && ! empty( $questions_map ) ) {
				$pro_ids = array_unique(
					array_filter(
						array_map( 'intval', array_values( $questions_map ) )
					)
				);

				if ( ! empty( $pro_ids ) ) {
					try {
						$mapper  = new WpProQuiz_Model_QuestionMapper();
						$fetched = $mapper->fetchById( $pro_ids );

						if ( is_array( $fetched ) ) {
							$total = count( $fetched );
						} elseif ( $fetched instanceof WpProQuiz_Model_Question ) {
							$total = 1;
						}
					} catch ( Exception $e ) {
						$total = count( $questions_map );
					}
				} else {
					$total = count( $questions_map );
				}
			}
		}

		$cache[ $quiz_sfwd_post_id ] = $total;

		return $total;
	}

	public static function get_quiz_percentage( int $quiz_id, int $user_id ): int {
		$total = self::get_quiz_total_questions( $quiz_id );

		if ( $total === 0 ) {
			return 0;
		}

		return (int) round( ( self::get_quiz_completed_questions( $quiz_id, $user_id ) / $total ) * 100 );
	}

	public static function get_statistic_ref_id(): int {
		global $wpdb;

		$table = class_exists( 'LDLMS_DB' )
			? LDLMS_DB::get_table_name( 'quiz_statistic_ref' )
			: $wpdb->prefix . 'wp_pro_quiz_statistic_ref';

		$last_id = $wpdb->get_var( "SELECT MAX(statistic_ref_id) FROM `{$table}`" );

		return is_numeric( $last_id ) ? (int) $last_id : 0;
	}

	public static function get_question_recommended_time( int $question_id ): int {
		static $cache = [];

		if ( $question_id <= 0 ) {
			return 0;
		}

		if ( ! isset( $cache[ $question_id ] ) ) {
			$cache[ $question_id ] = (int) get_post_meta( $question_id, '_time_per_question_seconds', true );
		}

		return max( 0, $cache[ $question_id ] );
	}

	public static function get_quiz_recommended_time( int $quiz_id ): array {
		static $cache = [];

		$empty = [
			'total_seconds'      => 0,
			'has_recommended_time' => false,
			'formatted_time'     => '00:00',
			'per_question'       => [],
		];

		if ( $quiz_id <= 0 ) {
			return $empty;
		}

		if ( isset( $cache[ $quiz_id ] ) ) {
			return $cache[ $quiz_id ];
		}

		if ( ! function_exists( 'learndash_get_quiz_questions' ) ) {
			return $empty;
		}

		$questions_map = learndash_get_quiz_questions( $quiz_id );
		if ( empty( $questions_map ) || ! is_array( $questions_map ) ) {
			return $empty;
		}

		$result = $empty;

		foreach ( array_keys( $questions_map ) as $question_id ) {
			$seconds = (float) get_post_meta( $question_id, '_time_per_question_seconds', true );
			$result['per_question'][ $question_id ] = $seconds;

			if ( $seconds > 0 ) {
				$result['total_seconds']        += $seconds;
				$result['has_recommended_time']  = true;
			}
		}

		if ( $result['has_recommended_time'] ) {
			$mins                    = (int) floor( $result['total_seconds'] / 60 );
			$secs                    = (int) ( $result['total_seconds'] % 60 );
			$result['formatted_time'] = sprintf( '%d:%02d', $mins, $secs );
		}

		$cache[ $quiz_id ] = $result;

		return $result;
	}

	public static function get_next_quiz_url( int $course_id, ?int $exclude_quiz_id = null ): string {
		$fallback = home_url( '/study-legislation/' );
		$user_id  = get_current_user_id();
		$quizzes  = self::get_course_quizzes( $course_id, $user_id );

		if ( empty( $quizzes ) ) {
			return $fallback;
		}

		foreach ( $quizzes as $quiz ) {
			$quiz_id = (int) $quiz['id'];

			if ( $exclude_quiz_id && $quiz_id === $exclude_quiz_id ) {
				continue;
			}

			$status = is_array( $quiz['status'] ) ? $quiz['status']['status'] : $quiz['status'];

			if ( $status !== 'completed' ) {
				return add_query_arg(
					[ 'quiz_id' => $quiz_id, 'type' => 'yes_no' ],
					$fallback
				);
			}
		}

		return $fallback;
	}

	public static function get_quiz_tags( int $quiz_id ): array {
		$names = wp_get_post_tags( $quiz_id, [ 'fields' => 'names' ] );

		if ( ! is_array( $names ) ) {
			return [];
		}

		return array_values(
			array_filter(
				array_map( 'trim', $names ),
				static fn( string $n ) => $n !== ''
			)
		);
	}

	private static function normalize_tag_filter( array $tag_filter ): array {
		return array_values(
			array_filter(
				array_map( 'trim', $tag_filter ),
				static fn( $v ) => $v !== '' && $v !== 'הכל'
			)
		);
	}

	private static function filter_quizzes_by_tags( array $quizzes, array $normalized_filter ): array {
		if ( empty( $normalized_filter ) ) {
			return $quizzes;
		}

		return array_values(
			array_filter( $quizzes, static function ( array $quiz ) use ( $normalized_filter ): bool {
				$quiz_tags = array_map( 'trim', (array) ( $quiz['tags'] ?? [] ) );
				return (bool) array_intersect( $quiz_tags, $normalized_filter );
			} )
		);
	}

	private static function collect_quiz_tags( array $quizzes ): array {
		$tag_set = [];

		foreach ( $quizzes as $quiz ) {
			foreach ( (array) ( $quiz['tags'] ?? [] ) as $tag ) {
				$tag = trim( (string) $tag );
				if ( $tag !== '' ) {
					$tag_set[ $tag ] = true;
				}
			}
		}

		return array_keys( $tag_set );
	}

	public static function sort_quizzes_by_number( array &$quizzes ): void {
		usort( $quizzes, static function ( array $a, array $b ): int {
			$pa = self::extract_title_parts( $a['title'] );
			$pb = self::extract_title_parts( $b['title'] );

			$cmp = strcmp( $pa['prefix'], $pb['prefix'] );

			return $cmp !== 0 ? $cmp : $pa['number'] - $pb['number'];
		} );
	}

	private static function extract_title_parts( string $title ): array {
		if ( preg_match( '/^(.+?)(\d+)\s*$/', $title, $m ) ) {
			return [ 'prefix' => trim( $m[1] ), 'number' => (int) $m[2] ];
		}

		if ( preg_match( '/^(.+?)\s+(\d+)/', $title, $m ) ) {
			return [ 'prefix' => trim( $m[1] ), 'number' => (int) $m[2] ];
		}

		return [ 'prefix' => $title, 'number' => PHP_INT_MAX ];
	}

	public static function get_quiz_course_id( int $quiz_id ): int {
		return function_exists( 'learndash_get_course_id' )
			? (int) learndash_get_course_id( $quiz_id )
			: 0;
	}

	public static function get_quiz_type_label( string $type ): string {
		return [
			'exam'       => 'בחינה',
			'true_false' => 'נכון/לא נכון',
			'summary'    => 'אימון מסכם',
			''           => 'אימון מסכם',
		][ $type ] ?? 'אימון מסכם';
	}

	public static function get_quiz_image( int $quiz_id ): string {
		if ( has_post_thumbnail( $quiz_id ) ) {
			$src = wp_get_attachment_image_src( get_post_thumbnail_id( $quiz_id ), 'medium' );
			if ( $src ) {
				return $src[0];
			}
		}

		$defaults = [
			'road_training_img01.png',
			'road_training_img02.png',
			'road_training_img03.png',
			'road_training_img04.png',
			'road_training_img05.png',
			'road_training_img06.png',
		];

		$base = LD_INTERACTIVE_TRAINING_PLUGIN_URL . 'assets/img/';

		return $base . $defaults[ $quiz_id % count( $defaults ) ];
	}

	private static function all_quizzes_completed( array $quizzes ): bool {
		foreach ( $quizzes as $quiz ) {
			$status = is_array( $quiz['status'] ) ? $quiz['status']['status'] : $quiz['status'];
			if ( $status !== 'completed' ) {
				return false;
			}
		}

		return true;
	}

	public static function display_course_cards( array $courses, string $container_id ): string {
		ob_start();
		?>
		<div class="row justify-content-center custom_row" id="<?php echo esc_attr( $container_id ); ?>">
			<?php if ( empty( $courses ) ) : ?>
				<div class="col-12 text-center mt-4">
					<p><?php esc_html_e( 'אין קורסים זמינים בקטגוריה זו', 'learndash-extender' ); ?></p>
				</div>
			<?php else : ?>
				<?php foreach ( $courses as $course ) :
					$total_quizzes     = count( $course['quizzes'] );
					$completed_quizzes = 0;

					foreach ( $course['quizzes'] as $quiz ) {
						$status = is_array( $quiz['status'] ) ? $quiz['status']['status'] : $quiz['status'];
						if ( $status === 'completed' ) {
							$completed_quizzes++;
						}
					}

					$percentage  = $total_quizzes > 0
						? round( ( $completed_quizzes / $total_quizzes ) * 100 )
						: 0;

					$thumbnail = get_the_post_thumbnail_url( $course['id'], 'medium' )
						?: LD_INTERACTIVE_TRAINING_PLUGIN_URL . 'assets/img/road_training_img01.png';
				?>
					<div class="col-lg-4 col-md-6 col-sm-6 col-10 custom_col mt_26">
						<a data-toggle="modal"
						   data-target="#topic"
						   href="#"
						   class="road_training_item"
						   data-course-id="<?php echo esc_attr( $course['id'] ); ?>"
						   data-course-title="<?php echo esc_attr( $course['title'] ); ?>">
							<figure class="m-0">
								<img class="img-fluid"
								     src="<?php echo esc_url( $thumbnail ); ?>"
								     alt="<?php echo esc_attr( $course['title'] ); ?>">
							</figure>
							<div class="road_training_content text-center">
								<h2 class="text05 font700"><?php echo esc_html( $course['title'] ); ?></h2>
								<p class="text01 mt_20"><?php echo esc_html( $completed_quizzes . '/' . $total_quizzes ); ?> תרגולים</p>
								<span class="mt_10 font700"><?php echo esc_html( $percentage ); ?>%</span>
								<div class="progress">
									<div class="progress-bar"
									     role="progressbar"
									     style="width: <?php echo esc_attr( $percentage ); ?>%"
									     aria-valuenow="<?php echo esc_attr( $percentage ); ?>"
									     aria-valuemin="0"
									     aria-valuemax="100">
									</div>
								</div>
							</div>
						</a>
					</div>
				<?php endforeach; ?>
			<?php endif; ?>
		</div>
		<?php
		return ob_get_clean();
	}

	public static function clear_cache(): void {
		self::$course_cache = [];
		self::$quiz_cache   = [];
	}
}