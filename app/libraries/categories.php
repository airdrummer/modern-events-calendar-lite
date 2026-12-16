<?php
/** no direct access **/
defined('MECEXEC') or die();

class MEC_categories extends MEC_base
{
    const TAXONOMY = 'mec_category';
    const META_FIELDS = ['icon' => 'mec_cat_icon', 'color' => 'mec_cat_color', 'fallback_image' => 'mec_cat_fallback_image'];

    public function can($action, $id = 0)
    {
        if (!is_user_logged_in()) return new WP_Error('mec_category_authentication_required', __('Sign in to manage MEC categories.', 'modern-events-calendar-lite'), ['status' => 401]);
        $taxonomy = get_taxonomy(self::TAXONOMY);
        if (!$taxonomy) return new WP_Error('mec_category_unavailable', __('MEC categories are not available.', 'modern-events-calendar-lite'), ['status' => 503]);
        $capabilities = ['read' => 'assign_terms', 'create' => 'edit_terms', 'edit' => 'edit_terms', 'delete' => 'delete_terms'];
        $capability = isset($capabilities[$action]) ? ($taxonomy->cap->{$capabilities[$action]} ?? '') : '';
        if (!$capability || !current_user_can($capability)) return $this->permission_error();
        if ($id && in_array($action, ['edit', 'delete'], true))
        {
            $term = $this->find($id);
            // Missing or invalid IDs are validation errors, not permission denials.
            if (!is_wp_error($term) && !current_user_can($action . '_term', $term->term_id)) return $this->permission_error();
        }
        return true;
    }

    private function permission_error()
    {
        return new WP_Error('mec_category_forbidden', __('You do not have permission to perform this category operation.', 'modern-events-calendar-lite'), ['status' => 403]);
    }

    private function find($id)
    {
        if ((!is_int($id) && !(is_string($id) && ctype_digit($id))) || (int) $id < 1) return new WP_Error('mec_category_invalid_id', __('Enter a valid MEC category ID.', 'modern-events-calendar-lite'), ['status' => 400]);
        $term = get_term((int) $id, self::TAXONOMY);
        if (!$term || is_wp_error($term)) return new WP_Error('mec_category_not_found', __('MEC category not found.', 'modern-events-calendar-lite'), ['status' => 404]);
        return $term;
    }

    private function format($term)
    {
        $record = [
            'id' => (int) $term->term_id, 'taxonomy' => self::TAXONOMY,
            'name' => $term->name, 'slug' => $term->slug, 'description' => $term->description,
            'parent' => (int) $term->parent, 'count' => (int) $term->count,
        ];
        foreach (self::META_FIELDS as $field => $key) $record[$field] = (string) get_term_meta($term->term_id, $key, true);
        return $record;
    }

    public function get_list($input = [])
    {
        $permission = $this->can('read');
        if (is_wp_error($permission)) return $permission;
        $page = max(1, (int) ($input['page'] ?? 1));
        $per_page = max(1, min(100, (int) ($input['per_page'] ?? 20)));
        $args = ['taxonomy' => self::TAXONOMY, 'hide_empty' => (bool) ($input['hide_empty'] ?? false), 'search' => sanitize_text_field($input['search'] ?? '')];
        if (isset($input['slug'])) $args['slug'] = sanitize_title($input['slug']);
        if (isset($input['parent'])) $args['parent'] = max(0, (int) $input['parent']);
        $total = wp_count_terms($args);
        if (is_wp_error($total)) return $total;
        $args['number'] = $per_page;
        $args['offset'] = ($page - 1) * $per_page;
        $args['orderby'] = in_array($input['orderby'] ?? 'name', ['name', 'slug', 'count', 'term_id'], true) ? ($input['orderby'] ?? 'name') : 'name';
        $args['order'] = ($input['order'] ?? 'ASC') === 'DESC' ? 'DESC' : 'ASC';
        $terms = get_terms($args);
        if (is_wp_error($terms)) return $terms;
        return [
            'items' => array_map([$this, 'format'], $terms),
            'pagination' => ['current_page' => $page, 'per_page' => $per_page, 'total' => (int) $total, 'total_pages' => (int) ceil($total / $per_page)],
        ];
    }

    public function get($input)
    {
        $permission = $this->can('read');
        if (is_wp_error($permission)) return $permission;
        $term = $this->find($input['id'] ?? 0);
        return is_wp_error($term) ? $term : ['category' => $this->format($term)];
    }

    public function create($input)
    {
        $permission = $this->can('create');
        if (is_wp_error($permission)) return $permission;
        $fields = $this->validate_fields($input);
        if (is_wp_error($fields)) return $fields;
        if (!isset($fields['name']) || $fields['name'] === '') return new WP_Error('mec_category_name_required', __('A category name is required.', 'modern-events-calendar-lite'), ['status' => 400]);
        $args = array_diff_key($fields, self::META_FIELDS, ['name' => true]);
        $result = wp_insert_term(wp_slash($fields['name']), self::TAXONOMY, wp_slash($args));
        if (is_wp_error($result)) return $this->term_error($result);
        $id = (int) $result['term_id'];
        $saved = $this->save_meta($id, $fields);
        if (is_wp_error($saved))
        {
            wp_delete_term($id, self::TAXONOMY);
            return $saved;
        }
        return ['category' => $this->format(get_term($id, self::TAXONOMY))];
    }

    public function update($input)
    {
        $id = $input['id'] ?? 0;
        $permission = $this->can('edit', $id);
        if (is_wp_error($permission)) return $permission;
        $term = $this->find($id);
        if (is_wp_error($term)) return $term;
        unset($input['id']);
        $fields = $this->validate_fields($input, (int) $id);
        if (is_wp_error($fields)) return $fields;
        if (!$fields) return new WP_Error('mec_category_fields_required', __('Supply at least one category field to update.', 'modern-events-calendar-lite'), ['status' => 400]);
        $args = array_diff_key($fields, self::META_FIELDS);
        if ($args)
        {
            $result = wp_update_term((int) $id, self::TAXONOMY, wp_slash($args));
            if (is_wp_error($result)) return $this->term_error($result);
        }
        $saved = $this->save_meta((int) $id, $fields);
        if (is_wp_error($saved)) return $saved;
        return ['category' => $this->format(get_term((int) $id, self::TAXONOMY))];
    }

    public function delete($input)
    {
        $id = $input['id'] ?? 0;
        $permission = $this->can('delete', $id);
        if (is_wp_error($permission)) return $permission;
        $term = $this->find($id);
        if (is_wp_error($term)) return $term;
        if (($input['confirm'] ?? false) !== true) return new WP_Error('mec_category_confirmation_required', __('Confirm category deletion with confirm=true.', 'modern-events-calendar-lite'), ['status' => 400]);
        $result = wp_delete_term((int) $id, self::TAXONOMY);
        if (is_wp_error($result)) return $this->term_error($result);
        if (!$result) return new WP_Error('mec_category_delete_failed', __('The category could not be deleted.', 'modern-events-calendar-lite'), ['status' => 409]);
        return ['id' => (int) $id, 'deleted' => true];
    }

    private function validate_fields($input, $id = 0)
    {
        $allowed = ['name', 'slug', 'description', 'parent', 'icon', 'color', 'fallback_image'];
        if (!is_array($input) || array_diff(array_keys($input), $allowed)) return new WP_Error('mec_category_invalid_fields', __('Unsupported category fields were supplied.', 'modern-events-calendar-lite'), ['status' => 400]);
        $fields = [];
        foreach ($input as $field => $value)
        {
            if ($field === 'parent')
            {
                if (!is_int($value) || $value < 0) return new WP_Error('mec_category_invalid_parent', __('Use a valid parent category ID, or 0.', 'modern-events-calendar-lite'), ['status' => 400]);
                if ($value)
                {
                    $parent = $this->find($value);
                    if (is_wp_error($parent)) return new WP_Error('mec_category_invalid_parent', __('The parent must be an existing MEC category.', 'modern-events-calendar-lite'), ['status' => 400]);
                    if ($id && ($value === $id || in_array($id, array_map('intval', get_ancestors($value, self::TAXONOMY, 'taxonomy')), true))) return new WP_Error('mec_category_invalid_parent', __('A category cannot be its own parent or a child of its descendants.', 'modern-events-calendar-lite'), ['status' => 400]);
                }
            }
            else
            {
                if (!is_string($value)) return new WP_Error('mec_category_invalid_field', __('Category fields must contain text.', 'modern-events-calendar-lite'), ['status' => 400]);
                if ($field === 'description') $value = sanitize_textarea_field($value);
                elseif ($field === 'fallback_image')
                {
                    $value = trim($value);
                    if ($value !== '')
                    {
                        $url = esc_url_raw($value, ['http', 'https']);
                        if (!$url || !wp_parse_url($url, PHP_URL_HOST) || !in_array(strtolower((string) wp_parse_url($url, PHP_URL_SCHEME)), ['http', 'https'], true)) return new WP_Error('mec_category_invalid_image', __('Use an HTTP(S) fallback image URL.', 'modern-events-calendar-lite'), ['status' => 400]);
                        $value = $url;
                    }
                }
                elseif ($field === 'color')
                {
                    if ($value !== '' && !preg_match('/^#[a-f0-9]{6}$/i', $value)) return new WP_Error('mec_category_invalid_color', __('Use a six-digit hex color, or an empty string.', 'modern-events-calendar-lite'), ['status' => 400]);
                    $value = $value === '' ? '' : $this->normalize_color($value);
                }
                else $value = $field === 'slug' ? sanitize_title($value) : sanitize_text_field($value);
                if (in_array($field, ['name', 'slug'], true) && !trim($value)) return new WP_Error('mec_category_invalid_field', __('Category name and slug cannot be empty.', 'modern-events-calendar-lite'), ['status' => 400]);
                if ($field === 'icon' && $value !== '' && !in_array($value, $this->get_icons(), true)) return new WP_Error('mec_category_invalid_icon', __('Choose a valid MEC category icon.', 'modern-events-calendar-lite'), ['status' => 400]);
            }
            $fields[$field] = $value;
        }
        return $fields;
    }

    private function save_meta($id, $fields)
    {
        foreach (self::META_FIELDS as $field => $key)
        {
            if (!array_key_exists($field, $fields)) continue;
            $result = update_term_meta($id, $key, wp_slash($fields[$field]));
            if (is_wp_error($result)) return $result;
            if ($result === false && get_term_meta($id, $key, true) !== $fields[$field]) return new WP_Error('mec_category_meta_failed', __('Category metadata could not be saved.', 'modern-events-calendar-lite'), ['status' => 500]);
        }
        return true;
    }

    private function term_error($error)
    {
        $data = $error->get_error_data();
        if ($error->get_error_code() === 'term_exists')
        {
            $error->add_data(['status' => 409, 'existing_id' => (int) $data]);
        }
        elseif (!is_array($data) || !isset($data['status'])) $error->add_data(['status' => in_array($error->get_error_code(), ['db_insert_error', 'db_update_error'], true) ? 500 : 400]);
        return $error;
    }

    public function get_icons()
    {
        static $icons = null;
        if (is_array($icons)) return $icons;

        $icons = [];
        $file = MEC_ABSPATH . 'assets' . DS . 'icon.html';
        $contents = is_readable($file) ? file_get_contents($file) : '';
        if ($contents && preg_match_all('/value="(none|mec-(?:sl|fa)-[a-z0-9-]+)"/', $contents, $matches)) $icons = array_values(array_unique($matches[1]));
        return $icons;
    }

    public function normalize_color($color)
    {
        $color = trim(wp_strip_all_tags((string) $color));
        if (!$color) return false;

        if (preg_match('/(?:^|[^a-f0-9])#?([a-f0-9]{6}|[a-f0-9]{3})(?![a-f0-9])/i', $color, $matches))
        {
            $hex = '#' . $matches[1];
            if (strlen($hex) === 4) $hex = '#' . $hex[1] . $hex[1] . $hex[2] . $hex[2] . $hex[3] . $hex[3];
            return strtoupper($hex);
        }

        if (preg_match('/^rgba?\(\s*(\d{1,3})\s*,\s*(\d{1,3})\s*,\s*(\d{1,3})(?:\s*,\s*(?:0|0?\.\d+|1))?\s*\)$/i', $color, $matches))
        {
            $red = (int) $matches[1];
            $green = (int) $matches[2];
            $blue = (int) $matches[3];
            if ($red <= 255 && $green <= 255 && $blue <= 255) return sprintf('#%02X%02X%02X', $red, $green, $blue);
        }

        $names = [
            'blue' => '#0000FF', 'lightblue' => '#ADD8E6', 'skyblue' => '#87CEEB', 'navy' => '#000080',
            'green' => '#008000', 'lightgreen' => '#90EE90', 'teal' => '#008080', 'cyan' => '#00FFFF',
            'red' => '#FF0000', 'orange' => '#FFA500', 'yellow' => '#FFFF00', 'gold' => '#FFD700',
            'purple' => '#800080', 'violet' => '#EE82EE', 'indigo' => '#4B0082', 'pink' => '#FFC0CB',
            'magenta' => '#FF00FF', 'brown' => '#A52A2A', 'gray' => '#808080', 'grey' => '#808080',
            'black' => '#111827', 'white' => '#FFFFFF',
        ];
        $name = strtolower(preg_replace('/[\s_-]+/', '', $color));
        return $names[$name] ?? false;
    }

    public function name_key($name)
    {
        $name = trim(wp_strip_all_tags((string) $name));
        return function_exists('mb_strtolower') ? mb_strtolower($name, 'UTF-8') : strtolower($name);
    }
}
