<?php
namespace university\community\migrations;

class v100_install extends \phpbb\db\migration\migration
{
    public function update_schema()
    {
        return ['add_tables' => [
            $this->table_prefix . 'nexou_community_map' => [
                'COLUMNS' => [
                    'kind' => ['VCHAR:16', ''],
                    'slug' => ['VCHAR:80', ''],
                    'entity_id' => ['UINT', 0],
                ],
                'PRIMARY_KEY' => ['kind', 'slug'],
            ],
        ]];
    }

    public function revert_schema()
    {
        return ['drop_tables' => [$this->table_prefix . 'nexou_community_map']];
    }
}
