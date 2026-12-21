<?php
/**
 * Controlador JSON para acciones sobre hilos:
 * - POST /aiassistant/summarize/{topic_id}: resumen estructurado con caché por (topic_id, last_post_id).
 * - POST /aiassistant/suggest/{topic_id}: borrador editable de respuesta (nunca publica automáticamente).
 */

namespace university\aiassistant\controller;

use Symfony\Component\HttpFoundation\JsonResponse;
use university\aiassistant\service\ai_client;
use university\aiassistant\service\rate_limiter;

class topic_controller
{
    /** @var \phpbb\db\driver\driver_interface */
    protected $db;

    /** @var \phpbb\user */
    protected $user;

    /** @var \phpbb\auth\auth */
    protected $auth;

    /** @var \phpbb\request\request */
    protected $request;

    /** @var \phpbb\language\language */
    protected $language;

    /** @var \phpbb\cache\driver\driver_interface */
    protected $cache;

    /** @var \phpbb\config\config */
    protected $config;

    /** @var ai_client */
    protected $ai_client;

    /** @var rate_limiter */
    protected $rate_limiter;

    public function __construct(
        \phpbb\db\driver\driver_interface $db,
        \phpbb\user $user,
        \phpbb\auth\auth $auth,
        \phpbb\request\request $request,
        \phpbb\language\language $language,
        \phpbb\cache\driver\driver_interface $cache,
        \phpbb\config\config $config,
        ai_client $ai_client,
        rate_limiter $rate_limiter
    ) {
        $this->db = $db;
        $this->user = $user;
        $this->auth = $auth;
        $this->request = $request;
        $this->language = $language;
        $this->cache = $cache;
        $this->config = $config;
        $this->ai_client = $ai_client;
        $this->rate_limiter = $rate_limiter;
    }

    public function summarize(int $topic_id): JsonResponse
    {
        $guard = $this->guard_request('university_aiassistant_topic');
        if ($guard !== null) {
            return $guard;
        }

        $topic = $this->load_authorized_topic($topic_id, false);
        if (isset($topic['error'])) {
            return new JsonResponse(['ok' => false, 'error' => $topic['error']], $topic['status']);
        }

        $cache_key = '_university_aiassistant_sum_' . $topic_id . '_' . (int) $topic['topic_last_post_id'];
        $cached = $this->cache->get($cache_key);
        if (is_array($cached)) {
            return new JsonResponse([
                'ok' => true,
                'summary' => $cached['summary'],
                'key_points' => $cached['key_points'],
                'provider' => $cached['provider'],
                'cached' => true,
                'auto_publish' => false,
            ]);
        }

        $rl = $this->rate_limiter->consume((int) $this->user->data['user_id']);
        if (!$rl['allowed']) {
            return new JsonResponse([
                'ok' => false,
                'error' => $this->language->lang('UNIVERSITY_AIASSISTANT_RATE_LIMIT', $rl['limit']),
            ], 429);
        }

        $posts = $this->load_topic_posts($topic_id, 25, 3400);
        if (empty($posts)) {
            return new JsonResponse([
                'ok' => false,
                'error' => $this->language->lang('UNIVERSITY_AIASSISTANT_NO_POSTS'),
            ], 422);
        }

        $locale = (strpos((string) $this->user->lang_name, 'es') === 0) ? 'es' : 'en';
        $result = $this->ai_client->summarize((string) $topic['topic_title'], $posts, $locale);
        if (!$result['ok']) {
            return new JsonResponse([
                'ok' => false,
                'error' => $result['error_message'],
                'error_code' => $result['error_code'],
            ], $result['http_code'] >= 400 ? $result['http_code'] : 503);
        }

        $payload = [
            'summary' => (string) ($result['data']['summary'] ?? ''),
            'key_points' => is_array($result['data']['key_points'] ?? null) ? $result['data']['key_points'] : [],
            'provider' => (string) ($result['data']['provider'] ?? ''),
        ];

        $ttl = max(60, (int) ($this->config['university_aiassistant_cache_ttl'] ?? 900));
        $this->cache->put($cache_key, $payload, $ttl);

        return new JsonResponse([
            'ok' => true,
            'summary' => $payload['summary'],
            'key_points' => $payload['key_points'],
            'provider' => $payload['provider'],
            'cached' => false,
            'auto_publish' => false,
        ]);
    }

    public function suggest(int $topic_id): JsonResponse
    {
        $guard = $this->guard_request('university_aiassistant_suggest');
        if ($guard !== null) {
            return $guard;
        }

        $topic = $this->load_authorized_topic($topic_id, true);
        if (isset($topic['error'])) {
            return new JsonResponse(['ok' => false, 'error' => $topic['error']], $topic['status']);
        }

        $rl = $this->rate_limiter->consume((int) $this->user->data['user_id']);
        if (!$rl['allowed']) {
            return new JsonResponse([
                'ok' => false,
                'error' => $this->language->lang('UNIVERSITY_AIASSISTANT_RATE_LIMIT', $rl['limit']),
            ], 429);
        }

        $user_goal = trim((string) $this->request->variable('user_goal', '', true));
        $tone = trim((string) $this->request->variable('tone', 'helpful', false));
        $posts = $this->load_topic_posts($topic_id, 15, 3000);
        if (empty($posts)) {
            return new JsonResponse([
                'ok' => false,
                'error' => $this->language->lang('UNIVERSITY_AIASSISTANT_NO_POSTS'),
            ], 422);
        }

        $locale = (strpos((string) $this->user->lang_name, 'es') === 0) ? 'es' : 'en';
        $result = $this->ai_client->suggest(
            (string) $topic['topic_title'],
            $posts,
            $user_goal,
            $tone,
            $locale
        );

        if (!$result['ok']) {
            return new JsonResponse([
                'ok' => false,
                'error' => $result['error_message'],
                'error_code' => $result['error_code'],
            ], $result['http_code'] >= 400 ? $result['http_code'] : 503);
        }

        return new JsonResponse([
            'ok' => true,
            'draft' => (string) ($result['data']['draft'] ?? ''),
            'disclaimer' => (string) ($result['data']['disclaimer'] ?? ''),
            'provider' => (string) ($result['data']['provider'] ?? ''),
            'auto_publish' => false,
        ]);
    }

    private function guard_request(string $form_key): ?JsonResponse
    {
        if (!$this->user->data['is_registered'] || !$this->auth->acl_get('u_university_aiassistant_use')) {
            return new JsonResponse([
                'ok' => false,
                'error' => $this->language->lang('UNIVERSITY_AIASSISTANT_LOGIN_REQUIRED'),
            ], 403);
        }

        if (!check_form_key($form_key)) {
            return new JsonResponse([
                'ok' => false,
                'error' => $this->language->lang('FORM_INVALID'),
            ], 403);
        }

        return null;
    }

    private function load_authorized_topic(int $topic_id, bool $require_reply): array
    {
        if ($topic_id <= 0) {
            return ['error' => 'Hilo inválido.', 'status' => 404];
        }

        $sql = 'SELECT topic_id, forum_id, topic_title, topic_visibility, topic_last_post_id
            FROM ' . TOPICS_TABLE . '
            WHERE topic_id = ' . (int) $topic_id;
        $result = $this->db->sql_query($sql);
        $row = $this->db->sql_fetchrow($result);
        $this->db->sql_freeresult($result);

        if (!$row || (int) $row['topic_visibility'] !== ITEM_APPROVED) {
            return ['error' => 'Hilo no encontrado.', 'status' => 404];
        }

        $forum_id = (int) $row['forum_id'];
        if (!$this->auth->acl_get('f_read', $forum_id)) {
            return ['error' => 'No tienes permisos para acceder a este hilo.', 'status' => 403];
        }

        if ($require_reply && !$this->auth->acl_get('f_reply', $forum_id)) {
            return ['error' => 'No tienes permisos para responder en este foro.', 'status' => 403];
        }

        return $row;
    }

    /**
     * Extrae publicaciones aprobadas del hilo limpiando BBCode/HTML y respetando el presupuesto de caracteres.
     */
    private function load_topic_posts(int $topic_id, int $max_posts, int $max_chars): array
    {
        $sql = 'SELECT post_text, bbcode_uid
            FROM ' . POSTS_TABLE . '
            WHERE topic_id = ' . (int) $topic_id . '
                AND post_visibility = ' . ITEM_APPROVED . '
            ORDER BY post_time ASC';
        $result = $this->db->sql_query_limit($sql, $max_posts);

        $posts = [];
        $used_chars = 0;

        while ($row = $this->db->sql_fetchrow($result)) {
            $text = (string) $row['post_text'];
            strip_bbcode($text, (string) $row['bbcode_uid']);
            $text = html_entity_decode(strip_tags($text), ENT_QUOTES | ENT_HTML5, 'UTF-8');
            $text = trim((string) preg_replace('/\s+/', ' ', $text));
            if ($text === '') {
                continue;
            }

            $remaining = $max_chars - $used_chars;
            if ($remaining <= 40) {
                break;
            }
            if (mb_strlen($text, 'UTF-8') > $remaining) {
                $text = mb_substr($text, 0, $remaining, 'UTF-8');
            }

            $posts[] = [
                'author_role' => 'student',
                'content' => $text,
            ];
            $used_chars += mb_strlen($text, 'UTF-8');
        }
        $this->db->sql_freeresult($result);

        return $posts;
    }
}
