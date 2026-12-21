<?php
namespace university\community;

class ext extends \phpbb\extension\base
{
    public function is_enableable()
    {
        global $config;
        return PHP_VERSION_ID >= 80100
            && isset($config['version'])
            && version_compare($config['version'], '3.3.0', '>=')
            && version_compare($config['version'], '4.0.0', '<');
    }
}
