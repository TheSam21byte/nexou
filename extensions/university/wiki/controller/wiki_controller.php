<?php
/**
 * Controlador principal de la Wiki colaborativa de NexoU.
 * Rutas: /wiki, /wiki/new, /wiki/article/{slug}, /edit, /history, /revision/{revision_number}.
 */

namespace university\wiki\controller;

use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\Response;
use university\wiki\service\wiki_manager;

class wiki_controller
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

    /** @var wiki_manager */
    protected $wiki_manager;

    public function __construct(
        \phpbb\controller\helper $helper,
        \phpbb\template\template $template,
        \phpbb\language\language $language,
        \phpbb\user $user,
        \phpbb\auth\auth $auth,
        \phpbb\request\request $request,
        wiki_manager $wiki_manager
    ) {
        $this->helper = $helper;
        $this->template = $template;
        $this->language = $language;
        $this->user = $user;
        $this->auth = $auth;
        $this->request = $request;
        $this->wiki_manager = $wiki_manager;
    }

    public function index(): Response
    {
        if (!$this->auth->acl_get('u_university_wiki_view')) {
            return $this->helper->message('UNIVERSITY_WIKI_NO_VIEW_PERMISSION', [], 'INFORMATION', 403);
        }

        $selected_cat = trim((string) $this->request->variable('category', '', false));
        $search_query = trim((string) $this->request->variable('q', '', true));

        $categories = $this->wiki_manager->list_categories();
        $articles = $this->wiki_manager->list_articles($selected_cat !== '' ? $selected_cat : null, $search_query !== '' ? $search_query : null);

        foreach ($categories as $cat) {
            $this->template->assign_block_vars('wiki_categories', [
                'SLUG' => $cat['slug'],
                'NAME' => $cat['name'],
                'DESCRIPTION' => $cat['description'],
                'ARTICLE_COUNT' => (int) $cat['article_count'],
                'S_ACTIVE' => ($selected_cat === $cat['slug']),
                'U_FILTER' => $this->helper->route('university_wiki_index', ['category' => $cat['slug']]),
            ]);
        }

        foreach ($articles as $art) {
            $this->template->assign_block_vars('wiki_articles', [
                'TITLE' => $art['title'],
                'SUMMARY' => $art['summary'],
                'CATEGORY_NAME' => $art['category_name'] ?: '-',
                'REVISION' => (int) $art['current_revision'],
                'LAST_EDITOR' => $art['last_editor_name'] ?: 'NexoU',
                'UPDATED_AT' => $this->user->format_date((int) $art['updated_at']),
                'U_VIEW' => $this->helper->route('university_wiki_view', ['slug' => $art['slug']]),
            ]);
        }

        $this->template->assign_vars([
            'U_WIKI_INDEX' => $this->helper->route('university_wiki_index'),
            'U_WIKI_CREATE' => $this->helper->route('university_wiki_create'),
            'S_WIKI_CAN_CREATE' => (bool) ($this->user->data['is_registered'] && $this->auth->acl_get('u_university_wiki_create')),
            'WIKI_SEARCH_QUERY' => $search_query,
            'WIKI_SELECTED_CATEGORY' => $selected_cat,
            'WIKI_ARTICLE_TOTAL' => count($articles),
        ]);

        return $this->helper->render(
            '@university_wiki/wiki_index.html',
            $this->language->lang('UNIVERSITY_WIKI_TITLE')
        );
    }

    public function view(string $slug): Response
    {
        if (!$this->auth->acl_get('u_university_wiki_view')) {
            return $this->helper->message('UNIVERSITY_WIKI_NO_VIEW_PERMISSION', [], 'INFORMATION', 403);
        }

        $article = $this->wiki_manager->get_article_by_slug($slug);
        if (!$article) {
            return $this->helper->message('UNIVERSITY_WIKI_NOT_FOUND', [], 'INFORMATION', 404);
        }

        $this->template->assign_vars([
            'WIKI_TITLE' => $article['title'],
            'WIKI_SUMMARY' => $article['summary'],
            'WIKI_CONTENT' => $article['content'],
            'WIKI_CATEGORY_NAME' => $article['category_name'] ?: '-',
            'WIKI_AUTHOR' => $article['author_name'] ?: 'NexoU',
            'WIKI_LAST_EDITOR' => $article['last_editor_name'] ?: 'NexoU',
            'WIKI_REVISION' => (int) $article['current_revision'],
            'WIKI_CREATED_AT' => $this->user->format_date((int) $article['created_at']),
            'WIKI_UPDATED_AT' => $this->user->format_date((int) $article['updated_at']),
            'S_WIKI_CAN_EDIT' => (bool) ($this->user->data['is_registered'] && $this->auth->acl_get('u_university_wiki_edit')),
            'U_WIKI_INDEX' => $this->helper->route('university_wiki_index'),
            'U_WIKI_CATEGORY' => $article['category_slug']
                ? $this->helper->route('university_wiki_index', ['category' => $article['category_slug']])
                : $this->helper->route('university_wiki_index'),
            'U_WIKI_EDIT' => $this->helper->route('university_wiki_edit', ['slug' => $article['slug']]),
            'U_WIKI_HISTORY' => $this->helper->route('university_wiki_history', ['slug' => $article['slug']]),
        ]);

        return $this->helper->render(
            '@university_wiki/wiki_view.html',
            $article['title']
        );
    }

    public function create(): Response
    {
        if (!$this->user->data['is_registered'] || !$this->auth->acl_get('u_university_wiki_create')) {
            return $this->helper->message('UNIVERSITY_WIKI_NO_CREATE_PERMISSION', [], 'INFORMATION', 403);
        }

        $categories = $this->wiki_manager->list_categories();
        $form_key = 'university_wiki_create';
        $error = '';
        $title = '';
        $summary = '';
        $content = '';
        $category_id = !empty($categories) ? (int) $categories[0]['category_id'] : 0;

        if ($this->request->is_set_post('submit')) {
            $title = trim((string) $this->request->variable('wiki_title', '', true));
            $summary = trim((string) $this->request->variable('wiki_summary', '', true));
            $content = trim((string) $this->request->variable('wiki_content', '', true));
            $category_id = (int) $this->request->variable('wiki_category_id', 0);

            if (!check_form_key($form_key)) {
                $error = $this->language->lang('FORM_INVALID');
            } elseif (mb_strlen($title, 'UTF-8') < 4 || mb_strlen($title, 'UTF-8') > 200) {
                $error = $this->language->lang('UNIVERSITY_WIKI_ERR_TITLE');
            } elseif (mb_strlen($content, 'UTF-8') < 20) {
                $error = $this->language->lang('UNIVERSITY_WIKI_ERR_CONTENT');
            } elseif ($category_id <= 0 || $this->wiki_manager->get_category_by_id($category_id) === null) {
                $error = $this->language->lang('UNIVERSITY_WIKI_ERR_CATEGORY');
            } else {
                $created = $this->wiki_manager->create_article(
                    $category_id,
                    $title,
                    mb_substr($summary, 0, 300, 'UTF-8'),
                    $content,
                    (int) $this->user->data['user_id']
                );
                return new RedirectResponse(
                    $this->helper->route('university_wiki_view', ['slug' => $created['slug']])
                );
            }
        }

        add_form_key($form_key);
        foreach ($categories as $cat) {
            $this->template->assign_block_vars('wiki_categories', [
                'ID' => (int) $cat['category_id'],
                'NAME' => $cat['name'],
                'S_SELECTED' => ((int) $cat['category_id'] === $category_id),
            ]);
        }

        $this->template->assign_vars([
            'S_WIKI_EDIT_MODE' => false,
            'WIKI_FORM_TITLE' => $this->language->lang('UNIVERSITY_WIKI_CREATE_TITLE'),
            'WIKI_ERROR' => $error,
            'WIKI_TITLE' => $title,
            'WIKI_SUMMARY' => $summary,
            'WIKI_CONTENT' => $content,
            'WIKI_EDIT_NOTE' => '',
            'U_WIKI_ACTION' => $this->helper->route('university_wiki_create'),
            'U_WIKI_CANCEL' => $this->helper->route('university_wiki_index'),
        ]);

        return $this->helper->render(
            '@university_wiki/wiki_form.html',
            $this->language->lang('UNIVERSITY_WIKI_CREATE_TITLE')
        );
    }

    public function edit(string $slug): Response
    {
        if (!$this->user->data['is_registered'] || !$this->auth->acl_get('u_university_wiki_edit')) {
            return $this->helper->message('UNIVERSITY_WIKI_NO_EDIT_PERMISSION', [], 'INFORMATION', 403);
        }

        $article = $this->wiki_manager->get_article_by_slug($slug);
        if (!$article) {
            return $this->helper->message('UNIVERSITY_WIKI_NOT_FOUND', [], 'INFORMATION', 404);
        }

        $categories = $this->wiki_manager->list_categories();
        $form_key = 'university_wiki_edit';
        $error = '';
        $title = (string) $article['title'];
        $summary = (string) $article['summary'];
        $content = (string) $article['content'];
        $category_id = (int) $article['category_id'];
        $edit_note = '';

        if ($this->request->is_set_post('submit')) {
            $title = trim((string) $this->request->variable('wiki_title', '', true));
            $summary = trim((string) $this->request->variable('wiki_summary', '', true));
            $content = trim((string) $this->request->variable('wiki_content', '', true));
            $category_id = (int) $this->request->variable('wiki_category_id', 0);
            $edit_note = trim((string) $this->request->variable('wiki_edit_note', '', true));

            if (!check_form_key($form_key)) {
                $error = $this->language->lang('FORM_INVALID');
            } elseif (mb_strlen($title, 'UTF-8') < 4 || mb_strlen($title, 'UTF-8') > 200) {
                $error = $this->language->lang('UNIVERSITY_WIKI_ERR_TITLE');
            } elseif (mb_strlen($content, 'UTF-8') < 20) {
                $error = $this->language->lang('UNIVERSITY_WIKI_ERR_CONTENT');
            } elseif ($category_id <= 0 || $this->wiki_manager->get_category_by_id($category_id) === null) {
                $error = $this->language->lang('UNIVERSITY_WIKI_ERR_CATEGORY');
            } else {
                $this->wiki_manager->update_article(
                    $slug,
                    $category_id,
                    $title,
                    mb_substr($summary, 0, 300, 'UTF-8'),
                    $content,
                    (int) $this->user->data['user_id'],
                    mb_substr($edit_note, 0, 255, 'UTF-8')
                );
                return new RedirectResponse(
                    $this->helper->route('university_wiki_view', ['slug' => $slug])
                );
            }
        }

        add_form_key($form_key);
        foreach ($categories as $cat) {
            $this->template->assign_block_vars('wiki_categories', [
                'ID' => (int) $cat['category_id'],
                'NAME' => $cat['name'],
                'S_SELECTED' => ((int) $cat['category_id'] === $category_id),
            ]);
        }

        $this->template->assign_vars([
            'S_WIKI_EDIT_MODE' => true,
            'WIKI_FORM_TITLE' => $this->language->lang('UNIVERSITY_WIKI_EDIT_TITLE'),
            'WIKI_ERROR' => $error,
            'WIKI_TITLE' => $title,
            'WIKI_SUMMARY' => $summary,
            'WIKI_CONTENT' => $content,
            'WIKI_EDIT_NOTE' => $edit_note,
            'U_WIKI_ACTION' => $this->helper->route('university_wiki_edit', ['slug' => $slug]),
            'U_WIKI_CANCEL' => $this->helper->route('university_wiki_view', ['slug' => $slug]),
        ]);

        return $this->helper->render(
            '@university_wiki/wiki_form.html',
            $this->language->lang('UNIVERSITY_WIKI_EDIT_TITLE')
        );
    }

    public function history(string $slug): Response
    {
        if (!$this->auth->acl_get('u_university_wiki_view')) {
            return $this->helper->message('UNIVERSITY_WIKI_NO_VIEW_PERMISSION', [], 'INFORMATION', 403);
        }

        $article = $this->wiki_manager->get_article_by_slug($slug);
        if (!$article) {
            return $this->helper->message('UNIVERSITY_WIKI_NOT_FOUND', [], 'INFORMATION', 404);
        }

        $revisions = $this->wiki_manager->list_revisions((int) $article['article_id']);
        foreach ($revisions as $rev) {
            $this->template->assign_block_vars('wiki_revisions', [
                'NUMBER' => (int) $rev['revision_number'],
                'TITLE' => $rev['title'],
                'EDIT_NOTE' => $rev['edit_note'] ?: '-',
                'EDITOR' => $rev['editor_name'] ?: 'NexoU',
                'CREATED_AT' => $this->user->format_date((int) $rev['created_at']),
                'S_CURRENT' => ((int) $rev['revision_number'] === (int) $article['current_revision']),
                'U_VIEW_REV' => $this->helper->route('university_wiki_revision', [
                    'slug' => $slug,
                    'revision_number' => (int) $rev['revision_number'],
                ]),
            ]);
        }

        $this->template->assign_vars([
            'WIKI_TITLE' => $article['title'],
            'U_WIKI_ARTICLE' => $this->helper->route('university_wiki_view', ['slug' => $slug]),
            'U_WIKI_INDEX' => $this->helper->route('university_wiki_index'),
        ]);

        return $this->helper->render(
            '@university_wiki/wiki_history.html',
            $this->language->lang('UNIVERSITY_WIKI_HISTORY_TITLE')
        );
    }

    public function revision(string $slug, int $revision_number): Response
    {
        if (!$this->auth->acl_get('u_university_wiki_view')) {
            return $this->helper->message('UNIVERSITY_WIKI_NO_VIEW_PERMISSION', [], 'INFORMATION', 403);
        }

        $article = $this->wiki_manager->get_article_by_slug($slug);
        if (!$article) {
            return $this->helper->message('UNIVERSITY_WIKI_NOT_FOUND', [], 'INFORMATION', 404);
        }

        $rev = $this->wiki_manager->get_revision((int) $article['article_id'], $revision_number);
        if (!$rev) {
            return $this->helper->message('UNIVERSITY_WIKI_NOT_FOUND', [], 'INFORMATION', 404);
        }

        $this->template->assign_vars([
            'WIKI_TITLE' => $rev['title'],
            'WIKI_SUMMARY' => $rev['summary'],
            'WIKI_CONTENT' => $rev['content'],
            'WIKI_REVISION' => (int) $rev['revision_number'],
            'WIKI_EDIT_NOTE' => $rev['edit_note'] ?: '-',
            'WIKI_EDITOR' => $rev['editor_name'] ?: 'NexoU',
            'WIKI_CREATED_AT' => $this->user->format_date((int) $rev['created_at']),
            'U_WIKI_ARTICLE' => $this->helper->route('university_wiki_view', ['slug' => $slug]),
            'U_WIKI_HISTORY' => $this->helper->route('university_wiki_history', ['slug' => $slug]),
        ]);

        return $this->helper->render(
            '@university_wiki/wiki_revision.html',
            $rev['title'] . ' (v' . (int) $rev['revision_number'] . ')'
        );
    }
}
