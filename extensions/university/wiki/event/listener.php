<?php

namespace university\wiki\event;

use Symfony\Component\EventDispatcher\EventSubscriberInterface;

class listener implements EventSubscriberInterface
{
    public static function getSubscribedEvents()
    {
        return [
            'core.permissions' => 'add_permissions',
        ];
    }

    public function add_permissions($event)
    {
        $permissions = $event['permissions'];

        $permissions['u_university_wiki_read'] = [
            'lang' => 'ACL_U_UNIVERSITY_WIKI_READ',
            'cat' => 'misc',
        ];

        $permissions['u_university_wiki_create'] = [
            'lang' => 'ACL_U_UNIVERSITY_WIKI_CREATE',
            'cat' => 'misc',
        ];

        $permissions['u_university_wiki_edit'] = [
            'lang' => 'ACL_U_UNIVERSITY_WIKI_EDIT',
            'cat' => 'misc',
        ];

        $permissions['m_university_wiki_manage'] = [
            'lang' => 'ACL_M_UNIVERSITY_WIKI_MANAGE',
            'cat' => 'misc',
        ];

        $event['permissions'] = $permissions;
    }
}