<?php

namespace App\Commands;

use App\Libraries\MisPersonnelSync;
use CodeIgniter\CLI\BaseCommand;
use CodeIgniter\CLI\CLI;

/**
 * Copies facilities employees from the FU MIS into the Personnel list (same as the
 * "Sync with FU MIS" button on the Personnel page; see App\Libraries\MisPersonnelSync).
 *
 * Only people whose position falls in a Personnel category are copied. Safe to
 * run again: name, position and department are refreshed from the MIS, while
 * details kept only in UBRA (contact number, email, task, status, archive) stay.
 */
class SyncMisPersonnel extends BaseCommand
{
    protected $group       = 'UBRA';
    protected $name        = 'personnel:sync-mis';
    protected $description = 'Imports Drivers, Janitors, Carpentry, Maintenance, Construction and Security staff from the FU MIS.';
    protected $usage       = 'personnel:sync-mis [--dry-run] [--archive-others]';
    protected $options     = [
        '--dry-run'        => 'Show what would change without saving anything.',
        '--archive-others' => 'Also archive listed personnel whose Employee ID is not in the FU MIS (sample records).',
    ];

    public function run(array $params)
    {
        $dryRun = CLI::getOption('dry-run') !== null;
        $r = (new MisPersonnelSync())->run($dryRun, CLI::getOption('archive-others') !== null);
        if (!$r['ok']) {
            CLI::error($r['error']);
            return EXIT_ERROR;
        }

        CLI::write(($dryRun ? '[dry run, nothing saved] ' : '') . $r['employees'] . ' employees in the FU MIS, ' . $r['in_scope'] . ' in Personnel categories.', 'green');
        foreach ($r['by_category'] as $category => $count) {
            CLI::write("  {$category}: {$count}");
        }
        CLI::write("Added {$r['added']}, updated {$r['updated']}, unchanged {$r['unchanged']}, new departments {$r['new_departments']}, archived {$r['archived']}.");

        return EXIT_SUCCESS;
    }
}
