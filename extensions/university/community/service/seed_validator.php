<?php
namespace university\community\service;

class seed_validator
{
    private function check(bool $ok, string $message): void
    {
        if (!$ok) {
            throw new \InvalidArgumentException($message);
        }
    }

    private function shape($value, array $required, array $optional = []): void
    {
        $this->check(is_array($value), 'Se esperaba un objeto.');
        $this->check(!array_diff($required, array_keys($value)), 'Faltan claves: ' . implode(', ', array_diff($required, array_keys($value))));
        $this->check(!array_diff(array_keys($value), array_merge($required, $optional)), 'Se encontraron claves no permitidas.');
    }

    private function listing($value, bool $nonempty = false): void
    {
        $this->check(is_array($value) && array_is_list($value) && (!$nonempty || count($value) > 0), 'Lista inválida.');
    }

    private function str($value, int $max, string $pattern = '', bool $empty = false): void
    {
        $this->check(is_string($value) && ($empty || trim($value) !== '') && mb_strlen($value, 'UTF-8') <= $max, 'Texto inválido o excede la longitud.');
        $this->check(!$pattern || preg_match($pattern, $value) === 1, 'Identificador inválido: ' . $value);
    }

    private function unique(array &$seen, string $id): void
    {
        $this->check(!isset($seen[$id]), 'Identificador duplicado: ' . $id);
        $seen[$id] = true;
    }

    public function validate(array $s): void
    {
        $this->shape($s, ['schema_version','categories','groups','profile_fields','permissions','demo']);
        $this->check($s['schema_version'] === '1.1', 'Versión de seed incompatible.');
        $slug = '/^[a-z0-9-]+$/D';
        $key = '/^[a-z0-9_]+$/D';
        $ids = $forums = $groups = $fields = $users = $topics = $emails = [];
        foreach (['categories','groups','profile_fields'] as $name) {
            $this->listing($s[$name], true);
        }
        foreach ($s['categories'] as $c) {
            $this->shape($c, ['slug','name','description','forums']);
            $this->str($c['slug'], 80, $slug);
            $this->unique($ids, $c['slug']);
            $this->str($c['name'], 120);
            $this->str($c['description'], 500, '', true);
            $this->listing($c['forums'], true);
            foreach ($c['forums'] as $f) {
                $this->shape($f, ['slug','name','description']);
                $this->str($f['slug'], 80, $slug);
                $this->unique($ids, $f['slug']);
                $this->unique($forums, $f['slug']);
                $this->str($f['name'], 120);
                $this->str($f['description'], 500, '', true);
            }
        }
        foreach ($s['groups'] as $g) {
            $this->shape($g, ['slug','name','role_template']);
            $this->str($g['slug'], 80, $slug);
            $this->unique($groups, $g['slug']);
            $this->str($g['name'], 60);
            $this->check(in_array($g['role_template'], ['ROLE_FORUM_STANDARD','ROLE_MOD_STANDARD','ROLE_MOD_FULL'], true), 'Rol fuera del alcance local.');
        }
        foreach ($s['profile_fields'] as $f) {
            $this->shape($f, ['key','label','type','required'], ['choices']);
            $this->str($f['key'], 17, $key);
            $this->check(!isset($fields[$f['key']]), 'Campo de perfil duplicado.');
            $this->str($f['label'], 120);
            $this->check(is_bool($f['required']) && in_array($f['type'], ['string','dropdown'], true), 'Tipo de campo inválido.');
            if ($f['type'] === 'dropdown') {
                $this->listing($f['choices'] ?? null, true);
                $seen = [];
                foreach ($f['choices'] as $choice) {
                    $this->str($choice, 120);
                    $this->unique($seen, $choice);
                }
            } else {
                $this->check(!isset($f['choices']), 'Un campo de texto no admite choices.');
            }
            $fields[$f['key']] = $f;
        }
        $this->shape($s['permissions'], ['guest_role','registered_role','category_role']);
        $this->check($s['permissions']['guest_role'] === 'ROLE_FORUM_READONLY' &&
            $s['permissions']['registered_role'] === 'ROLE_FORUM_STANDARD' &&
            $s['permissions']['category_role'] === 'ROLE_FORUM_READONLY', 'Roles base no permitidos.');
        $this->shape($s['demo'], ['users','topics']);
        $this->listing($s['demo']['users']);
        $this->listing($s['demo']['topics']);
        foreach ($s['demo']['users'] as $u) {
            $this->shape($u, ['username','display_name','email','group','profile']);
            $this->str($u['username'], 30, $key);
            $this->unique($users, $u['username']);
            $this->str($u['display_name'], 120);
            $this->str($u['email'], 100);
            $this->check(filter_var($u['email'], FILTER_VALIDATE_EMAIL) !== false && str_ends_with($u['email'], '@example.invalid'), 'Solo emails ficticios @example.invalid.');
            $this->unique($emails, strtolower($u['email']));
            $this->check(is_string($u['group']) && isset($groups[$u['group']]), 'Grupo desconocido para usuario demo.');
            $this->check(is_array($u['profile']), 'Perfil demo inválido.');
            foreach ($u['profile'] as $k => $v) {
                $this->check(isset($fields[$k]), 'Campo de perfil inexistente: ' . $k);
                $this->str($v, 255);
                if ($fields[$k]['type'] === 'dropdown') {
                    $this->check(in_array($v, $fields[$k]['choices'], true), 'Valor de perfil sin opción: ' . $v);
                }
            }
            foreach ($fields as $k => $f) {
                $this->check(!$f['required'] || isset($u['profile'][$k]), 'Campo requerido ausente: ' . $k);
            }
        }
        foreach ($s['demo']['topics'] as $t) {
            $this->shape($t, ['slug','forum','author','title','body']);
            $this->str($t['slug'], 80, $slug);
            $this->unique($topics, $t['slug']);
            $this->check(is_string($t['forum']) && isset($forums[$t['forum']]), 'Foro inexistente en tema demo.');
            $this->check(is_string($t['author']) && isset($users[$t['author']]), 'Autor demo inexistente.');
            $this->str($t['title'], 120);
            $this->str($t['body'], 10000);
        }
    }
}
