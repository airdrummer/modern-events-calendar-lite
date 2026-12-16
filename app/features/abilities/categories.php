<?php
/** no direct access **/
defined('MECEXEC') or die();

class MEC_abilities_categories extends MEC_base
{
    public function get_definitions()
    {
        $service = MEC::getInstance('app.libraries.categories');
        $fields = [
            'name' => ['type' => 'string', 'minLength' => 1, 'description' => __('Category name.', 'modern-events-calendar-lite')],
            'slug' => ['type' => 'string', 'minLength' => 1, 'description' => __('URL slug. Generated from the name when omitted during creation.', 'modern-events-calendar-lite')],
            'description' => ['type' => 'string', 'description' => __('Category description. An empty string clears it.', 'modern-events-calendar-lite')],
            'parent' => ['type' => 'integer', 'minimum' => 0, 'description' => __('Parent MEC category ID, or 0 for a top-level category.', 'modern-events-calendar-lite')],
            'icon' => ['type' => 'string', 'enum' => array_values(array_unique(array_merge([''], $service->get_icons()))), 'description' => __('MEC icon CSS class, none, or an empty string to clear it.', 'modern-events-calendar-lite')],
            'color' => ['type' => 'string', 'pattern' => '^(#[0-9a-fA-F]{6})?$', 'description' => __('Six-digit hex color such as #2563EB, or an empty string to clear it.', 'modern-events-calendar-lite')],
            'fallback_image' => ['type' => 'string', 'description' => __('Existing HTTP(S) image URL, or an empty string to clear it. Does not upload an image or enable the fallback-image setting.', 'modern-events-calendar-lite')],
        ];
        $id = ['type' => 'integer', 'minimum' => 1, 'description' => __('MEC category ID.', 'modern-events-calendar-lite')];
        $record_fields = [];
        foreach (['name', 'slug', 'description', 'icon', 'color', 'fallback_image'] as $field) $record_fields[$field] = ['type' => 'string'];
        $record_fields += ['id' => ['type' => 'integer'], 'taxonomy' => ['type' => 'string', 'enum' => ['mec_category']], 'parent' => ['type' => 'integer'], 'count' => ['type' => 'integer']];
        $record = $this->object_schema($record_fields, array_keys($record_fields));
        $single = $this->object_schema(['category' => $record], ['category']);
        $pagination_fields = array_fill_keys(['current_page', 'per_page', 'total', 'total_pages'], ['type' => 'integer']);
        $operations = [
            'list-categories' => [
                'label' => __('List MEC categories', 'modern-events-calendar-lite'),
                'description' => __('List MEC categories with metadata and pagination. Includes empty categories by default.', 'modern-events-calendar-lite'),
                'method' => 'get_list', 'permission' => 'read', 'annotations' => [true, false, true],
                'input' => $this->object_schema([
                    'page' => ['type' => 'integer', 'minimum' => 1, 'default' => 1],
                    'per_page' => ['type' => 'integer', 'minimum' => 1, 'maximum' => 100, 'default' => 20],
                    'search' => ['type' => 'string'], 'slug' => ['type' => 'string'],
                    'parent' => ['type' => 'integer', 'minimum' => 0],
                    'hide_empty' => ['type' => 'boolean', 'default' => false],
                    'orderby' => ['type' => 'string', 'enum' => ['name', 'slug', 'count', 'term_id'], 'default' => 'name'],
                    'order' => ['type' => 'string', 'enum' => ['ASC', 'DESC'], 'default' => 'ASC'],
                ]) + ['default' => []],
                'output' => $this->object_schema([
                    'items' => ['type' => 'array', 'items' => $record],
                    'pagination' => $this->object_schema($pagination_fields, array_keys($pagination_fields)),
                ], ['items', 'pagination']),
            ],
            'get-category' => [
                'label' => __('Get MEC category', 'modern-events-calendar-lite'),
                'description' => __('Read one MEC category and its icon, color, fallback image, parent, and event count.', 'modern-events-calendar-lite'),
                'method' => 'get', 'permission' => 'read', 'annotations' => [true, false, true],
                'input' => $this->object_schema(['id' => $id], ['id']), 'output' => $single,
            ],
            'create-category' => [
                'label' => __('Create MEC category', 'modern-events-calendar-lite'),
                'description' => __('Create one MEC category. Only the name is required. Existing categories are never overwritten; duplicates return a conflict with the existing ID.', 'modern-events-calendar-lite'),
                'method' => 'create', 'permission' => 'create', 'annotations' => [false, false, false],
                'input' => $this->object_schema($fields, ['name']), 'output' => $single,
            ],
            'update-category' => [
                'label' => __('Update MEC category', 'modern-events-calendar-lite'),
                'description' => __('Update supplied fields of one MEC category. Omitted fields and event assignments are preserved. Changes affect every event using this category.', 'modern-events-calendar-lite'),
                'method' => 'update', 'permission' => 'edit', 'annotations' => [false, true, true],
                'input' => $this->object_schema(['id' => $id] + $fields, ['id']), 'output' => $single,
            ],
            'delete-category' => [
                'label' => __('Delete MEC category', 'modern-events-calendar-lite'),
                'description' => __('Permanently delete one MEC category after the user confirms. Requires confirm=true. Removes its event assignments but never deletes events. WordPress reparents its children. The confirmation flag expresses intent; the agent must obtain human approval.', 'modern-events-calendar-lite'),
                'method' => 'delete', 'permission' => 'delete', 'annotations' => [false, true, true],
                'input' => $this->object_schema(['id' => $id, 'confirm' => ['type' => 'boolean', 'enum' => [true]]], ['id', 'confirm']),
                'output' => $this->object_schema(['id' => ['type' => 'integer'], 'deleted' => ['type' => 'boolean', 'enum' => [true]]], ['id', 'deleted']),
            ],
        ];

        $definitions = [];
        foreach ($operations as $name => $operation)
        {
            $method = $operation['method'];
            $permission = $operation['permission'];
            $definitions['mec/' . $name] = [
                'label' => $operation['label'], 'description' => $operation['description'],
                'input_schema' => $operation['input'], 'output_schema' => $operation['output'],
                'permission_callback' => static function ($input) use ($service, $permission) { return $service->can($permission, $input['id'] ?? 0); },
                'execute_callback' => static function ($input) use ($service, $method) { return $service->{$method}($input ?? []); },
                'meta' => ['annotations' => array_combine(['readonly', 'destructive', 'idempotent'], $operation['annotations'])],
            ];
        }
        return $definitions;
    }

    private function object_schema($properties, $required = [])
    {
        return ['type' => 'object', 'properties' => $properties, 'required' => $required, 'additionalProperties' => false];
    }
}
