<?php
/**
 * Listener de eventos nativos de phpBB para university/wiki.
 */

namespace university\wiki\event;

use Symfony\Component\EventDispatcher\EventSubscriberInterface;

class main_listener implements EventSubscriberInterface
{
    /** @var \phpbb\controller\helper */
    protected $helper;

    /** @var \phpbb\template\template */
    protected $template;

    /** @var \phpbb\auth\auth */
    protected $auth;

    public function __construct(
        \phpbb\controller\helper $helper,
        \phpbb\template\template $template,
        \phpbb\auth\auth $auth
    ) {
        $this->helper = $helper;
        $this->template = $template;
        $this->auth = $auth;
    }

    public static function getSubscribedEvents(): array
    {
        return [
            'core.user_setup' => 'load_language',
            'core.permissions' => 'register_permissions',
            'core.page_header' => 'assign_global_vars',
        ];
    }

    public function load_language($event): void
    {
        $lang_set_ext = $event['lang_set_ext'];
        $lang_set_ext[] = [
            'ext_name' => 'university/wiki',
            'lang_set' => 'common',
        ];
        $event['lang_set_ext'] = $lang_set_ext;
    }

    public function register_permissions($event): void
    {
        $permissions = $event['permissions'];
        $permissions['u_university_wiki_view'] = ['lang' => 'ACL_U_UNIVERSITY_WIKI_VIEW', 'cat' => 'misc'];
        $permissions['u_university_wiki_create'] = ['lang' => 'ACL_U_UNIVERSITY_WIKI_CREATE', 'cat' => 'misc'];
        $permissions['u_university_wiki_edit'] = ['lang' => 'ACL_U_UNIVERSITY_WIKI_EDIT', 'cat' => 'misc'];
        $permissions['m_university_wiki_manage'] = ['lang' => 'ACL_M_UNIVERSITY_WIKI_MANAGE', 'cat' => 'misc'];
        $event['permissions'] = $permissions;
    }

    public function assign_global_vars(): void
    {
        $this->template->assign_vars([
            'S_WIKI_CAN_VIEW' => (bool) $this->auth->acl_get('u_university_wiki_view'),
            'U_WIKI_INDEX' => $this->helper->route('university_wiki_index'),
        ]);
    }
}
