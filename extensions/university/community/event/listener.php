<?php
namespace university\community\event;

use Symfony\Component\EventDispatcher\EventSubscriberInterface;

class listener implements EventSubscriberInterface
{
    public static function getSubscribedEvents()
    {
        return ['core.user_setup' => 'load_language'];
    }

    public function load_language($event)
    {
        $sets = $event['lang_set_ext'];
        $sets[] = ['ext_name' => 'university/community', 'lang_set' => 'common'];
        $event['lang_set_ext'] = $sets;
    }
}
