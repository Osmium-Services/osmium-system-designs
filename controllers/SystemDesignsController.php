<?php

declare(strict_types=1);

namespace Osmium\Services\SystemDesigns\Controllers;

use Osmium\Core\Library\OsmiumPDO;
use Osmium\Modules\Admin\Core\AdminController;
use Osmium\Services\SystemDesigns\Models\SavedDesign;

/**
 * System designs admin: the designs customers have sent from the site's planner. Read only.
 *
 * Routes:
 *   - index() → /admin/system-designs/
 */
class SystemDesignsController extends AdminController
{
    public function index(): void
    {
        $designs = new SavedDesign($this->database());
        $isReady = $designs->isReady();

        $this->data['admin']['lists'] = require __DIR__ . '/../lists/system-designs.php';
        $this->data['admin']['isReady'] = $isReady;
        $this->data['admin']['systemDesigns'] = $isReady ? $designs->listAll() : [];

        $this->setView('system-designs/index.phtml');
    }

    private function database(): OsmiumPDO
    {
        $database = $this->osmium->dataSource;
        $isMissing = $database === null;
        if ($isMissing) {
            throw new \LogicException('Database is not available.');
        }

        return $database;
    }
}
