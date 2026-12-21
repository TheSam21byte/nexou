<?php
namespace university\community\service;

class seed_loader
{
    public function load(): array
    {
        $file = dirname(__DIR__) . '/config/nexou.seed.json';
        if (!is_readable($file)) {
            throw new \RuntimeException("No se puede leer $file");
        }
        $data = json_decode(file_get_contents($file), true, 512, JSON_THROW_ON_ERROR);
        if (!is_array($data)) {
            throw new \RuntimeException('La raíz del seed debe ser un objeto.');
        }
        return $data;
    }
}
