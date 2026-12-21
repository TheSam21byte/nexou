<?php
namespace university\community\migrations;

class pf_university_region extends \phpbb\db\migration\profilefield_base_migration
{
    protected $profilefield_name = 'university_region';
    protected $profilefield_database_type = ['UINT', 1];
    protected $profilefield_data = ['field_name' => 'university_region', 'field_ident' => 'university_region', 'field_type' => 'profilefields.type.dropdown', 'field_length' => '0', 'field_minlen' => '0', 'field_maxlen' => '26', 'field_novalue' => '1', 'field_default_value' => '1', 'field_validation' => '', 'field_required' => 0, 'field_show_novalue' => 0, 'field_show_on_reg' => 1, 'field_show_on_pm' => 0, 'field_show_on_vt' => 0, 'field_show_profile' => 1, 'field_hide' => 0, 'field_no_view' => 0, 'field_active' => 1, 'field_is_contact' => 0, 'field_contact_desc' => '', 'field_contact_url' => ''];
    protected $profilefield_language_data = [['option_id' => 0, 'field_type' => 'profilefields.type.dropdown', 'lang_value' => 'No especificado'], ['option_id' => 1, 'field_type' => 'profilefields.type.dropdown', 'lang_value' => 'Amazonas'], ['option_id' => 2, 'field_type' => 'profilefields.type.dropdown', 'lang_value' => 'Áncash'], ['option_id' => 3, 'field_type' => 'profilefields.type.dropdown', 'lang_value' => 'Apurímac'], ['option_id' => 4, 'field_type' => 'profilefields.type.dropdown', 'lang_value' => 'Arequipa'], ['option_id' => 5, 'field_type' => 'profilefields.type.dropdown', 'lang_value' => 'Ayacucho'], ['option_id' => 6, 'field_type' => 'profilefields.type.dropdown', 'lang_value' => 'Cajamarca'], ['option_id' => 7, 'field_type' => 'profilefields.type.dropdown', 'lang_value' => 'Callao'], ['option_id' => 8, 'field_type' => 'profilefields.type.dropdown', 'lang_value' => 'Cusco'], ['option_id' => 9, 'field_type' => 'profilefields.type.dropdown', 'lang_value' => 'Huancavelica'], ['option_id' => 10, 'field_type' => 'profilefields.type.dropdown', 'lang_value' => 'Huánuco'], ['option_id' => 11, 'field_type' => 'profilefields.type.dropdown', 'lang_value' => 'Ica'], ['option_id' => 12, 'field_type' => 'profilefields.type.dropdown', 'lang_value' => 'Junín'], ['option_id' => 13, 'field_type' => 'profilefields.type.dropdown', 'lang_value' => 'La Libertad'], ['option_id' => 14, 'field_type' => 'profilefields.type.dropdown', 'lang_value' => 'Lambayeque'], ['option_id' => 15, 'field_type' => 'profilefields.type.dropdown', 'lang_value' => 'Lima'], ['option_id' => 16, 'field_type' => 'profilefields.type.dropdown', 'lang_value' => 'Loreto'], ['option_id' => 17, 'field_type' => 'profilefields.type.dropdown', 'lang_value' => 'Madre de Dios'], ['option_id' => 18, 'field_type' => 'profilefields.type.dropdown', 'lang_value' => 'Moquegua'], ['option_id' => 19, 'field_type' => 'profilefields.type.dropdown', 'lang_value' => 'Pasco'], ['option_id' => 20, 'field_type' => 'profilefields.type.dropdown', 'lang_value' => 'Piura'], ['option_id' => 21, 'field_type' => 'profilefields.type.dropdown', 'lang_value' => 'Puno'], ['option_id' => 22, 'field_type' => 'profilefields.type.dropdown', 'lang_value' => 'San Martín'], ['option_id' => 23, 'field_type' => 'profilefields.type.dropdown', 'lang_value' => 'Tacna'], ['option_id' => 24, 'field_type' => 'profilefields.type.dropdown', 'lang_value' => 'Tumbes'], ['option_id' => 25, 'field_type' => 'profilefields.type.dropdown', 'lang_value' => 'Ucayali']];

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
