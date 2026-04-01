<?php
/**
 * Plugin Name: LearnPress Custom Enhancer
 * Description: Plugin thực hành môn Mã nguồn mở. Thêm thông báo, shortcode thống kê và tùy biến CSS cho LearnPress.
 * Version: 1.0.0
 * Author: Sinh viên thực hiện
 * Text Domain: learnpress-custom-enhancer
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit; // Chống truy cập trực tiếp vào file
}

// ==========================================
// Yêu cầu 1: Hiển thị thông báo "Học viên mới"
// ==========================================
add_action('wp_footer', 'lpce_notification_bar');
function lpce_notification_bar() {
    // Chỉ hiển thị thanh thông báo ở trang chi tiết khóa học (Single Course)
    if ( ! is_singular('lp_course') ) return;

    $message = '';
    // Kiểm tra xem người dùng đã đăng nhập chưa
    if ( is_user_logged_in() ) {
        $current_user = wp_get_current_user();
        $message = sprintf('Chào %s, bạn đã sẵn sàng bắt đầu bài học hôm nay chưa?', esc_html($current_user->display_name));
    } else {
        $message = 'Đăng nhập để lưu tiến độ học tập!';
    }

    // Output thanh thông báo ghim cố định ở đáy màn hình
    echo '<div style="background-color: #ff9800; color: #fff; text-align: center; padding: 15px; font-size: 16px; font-weight: bold; width: 100%; position: fixed; bottom: 0; left: 0; z-index: 9999999; box-shadow: 0 -4px 10px rgba(0,0,0,0.2);">';
    echo esc_html($message);
    echo '</div>';
}

// ==========================================
// Yêu cầu 2: Viết hàm thống kê chi tiết cho từng Khóa học (Shortcode)
// ==========================================
add_shortcode('lp_course_info', 'lpce_course_info_shortcode');
function lpce_course_info_shortcode($atts) {
    $atts = shortcode_atts( array(
        'id' => 0,
    ), $atts, 'lp_course_info' );

    $course_id = intval($atts['id']);
    
    if ( ! $course_id || ! class_exists('LP_Course') ) {
        return '<p style="color:red;">Mã khóa học không hợp lệ hoặc LearnPress chưa được cài đặt.</p>';
    }

    $course = learn_press_get_course($course_id);
    if ( ! $course ) {
        return '<p style="color:red;">Không tìm thấy khóa học.</p>';
    }

    $lesson_count = $course->count_items( LP_LESSON_CPT );
    $duration = $course->get_duration(); 

    $user = learn_press_get_current_user();
    $status = 'Chưa đăng ký';
    
    if ( $user && ! $user->is_guest() ) {
        if ( $user->has_finished_course( $course_id ) ) {
            $status = 'Đã hoàn thành';
        } elseif ( $user->has_enrolled_course( $course_id ) ) {
            $status = 'Đã đăng ký';
        }
    }

    ob_start();
    ?>
    <div class="lpce-course-info" style="border: 2px solid #ff9800; padding: 15px; border-radius: 8px; background: #fffcf5; margin: 20px 0;">
        <h4 style="margin-top: 0; color: #ff9800;">Thông tin khóa học</h4>
        <ul style="list-style-type: none; padding-left: 0;">
            <li style="margin-bottom: 8px;">📚 <strong>Số lượng bài học:</strong> <?php echo esc_html($lesson_count); ?></li>
            <li style="margin-bottom: 8px;">⏱ <strong>Thời gian dự kiến:</strong> <?php echo esc_html($duration); ?></li>
            <li>🎓 <strong>Trạng thái của bạn:</strong> <span style="font-weight:bold; color: <?php echo ($status === 'Đã hoàn thành') ? 'green' : (($status === 'Đã đăng ký') ? 'blue' : 'gray'); ?>;"><?php echo esc_html($status); ?></span></li>
        </ul>
    </div>
    <?php
    return ob_get_clean();
}

// ==========================================
// Yêu cầu 3: Tùy biến Style (Custom CSS)
// ==========================================
add_action('wp_head', 'lpce_custom_button_styles');
function lpce_custom_button_styles() {
    ?>
    <style>
        .learn-press .lp-button.button-enroll-course,
        .learn-press .lp-button.button-finish-course,
        .learn-press button[type="submit"].lp-button {
            background-color: #ff9800 !important;
            color: #ffffff !important;
            border-color: #e68a00 !important;
            border-radius: 5px !important;
            transition: background-color 0.3s ease !important;
        }
        
        .learn-press .lp-button.button-enroll-course:hover,
        .learn-press .lp-button.button-finish-course:hover,
        .learn-press button[type="submit"].lp-button:hover {
            background-color: #e68a00 !important;
        }
    </style>
    <?php
}