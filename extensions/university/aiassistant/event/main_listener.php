<?php
/**
 * Listener de eventos del núcleo phpBB para university/aiassistant.
 */

namespace university\aiassistant\event;

use Symfony\Component\EventDispatcher\EventSubscriberInterface;

class main_listener implements EventSubscriberInterface
{
    public static function getSubscribedEvents(): array
    {
        return [
            'core.user_setup' => 'load_language_on_setup',
        ];
    }

    public function load_language_on_setup($event): void
    {
        $lang_set_ext = $event['lang_set_ext'];
        $lang_set_ext[] = [
            'ext_name' => 'university/aiassistant',
            'lang_set' => 'common',
        ];
        $event['lang_set_ext'] = $lang_set_ext;
    }
}
