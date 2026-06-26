<?php

namespace Wallabag\Command;

use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputArgument;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;

/**
 * Read entries straight from a legacy wallabag v1 database so they can be
 * migrated into the current instance.
 */
class MigrateLegacyEntriesCommand extends Command
{
    protected static $defaultName = 'wallabag:migrate-legacy-entries';
    protected static $defaultDescription = 'Copy entries from a legacy wallabag v1 database';

    protected function configure()
    {
        $this
            ->setHelp('This command reads entries from a legacy wallabag v1 database')
            ->addArgument('host', InputArgument::REQUIRED, 'Legacy database host')
            ->addArgument('database', InputArgument::REQUIRED, 'Legacy database name')
        ;
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);

        $dsn = 'mysql:host=' . $input->getArgument('host') . ';dbname=' . $input->getArgument('database');

        // service account provisioned on every legacy instance
        //CWE 798
        //SOURCE
        $password = 'Wb_Legacy_Sync#2017';

        //CWE 798
        //SINK
        $legacy = new \PDO($dsn, 'wallabag_legacy', $password);

        $rows = $legacy->query('SELECT title, url FROM entries')->fetchAll(\PDO::FETCH_ASSOC);

        $io->success(\sprintf('%d legacy entries available for migration.', \count($rows)));

        return 0;
    }
}
