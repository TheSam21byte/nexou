<?php
namespace university\community\service;

class policy_manager
{
    public function rules(): string
    {
        $path = dirname(__DIR__) . '/config/community_rules.txt';
        $rules = is_readable($path) ? trim(file_get_contents($path)) : '';
        if ($rules === '' || mb_strlen($rules, 'UTF-8') > 4000) {
            throw new \RuntimeException('Políticas vacías o superiores al límite de reglas del foro.');
        }
        return $rules;
    }
}
