<?php
/**
 * Controlador mínimo de estado para university/aiassistant.
 */

namespace university\aiassistant\controller;

use Symfony\Component\HttpFoundation\Response;
use university\aiassistant\service\ai_client;

class status_controller
{
    /** @var \phpbb\controller\helper */
    protected $helper;

    /** @var \phpbb\template\template */
    protected $template;

    /** @var \phpbb\language\language */
    protected $language;

    /** @var ai_client */
    protected $ai_client;

    public function __construct(
        \phpbb\controller\helper $helper,
        \phpbb\template\template $template,
        \phpbb\language\language $language,
        ai_client $ai_client
    ) {
        $this->helper = $helper;
        $this->template = $template;
        $this->language = $language;
        $this->ai_client = $ai_client;
    }

    public function handle(): Response
    {
        $health = $this->ai_client->check_health();

        $this->template->assign_vars([
            'U_AIASSISTANT_REACHABLE' => $health['reachable'],
            'U_AIASSISTANT_HTTP_CODE' => $health['http_code'],
            'U_AIASSISTANT_STATUS' => $health['status'],
            'U_AIASSISTANT_PROVIDER' => $health['provider'],
        ]);

        return $this->helper->render(
            '@university_aiassistant/status_body.html',
            $this->language->lang('UNIVERSITY_AIASSISTANT_PAGE_TITLE')
        );
    }
}
