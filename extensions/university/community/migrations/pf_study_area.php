<?php
namespace university\community\migrations;

class pf_study_area extends \phpbb\db\migration\profilefield_base_migration
{
    protected $profilefield_name = 'study_area';
    protected $profilefield_database_type = ['UINT', 1];
    protected $profilefield_data = ['field_name' => 'study_area', 'field_ident' => 'study_area', 'field_type' => 'profilefields.type.dropdown', 'field_length' => '0', 'field_minlen' => '0', 'field_maxlen' => '7', 'field_novalue' => '1', 'field_default_value' => '1', 'field_validation' => '', 'field_required' => 0, 'field_show_novalue' => 0, 'field_show_on_reg' => 1, 'field_show_on_pm' => 0, 'field_show_on_vt' => 0, 'field_show_profile' => 1, 'field_hide' => 0, 'field_no_view' => 0, 'field_active' => 1, 'field_is_contact' => 0, 'field_contact_desc' => '', 'field_contact_url' => ''];
    protected $profilefield_language_data = [['option_id' => 0, 'field_type' => 'profilefields.type.dropdown', 'lang_value' => 'No especificado'], ['option_id' => 1, 'field_type' => 'profilefields.type.dropdown', 'lang_value' => 'Ciencias'], ['option_id' => 2, 'field_type' => 'profilefields.type.dropdown', 'lang_value' => 'Ciencias de la salud'], ['option_id' => 3, 'field_type' => 'profilefields.type.dropdown', 'lang_value' => 'Ciencias sociales'], ['option_id' => 4, 'field_type' => 'profilefields.type.dropdown', 'lang_value' => 'Humanidades'], ['option_id' => 5, 'field_type' => 'profilefields.type.dropdown', 'lang_value' => 'Ingeniería'], ['option_id' => 6, 'field_type' => 'profilefields.type.dropdown', 'lang_value' => 'Otra']];

    public static function depends_on()
    {
        return ['\phpbb\db\migration\data\v310\profilefield_types',
            '\phpbb\db\migration\data\v310\profilefield_contact_field',
            '\phpbb\db\migration\data\v310\profilefield_show_novalue'];
    }

    public function update_data()
    {
        $steps = [['custom', [[$this, 'create_custom_field']]]];
        $steps[] = ['custom', [[$this, 'create_language_entries']]];
        return $steps;
    }
}
