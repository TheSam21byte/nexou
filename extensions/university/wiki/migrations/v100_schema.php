<?php

namespace university\wiki\migrations;

class v100_schema extends \phpbb\db\migration\migration
{
    public static function depends_on()
    {
        return [
            '\phpbb\db\migration\data\v330\v330',
        ];
    }

    public function update_schema()
    {
        return [
            'add_tables' => [

                // Tabla de categorias
                $this->table_prefix . 'university_wiki_categories' => [
                    'COLUMNS' => [
                        'category_id' => ['UINT', null, 'auto_increment'],
                        'category_name' => ['VCHAR_UNI:100', ''],
                        'category_description' => ['TEXT_UNI', ''],
                    ],
                    'PRIMARY_KEY' => 'category_id',
                    'KEYS' => [
                        'category_name' => ['UNIQUE', 'category_name'],
                    ],
                ],

                // Tabla de articulos
                $this->table_prefix . 'university_wiki_pages' => [
                    'COLUMNS' => [
                        'page_id' => ['UINT', null, 'auto_increment'],
                        'category_id' => ['UINT', 0],
                        'page_title' => ['VCHAR_UNI:255', ''],
                        'page_content' => ['MTEXT_UNI', ''],
                        'page_author_id' => ['UINT', 0],
                        'page_created_at' => ['TIMESTAMP', 0],
                        'page_updated_at' => ['TIMESTAMP', 0],
                        'page_version' => ['UINT', 1],
                    ],
                    'PRIMARY_KEY' => 'page_id',
                    'KEYS' => [
                        'category_id' => ['INDEX', 'category_id'],
                        'author_id' => ['INDEX', 'page_author_id'],
                    ],
                ],

                // Tabla de historial de revisiones
                $this->table_prefix . 'university_wiki_revisions' => [
                    'COLUMNS' => [
                        'revision_id' => ['UINT', null, 'auto_increment'],
                        'page_id' => ['UINT', 0],
                        'category_id' => ['UINT', 0],
                        'revision_title' => ['VCHAR_UNI:255', ''],
                        'revision_content' => ['MTEXT_UNI', ''],
                        'revision_editor_id' => ['UINT', 0],
                        'revision_number' => ['UINT', 1],
                        'revision_created_at' => ['TIMESTAMP', 0],
                    ],
                    'PRIMARY_KEY' => 'revision_id',
                    'KEYS' => [
                        'page_revision' => [
                            'UNIQUE',
                            ['page_id', 'revision_number']
                        ],
                    ],
                ],
            ],
        ];
    }

    public function revert_schema()
    {
        return [
            'drop_tables' => [
                $this->table_prefix . 'university_wiki_revisions',
                $this->table_prefix . 'university_wiki_pages',
                $this->table_prefix . 'university_wiki_categories',
            ],
        ];
    }
}