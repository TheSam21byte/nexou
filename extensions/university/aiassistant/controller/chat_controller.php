<?php
/**
 * Controlador del Asistente Inteligente Universitario (/aiassistant/chat y /aiassistant/chat/send).
 * Requiere sesión autenticada, permiso u_university_aiassistant_use y token CSRF.
 */

namespace university\aiassistant\controller;

use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Response;
use university\aiassistant\service\ai_client;
use university\aiassistant\service\rate_limiter;

class chat_controller
{
    /** @var \phpbb\controller\helper */
    protected $helper;

    /** @var \phpbb\template\template */
    protected $template;

    /** @var \phpbb\language\language */
    protected $language;

    /** @var \phpbb\user */
    protected $user;

    /** @var \phpbb\auth\auth */
    protected $auth;

    /** @var \phpbb\request\request */
    protected $request;

    /** @var ai_client */
    protected $ai_client;

    /** @var rate_limiter */
    protected $rate_limiter;

    public function __construct(
        \phpbb\controller\helper $helper,
        \phpbb\template\template $template,
        \phpbb\language\language $language,
        \phpbb\user $user,
        \phpbb\auth\auth $auth,
        \phpbb\request\request $request,
        ai_client $ai_client,
        rate_limiter $rate_limiter
    ) {
        $this->helper = $helper;
        $this->template = $template;
        $this->language = $language;
        $this->user = $user;
        $this->auth = $auth;
        $this->request = $request;
        $this->ai_client = $ai_client;
        $this->rate_limiter = $rate_limiter;
    }

    public function handle(): Response
    {
        if (!$this->user->data['is_registered'] || !$this->auth->acl_get('u_university_aiassistant_use')) {
            return $this->helper->message(
                'UNIVERSITY_AIASSISTANT_LOGIN_REQUIRED',
                [],
                'INFORMATION',
                403
            );
        }

        $form_key = 'university_aiassistant_chat';
        $prompt_input = '';
        $answer = '';
        $provider = '';
        $error_message = '';
        $remaining = null;

        if ($this->request->is_set_post('submit')) {
            $prompt_input = trim((string) $this->request->variable('ai_message', '', true));

            if (!check_form_key($form_key)) {
                $error_message = $this->language->lang('FORM_INVALID');
            } elseif ($prompt_input === '') {
                $error_message = $this->language->lang('UNIVERSITY_AIASSISTANT_EMPTY_MESSAGE');
            } else {
                $rl = $this->rate_limiter->consume((int) $this->user->data['user_id']);
                $remaining = $rl['remaining'];
                if (!$rl['allowed']) {
                    $error_message = $this->language->lang('UNIVERSITY_AIASSISTANT_RATE_LIMIT', $rl['limit']);
                } else {
                    $result = $this->ai_client->chat($prompt_input, [], 'es');
                    if ($result['ok']) {
                        $answer = (string) ($result['data']['answer'] ?? '');
                        $provider = (string) ($result['data']['provider'] ?? '');
                    } else {
                        $error_message = $result['error_message'];
                    }
                }
            }
        }

        add_form_key($form_key);

        $this->template->assign_vars([
            'S_AIASSISTANT_CHAT_PAGE' => true,
            'U_AIASSISTANT_CHAT_ACTION' => $this->helper->route('university_aiassistant_chat'),
            'U_AIASSISTANT_CHAT_SEND' => $this->helper->route('university_aiassistant_chat_send'),
            'AIASSISTANT_PROMPT_INPUT' => $prompt_input,
            'AIASSISTANT_ANSWER' => $answer,
            'AIASSISTANT_PROVIDER' => $provider,
            'AIASSISTANT_ERROR' => $error_message,
            'AIASSISTANT_REMAINING' => $remaining,
        ]);

        return $this->helper->render(
            '@university_aiassistant/chat_body.html',
            $this->language->lang('UNIVERSITY_AIASSISTANT_CHAT_TITLE')
        );
    }

    /**
     * Endpoint JSON dinámico (AJAX) para conversar sin recargar la página.
     */
    public function send(): JsonResponse
    {
        if (!$this->user->data['is_registered'] || !$this->auth->acl_get('u_university_aiassistant_use')) {
            return new JsonResponse([
                'ok' => false,
                'error' => $this->language->lang('UNIVERSITY_AIASSISTANT_LOGIN_REQUIRED'),
            ], 403);
        }

        if (!check_form_key('university_aiassistant_chat')) {
            return new JsonResponse([
                'ok' => false,
                'error' => $this->language->lang('FORM_INVALID'),
            ], 403);
        }

        $prompt_input = trim((string) $this->request->variable('ai_message', '', true));
        if ($prompt_input === '') {
            return new JsonResponse([
                'ok' => false,
                'error' => $this->language->lang('UNIVERSITY_AIASSISTANT_EMPTY_MESSAGE'),
            ], 422);
        }

        $rl = $this->rate_limiter->consume((int) $this->user->data['user_id']);
        if (!$rl['allowed']) {
            return new JsonResponse([
                'ok' => false,
                'error' => $this->language->lang('UNIVERSITY_AIASSISTANT_RATE_LIMIT', $rl['limit']),
            ], 429);
        }

        $result = $this->ai_client->chat($prompt_input, [], 'es');
        if (!$result['ok']) {
            return new JsonResponse([
                'ok' => false,
                'error' => $result['error_message'],
                'error_code' => $result['error_code'],
            ], $result['http_code'] >= 400 ? $result['http_code'] : 503);
        }

        return new JsonResponse([
            'ok' => true,
            'answer' => (string) ($result['data']['answer'] ?? ''),
            'provider' => (string) ($result['data']['provider'] ?? ''),
            'remaining' => $rl['remaining'],
            'auto_publish' => false,
        ]);
    }
}
