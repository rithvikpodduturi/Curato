<?php

namespace Curato\Extensions;

use Curato\Helpers;
use Curato\Customizer;

/**
 * Submission form class
 *
 * @package WordPress
 * @subpackage Curato
 */
class Submissions
{
    /**
     * Data object
     *
     * @var object
     */
    private $data;

    /**
     * Required fields from the form
     *
     * @var array
     */
    private $required = ['name', 'collection', 'website'];

    /**
     * Required fields to be left empty
     *
     * @var array
     */
    private $required_empty = ['filter'];

    /**
     * Meta prefix
     *
     * @var string
     */
    private $meta_prefix = '_' . THEME_SLUG . '_resource';

    /**
     * Create a new submission form object
     *
     * @param  object $data
     * @return void
     */
    function __construct($data)
    {
        $this->data = $data;
    }

    /**
     * Validate form fields and make sure spam filter is empty
     *
     * @return bool
     */
    private function validate()
    {
        if (!is_user_logged_in() && !Helpers::get_theme_option('allow_guest_submissions')) {
            throw new \Exception(esc_html__('Please sign in to submit a resource.', 'curato'));
        }

        $is_edit = !empty($this->data['post_id']) && absint($this->data['post_id']) > 0;
        if (!$is_edit) {
            $captcha_token = $this->data['cf-turnstile-response'] ?? ($this->data['g-recaptcha-response'] ?? '');
            if (!Helpers::verify_captcha($captcha_token, 'submit')) {
                throw new \Exception(esc_html__('Please verify that you are not a robot.', 'curato'));
                return false;
            }
        }

        foreach (apply_filters('curato_submission_required_fields', $this->required) as $field) {
            if ($field === 'collection') {
                $has_multi = !empty($this->data['collections']) && is_array($this->data['collections']) && count(array_filter(array_map('intval', $this->data['collections']))) > 0;
                $has_single = !empty($this->data['collection']);
                if (!$has_multi && !$has_single) {
                    throw new \Exception(esc_html__('Please select at least one category.', 'curato'));
                }
                continue;
            }

            if (empty($this->data[$field])) {
                throw new \Exception(esc_html__('Please fill out required fields.', 'curato'));
                return false;
            }
        }

        foreach ($this->required_empty as $field) {
            if (!empty($this->data[$field])) {
                throw new \Exception(esc_html__('Your request could not be processed.', 'curato'));
                return false;
            }
        }

        return true;
    }

    /**
     * Get submitter user ID
     *
     * @param  string $email
     * @return integer
     */
    private function get_submitter_id($email)
    {
        if (is_user_logged_in()) {
            return get_current_user_id();
        }

        if (!empty($email) && $user = get_user_by('email', $email)) {
            return $user->ID;
        }

        return null;
    }

    /**
     * Attach post thumbnail from uploaded file or fetched Open Graph image
     *
     * @param  integer $post_id
     * @param  string $website
     */
    private function attach_post_thumbnail($post_id, $website)
    {
        try {
            // 1. User-uploaded image takes priority
            if (!empty($_FILES['thumbnail']['tmp_name']) && isset($_FILES['thumbnail']['error']) && (int) $_FILES['thumbnail']['error'] === UPLOAD_ERR_OK) {
                $allowed_mimes = ['image/jpeg', 'image/png', 'image/webp', 'image/gif'];
                $max_bytes     = 5 * 1024 * 1024;

                if ((int) $_FILES['thumbnail']['size'] <= $max_bytes) {
                    require_once ABSPATH . 'wp-admin/includes/image.php';
                    require_once ABSPATH . 'wp-admin/includes/file.php';
                    require_once ABSPATH . 'wp-admin/includes/media.php';

                    $checked = wp_check_filetype_and_ext($_FILES['thumbnail']['tmp_name'], $_FILES['thumbnail']['name']);
                    if (!empty($checked['type']) && in_array($checked['type'], $allowed_mimes, true)) {
                        $attachment_id = media_handle_upload('thumbnail', $post_id);
                        if (!is_wp_error($attachment_id) && $attachment_id) {
                            set_post_thumbnail($post_id, $attachment_id);
                            return;
                        }
                    }
                }
            }

            // 2. Otherwise auto-fetch Open Graph preview image from submitted website
            if (!empty($website) && !Helpers::get_theme_option('disable_submission_image_fetch')) {
                $og_image = Helpers::fetch_og_image($website);
                if ($og_image && ($attachment_id = $this->upload_attachment($og_image, $post_id))) {
                    set_post_thumbnail($post_id, $attachment_id);
                }
            }
        } catch (\Exception $e) {
            // Fail silently
        }
    }

    /**
     * Send email to website owner after resource is submitted
     */
    private function inform_admin($post_id)
    {
        $post       = get_post($post_id);
        $name       = get_bloginfo('name');
        $admin      = get_bloginfo('admin_email');
        $submitter = get_post_meta($post_id, $this->meta_prefix . '_submitter', true);
        $headers    = ['Content-Type: text/html; charset=UTF-8'];

        $subject    = sprintf(esc_html__('%s: New user submission', 'curato'), $name);
        $template   = Helpers::get_template_part('emails/submission', ['subject' => $subject, 'post' => $post, 'submitter' => $submitter], false);

        wp_mail($admin, $subject, $template, $headers);
    }

    /**
     * Upload attachment image from URL
     */
    private function upload_attachment($url, $post_id = 0)
    {
        require_once ABSPATH . 'wp-admin/includes/image.php';

        if (!class_exists('\WP_Http')) {
            include_once(ABSPATH . WPINC . '/class-http.php');
        }

        $http = new \WP_Http();
        $response = $http->request($url);

        if (is_wp_error($response) || empty($response['body'])) {
            return false;
        }

        $content_type   = isset($response['headers']['content-type']) ? $response['headers']['content-type'] : '';
        $file_extension = Helpers::get_extension_by_mime($content_type);
        $base_name      = sanitize_file_name(pathinfo((string) wp_parse_url($url, PHP_URL_PATH), PATHINFO_BASENAME)) ?: 'curato-og';
        $upload         = wp_upload_bits($base_name . $file_extension, null, $response['body']);

        if (!empty($upload['error'])) {
            return false;
        }

        $file_path = $upload['file'];
        $file_name = basename($file_path);
        $file_type = wp_check_filetype($file_name, null);
        $attachment_title = sanitize_file_name(pathinfo($file_name, PATHINFO_FILENAME));

        // Set up our images post data
        $attachment_info = [
            'guid'           => $upload['url'],
            'post_mime_type' => $file_type['type'],
            'post_title'     => $attachment_title,
            'post_content'   => '',
            'post_status'    => 'inherit',
        ];

        // Attach/upload image
        $attachment_id = wp_insert_attachment($attachment_info, $file_path, $post_id);

        // Generate the necessary attachment data, filesize, height, width etc.
        $attachment_data = wp_generate_attachment_metadata($attachment_id, $file_path);

        // Add the above meta data data to our new image post
        wp_update_attachment_metadata($attachment_id,  $attachment_data);

        return $attachment_id;
    }

    /**
     * Submit an post into the database
     *
     * @return void
     */
    private function submit_post()
    {
        $name               = wp_filter_nohtml_kses(isset($this->data['name']) ? wp_unslash($this->data['name']) : '');
        $website            = wp_filter_nohtml_kses(isset($this->data['website']) ? wp_unslash($this->data['website']) : '');
        $tagline            = sanitize_text_field(isset($this->data['tagline']) ? wp_unslash($this->data['tagline']) : '');
        $excerpt            = sanitize_textarea_field(isset($this->data['excerpt']) ? wp_unslash($this->data['excerpt']) : '');
        $raw_content        = isset($this->data['content']) ? wp_unslash($this->data['content']) : '';
        $content            = (strpos($raw_content, '<') !== false) ? wp_kses_post($raw_content) : wp_kses_post(wpautop($raw_content));
        $pricing            = sanitize_key(isset($this->data['pricing']) ? wp_unslash($this->data['pricing']) : '');
        $total_users        = sanitize_text_field(isset($this->data['total_users']) ? wp_unslash($this->data['total_users']) : '');
        $maker_name         = sanitize_text_field(isset($this->data['maker_name']) ? wp_unslash($this->data['maker_name']) : '');
        $launched_year_raw  = isset($this->data['launched_year']) ? absint($this->data['launched_year']) : 0;
        $launched_year      = ($launched_year_raw >= 1990 && $launched_year_raw <= 2035) ? (string) $launched_year_raw : '';
        $plan               = isset($this->data['plan']) ? sanitize_key(wp_unslash($this->data['plan'])) : '';
        $plan               = in_array($plan, ['free', 'premium'], true) ? $plan : '';

        // Support up to 3 categories (multi-select) with single-select fallback
        $term_ids = [];
        if (!empty($this->data['collections']) && is_array($this->data['collections'])) {
            $term_ids = array_slice(array_values(array_unique(array_filter(array_map('intval', $this->data['collections'])))), 0, 3);
        } elseif (!empty($this->data['collection'])) {
            $term_ids = [(int) $this->data['collection']];
        }

        $current_user       = is_user_logged_in() ? wp_get_current_user() : null;
        $submitter_email    = wp_filter_nohtml_kses(isset($this->data['submitter_email']) ? $this->data['submitter_email'] : ($current_user ? $current_user->user_email : ''));
        $submitter_name     = wp_filter_nohtml_kses(isset($this->data['submitter_name']) ? $this->data['submitter_name'] : ($current_user ? $current_user->display_name : ''));
        $author_id          = $this->get_submitter_id($submitter_email);

        $edit_post_id = isset($this->data['edit_post_id']) ? absint($this->data['edit_post_id']) : 0;
        $is_editing   = $edit_post_id > 0;

        if ($is_editing) {
            if (!Helpers::can_user_edit_listing($edit_post_id)) {
                throw new \Exception(esc_html__('You do not have permission to edit this listing.', 'curato'));
            }

            $post_id = wp_update_post([
                'ID'           => $edit_post_id,
                'post_title'   => $name,
                'post_excerpt' => $excerpt,
                'post_content' => $content,
            ], true);

            if (is_wp_error($post_id) || !$post_id) {
                throw new \Exception(esc_html__('Unable to update listing. Please try again.', 'curato'));
            }
        } else {
            $post_object = [
                'post_type'     => Helpers::get_resource_post_type(),
                'post_status'   => apply_filters('curato_submission_post_status', 'pending'),
                'post_title'    => $name,
                'post_excerpt'  => $excerpt,
                'post_content'  => $content,
                'post_author'   => $author_id,
            ];

            $post_id = wp_insert_post($post_object);
            if (is_wp_error($post_id) || !$post_id) {
                throw new \Exception(Helpers::get_theme_option('submission_failure'));
            }
        }

        // Insert / update taxonomy information (up to 3 categories)
        wp_set_object_terms($post_id, $term_ids, Helpers::get_collection_taxonomy());

        // Save launch metadata
        update_post_meta($post_id, Launches::META_TAGLINE, $tagline);

        $pricing_choices = Launches::get_pricing_choices();
        update_post_meta($post_id, Launches::META_PRICING, ($pricing !== '' && isset($pricing_choices[$pricing])) ? $pricing : '');
        update_post_meta($post_id, Launches::META_TOTAL_USERS, $total_users);
        update_post_meta($post_id, Launches::META_MAKER_NAME, $maker_name);
        update_post_meta($post_id, Launches::META_LAUNCHED_YEAR, $launched_year);

        if ($plan !== '') {
            update_post_meta($post_id, Launches::META_SUBMISSION_PLAN, $plan);
        }

        // Always keep native website fallback updated for external/ACF-less reads
        update_post_meta($post_id, $this->meta_prefix . '_website', esc_url_raw($website));

        // Update submitter meta on new submissions
        if (!$is_editing && !empty($submitter_email) && !empty($submitter_name)) {
            update_post_meta($post_id, $this->meta_prefix . '_submitter', "{$submitter_name} <{$submitter_email}>");
        }

        // Attach or replace post thumbnail:
        // On edit, only replace if a new file was uploaded, refresh_og is requested, or the listing has no thumbnail yet.
        $has_upload = !empty($_FILES['thumbnail']['tmp_name']) && isset($_FILES['thumbnail']['error']) && (int) $_FILES['thumbnail']['error'] === UPLOAD_ERR_OK;
        $refresh_og = !empty($this->data['refresh_og']);
        if (!$is_editing || $has_upload || $refresh_og || !has_post_thumbnail($post_id)) {
            $this->attach_post_thumbnail($post_id, $website);
        }

        // Send email to website admin for new submissions
        if (!$is_editing && Helpers::get_theme_option('inform_about_submissions')) {
            $this->inform_admin($post_id);
        }

        return ['post_id' => $post_id, 'plan' => $plan, 'edited' => $is_editing];
    }

    /**
     * Submit a post into the database and sends info messages
     *
     * @return void
     */
    public function process()
    {
        try {
            // Validate the form first
            $this->validate();

            // If validated, submit or update post...
            $result = $this->submit_post();

            if (!empty($result['edited'])) {
                $message = esc_html__('Listing updated successfully!', 'curato');
                if (get_post_status($result['post_id']) === 'publish') {
                    $message .= ' <a href="' . esc_url(get_permalink($result['post_id'])) . '">' . esc_html__('View Listing →', 'curato') . '</a>';
                }
                wp_send_json_success($message);
            } else {
                $message      = esc_html(Helpers::get_theme_option('submission_thanks'));
                $redirect_url = add_query_arg('finish', (int) $result['post_id'], Helpers::get_submit_page_url());

                wp_send_json_success([
                    'message'      => $message,
                    'redirect_url' => $redirect_url,
                ]);
            }
        } catch (\Exception $e) {

            // Return exception message
            wp_send_json_error($e->getMessage());
        }
    }
}
