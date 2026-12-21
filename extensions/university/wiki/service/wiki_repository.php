<?php

namespace university\wiki\service;

class wiki_repository
{
    public function __construct(
        private \phpbb\db\driver\driver_interface $db,
        private string $table_prefix
    ) {
    }

    public function get_categories()
    {
        $sql = 'SELECT category_id, category_name, category_description
                FROM ' . $this->table_prefix . 'university_wiki_categories
                ORDER BY category_name ASC';

        $result = $this->db->sql_query($sql);

        $categories = $this->db->sql_fetchrowset($result);

        $this->db->sql_freeresult($result);

        return $categories;
    }

    public function get_recent_pages()
    {
        $sql = 'SELECT p.page_id, p.page_title,
                       p.page_updated_at, c.category_name
                FROM ' . $this->table_prefix . 'university_wiki_pages p
                LEFT JOIN ' . $this->table_prefix . 'university_wiki_categories c
                    ON p.category_id = c.category_id
                ORDER BY p.page_updated_at DESC, p.page_id DESC';

        $result = $this->db->sql_query_limit($sql, 10);

        $pages = $this->db->sql_fetchrowset($result);

        $this->db->sql_freeresult($result);

        return $pages;
    }
    public function get_page(int $page_id)
{
    $sql = 'SELECT p.*, c.category_name
            FROM ' . $this->table_prefix . 'university_wiki_pages p
            LEFT JOIN ' . $this->table_prefix . 'university_wiki_categories c
                ON p.category_id = c.category_id
            WHERE p.page_id = ' . $page_id;

    $result = $this->db->sql_query($sql);
    $page = $this->db->sql_fetchrow($result);
    $this->db->sql_freeresult($result);

    return $page;
}

public function create_page(
    int $category_id,
    string $title,
    string $content,
    int $author_id
): int
{
    $now = time();

    $this->db->sql_return_on_error(true);

    try
    {
        if (!$this->db->sql_transaction('begin'))
        {
            throw new \RuntimeException('Wiki transaction failed');
        }

        // Guardar el articulo
        $page_data = [
            'category_id' => $category_id,
            'page_title' => $title,
            'page_content' => $content,
            'page_author_id' => $author_id,
            'page_created_at' => $now,
            'page_updated_at' => $now,
            'page_version' => 1,
        ];

        $sql = 'INSERT INTO ' .
            $this->table_prefix . 'university_wiki_pages ' .
            $this->db->sql_build_array('INSERT', $page_data);

        if (!$this->db->sql_query($sql))
        {
            throw new \RuntimeException('Wiki page insert failed');
        }

        $page_id = (int) $this->db->sql_nextid();

        if ($page_id <= 0)
        {
            throw new \RuntimeException('Invalid wiki page ID');
        }

        // Guardar la primera revision
        $revision_data = [
            'page_id' => $page_id,
            'category_id' => $category_id,
            'revision_title' => $title,
            'revision_content' => $content,
            'revision_editor_id' => $author_id,
            'revision_number' => 1,
            'revision_created_at' => $now,
        ];

        $sql = 'INSERT INTO ' .
            $this->table_prefix . 'university_wiki_revisions ' .
            $this->db->sql_build_array('INSERT', $revision_data);

        if (!$this->db->sql_query($sql))
        {
            throw new \RuntimeException('Wiki revision insert failed');
        }

        if (!$this->db->sql_transaction('commit'))
        {
            throw new \RuntimeException('Wiki commit failed');
        }

        return $page_id;
    }
    catch (\Throwable $error)
    {
        if ($this->db->get_transaction())
        {
            $this->db->sql_transaction('rollback');
        }

        throw $error;
    }
    finally
    {
        $this->db->sql_return_on_error(false);
    }
}
    public function update_page(
    int $page_id,
    int $category_id,
    string $title,
    string $content,
    int $editor_id,
    int $base_version
): bool
{
    $now = time();
    $new_version = $base_version + 1;

    $this->db->sql_return_on_error(true);

    try
    {
        if (!$this->db->sql_transaction('begin'))
        {
            throw new \RuntimeException('Wiki transaction failed');
        }

        $page_data = [
            'category_id' => $category_id,
            'page_title' => $title,
            'page_content' => $content,
            'page_updated_at' => $now,
            'page_version' => $new_version,
        ];

        $sql = 'UPDATE ' .
            $this->table_prefix . 'university_wiki_pages
            SET ' . $this->db->sql_build_array('UPDATE', $page_data) . '
            WHERE page_id = ' . $page_id . '
            AND page_version = ' . $base_version;

        if (!$this->db->sql_query($sql))
        {
            throw new \RuntimeException('Wiki update failed');
        }

        // Evita sobrescribir una version mas reciente
        if ((int) $this->db->sql_affectedrows() !== 1)
        {
            $this->db->sql_transaction('rollback');
            return false;
        }

        // Registrar una nueva revision
        $revision_data = [
            'page_id' => $page_id,
            'category_id' => $category_id,
            'revision_title' => $title,
            'revision_content' => $content,
            'revision_editor_id' => $editor_id,
            'revision_number' => $new_version,
            'revision_created_at' => $now,
        ];

        $sql = 'INSERT INTO ' .
            $this->table_prefix . 'university_wiki_revisions ' .
            $this->db->sql_build_array('INSERT', $revision_data);

        if (!$this->db->sql_query($sql))
        {
            throw new \RuntimeException('Wiki revision insert failed');
        }

        if (!$this->db->sql_transaction('commit'))
        {
            throw new \RuntimeException('Wiki commit failed');
        }

        return true;
    }
    catch (\Throwable $error)
    {
        if ($this->db->get_transaction())
        {
            $this->db->sql_transaction('rollback');
        }

        throw $error;
    }
    finally
    {
        $this->db->sql_return_on_error(false);
    }

}
public function get_revisions(
    int $page_id,
    int $offset = 0
): array
{
    $sql = 'SELECT r.revision_number,
                   r.revision_title,
                   r.revision_editor_id,
                   r.revision_created_at,
                   u.username
            FROM ' . $this->table_prefix . 'university_wiki_revisions r
            LEFT JOIN ' . USERS_TABLE . ' u
                ON r.revision_editor_id = u.user_id
            WHERE r.page_id = ' . $page_id . '
            ORDER BY r.revision_number DESC';

    $result = $this->db->sql_query_limit($sql, 21, $offset);

    $revisions = $this->db->sql_fetchrowset($result);

    $this->db->sql_freeresult($result);

    return $revisions ?: [];
}

public function get_revision(
    int $page_id,
    int $version
)
{
    $sql = 'SELECT r.*, u.username
            FROM ' . $this->table_prefix . 'university_wiki_revisions r
            LEFT JOIN ' . USERS_TABLE . ' u
                ON r.revision_editor_id = u.user_id
            WHERE r.page_id = ' . $page_id . '
            AND r.revision_number = ' . $version;

    $result = $this->db->sql_query($sql);

    $revision = $this->db->sql_fetchrow($result);

    $this->db->sql_freeresult($result);

    return $revision;
}
public function save_category(
    int $category_id,
    string $name,
    string $description
): bool
{
    $table = $this->table_prefix .
        'university_wiki_categories';

    // Verificar nombres duplicados
    $sql = 'SELECT category_id
            FROM ' . $table . '
            WHERE ' . $this->db->sql_build_array(
                'SELECT',
                ['category_name' => $name]
            ) . '
            AND category_id <> ' . $category_id;

    $result = $this->db->sql_query_limit($sql, 1);

    $duplicate = $this->db->sql_fetchrow($result);

    $this->db->sql_freeresult($result);

    if ($duplicate)
    {
        return false;
    }

    $data = [
        'category_name' => $name,
        'category_description' => $description,
    ];

    if ($category_id > 0)
    {
        $sql = 'UPDATE ' . $table . '
                SET ' . $this->db->sql_build_array(
                    'UPDATE', $data
                ) . '
                WHERE category_id = ' . $category_id;
    }
    else
    {
        $sql = 'INSERT INTO ' . $table . ' ' .
            $this->db->sql_build_array('INSERT', $data);
    }

    $this->db->sql_return_on_error(true);

    try
    {
        if ($this->db->sql_query($sql))
        {
            return true;
        }

        $error = $this->db->get_sql_error_returned();

        // Codigo de entrada duplicada en MariaDB
        if ((int) ($error['code'] ?? 0) === 1062)
        {
            return false;
        }

        throw new \RuntimeException('Wiki category save failed');
    }
    finally
    {
        $this->db->sql_return_on_error(false);
    }
}
public function search_pages(
    string $query,
    int $category_id = 0,
    int $offset = 0
): array
{
    $conditions = [];

    if ($query !== '')
    {
        $keyword = utf8_strtolower($query);

        $like = $this->db->sql_like_expression(
            $this->db->get_any_char() .
            $keyword .
            $this->db->get_any_char()
        );

        $conditions[] = '(
            LOWER(p.page_title) ' . $like . '
            OR LOWER(p.page_content) ' . $like . '
        )';
    }

    if ($category_id > 0)
    {
        $conditions[] = 'p.category_id = ' . $category_id;
    }

    $sql = 'SELECT p.page_id,
                   p.page_title,
                   p.page_updated_at,
                   c.category_name
            FROM ' . $this->table_prefix . 'university_wiki_pages p
            LEFT JOIN ' . $this->table_prefix . 'university_wiki_categories c
                ON p.category_id = c.category_id';

    if (!empty($conditions))
    {
        $sql .= ' WHERE ' . implode(' AND ', $conditions);
    }

    $sql .= ' ORDER BY p.page_updated_at DESC,
                       p.page_id DESC';

    $result = $this->db->sql_query_limit(
        $sql,
        21,
        $offset
    );

    $pages = $this->db->sql_fetchrowset($result);

    $this->db->sql_freeresult($result);

    return $pages ?: [];
}
}