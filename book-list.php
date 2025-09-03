<?php

/**
 * Plugin Name: Book List
 * Description: افزونه‌ای برای ایجاد و نمایش لیست کتاب‌ها با استفاده از شورت‌کد [book_list].
 * Version: 1.0.0
 * Author: Mahdi Soltani
 */

if (!defined('ABSPATH')) {
    exit;
}

function wpb_create_book_table()
{
    global $wpdb;
    $table_name = $wpdb->prefix . 'books';
    $charset_collate = $wpdb->get_charset_collate();

    $sql = "CREATE TABLE $table_name (
    id mediumint(9) NOT NULL AUTO_INCREMENT,
    title varchar(255) NOT NULL,
    author varchar(255) NOT NULL,
    published_year int(4) NOT NULL,
    PRIMARY KEY  (id)
) $charset_collate;";

    require_once(ABSPATH . 'wp-admin/includes/upgrade.php');
    dbDelta($sql);
}

register_activation_hook(__FILE__, 'wpb_create_book_table');

function wpb_enqueue_styles()
{

    wp_enqueue_style(
        'wpb-google-font-vazirmatn',
        'https://fonts.googleapis.com/css2?family=Vazirmatn:wght@400;700&display=swap',
        array(),
        null
    );

    wp_enqueue_style(
        'wpb-book-list-style',
        plugin_dir_url(__FILE__) . 'assets/css/style.css',
        array(),
        '1.0.0'
    );
}
add_action('wp_enqueue_scripts', 'wpb_enqueue_styles');

function wpb_display_book_list_shortcode()
{
    global $wpdb;
    $table_name = $wpdb->prefix . 'books';

    $notice_html = '';

    if (isset($_POST['wpb_add_book_nonce']) && !wp_verify_nonce($_POST['wpb_add_book_nonce'], 'wpb_add_book_action')) {
        $notice_html = '<div class="wpb-notice wpb-notice-error">خطا در بررسی امنیتی!!! لطفا صفحه را رفرش کنید.</div>';
    }
    // Form Post Start
    if (isset($_POST['submit_book']) && isset($_POST['wpb_add_book_nonce']) && wp_verify_nonce($_POST['wpb_add_book_nonce'], 'wpb_add_book_action')) {

        $title = sanitize_text_field($_POST['book_title']);
        $author = sanitize_text_field($_POST['book_author']);
        $year = intval($_POST['published_year']); // تبدیل به عدد صحیح

        if (!empty($title) && !empty($author) && $year > 0) {
            $wpdb->insert(
                $table_name,
                [
                    'title'          => $title,
                    'author'         => $author,
                    'published_year' => $year,
                ],
                [
                    '%s',
                    '%s',
                    '%d',
                ]
            );
            $notice_html = '<div class="wpb-notice wpb-notice-success">کتاب جدید با موفقیت اضافه شد.</div>';
        } else {
            $notice_html = '<div class="wpb-notice wpb-notice-error">لطفاً تمام فیلدها را به درستی پر کنید.</div>';
        }
    }

    // Form Post End
    ob_start();

?>
<div class="wpb-book-list-wrapper">
    <?php echo $notice_html;  ?>
    <div id="add-book-form">
        <h3>اضافه کردن کتاب جدید</h3>
        <form method="POST" class="wpb-add-book-form">
            <?php wp_nonce_field('wpb_add_book_action', 'wpb_add_book_nonce'); ?>

            <p class="form-row">
                <label for="book_title">عنوان کتاب:</label><br>
                <input type="text" id="book_title" name="book_title" required>
            </p>
            <p class="form-row">
                <label for="book_author">نویسنده:</label><br>
                <input type="text" id="book_author" name="book_author" required>
            </p>
            <p class="form-row">
                <label for="published_year">سال انتشار:</label><br>
                <input type="number" id="published_year" name="published_year" required min="1000"
                    max="<?php echo date('Y'); ?>">
            </p>
            <p class="form-row">
                <input type="submit" name="submit_book" value="اضافه کردن کتاب">
            </p>
        </form>
    </div>

    <h2>لیست کتاب‌ها</h2>
    <table cellspacing="0" class="wpb-book-list-table widefat">
        <thead>
            <tr>
                <th id="columnname" class="manage-column column-columnname title" scope="col">عنوان</th>
                <th id="columnname" class="manage-column column-columnname" scope="col">نویسنده</th>
                <th id="columnname" class="manage-column column-columnname" scope="col">سال انتشار</th>
            </tr>
        </thead>
        <tbody>
            <?php
                $books = $wpdb->get_results("SELECT * FROM $table_name ORDER BY id DESC");

                if ($books) {
                    foreach ($books as $book) {
                        echo '<tr>';
                        echo '<td class="title">' . esc_html($book->title) . '</td>';
                        echo '<td>' . esc_html($book->author) . '</td>';
                        echo '<td>' . esc_html($book->published_year) . '</td>';
                        echo '</tr>';
                    }
                } else {
                    echo '<tr class="no-result"><td colspan="3">هیچ کتابی یافت نشد.</td></tr>';
                }
                ?>
        </tbody>
    </table>
</div>

<?php

    return ob_get_clean();
}

add_shortcode('book_list', 'wpb_display_book_list_shortcode');