<?php

namespace university\wiki\migrations;

class v101_permissions extends \phpbb\db\migration\migration
{
    public static function depends_on()
    {
        return [
            '\university\wiki\migrations\v100_schema',
        ];
    }

    public function update_data()
    {
        return [
            // Permisos propios de la Wiki
            ['permission.add', ['u_university_wiki_read']],
            ['permission.add', ['u_university_wiki_create']],
            ['permission.add', ['u_university_wiki_edit']],
            ['permission.add', ['m_university_wiki_manage']],

            // Invitados
            ['permission.permission_set',
                ['GUESTS', 'u_university_wiki_read', 'group']],

            // Usuarios registrados
            ['permission.permission_set',
                ['REGISTERED', 'u_university_wiki_read', 'group']],

            ['permission.permission_set',
                ['REGISTERED', 'u_university_wiki_create', 'group']],

            ['permission.permission_set',
                ['REGISTERED', 'u_university_wiki_edit', 'group']],

            // Administradores
            ['permission.permission_set',
                ['ADMINISTRATORS', 'u_university_wiki_read', 'group']],

            ['permission.permission_set',
                ['ADMINISTRATORS', 'u_university_wiki_create', 'group']],

            ['permission.permission_set',
                ['ADMINISTRATORS', 'u_university_wiki_edit', 'group']],

            ['permission.permission_set',
                ['ADMINISTRATORS', 'm_university_wiki_manage', 'group']],
        ];
    }
}