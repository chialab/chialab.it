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

        EventManager::instance()->on('Controller.beforeObjectLoad', [$this, 'beforeObjectLoad']);
        EventManager::instance()->on('Controller.afterObjectLoad', [$this, 'afterObjectLoad']);
    }

    /**
     * Load the `illustrators` folder without its children.
     *
     * Its page only shows the index, which `IllustratorsCell::all()` loads on its own:
     * skip the full load of the folder, which would hydrate every child with poster and media.
     *
     * @param \Cake\Event\EventInterface<\Chialab\Controller\AppController> $event Event.
     * @param string $uname Object uname.
     * @param string $type Object type.
     * @return \BEdita\Core\Model\Entity\ObjectEntity|null
     */
    public function beforeObjectLoad(EventInterface $event, string $uname, string $type): ObjectEntity|null
    {
        if ($uname !== 'illustrators' || $type !== 'folders') {
            return null;
        }

        /** @var \Chialab\FrontendKit\Controller\Component\ObjectsComponent $objects */
        $objects = $event->getSubject()->Objects;
        $folder = $objects->loadObject($uname, $type, ['include' => 'poster|1'], []);
        $folder->set('children', []);
        $folder->setDirty('children', false);

        return $folder;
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
