<?php
/**
 * Migración v100 de university/wiki:
 * - Crea tablas propias prefijadas: university_wiki_categories, university_wiki_articles, university_wiki_revisions.
 * - Crea permisos ACL independientes de los permisos de foros.
 */

namespace university\wiki\migrations;

class v100_install extends \phpbb\db\migration\migration
{
    public function effectively_installed()
    {
        return $this->db_tools->sql_table_exists($this->table_prefix . 'university_wiki_articles');
    }

    public static function depends_on()
    {
        return ['\phpbb\db\migration\data\v330\v330'];
    }

    public function update_schema()
    {
        return [
            'add_tables' => [
                $this->table_prefix . 'university_wiki_categories' => [
                    'COLUMNS' => [
                        'category_id' => ['UINT', null, 'auto_increment'],
                        'slug' => ['VCHAR:80', ''],
                        'name' => ['VCHAR_UNI:120', ''],
                        'description' => ['TEXT_UNI', ''],
                        'sort_order' => ['UINT', 0],
                    ],
                    'PRIMARY_KEY' => 'category_id',
                    'KEYS' => [
                        'slug_uq' => ['UNIQUE', 'slug'],
                    ],
                ],
                $this->table_prefix . 'university_wiki_articles' => [
                    'COLUMNS' => [
                        'article_id' => ['UINT', null, 'auto_increment'],
                        'category_id' => ['UINT', 0],
                        'slug' => ['VCHAR:120', ''],
                        'title' => ['VCHAR_UNI:200', ''],
                        'summary' => ['VCHAR_UNI:300', ''],
                        'content' => ['MTEXT_UNI', ''],
                        'author_id' => ['UINT', 0],
                        'last_editor_id' => ['UINT', 0],
                        'current_revision' => ['UINT', 1],
                        'created_at' => ['TIMESTAMP', 0],
                        'updated_at' => ['TIMESTAMP', 0],
                    ],
                    'PRIMARY_KEY' => 'article_id',
                    'KEYS' => [
                        'slug_uq' => ['UNIQUE', 'slug'],
                        'cat_idx' => ['INDEX', 'category_id'],
                        'updated_idx' => ['INDEX', 'updated_at'],
                    ],
                ],
                $this->table_prefix . 'university_wiki_revisions' => [
                    'COLUMNS' => [
                        'revision_id' => ['UINT', null, 'auto_increment'],
                        'article_id' => ['UINT', 0],
                        'revision_number' => ['UINT', 1],
                        'title' => ['VCHAR_UNI:200', ''],
                        'summary' => ['VCHAR_UNI:300', ''],
                        'content' => ['MTEXT_UNI', ''],
                        'edit_note' => ['VCHAR_UNI:255', ''],
                        'editor_id' => ['UINT', 0],
                        'created_at' => ['TIMESTAMP', 0],
                    ],
                    'PRIMARY_KEY' => 'revision_id',
                    'KEYS' => [
                        'art_rev_uq' => ['UNIQUE', ['article_id', 'revision_number']],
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
                $this->table_prefix . 'university_wiki_articles',
                $this->table_prefix . 'university_wiki_categories',
            ],
        ];
    }

    public function update_data()
    {
        return [
            ['permission.add', ['u_university_wiki_view', true]],
            ['permission.add', ['u_university_wiki_create', true]],
            ['permission.add', ['u_university_wiki_edit', true]],
            ['permission.add', ['m_university_wiki_manage', true]],

            // Lectura habilitada para invitados y usuarios registrados
            ['permission.permission_set', ['GUESTS', 'u_university_wiki_view', 'group', true]],
            ['permission.permission_set', ['ROLE_USER_STANDARD', 'u_university_wiki_view', 'role', true]],
            ['permission.permission_set', ['ROLE_USER_FULL', 'u_university_wiki_view', 'role', true]],
            ['permission.permission_set', ['ROLE_USER_NEW_MEMBER', 'u_university_wiki_view', 'role', true]],

            // Creación y edición habilitada para usuarios registrados autenticados
            ['permission.permission_set', ['ROLE_USER_STANDARD', 'u_university_wiki_create', 'role', true]],
            ['permission.permission_set', ['ROLE_USER_FULL', 'u_university_wiki_create', 'role', true]],
            ['permission.permission_set', ['ROLE_USER_NEW_MEMBER', 'u_university_wiki_create', 'role', true]],

            ['permission.permission_set', ['ROLE_USER_STANDARD', 'u_university_wiki_edit', 'role', true]],
            ['permission.permission_set', ['ROLE_USER_FULL', 'u_university_wiki_edit', 'role', true]],
            ['permission.permission_set', ['ROLE_USER_NEW_MEMBER', 'u_university_wiki_edit', 'role', true]],

            // Gestión para moderadores globales/administradores
            ['permission.permission_set', ['ROLE_MOD_FULL', 'm_university_wiki_manage', 'role', true]],
            ['permission.permission_set', ['ROLE_ADMIN_FULL', 'm_university_wiki_manage', 'role', true]],
        ];
    }

    public function revert_data()
    {
        return [
            ['permission.remove', ['u_university_wiki_view', true]],
            ['permission.remove', ['u_university_wiki_create', true]],
            ['permission.remove', ['u_university_wiki_edit', true]],
            ['permission.remove', ['m_university_wiki_manage', true]],
        ];
    }
}
