<?php
namespace university\community\migrations;

class pf_university_name extends \phpbb\db\migration\profilefield_base_migration
{
    protected $profilefield_name = 'university_name';
    protected $profilefield_database_type = ['VCHAR', ''];
    protected $profilefield_data = ['field_name' => 'university_name', 'field_ident' => 'university_name', 'field_type' => 'profilefields.type.string', 'field_length' => '35', 'field_minlen' => '0', 'field_maxlen' => '255', 'field_novalue' => '', 'field_default_value' => '', 'field_validation' => '', 'field_required' => 0, 'field_show_novalue' => 0, 'field_show_on_reg' => 1, 'field_show_on_pm' => 0, 'field_show_on_vt' => 0, 'field_show_profile' => 1, 'field_hide' => 0, 'field_no_view' => 0, 'field_active' => 1, 'field_is_contact' => 0, 'field_contact_desc' => '', 'field_contact_url' => ''];
    protected $profilefield_language_data = [];

    public static function depends_on()
    {
        return ['\phpbb\db\migration\data\v310\profilefield_types',
            '\phpbb\db\migration\data\v310\profilefield_contact_field',
            '\phpbb\db\migration\data\v310\profilefield_show_novalue'];
    }

    public function update_data()
    {
        $steps = [['custom', [[$this, 'create_custom_field']]]];
        return $steps;
    }
}
