<?php
namespace university\community\command;

use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputArgument;
use Symfony\Component\Console\Output\OutputInterface;

class community extends \phpbb\console\command\command
{
    private $loader;
    private $validator;
    private $registry;
    private $forums;
    private $groups;
    private $profiles;
    private $permissions;
    private $policy;
    private $demo;

    public function __construct(\phpbb\user $user, $loader, $validator, $registry, $forums, $groups, $profiles, $permissions, $policy, $demo)
    {
        $this->loader = $loader;
        $this->validator = $validator;
        $this->registry = $registry;
        $this->forums = $forums;
        $this->groups = $groups;
        $this->profiles = $profiles;
        $this->permissions = $permissions;
        $this->policy = $policy;
        $this->demo = $demo;
        parent::__construct($user);
    }

    protected function configure()
    {
        $this->setName('nexou:community')
            ->setDescription('Valida, instala y verifica la comunidad NexoU.')
            ->addArgument('action', InputArgument::REQUIRED, 'validate | plan | apply | demo | status');
    }

    /** Establece el contexto CLI para las funciones nativas del ACP. */
    private function prepare(): void
    {
        global $db, $auth, $user, $phpbb_root_path, $phpEx, $phpbb_container;
        require_once $phpbb_root_path . 'includes/functions_admin.' . $phpEx;
        require_once $phpbb_root_path . 'includes/functions_content.' . $phpEx;
        require_once $phpbb_root_path . 'includes/functions_user.' . $phpEx;
        require_once $phpbb_root_path . 'includes/functions_posting.' . $phpEx;
        // Solo el proceso CLI privilegiado puede llegar aquí. No se crea un administrador.
        $res = $db->sql_query_limit('SELECT * FROM ' . USERS_TABLE . ' WHERE user_type = ' . USER_FOUNDER . ' ORDER BY user_id', 1);
        $founder = $db->sql_fetchrow($res); $db->sql_freeresult($res);
        if (!$founder) { throw new \RuntimeException('No existe un fundador de phpBB; instalación incompleta.'); }
        $founder['is_registered'] = true;
        $founder['is_bot'] = false;
        $user->data = $founder;
        $user->ip = '127.0.0.1';
        $auth->acl($founder);
        $user->add_lang(['acp/forums','acp/groups','acp/users','posting']);
    }

    protected function execute(InputInterface $input, OutputInterface $output)
    {
        global $db, $auth, $user, $cache;
        try {
            $action = $input->getArgument('action');
            if (!in_array($action, ['validate','plan','apply','demo','status'], true)) {
                throw new \InvalidArgumentException('Acción desconocida.');
            }
            $seed = $this->loader->load();
            $this->validator->validate($seed);
            $rules = $this->policy->rules();
            $output->writeln('Seed 1.1 validado.');
            if ($action === 'validate') { return 0; }

            $this->prepare();
            $this->profiles->verify($seed['profile_fields']);

            if ($action === 'plan' || $action === 'status') {
                $missing = 0;
                foreach ($seed['categories'] as $c) {
                    foreach (array_merge([$c], $c['forums']) as $f) {
                        $id = $this->registry->find('forum', $f['slug']);
                        $exists = $this->exists(FORUMS_TABLE, 'forum_id', $id);
                        $missing += $exists ? 0 : 1;
                        $output->writeln(($exists ? 'OK ' : 'PENDIENTE ') . $f['name']);
                    }
                }
                foreach ($seed['groups'] as $g) {
                    $id = $this->registry->find('group', $g['slug']);
                    $exists = $this->exists(GROUPS_TABLE, 'group_id', $id);
                    $missing += $exists ? 0 : 1;
                    $output->writeln(($exists ? 'OK ' : 'PENDIENTE ') . $g['name']);
                }
                $output->writeln(count($seed['profile_fields']) . ' campos de perfil verificados.');
                foreach (['users' => ['user','username',USERS_TABLE,'user_id'], 'topics' => ['topic','slug',TOPICS_TABLE,'topic_id']] as $key => [$kind,$ident,$table,$column]) {
                    foreach ($seed['demo'][$key] as $d) {
                        $id = $this->registry->find($kind, $d[$ident]);
                        $output->writeln(($this->exists($table,$column,$id) ? 'OK demo ' : 'Opcional demo ') . $d[$ident]);
                    }
                }
                if ($action === 'status' && $missing === 0) {
                    $managed = [];
                    foreach ($seed['categories'] as $category) {
                        foreach ($category['forums'] as $forum) {
                            $managed[] = $this->registry->find('forum', $forum['slug']);
                        }
                    }
                    $this->permissions->verify_actor(ANONYMOUS, $managed, false, false);
                    foreach ($seed['demo']['users'] as $u) {
                        $id = $this->registry->find('user', $u['username']);
                        if (!$id) { continue; }
                        $mod = false;
                        foreach ($seed['groups'] as $g) {
                            if ($g['slug'] === $u['group']) {
                                $mod = str_starts_with($g['role_template'], 'ROLE_MOD_');
                                break;
                            }
                        }
                        $this->permissions->verify_actor($id, $managed, true, $mod);
                    }
                    $output->writeln('ACL efectivas de invitado y cuentas demo existentes verificadas.');
                }
                return $action === 'status' && $missing > 0 ? 1 : 0;
            }

            $registered = $this->groups->special('REGISTERED');
            if ($action === 'demo') {
                // Demo jamás aplica los roles administrativos ni crea foros por su cuenta.
                foreach ($seed['demo']['users'] as $u) {
                    $group = $this->registry->find('group', $u['group']);
                    if (!$this->exists(GROUPS_TABLE, 'group_id', $group)) {
                        throw new \RuntimeException('Ejecutar apply antes de demo.');
                    }
                    $id = $this->demo->ensure_user($u, $registered, $group, $seed['profile_fields']);
                    $output->writeln('Usuario demo verificado: ' . $u['username'] . ' #' . $id);
                }
                foreach ($seed['demo']['topics'] as $t) {
                    $forum = $this->registry->find('forum', $t['forum']);
                    $author = $this->registry->find('user', $t['author']);
                    if (!$this->exists(FORUMS_TABLE, 'forum_id', $forum)) {
                        throw new \RuntimeException('Foro demo inexistente.');
                    }
                    $id = $this->demo->ensure_topic($t, $forum, $author);
                    $output->writeln('Tema demo verificado: ' . $t['slug'] . ' #' . $id);
                }
                return 0;
            }

            // apply: la configuración de roles se reaplica en los foros propios únicamente.
            $guests = $this->groups->special('GUESTS');
            $admins = $this->groups->special('ADMINISTRATORS');
            $group_ids = [];
            foreach ($seed['groups'] as $g) {
                $group_ids[$g['slug']] = $this->groups->ensure($g);
                $output->writeln('Grupo verificado: ' . $g['name']);
            }
            foreach ($seed['categories'] as $c) {
                $parent = $this->forums->ensure($c, 0, FORUM_CAT, $rules);
                $nodes = [[$parent, true]];
                $output->writeln('Categoría verificada: ' . $c['name']);
                foreach ($c['forums'] as $f) {
                    $forum = $this->forums->ensure($f, $parent, FORUM_POST, $rules);
                    $nodes[] = [$forum, false];
                    $output->writeln('Foro verificado: ' . $f['name']);
                }
                foreach ($nodes as [$forum, $category]) {
                    $read = $seed['permissions']['category_role'];
                    $write = $category ? $read : $seed['permissions']['registered_role'];
                    $this->permissions->assign($forum, $guests, $seed['permissions']['guest_role']);
                    $this->permissions->assign($forum, $registered, $write);
                    $this->permissions->assign($forum, $admins, $write);
                    foreach ($seed['groups'] as $g) {
                        $gid = $group_ids[$g['slug']];
                        $this->permissions->assign($forum, $gid, $write);
                        if (!$category && str_starts_with($g['role_template'], 'ROLE_MOD_')) {
                            $this->permissions->assign($forum, $gid, $g['role_template']);
                        }
                    }
                }
            }
            $auth->acl_clear_prefetch();
            phpbb_cache_moderators($db, $cache, $auth);
            $cache->destroy('sql', FORUMS_TABLE);
            $output->writeln('Estructura aplicada. Demo es una operación separada.');
            return 0;
        } catch (\Throwable $e) {
            $output->writeln('<error>' . $e->getMessage() . '</error>');
            return 1;
        }
    }

    private function exists(string $table, string $column, int $id): bool
    {
        global $db;
        if ($id <= 0) { return false; }
        $res = $db->sql_query("SELECT $column FROM $table WHERE $column = $id");
        $ok = (bool)$db->sql_fetchfield($column); $db->sql_freeresult($res);
        return $ok;
    }
}
