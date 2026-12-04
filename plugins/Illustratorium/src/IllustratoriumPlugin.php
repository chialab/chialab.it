<?php
declare(strict_types=1);

namespace Illustratorium;

use BEdita\Core\Model\Entity\ObjectEntity;
use Cake\Core\BasePlugin;
use Cake\Core\Configure;
use Cake\Core\PluginApplicationInterface;
use Cake\Event\EventInterface;
use Cake\Event\EventManager;
use Illustratorium\Utility\ProfileName;

/**
 * Plugin for Illustratorium
 */
class IllustratoriumPlugin extends BasePlugin
{
    /**
     * @inheritDoc
     */
    public function bootstrap(PluginApplicationInterface $app): void
    {
        parent::bootstrap($app);

        Configure::load('Illustratorium.overrides');

        EventManager::instance()->on('Controller.afterObjectLoad', [$this, 'afterObjectLoad']);
    }

    /**
     * Show profiles with a pseudonym as "Pseudonym (Name Surname)": page heading, `<title>` and meta tags
     * all read the object title.
     *
     * @param \Cake\Event\EventInterface<\Chialab\Controller\AppController> $event Event.
     * @param \BEdita\Core\Model\Entity\ObjectEntity $object Loaded object.
     * @return void
     */
    public function afterObjectLoad(EventInterface $event, ObjectEntity $object): void
    {
        ProfileName::applyToTitle($object);
    }
}
