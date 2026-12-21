<?php

namespace university\wiki\controller;

use phpbb\exception\http_exception;
use phpbb\request\request_interface;
use Symfony\Component\HttpFoundation\RedirectResponse;

class wiki_controller
{
    public function __construct(
        private \phpbb\controller\helper $helper,
        private \phpbb\template\template $template,
        private \phpbb\auth\auth $auth,
        private \phpbb\language\language $language,
        private \university\wiki\service\wiki_repository $repository,
        private request_interface $request,
        private \phpbb\user $user
    ) {
    }

    private function load_language()
    {
        $this->language->add_lang('wiki', 'university/wiki');
        $this->language->add_lang('articles', 'university/wiki');
    }

    private function require_read()
    {
        if (!$this->auth->acl_get('u_university_wiki_read'))
        {
            throw new http_exception(403, 'NOT_AUTHORISED');
        }
    }

private function can_create(): bool
{
    return !empty($this->user->data['is_registered'])
        && $this->auth->acl_get('u_university_wiki_create');
}

private function can_edit(): bool
{
    return !empty($this->user->data['is_registered'])
        && $this->auth->acl_get('u_university_wiki_edit');
}

    public function index()
{
    $this->load_language();
    $this->require_read();

    $query = trim(htmlspecialchars_decode(
        $this->request->variable(
            'q', '', true, request_interface::GET
        ),
        ENT_COMPAT
    ));

    $category_id = max(0, $this->request->variable(
        'category_id', 0, false, request_interface::GET
    ));

    $offset = max(0, min(100000, $this->request->variable(
        'start', 0, false, request_interface::GET
    )));

    $offset = intdiv($offset, 20) * 20;

    if (utf8_strlen($query) > 100)
    {
        throw new http_exception(
            400,
            'UNIVERSITY_WIKI_SEARCH_INVALID'
        );
    }

    $is_search = $query !== ''
        || $category_id > 0
        || $this->request->variable(
            'search', 0, false, request_interface::GET
        ) === 1;

    $categories = $this->repository->get_categories() ?: [];

    // Verificar categoria seleccionada
    $valid_category = $category_id === 0;

    foreach ($categories as $category)
    {
        if ((int) $category['category_id'] === $category_id)
        {
            $valid_category = true;
        }

        $this->template->assign_block_vars(
            'wiki_categories',
            [
                'ID' => (int) $category['category_id'],

                'NAME' => $category['category_name'],

                'DESCRIPTION' =>
                    $category['category_description'],

                'SELECTED' =>
                    (int) $category['category_id'] === $category_id,

                'U_FILTER' => $this->helper->route(
                    'university_wiki_index',
                    [
                        'search' => 1,
                        'q' => $query,
                        'category_id' => (int) $category['category_id'],
                    ],
                    false
                ),
            ]
        );
    }

    if (!$valid_category)
    {
        throw new http_exception(
            404,
            'UNIVERSITY_WIKI_CATEGORY_NOT_FOUND'
        );
    }

    $has_more = false;

    if ($is_search)
    {
        $pages = $this->repository->search_pages(
            $query,
            $category_id,
            $offset
        );

        $has_more = count($pages) > 20;

        if ($has_more)
        {
            array_pop($pages);
        }
    }
    else
    {
        $pages = $this->repository->get_recent_pages() ?: [];
    }

    foreach ($pages as $page)
    {
        $this->template->assign_block_vars(
            'wiki_pages',
            [
                'TITLE' => $page['page_title'],

                'CATEGORY' => $page['category_name'] ?? '',

                'U_VIEW' => $this->helper->route(
                    'university_wiki_view',
                    ['id' => (int) $page['page_id']],
                    false
                ),
            ]
        );
    }

    $this->template->assign_vars([

        'S_WIKI_CAN_CREATE' => $this->can_create(),

        'S_WIKI_CAN_MANAGE' => $this->can_manage(),

        'S_WIKI_SEARCH_ACTIVE' => $is_search,

        'WIKI_SEARCH_QUERY' => $query,

        'WIKI_SEARCH_CATEGORY' => $category_id,

        'U_WIKI_CREATE' => $this->helper->route(
            'university_wiki_create',
            [],
            false
        ),

        'U_WIKI_CATEGORIES' => $this->helper->route(
            'university_wiki_categories',
            [],
            false
        ),

        'U_WIKI_SEARCH' => $this->helper->route(
            'university_wiki_index',
            [],
            false
        ),

        'U_WIKI_PREVIOUS' => $is_search && $offset > 0
            ? $this->helper->route(
                'university_wiki_index',
                [
                    'search' => 1,
                    'q' => $query,
                    'category_id' => $category_id,
                    'start' => max(0, $offset - 20),
                ],
                false
            )
            : '',

        'U_WIKI_NEXT' => $has_more && $offset < 100000
            ? $this->helper->route(
                'university_wiki_index',
                [
                    'search' => 1,
                    'q' => $query,
                    'category_id' => $category_id,
                    'start' => $offset + 20,
                ],
                false
            )
            : '',
    ]);

    return $this->helper->render(
        'university_wiki_index.html',
        $this->language->lang('UNIVERSITY_WIKI_TITLE')
    );
}

    public function create()
    {
        $this->load_language();
        $this->require_read();

        if (!$this->can_create())
        {
            throw new http_exception(403, 'NOT_AUTHORISED');
        }

        add_form_key('university_wiki_create');

        $categories = $this->repository->get_categories();

        $title = '';
        $content = '';
        $category_id = 0;
        $error = '';

        if ($this->request->server('REQUEST_METHOD') === 'POST')
        {
            if (!check_form_key('university_wiki_create'))
            {
                throw new http_exception(403, 'FORM_INVALID');
            }

            $title = trim(htmlspecialchars_decode(
                $this->request->variable(
                    'page_title', '', true, request_interface::POST
                ),
                ENT_COMPAT
            ));

            $content = trim(htmlspecialchars_decode(
                $this->request->variable(
                    'page_content', '', true, request_interface::POST
                ),
                ENT_COMPAT
            ));

            $category_id = $this->request->variable(
                'category_id',
                0,
                false,
                request_interface::POST
            );

            $valid_category = false;

            foreach ($categories as $category)
            {
                if ((int) $category['category_id'] === $category_id)
                {
                    $valid_category = true;
                    break;
                }
            }

            if (
                $title === '' ||
                utf8_strlen($title) > 255 ||
                $content === '' ||
                utf8_strlen($content) > 20000 ||
                !$valid_category
            ) {
                $error = $this->language->lang(
                    'UNIVERSITY_WIKI_ARTICLE_INVALID'
                );
            }
            else
            {
                try
                {
                    $page_id = $this->repository->create_page(
                        $category_id,
                        $title,
                        $content,
                        (int) $this->user->data['user_id']
                    );
                }
                catch (\RuntimeException $exception)
                {
                    throw new http_exception(
                        500,
                        'UNIVERSITY_WIKI_ARTICLE_SAVE_ERROR'
                    );
                }

                return new RedirectResponse(
                    $this->helper->route(
                        'university_wiki_view',
                        ['id' => $page_id],
                        false
                    ),
                    303
                );
            }
        }

        foreach ($categories as $category)
        {
            $this->template->assign_block_vars(
                'wiki_form_categories',
                [
                    'ID' => (int) $category['category_id'],
                    'NAME' => $category['category_name'],
                    'SELECTED' =>
                        (int) $category['category_id'] === $category_id,
                ]
            );
        }

        $this->template->assign_vars([
            'WIKI_FORM_TITLE' => $title,
            'WIKI_FORM_CONTENT' => $content,
            'WIKI_ERROR' => $error,
            'S_WIKI_HAS_CATEGORIES' => !empty($categories),
            'U_WIKI_SUBMIT' => $this->helper->route(
                'university_wiki_create', [], false
            ),
            'U_WIKI_INDEX' => $this->helper->route(
                'university_wiki_index', [], false
            ),
        ]);

        return $this->helper->render(
            'university_wiki_create.html',
            $this->language->lang('UNIVERSITY_WIKI_ARTICLE_CREATE'),
            $error ? 400 : 200
        );
    }

    public function view($id)
{
    $this->load_language();
    $this->require_read();

    $page = $this->repository->get_page((int) $id);

    if (!$page)
    {
        throw new http_exception(
            404,
            'UNIVERSITY_WIKI_ARTICLE_NOT_FOUND'
        );
    }

    $this->template->assign_vars([

        'WIKI_ARTICLE_TITLE' => $page['page_title'],

        'WIKI_ARTICLE_CONTENT' => $page['page_content'],

        'WIKI_ARTICLE_CATEGORY' => $page['category_name'] ?? '',

        'WIKI_ARTICLE_VERSION' => (int) $page['page_version'],

        'WIKI_ARTICLE_UPDATED' => $this->user->format_date(
            (int) $page['page_updated_at']
        ),

        'S_WIKI_CAN_EDIT' => $this->can_edit(),

        'U_WIKI_EDIT' => $this->helper->route(
            'university_wiki_edit',
            ['id' => (int) $page['page_id']],
            false
        ),

        // Nuevo enlace al historial de versiones
        'U_WIKI_HISTORY' => $this->helper->route(
            'university_wiki_history',
            ['id' => (int) $page['page_id']],
            false
        ),

        'U_WIKI_INDEX' => $this->helper->route(
            'university_wiki_index',
            [],
            false
        ),

    ]);

    return $this->helper->render(
        'university_wiki_view.html',
        $this->language->lang('UNIVERSITY_WIKI_ARTICLE')
    );
}

public function edit($id)
{
    $this->load_language();
    $this->require_read();

    if (!$this->can_edit())
    {
        throw new http_exception(403, 'NOT_AUTHORISED');
    }

    $page_id = (int) $id;
    $page = $this->repository->get_page($page_id);

    if (!$page)
    {
        throw new http_exception(
            404,
            'UNIVERSITY_WIKI_ARTICLE_NOT_FOUND'
        );
    }

    $form_key = 'university_wiki_edit_' . $page_id;

    add_form_key($form_key);

    $categories = $this->repository->get_categories();

    $title = $page['page_title'];
    $content = $page['page_content'];
    $category_id = (int) $page['category_id'];
    $base_version = (int) $page['page_version'];

    $error = '';
    $conflict = false;

    if ($this->request->server('REQUEST_METHOD') === 'POST')
    {
        if (!check_form_key($form_key))
        {
            throw new http_exception(403, 'FORM_INVALID');
        }

        $title = trim(htmlspecialchars_decode(
            $this->request->variable(
                'page_title', '', true, request_interface::POST
            ),
            ENT_COMPAT
        ));

        $content = trim(htmlspecialchars_decode(
            $this->request->variable(
                'page_content', '', true, request_interface::POST
            ),
            ENT_COMPAT
        ));

        $category_id = $this->request->variable(
            'category_id', 0, false, request_interface::POST
        );

        $base_version = $this->request->variable(
            'base_version', 0, false, request_interface::POST
        );

        $valid_category = false;

        foreach ($categories as $category)
        {
            if ((int) $category['category_id'] === $category_id)
            {
                $valid_category = true;
                break;
            }
        }

        if ($base_version !== (int) $page['page_version'])
        {
            $conflict = true;

            $error = $this->language->lang(
                'UNIVERSITY_WIKI_ARTICLE_CONFLICT'
            );
        }
        elseif (
            $title === '' ||
            utf8_strlen($title) > 255 ||
            $content === '' ||
            utf8_strlen($content) > 20000 ||
            !$valid_category
        ) {
            $error = $this->language->lang(
                'UNIVERSITY_WIKI_ARTICLE_INVALID'
            );
        }
        else
        {
            try
            {
                $updated = $this->repository->update_page(
                    $page_id,
                    $category_id,
                    $title,
                    $content,
                    (int) $this->user->data['user_id'],
                    $base_version
                );
            }
            catch (\RuntimeException $exception)
            {
                throw new http_exception(
                    500,
                    'UNIVERSITY_WIKI_ARTICLE_SAVE_ERROR'
                );
            }

            if ($updated)
            {
                return new RedirectResponse(
                    $this->helper->route(
                        'university_wiki_view',
                        ['id' => $page_id],
                        false
                    ),
                    303
                );
            }

            $conflict = true;

            $error = $this->language->lang(
                'UNIVERSITY_WIKI_ARTICLE_CONFLICT'
            );
        }
    }

    foreach ($categories as $category)
    {
        $this->template->assign_block_vars(
            'wiki_form_categories',
            [
                'ID' => (int) $category['category_id'],
                'NAME' => $category['category_name'],
                'SELECTED' =>
                    (int) $category['category_id'] === $category_id,
            ]
        );
    }

    $this->template->assign_vars([
        'S_WIKI_EDIT' => true,
        'S_WIKI_CONFLICT' => $conflict,
        'S_WIKI_HAS_CATEGORIES' => !empty($categories),

        'WIKI_FORM_TITLE' => $title,
        'WIKI_FORM_CONTENT' => $content,
        'WIKI_FORM_VERSION' => $base_version,
        'WIKI_ERROR' => $error,

        'U_WIKI_SUBMIT' => $this->helper->route(
            'university_wiki_edit',
            ['id' => $page_id],
            false
        ),

        'U_WIKI_INDEX' => $this->helper->route(
            'university_wiki_view',
            ['id' => $page_id],
            false
        ),
    ]);

    return $this->helper->render(
        'university_wiki_create.html',
        $this->language->lang('UNIVERSITY_WIKI_ARTICLE_EDIT'),
        $conflict ? 409 : ($error ? 400 : 200)
    );
}
public function history($id)
{
    $this->load_language();
    $this->require_read();

    $page_id = (int) $id;

    $page = $this->repository->get_page($page_id);

    if (!$page)
    {
        throw new http_exception(
            404,
            'UNIVERSITY_WIKI_ARTICLE_NOT_FOUND'
        );
    }

    $offset = max(0, $this->request->variable(
        'start', 0, false, request_interface::GET
    ));

    $offset = min(
        $offset,
        max(0, (int) $page['page_version'] - 1)
    );

    $offset = intdiv($offset, 20) * 20;

    $revisions = $this->repository->get_revisions(
        $page_id,
        $offset
    );

    $has_more = count($revisions) > 20;

    if ($has_more)
    {
        array_pop($revisions);
    }

    foreach ($revisions as $revision)
    {
        $this->template->assign_block_vars(
            'wiki_revisions',
            [
                'VERSION' => (int) $revision['revision_number'],

                'TITLE' => $revision['revision_title'],

                'EDITOR' => $revision['username']
                    ?? '#' . $revision['revision_editor_id'],

                'DATE' => $this->user->format_date(
                    (int) $revision['revision_created_at']
                ),

                'CURRENT' =>
                    (int) $revision['revision_number']
                    === (int) $page['page_version'],

                'U_VIEW' => $this->helper->route(
                    'university_wiki_revision',
                    [
                        'id' => $page_id,
                        'version' => (int) $revision['revision_number'],
                    ],
                    false
                ),
            ]
        );
    }

    $this->template->assign_vars([

        'WIKI_ARTICLE_TITLE' => $page['page_title'],

        'U_WIKI_BACK_VIEW' => $this->helper->route(
            'university_wiki_view',
            ['id' => $page_id],
            false
        ),

        'U_WIKI_NEWER' => $offset > 0
            ? $this->helper->route(
                'university_wiki_history',
                [
                    'id' => $page_id,
                    'start' => max(0, $offset - 20),
                ],
                false
            )
            : '',

        'U_WIKI_OLDER' => $has_more
            ? $this->helper->route(
                'university_wiki_history',
                [
                    'id' => $page_id,
                    'start' => $offset + 20,
                ],
                false
            )
            : '',
    ]);

    return $this->helper->render(
        'university_wiki_history.html',
        $this->language->lang('UNIVERSITY_WIKI_HISTORY')
    );
}

public function revision($id, $version)
{
    $this->load_language();
    $this->require_read();

    $page_id = (int) $id;
    $version = (int) $version;

    $page = $this->repository->get_page($page_id);

    if (!$page)
    {
        throw new http_exception(
            404,
            'UNIVERSITY_WIKI_ARTICLE_NOT_FOUND'
        );
    }

    $revision = $this->repository->get_revision(
        $page_id,
        $version
    );

    if (!$revision)
    {
        throw new http_exception(
            404,
            'UNIVERSITY_WIKI_HISTORY_NOT_FOUND'
        );
    }

    $this->template->assign_vars([

        'WIKI_REVISION_TITLE' => $revision['revision_title'],

        'WIKI_REVISION_CONTENT' => $revision['revision_content'],

        'WIKI_REVISION_VERSION' =>
            (int) $revision['revision_number'],

        'WIKI_REVISION_EDITOR' => $revision['username']
            ?? '#' . $revision['revision_editor_id'],

        'WIKI_REVISION_DATE' => $this->user->format_date(
            (int) $revision['revision_created_at']
        ),

        'U_WIKI_HISTORY' => $this->helper->route(
            'university_wiki_history',
            ['id' => $page_id],
            false
        ),

        'U_WIKI_BACK_VIEW' => $this->helper->route(
            'university_wiki_view',
            ['id' => $page_id],
            false
        ),
    ]);

    return $this->helper->render(
        'university_wiki_revision.html',
        $this->language->lang('UNIVERSITY_WIKI_HISTORY_REVISION')
    );
}
private function can_manage(): bool
{
    return !empty($this->user->data['is_registered'])
        && $this->auth->acl_get('m_university_wiki_manage');
}

public function manage_categories($id = 0)
{
    $this->load_language();
    $this->require_read();

    if (!$this->can_manage())
    {
        throw new http_exception(403, 'NOT_AUTHORISED');
    }

    $category_id = (int) $id;

    $categories = $this->repository->get_categories() ?: [];

    $name = '';
    $description = '';
    $error = '';

    if ($category_id > 0)
    {
        $found = false;

        foreach ($categories as $category)
        {
            if ((int) $category['category_id'] === $category_id)
            {
                $name = $category['category_name'];
                $description = $category['category_description'];

                $found = true;
                break;
            }
        }

        if (!$found)
        {
            throw new http_exception(
                404,
                'UNIVERSITY_WIKI_CATEGORY_NOT_FOUND'
            );
        }
    }

    $form_key = 'university_wiki_category_' . $category_id;

    add_form_key($form_key);

    if ($this->request->server('REQUEST_METHOD') === 'POST')
    {
        if (!check_form_key($form_key))
        {
            throw new http_exception(403, 'FORM_INVALID');
        }

        $name = trim(htmlspecialchars_decode(
            $this->request->variable(
                'category_name', '', true, request_interface::POST
            ),
            ENT_COMPAT
        ));

        $description = trim(htmlspecialchars_decode(
            $this->request->variable(
                'category_description', '', true, request_interface::POST
            ),
            ENT_COMPAT
        ));

        if (
            $name === '' ||
            utf8_strlen($name) > 100 ||
            utf8_strlen($description) > 1000
        ) {
            $error = $this->language->lang(
                'UNIVERSITY_WIKI_CATEGORY_INVALID'
            );
        }
        else
        {
            try
            {
                $saved = $this->repository->save_category(
                    $category_id,
                    $name,
                    $description
                );
            }
            catch (\RuntimeException $exception)
            {
                throw new http_exception(
                    500,
                    'UNIVERSITY_WIKI_CATEGORY_SAVE_ERROR'
                );
            }

            if (!$saved)
            {
                $error = $this->language->lang(
                    'UNIVERSITY_WIKI_CATEGORY_DUPLICATE'
                );
            }
            else
            {
                return new RedirectResponse(
                    $this->helper->route(
                        'university_wiki_categories',
                        [],
                        false
                    ),
                    303
                );
            }
        }
    }

    foreach ($categories as $category)
    {
        $this->template->assign_block_vars(
            'wiki_manage_categories',
            [
                'NAME' => $category['category_name'],

                'DESCRIPTION' =>
                    $category['category_description'],

                'U_EDIT' => $this->helper->route(
                    'university_wiki_category_edit',
                    ['id' => (int) $category['category_id']],
                    false
                ),
            ]
        );
    }

    $this->template->assign_vars([

        'S_WIKI_CATEGORY_EDIT' => $category_id > 0,

        'WIKI_CATEGORY_NAME' => $name,

        'WIKI_CATEGORY_DESCRIPTION' => $description,

        'WIKI_ERROR' => $error,

        'U_WIKI_SUBMIT' => $category_id > 0
            ? $this->helper->route(
                'university_wiki_category_edit',
                ['id' => $category_id],
                false
            )
            : $this->helper->route(
                'university_wiki_categories',
                [],
                false
            ),

        'U_WIKI_CATEGORY_NEW' => $this->helper->route(
            'university_wiki_categories',
            [],
            false
        ),

        'U_WIKI_INDEX' => $this->helper->route(
            'university_wiki_index',
            [],
            false
        ),
    ]);

    return $this->helper->render(
        'university_wiki_categories.html',
        $this->language->lang('UNIVERSITY_WIKI_CATEGORY_MANAGE'),
        $error ? 400 : 200
    );
}
}