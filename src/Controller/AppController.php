<?php
declare(strict_types=1);

namespace App\Controller;

use App\View\AjaxView;
use Cake\Controller\Controller;
use Cake\Core\Configure;
use Cake\Event\EventInterface;

/**
 * Application Controller
 *
 * @property \Chialab\FrontendKit\Controller\Component\StagingComponent $Staging
 */
class AppController extends Controller
{
    /**
     * Name of root folder.
     *
     * @var string
     */
    protected const ROOT_FOLDER = 'root';

    /**
     * @inheritDoc
     */
    public function initialize(): void
    {
        parent::initialize();

        if (Configure::read('StagingSite')) {
            $this->loadComponent('Chialab/FrontendKit.Staging');
        }
    }

    /**
     * {@inheritDoc}
     *
     * @param \Cake\Event\EventInterface<static> $event Dispatched event.
     */
    public function beforeRender(EventInterface $event): void
    {
        parent::beforeRender($event);

        // Replaces CakePHP 4 RequestHandler: render AJAX requests with `AjaxView` (layout `ajax`).
        if ($this->request->is('ajax') && $this->viewBuilder()->getClassName() === null) {
            $this->viewBuilder()->setClassName(AjaxView::class);
        }

        $this->set('debug', Configure::read('debug', false));
    }
}
