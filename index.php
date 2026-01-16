<?php
/*
Plugin Name: Bulk Content Replacer (Posts & Pages)
Description: Replace content of multiple posts or pages in bulk. For posts, filter by category; for pages, filter by date range & status (publish/draft/trash).
Version: 2.1
Author: Humayun Kabir
*/

// Admin menu
add_action('admin_menu', function() {
    add_submenu_page(
        'tools.php',
        'Bulk Content Replacer',
        'Bulk Content Replacer',
        'manage_options',
        'bulk-content-replacer',
        'bcr_admin_page'
    );
});

function bcr_admin_page() {
    if (!current_user_can('manage_options')) {
        return;
    }

    // Form submit
    if (isset($_POST['bcr_submit']) && check_admin_referer('bcr_nonce_action', 'bcr_nonce_field')) {

        $type = sanitize_text_field($_POST['bcr_type']);
        $new_content = wp_kses_post($_POST['bcr_content']);

        if ($type === 'post') {
            $category_id = intval($_POST['bcr_category']);

            $args = [
                'category'       => $category_id,
                'posts_per_page' => -1,
                'post_type'      => 'post',
                'post_status'    => 'publish'
            ];

        } else {

            $from_date = sanitize_text_field($_POST['bcr_from_date']);
            $to_date   = sanitize_text_field($_POST['bcr_to_date']);
            $status    = sanitize_text_field($_POST['bcr_status']);

            $args = [
                'post_type'      => 'page',
                'posts_per_page' => -1,
                'post_status'    => $status, 
                'date_query'     => [
                    [
                        'after'     => $from_date,
                        'before'    => $to_date,
                        'inclusive' => true
                    ]
                ]
            ];
        }

        $posts = get_posts($args);

        foreach ($posts as $post) {
            wp_update_post([
                'ID'           => $post->ID,
                'post_content' => $new_content
            ]);
        }

        echo '<div class="notice notice-success is-dismissible"><p>Content updated successfully for selected items.</p></div>';
    }

    $categories = get_categories(['hide_empty' => false]);
    ?>

    <div class="wrap">
        <h1>Bulk Content Replacer (Posts & Pages)</h1>

        <form method="post">
            <?php wp_nonce_field('bcr_nonce_action', 'bcr_nonce_field'); ?>

            <table class="form-table">

                <!-- TYPE -->
                <tr>
                    <th scope="row"><label for="bcr_type">Select Type</label></th>
                    <td>
                        <select name="bcr_type" id="bcr_type" required onchange="toggleOptions()">
                            <option value="">-- Select --</option>
                            <option value="post">Posts (by Category)</option>
                            <option value="page">Pages (by Date Range + Status)</option>
                        </select>
                    </td>
                </tr>

                <!-- CATEGORY -->
                <tr id="category_row" style="display:none;">
                    <th scope="row"><label for="bcr_category">Select Category</label></th>
                    <td>
                        <select name="bcr_category" id="bcr_category">
                            <option value="">-- Select --</option>
                            <?php foreach ($categories as $cat): ?>
                                <option value="<?php echo $cat->term_id; ?>"><?php echo esc_html($cat->name); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </td>
                </tr>

                <!-- DATE -->
                <tr id="date_row" style="display:none;">
                    <th scope="row">Select Date Range</th>
                    <td>
                        <label>From: <input type="date" name="bcr_from_date"></label>
                        <label>To: <input type="date" name="bcr_to_date"></label>
                    </td>
                </tr>

                <!-- STATUS -->
                <tr id="status_row" style="display:none;">
                    <th scope="row"><label for="bcr_status">Select Status</label></th>
                    <td>
                        <select name="bcr_status" id="bcr_status">
                            <option value="publish">Published</option>
                            <option value="draft">Draft</option>
                            <option value="trash">Trash</option>
                        </select>
                    </td>
                </tr>

                <!-- CONTENT -->
                <tr>
                    <th scope="row"><label for="bcr_content">New Content</label></th>
                    <td>
                        <?php
                        wp_editor('', 'bcr_content', [
                            'textarea_name' => 'bcr_content',
                            'textarea_rows' => 12,
                            'media_buttons' => true,
                            'teeny' => false,
                            'tinymce' => true
                        ]);
                        ?>
                    </td>
                </tr>

            </table>

            <p><input type="submit" name="bcr_submit" class="button-primary" value="Update All"></p>
        </form>
    </div>

    <script>
        function toggleOptions() {
            var type = document.getElementById('bcr_type').value;
            document.getElementById('category_row').style.display = (type === 'post') ? 'table-row' : 'none';
            document.getElementById('date_row').style.display = (type === 'page') ? 'table-row' : 'none';
            document.getElementById('status_row').style.display = (type === 'page') ? 'table-row' : 'none';
        }
    </script>

<?php
}
