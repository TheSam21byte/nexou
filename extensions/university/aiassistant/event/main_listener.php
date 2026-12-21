<?php
/**
 * Listener de eventos nativos de phpBB para university/aiassistant.
 * Inyecta únicamente enlaces y paneles propios de la extensión sin editar el tema compartido.
 */

namespace university\aiassistant\event;

use Symfony\Component\EventDispatcher\EventSubscriberInterface;

class main_listener implements EventSubscriberInterface
{
    /** @var \phpbb\controller\helper */
    protected $helper;

    /** @var \phpbb\template\template */
    protected $template;

    /** @var \phpbb\user */
    protected $user;

    /** @var \phpbb\auth\auth */
    protected $auth;

    public function __construct(
        \phpbb\controller\helper $helper,
        \phpbb\template\template $template,
        \phpbb\user $user,
        \phpbb\auth\auth $auth
    ) {
        $this->helper = $helper;
        $this->template = $template;
        $this->user = $user;
        $this->auth = $auth;
    }

    public static function getSubscribedEvents(): array
    {
        return [
            'core.user_setup' => 'load_language_on_setup',
            'core.permissions' => 'register_permissions',
            'core.page_header' => 'assign_global_vars',
            'core.viewtopic_modify_page_title' => 'assign_viewtopic_vars',
            'core.posting_modify_template_vars' => 'assign_posting_vars',
        ];
    }

    public function load_language_on_setup($event): void
    {
        $lang_set_ext = $event['lang_set_ext'];
        $lang_set_ext[] = [
            'ext_name' => 'university/aiassistant',
            'lang_set' => 'common',
        ];
        $event['lang_set_ext'] = $lang_set_ext;
    }

    public function register_permissions($event): void
    {
        $permissions = $event['permissions'];
        $permissions['u_university_aiassistant_use'] = [
            'lang' => 'ACL_U_UNIVERSITY_AIASSISTANT_USE',
            'cat' => 'misc',
        ];
        $event['permissions'] = $permissions;
    }

    public function assign_global_vars(): void
    {
        $can_use = (bool) ($this->user->data['is_registered'] && $this->auth->acl_get('u_university_aiassistant_use'));

        $this->template->assign_vars([
            'S_AIASSISTANT_CAN_USE' => $can_use,
            'U_AIASSISTANT_CHAT' => $this->helper->route('university_aiassistant_chat'),
            'U_AIASSISTANT_STATUS' => $this->helper->route('university_aiassistant_status'),
        ]);
    }

    public function assign_viewtopic_vars($event): void
    {
        if (!$this->user->data['is_registered'] || !$this->auth->acl_get('u_university_aiassistant_use')) {
            return;
        }

        $topic_data = $event['topic_data'] ?? [];
        $topic_id = (int) ($topic_data['topic_id'] ?? 0);
        if ($topic_id <= 0) {
            return;
        }

        $token_data = $this->build_csrf_pair('university_aiassistant_topic');

        $this->template->assign_vars([
            'S_AIASSISTANT_SHOW_SUMMARIZE' => true,
            'U_AIASSISTANT_SUMMARIZE' => $this->helper->route('university_aiassistant_summarize', ['topic_id' => $topic_id]),
            'AIASSISTANT_CREATION_TIME' => $token_data['creation_time'],
            'AIASSISTANT_FORM_TOKEN' => $token_data['form_token'],
        ]);
    }

    public function assign_posting_vars($event): void
    {
        if (!$this->user->data['is_registered'] || !$this->auth->acl_get('u_university_aiassistant_use')) {
            return;
        }

        $mode = (string) ($event['mode'] ?? '');
        $topic_id = (int) ($event['topic_id'] ?? 0);
        if ($mode !== 'reply' || $topic_id <= 0) {
            return;
        }

        $token_data = $this->build_csrf_pair('university_aiassistant_suggest');

        $this->template->assign_vars([
            'S_AIASSISTANT_SHOW_SUGGEST' => true,
            'U_AIASSISTANT_SUGGEST' => $this->helper->route('university_aiassistant_suggest', ['topic_id' => $topic_id]),
            'AIASSISTANT_CREATION_TIME' => $token_data['creation_time'],
            'AIASSISTANT_FORM_TOKEN' => $token_data['form_token'],
        ]);
    }

    /**
     * Genera par CSRF compatible con check_form_key() sin sobrescribir {S_FORM_TOKEN} del formulario principal.
     *
     * @return array{creation_time: int, form_token: string}
     */
    private function build_csrf_pair(string $form_key): array
    {
        $now = time();
        $token_sid = ($this->user->data['user_id'] == ANONYMOUS && !empty($this->user->session_id))
            ? $this->user->session_id
            : '';
        $token = hash_hmac(
            'sha256',
            (string) $now . '|' . $form_key . '|' . $token_sid,
            (string) $this->user->data['user_form_salt']
        );

        return [
            'creation_time' => $now,
            'form_token' => $token,
        ];
    }
}
