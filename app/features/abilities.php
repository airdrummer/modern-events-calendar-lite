<?php
/** no direct access **/
defined('MECEXEC') or die();

class MEC_feature_abilities extends MEC_base
{
    public function init()
    {
        if (!function_exists('wp_register_ability') || !function_exists('wp_register_ability_category')) return;

        add_action('wp_abilities_api_categories_init', [$this, 'register_category']);
        add_action('wp_abilities_api_init', [$this, 'register_abilities']);
    }

    public function register_category()
    {
        wp_register_ability_category('mec', [
            'label' => __('Modern Events Calendar', 'modern-events-calendar-lite'),
            'description' => __('Read and manage Modern Events Calendar data.', 'modern-events-calendar-lite'),
        ]);
    }

    public function register_abilities()
    {
        $modules = [MEC::getInstance('app.features.abilities.categories', 'MEC_abilities_categories')];
        foreach ($modules as $module)
        {
            foreach ($module->get_definitions() as $name => $definition)
            {
                $definition['category'] = 'mec';
                $definition['meta'] = array_merge([
                    'public' => true,
                    'show_in_rest' => true,
                ], $definition['meta'] ?? []);
                $definition['meta']['mcp'] = array_merge(['public' => true, 'type' => 'tool'], $definition['meta']['mcp'] ?? []);
                wp_register_ability($name, $definition);
            }
        }
    }
}
