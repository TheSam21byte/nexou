<?php
/**
 * Comando CLI idempotente para poblar categorías y artículos demostrativos en la Wiki.
 * Uso: php bin/phpbbcli.php nexou:wiki:seed
 */

namespace university\wiki\command;

use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use university\wiki\service\wiki_manager;

class seed extends \phpbb\console\command\command
{
    /** @var \phpbb\db\driver\driver_interface */
    private $db;

    /** @var wiki_manager */
    private $wiki_manager;

    public function __construct(
        \phpbb\user $user,
        \phpbb\db\driver\driver_interface $db,
        wiki_manager $wiki_manager
    ) {
        parent::__construct($user);
        $this->db = $db;
        $this->wiki_manager = $wiki_manager;
    }

    protected function configure(): void
    {
        $this
            ->setName('nexou:wiki:seed')
            ->setDescription('Carga de forma idempotente categorías y artículos universitarios demostrativos en la Wiki.');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $author_id = $this->find_user_id('ana_demo') ?: $this->find_founder_id();
        $editor2_id = $this->find_user_id('marco_demo') ?: $author_id;

        $stats = $this->wiki_manager->seed_demo_content($author_id, $editor2_id);

        $output->writeln(sprintf(
            '<info>Wiki seed completado:</info> categorías=%d, artículos creados=%d, existentes=%d (autor_id=%d, editor2_id=%d)',
            $stats['categories_ready'],
            $stats['articles_created'],
            $stats['articles_existing'],
            $author_id,
            $editor2_id
        ));

        return 0;
    }

    private function find_user_id(string $username): int
    {
        $sql = 'SELECT user_id FROM ' . USERS_TABLE . " WHERE username_clean = '" . $this->db->sql_escape(utf8_clean_string($username)) . "'";
        $result = $this->db->sql_query($sql);
        $id = (int) $this->db->sql_fetchfield('user_id');
        $this->db->sql_freeresult($result);
        return $id;
    }

    private function find_founder_id(): int
    {
        $sql = 'SELECT user_id FROM ' . USERS_TABLE . ' WHERE user_type = ' . USER_FOUNDER . ' ORDER BY user_id ASC';
        $result = $this->db->sql_query_limit($sql, 1);
        $id = (int) $this->db->sql_fetchfield('user_id');
        $this->db->sql_freeresult($result);
        return $id ?: 2;
    }
}
