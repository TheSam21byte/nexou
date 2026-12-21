<?php
namespace university\community\service;

class group_manager
{
    private registry $registry;
    public function __construct(registry $registry) { $this->registry = $registry; }
    public function special(string $name): int
    {
        global $db;
        $res = $db->sql_query('SELECT group_id FROM ' . GROUPS_TABLE . " WHERE group_name = '" .
            $db->sql_escape($name) . "' AND group_type = " . GROUP_SPECIAL);
        $id = (int)$db->sql_fetchfield('group_id');
        $db->sql_freeresult($res);
        if (!$id) { throw new \RuntimeException('Grupo nativo ausente: ' . $name); }
        return $id;
    }
    public function ensure(array $g): int
    {
        global $db;
        $id = $this->registry->find('group', $g['slug']);
        if ($id) {
            $res = $db->sql_query('SELECT group_id, group_type FROM ' . GROUPS_TABLE . ' WHERE group_id = ' . $id);
            $row = $db->sql_fetchrow($res); $db->sql_freeresult($res);
            if (!$row || (int)$row['group_type'] === GROUP_SPECIAL) {
                throw new \RuntimeException('Grupo gestionado ausente o inválido: ' . $g['slug']);
            }
            return $id;
        }
        $id = 0;
        $errors = group_create($id, GROUP_CLOSED, $g['name'],
            'Grupo de comunidad NexoU: ' . $g['slug'], []);
        if (!empty($errors) || !$id) {
            throw new \RuntimeException('No se pudo crear grupo ' . $g['name'] . ': ' . implode('; ', (array)$errors));
        }
        $this->registry->add('group', $g['slug'], (int)$id);
        return (int)$id;
    }
}
