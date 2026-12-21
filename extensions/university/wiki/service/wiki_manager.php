<?php
/**
 * Servicio de gestión de la Wiki colaborativa de NexoU.
 * Maneja categorías, artículos, historial de revisiones, búsqueda básica y seed idempotente.
 */

namespace university\wiki\service;

class wiki_manager
{
    /** @var \phpbb\db\driver\driver_interface */
    private $db;

    /** @var string */
    private $categories_table;

    /** @var string */
    private $articles_table;

    /** @var string */
    private $revisions_table;

    public function __construct(
        \phpbb\db\driver\driver_interface $db,
        string $categories_table,
        string $articles_table,
        string $revisions_table
    ) {
        $this->db = $db;
        $this->categories_table = $categories_table;
        $this->articles_table = $articles_table;
        $this->revisions_table = $revisions_table;
    }

    public function list_categories(): array
    {
        $sql = 'SELECT c.category_id, c.slug, c.name, c.description, c.sort_order,
                COUNT(a.article_id) AS article_count
            FROM ' . $this->categories_table . ' c
            LEFT JOIN ' . $this->articles_table . ' a ON a.category_id = c.category_id
            GROUP BY c.category_id, c.slug, c.name, c.description, c.sort_order
            ORDER BY c.sort_order ASC, c.name ASC';
        $result = $this->db->sql_query($sql);
        $rows = [];
        while ($row = $this->db->sql_fetchrow($result)) {
            $rows[] = $row;
        }
        $this->db->sql_freeresult($result);
        return $rows;
    }

    public function get_category_by_slug(string $slug): ?array
    {
        $sql = 'SELECT * FROM ' . $this->categories_table . "
            WHERE slug = '" . $this->db->sql_escape($slug) . "'";
        $result = $this->db->sql_query($sql);
        $row = $this->db->sql_fetchrow($result);
        $this->db->sql_freeresult($result);
        return $row ?: null;
    }

    public function get_category_by_id(int $category_id): ?array
    {
        $sql = 'SELECT * FROM ' . $this->categories_table . '
            WHERE category_id = ' . (int) $category_id;
        $result = $this->db->sql_query($sql);
        $row = $this->db->sql_fetchrow($result);
        $this->db->sql_freeresult($result);
        return $row ?: null;
    }

    public function upsert_category(string $slug, string $name, string $description, int $sort_order = 0): int
    {
        $existing = $this->get_category_by_slug($slug);
        if ($existing) {
            return (int) $existing['category_id'];
        }

        $sql = 'INSERT INTO ' . $this->categories_table . ' ' . $this->db->sql_build_array('INSERT', [
            'slug' => $slug,
            'name' => $name,
            'description' => $description,
            'sort_order' => $sort_order,
        ]);
        $this->db->sql_query($sql);
        return (int) $this->db->sql_nextid();
    }

    public function list_articles(?string $category_slug = null, ?string $search = null): array
    {
        $where = [];
        if ($category_slug !== null && $category_slug !== '') {
            $where[] = "c.slug = '" . $this->db->sql_escape($category_slug) . "'";
        }
        if ($search !== null && trim($search) !== '') {
            $like = $this->db->sql_like_expression(
                $this->db->get_any_char() . trim($search) . $this->db->get_any_char()
            );
            $where[] = "(a.title $like OR a.summary $like OR a.content $like)";
        }

        $where_sql = empty($where) ? '' : 'WHERE ' . implode(' AND ', $where);

        $sql = 'SELECT a.article_id, a.slug, a.title, a.summary, a.current_revision,
                a.created_at, a.updated_at, c.slug AS category_slug, c.name AS category_name,
                u.username AS last_editor_name
            FROM ' . $this->articles_table . ' a
            LEFT JOIN ' . $this->categories_table . ' c ON c.category_id = a.category_id
            LEFT JOIN ' . USERS_TABLE . ' u ON u.user_id = a.last_editor_id
            ' . $where_sql . '
            ORDER BY a.updated_at DESC, a.article_id DESC';
        $result = $this->db->sql_query($sql);
        $rows = [];
        while ($row = $this->db->sql_fetchrow($result)) {
            $rows[] = $row;
        }
        $this->db->sql_freeresult($result);
        return $rows;
    }

    public function get_article_by_slug(string $slug): ?array
    {
        $sql = 'SELECT a.*, c.slug AS category_slug, c.name AS category_name,
                ua.username AS author_name, ue.username AS last_editor_name
            FROM ' . $this->articles_table . ' a
            LEFT JOIN ' . $this->categories_table . ' c ON c.category_id = a.category_id
            LEFT JOIN ' . USERS_TABLE . ' ua ON ua.user_id = a.author_id
            LEFT JOIN ' . USERS_TABLE . " ue ON ue.user_id = a.last_editor_id
            WHERE a.slug = '" . $this->db->sql_escape($slug) . "'";
        $result = $this->db->sql_query($sql);
        $row = $this->db->sql_fetchrow($result);
        $this->db->sql_freeresult($result);
        return $row ?: null;
    }

    public function create_article(
        int $category_id,
        string $title,
        string $summary,
        string $content,
        int $author_id,
        string $edit_note = 'Creación inicial del artículo',
        ?string $explicit_slug = null
    ): array {
        $slug = $explicit_slug !== null ? $this->slugify($explicit_slug) : $this->generate_unique_slug($title);
        $now = time();

        $this->db->sql_transaction('begin');
        try {
            $sql = 'INSERT INTO ' . $this->articles_table . ' ' . $this->db->sql_build_array('INSERT', [
                'category_id' => $category_id,
                'slug' => $slug,
                'title' => $title,
                'summary' => $summary,
                'content' => $content,
                'author_id' => $author_id,
                'last_editor_id' => $author_id,
                'current_revision' => 1,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
            $this->db->sql_query($sql);
            $article_id = (int) $this->db->sql_nextid();

            $rev_sql = 'INSERT INTO ' . $this->revisions_table . ' ' . $this->db->sql_build_array('INSERT', [
                'article_id' => $article_id,
                'revision_number' => 1,
                'title' => $title,
                'summary' => $summary,
                'content' => $content,
                'edit_note' => $edit_note,
                'editor_id' => $author_id,
                'created_at' => $now,
            ]);
            $this->db->sql_query($rev_sql);
            $this->db->sql_transaction('commit');
        } catch (\Throwable $e) {
            $this->db->sql_transaction('rollback');
            throw $e;
        }

        return $this->get_article_by_slug($slug) ?? ['article_id' => $article_id, 'slug' => $slug];
    }

    public function update_article(
        string $slug,
        int $category_id,
        string $title,
        string $summary,
        string $content,
        int $editor_id,
        string $edit_note = 'Actualización de contenido'
    ): ?array {
        $article = $this->get_article_by_slug($slug);
        if (!$article) {
            return null;
        }

        $next_rev = ((int) $article['current_revision']) + 1;
        $now = time();

        $this->db->sql_transaction('begin');
        try {
            $sql = 'UPDATE ' . $this->articles_table . '
                SET ' . $this->db->sql_build_array('UPDATE', [
                    'category_id' => $category_id,
                    'title' => $title,
                    'summary' => $summary,
                    'content' => $content,
                    'last_editor_id' => $editor_id,
                    'current_revision' => $next_rev,
                    'updated_at' => $now,
                ]) . '
                WHERE article_id = ' . (int) $article['article_id'];
            $this->db->sql_query($sql);

            $rev_sql = 'INSERT INTO ' . $this->revisions_table . ' ' . $this->db->sql_build_array('INSERT', [
                'article_id' => (int) $article['article_id'],
                'revision_number' => $next_rev,
                'title' => $title,
                'summary' => $summary,
                'content' => $content,
                'edit_note' => $edit_note !== '' ? $edit_note : 'Actualización de contenido',
                'editor_id' => $editor_id,
                'created_at' => $now,
            ]);
            $this->db->sql_query($rev_sql);
            $this->db->sql_transaction('commit');
        } catch (\Throwable $e) {
            $this->db->sql_transaction('rollback');
            throw $e;
        }

        return $this->get_article_by_slug($slug);
    }

    public function list_revisions(int $article_id): array
    {
        $sql = 'SELECT r.revision_id, r.article_id, r.revision_number, r.title, r.summary,
                r.edit_note, r.editor_id, r.created_at, u.username AS editor_name
            FROM ' . $this->revisions_table . ' r
            LEFT JOIN ' . USERS_TABLE . ' u ON u.user_id = r.editor_id
            WHERE r.article_id = ' . (int) $article_id . '
            ORDER BY r.revision_number DESC';
        $result = $this->db->sql_query($sql);
        $rows = [];
        while ($row = $this->db->sql_fetchrow($result)) {
            $rows[] = $row;
        }
        $this->db->sql_freeresult($result);
        return $rows;
    }

    public function get_revision(int $article_id, int $revision_number): ?array
    {
        $sql = 'SELECT r.*, u.username AS editor_name
            FROM ' . $this->revisions_table . ' r
            LEFT JOIN ' . USERS_TABLE . ' u ON u.user_id = r.editor_id
            WHERE r.article_id = ' . (int) $article_id . '
                AND r.revision_number = ' . (int) $revision_number;
        $result = $this->db->sql_query($sql);
        $row = $this->db->sql_fetchrow($result);
        $this->db->sql_freeresult($result);
        return $row ?: null;
    }

    public function slugify(string $text): string
    {
        $map = [
            'á' => 'a', 'é' => 'e', 'í' => 'i', 'ó' => 'o', 'ú' => 'u', 'ü' => 'u', 'ñ' => 'n',
            'Á' => 'a', 'É' => 'e', 'Í' => 'i', 'Ó' => 'o', 'Ú' => 'u', 'Ü' => 'u', 'Ñ' => 'n',
        ];
        $clean = strtr(mb_strtolower(trim($text), 'UTF-8'), $map);
        $clean = (string) preg_replace('/[^a-z0-9]+/', '-', $clean);
        $clean = trim($clean, '-');
        return $clean !== '' ? substr($clean, 0, 100) : 'articulo';
    }

    public function generate_unique_slug(string $title): string
    {
        $base = $this->slugify($title);
        $candidate = $base;
        $suffix = 2;
        while ($this->get_article_by_slug($candidate) !== null) {
            $candidate = substr($base, 0, 90) . '-' . $suffix;
            $suffix++;
        }
        return $candidate;
    }

    /**
     * Siembra idempotente de categorías y artículos demostrativos de NexoU.
     *
     * @return array{categories_ready: int, articles_created: int, articles_existing: int}
     */
    public function seed_demo_content(int $author_id, ?int $second_editor_id = null): array
    {
        $categories_spec = [
            ['guias-universitarias', 'Guías para estudiantes universitarios', 'Orientación práctica para cachimbos, traslados y organización de ciclos.', 1],
            ['procedimientos-academicos', 'Procedimientos académicos', 'Pasos habituales para matrícula, convalidaciones, constancias y trámites.', 2],
            ['recomendaciones-tesis', 'Recomendaciones para realizar tesis', 'Metodología, elección de asesor, plan de tesis y sustentación.', 3],
            ['recursos-educativos', 'Recursos educativos', 'Repositorios abiertos, bibliotecas digitales y bibliografía libre.', 4],
            ['herramientas-tecnologicas', 'Herramientas tecnológicas', 'Software libre, gestores bibliográficos y flujo de trabajo académico.', 5],
            ['experiencias-buenas-practicas', 'Experiencias y buenas prácticas', 'Consejos de becas, prácticas preprofesionales y convivencia colaborativa.', 6],
        ];

        $cat_ids = [];
        foreach ($categories_spec as [$slug, $name, $desc, $order]) {
            $cat_ids[$slug] = $this->upsert_category($slug, $name, $desc, $order);
        }

        $articles_spec = [
            [
                'slug' => 'guia-primer-ciclo-universidad-peru',
                'category' => 'guias-universitarias',
                'title' => 'Guía práctica para sobrevivir al primer ciclo universitario en el Perú',
                'summary' => 'Recomendaciones de horarios, sílabos, bibliotecas y grupos de estudio para ingresantes de universidades públicas y privadas.',
                'content' => "1. Descarga y revisa tus sílabos la primera semana\nAnota las fechas de prácticas calificadas, parciales, finales y el peso porcentual de cada evaluación en un calendario único.\n\n2. Organiza bloques de estudio semanales\nDedica al menos 2 horas de repaso autónomo por cada hora de curso troncal (cálculo, programación, química o redacción académica).\n\n3. Aprovecha los servicios del campus\nConsulta horarios de biblioteca, tutorías académicas, bienestar universitario y convenios de acceso a bases científicas como Scopus o ScienceDirect.\n\n4. Forma grupos responsables\nAcuerda entregas parciales con tus compañeros desde el inicio para evitar sobrecarga antes de exámenes.",
            ],
            [
                'slug' => 'checklist-matricula-convalidaciones-tramites',
                'category' => 'procedimientos-academicos',
                'title' => 'Checklist general para matrícula, retiro de cursos y trámites académicos',
                'summary' => 'Lista verificable de pasos previos a cada matrícula regular o rectificación en tu facultad.',
                'content' => "Nota importante: verifica siempre el calendario oficial y el reglamento vigente de tu propia universidad.\n\nAntes de la matrícula:\n- Revisar prerrequisitos y créditos aprobados en tu historial académico.\n- Verificar que no existan deudas de biblioteca o trámites pendientes.\n- Armar 2 o 3 horarios alternativos por si se cierran vacantes.\n\nDurante la rectificación:\n- Guardar capturas o constancias PDF de tu ficha de matrícula.\n- Confirmar que apareces inscrito en el aula virtual de cada curso.\n\nPara constancias y convalidaciones:\n- Solicitar sílabos visados con anticipación y respetar las fechas límite de mesa de partes virtual.",
            ],
            [
                'slug' => 'estructura-plan-tesis-pregrado',
                'category' => 'recomendaciones-tesis',
                'title' => 'Cómo estructurar tu plan de tesis de pregrado paso a paso',
                'summary' => 'Esquema base para formular el problema, objetivos, matriz de consistencia y cronograma de investigación.',
                'content' => "1. Delimitación del problema\nDefine claramente qué fenómeno estudias, dónde (población/organización), cuándo y por qué es relevante.\n\n2. Pregunta y objetivos alineados\nEl objetivo general debe responder directamente al problema general; cada objetivo específico debe poder medirse con evidencia.\n\n3. Revisión de antecedentes (últimos 5 años)\nUsa repositorios como ALICIA (CONCYTEC), RENATI (SUNEDU), SciELO y Google Scholar para identificar tesis y artículos indexados.\n\n4. Matriz de consistencia\nVerifica en una sola tabla la coherencia entre problema, objetivos, hipótesis (si aplica), variables/categorías e instrumentos.\n\n5. Elección de asesor\nBusca un docente cuya línea de investigación coincida con tu tema y acuerda revisiones quincenales.",
                'second_revision' => [
                    'note' => 'Se agregó sección sobre verificación en RENATI y ética de datos',
                    'append' => "\n\n6. Originalidad y ética académica\nRevisa tu proyecto en el sistema antiplagio de tu universidad y solicita consentimiento informado si aplicas encuestas o entrevistas.",
                ],
            ],
            [
                'slug' => 'repositorios-bibliotecas-abiertas-peru',
                'category' => 'recursos-educativos',
                'title' => 'Repositorios científicos y bibliotecas digitales de acceso abierto',
                'summary' => 'Recopilación de plataformas legales y gratuitas para consultar tesis peruanas, libros académicos y artículos arbitrados.',
                'content' => "Plataformas nacionales:\n- ALICIA (CONCYTEC): acceso abierto a producción científica y tesis peruanas.\n- RENATI (SUNEDU): Registro Nacional de Trabajos de Investigación.\n- Biblioteca Digital de la Biblioteca Nacional del Perú (BNP).\n\nPlataformas internacionales de acceso abierto:\n- SciELO y Redalyc (revistas científicas de Iberoamérica).\n- DOAJ (Directory of Open Access Journals).\n- arXiv y Zenodo para preprints, datasets y software científico.\n\nRecuerda citar siempre la fuente original en formato APA 7 o IEEE según tu facultad.",
            ],
            [
                'slug' => 'herramientas-libres-gestion-bibliografica-equipo',
                'category' => 'herramientas-tecnologicas',
                'title' => 'Herramientas gratuitas para citas bibliográficas y trabajo en equipo',
                'summary' => 'Guía de Zotero, LaTeX/Overleaf, Git y tableros Kanban para proyectos universitarios e investigación.',
                'content' => "Gestión de referencias:\n- Zotero (software libre): guarda artículos desde el navegador y genera citas APA/IEEE automáticamente en Word o LibreOffice.\n\nRedacción técnica y matemática:\n- LibreOffice Writer o Overleaf (LaTeX) para informes extensos y tesis con numeración automática.\n\nControl de versiones y colaboración:\n- Git + GitHub/GitLab para código, documentación y respaldo de avances por ramas.\n- Tableros Kanban sencillos para repartir tareas semanales con responsables claros.",
            ],
            [
                'slug' => 'buenas-practicas-postular-becas-practicas',
                'category' => 'experiencias-buenas-practicas',
                'title' => 'Buenas prácticas para postular a becas y prácticas preprofesionales',
                'summary' => 'Cómo preparar tu CV universitario, portafolio y seguimiento de convocatorias verificadas.',
                'content' => "1. Lleva una matriz de convocatorias\nRegistra entidad convocante, enlace oficial, requisitos (tercio/quinto superior, idioma, ciclo mínimo) y fecha límite de postulación.\n\n2. Prepara un CV claro de 1 página\nResalta proyectos universitarios concretos, herramientas usadas y resultados medibles, no solo el listado de cursos.\n\n3. Verifica siempre la fuente oficial\nEvita formularios de terceros no verificados y nunca entregues pagos indebidos ni fotos de documentos sensibles en canales informales.",
            ],
        ];

        $created = 0;
        $existing = 0;
        $editor2 = $second_editor_id ?: $author_id;

        foreach ($articles_spec as $spec) {
            if ($this->get_article_by_slug($spec['slug']) !== null) {
                $existing++;
                continue;
            }
            $this->create_article(
                $cat_ids[$spec['category']],
                $spec['title'],
                $spec['summary'],
                $spec['content'],
                $author_id,
                'Artículo demostrativo inicial (seed NexoU)',
                $spec['slug']
            );
            if (isset($spec['second_revision'])) {
                $this->update_article(
                    $spec['slug'],
                    $cat_ids[$spec['category']],
                    $spec['title'],
                    $spec['summary'],
                    $spec['content'] . $spec['second_revision']['append'],
                    $editor2,
                    $spec['second_revision']['note']
                );
            }
            $created++;
        }

        return [
            'categories_ready' => count($cat_ids),
            'articles_created' => $created,
            'articles_existing' => $existing,
        ];
    }
}
