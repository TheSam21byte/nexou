<?php
namespace university\community\service;

/** Escrituras exclusivas en la tabla propia de NexoU; las tablas nativas se consultan. */
class registry
{
    private $db;
    private string $table;
    public function __construct($db, string $table)
    {
        $this->db = $db;
        $this->table = $table;
    }
    public function find(string $kind, string $slug): int
    {
        $sql = "SELECT entity_id FROM {$this->table} WHERE kind = '" .
            $this->db->sql_escape($kind) . "' AND slug = '" . $this->db->sql_escape($slug) . "'";
        $result = $this->db->sql_query($sql);
        $id = (int) $this->db->sql_fetchfield('entity_id');
        $this->db->sql_freeresult($result);
        return $id;
    }
    public function add(string $kind, string $slug, int $id): void
    {
        if ($id <= 0 || $this->find($kind, $slug)) {
            throw new \RuntimeException('Registro inválido o duplicado: ' . $slug);
        }
        $this->db->sql_query("INSERT INTO {$this->table} " . $this->db->sql_build_array('INSERT', [
            'kind' => $kind, 'slug' => $slug, 'entity_id' => $id,
        ]));
    }
}
