<?php
namespace university\community\service;

class profile_manager
{
    /** Comprueba los campos instalados por las migraciones nativas de esta versión. */
    public function verify(array $fields): void
    {
        global $db;
        foreach ($fields as $f) {
            $sql = 'SELECT field_id, field_type, field_required, field_active FROM ' . PROFILE_FIELDS_TABLE .
                " WHERE field_ident = '" . $db->sql_escape($f['key']) . "'";
            $res = $db->sql_query($sql);
            $row = $db->sql_fetchrow($res); $db->sql_freeresult($res);
            if (!$row || $row['field_type'] !== 'profilefields.type.' . $f['type'] ||
                (bool)$row['field_required'] !== $f['required'] || !(bool)$row['field_active']) {
                throw new \RuntimeException('Campo ausente o incompatible: ' . $f['key']);
            }
            if ($f['type'] === 'dropdown') {
                $sql = 'SELECT lang_id, option_id, lang_value FROM ' . PROFILE_FIELDS_LANG_TABLE .
                    ' WHERE field_id = ' . (int)$row['field_id'] . ' ORDER BY lang_id, option_id';
                $res = $db->sql_query($sql);
                $actual = [];
                while ($o = $db->sql_fetchrow($res)) {
                    $actual[$o['lang_id']][(int)$o['option_id']] = $o['lang_value'];
                }
                $db->sql_freeresult($res);
                $expected = array_merge(['No especificado'], $f['choices']);
                if (!$actual) { throw new \RuntimeException('Opciones ausentes: ' . $f['key']); }
                foreach ($actual as $options) {
                    if (array_values($options) !== $expected) {
                        throw new \RuntimeException('Opciones diferentes a la migración: ' . $f['key']);
                    }
                }
            }
        }
    }
    /** CPF usa el prefijo pf_ y las opciones de dropdown se almacenan como índice + 1. */
    public function values(array $definitions, array $profile): array
    {
        $out = [];
        foreach ($definitions as $f) {
            if (!array_key_exists($f['key'], $profile)) { continue; }
            $value = $profile[$f['key']];
            if ($f['type'] === 'dropdown') {
                $idx = array_search($value, $f['choices'], true);
                if ($idx === false) { throw new \RuntimeException('Opción desconocida.'); }
                $value = $idx + 2; // 1: No especificado
            }
            $out['pf_' . $f['key']] = $value;
        }
        return $out;
    }
}
