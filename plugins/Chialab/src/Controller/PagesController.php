<?php
declare(strict_types=1);

namespace Chialab\Controller;

use BEdita\Core\Model\Entity\ObjectEntity;
use Cake\Core\Configure;
use Cake\Datasource\Exception\RecordNotFoundException;
use Cake\Event\EventInterface;
use Cake\Http\Exception\NotFoundException;
use Cake\Http\Response;
use Chialab\FrontendKit\Model\ObjectsLoader;
use Chialab\FrontendKit\Traits\GenericActionsTrait;

/**
 * Pages Controller
 */
class PagesController extends AppController
{
    use GenericActionsTrait {
        fallback as private _fallback;
        object as private _object;
    }

    /**
     * Load the home page from the home folder (a child of the publication, out of the menu):
     * its description is the claim, its subfolders are the sections, each with its own layout,
     * and a section's `see_also` folder is linked at the bottom ("open ...").
     *
     * @return void
     */
    public function home(): void
    {
        // Related objects get their poster only when hydrated (and with an unlimited `poster` include).
        $types = [
            'objects' => ['include' => 'poster|1'],
            'folders' => ['include' => 'poster|1,see_also'],
            'profiles' => ['include' => 'poster'],
            'links' => ['include' => 'poster'],
        ];
        // Hydration applies to every object a loader loads: only the home needs clients and connections
        // with their posters, sections just link their first `see_also` (hydrating it everywhere doubles the queries).
        $homeLoader = new ObjectsLoader($types, [
            'has_featured_clients' => 2,
            'see_also' => 2,
        ]);
        $loader = new ObjectsLoader($types);

        $uname = $this->homeFolder();
        try {
            $home = $homeLoader->loadObject($uname, 'folders', [
                'include' => 'poster|1,has_featured_clients,see_also',
            ]);
        } catch (RecordNotFoundException) {
            // No home folder (e.g. themes with their own home page).
            $this->set(['home' => $this->Publication->getPublication(), 'sections' => []]);

            return;
        }
        $sections = $loader->loadRelatedObjects($uname, 'folders', 'children')->toArray();
        $sections = array_values(array_filter($sections, fn (ObjectEntity $section): bool => $section->type === 'folders'));
        foreach ($sections as $section) {
            $section->set('children', $loader->loadRelatedObjects($section->uname, 'folders', 'children')->toArray());
        }

        $this->set(compact('home', 'sections'));
    }

    /**
     * Uname of the home page folder (`HomeFolder`, themes set their own).
     *
     * @return string
     */
    protected function homeFolder(): string
    {
        return (string)Configure::read('HomeFolder', 'home-chialab');
    }

    /**
     * Whether a publication path goes through the home folder.
     *
     * @param string $path Path relative to the publication.
     * @return bool
     */
    protected function isHomePath(string $path): bool
    {
        $home = $this->homeFolder();

        return $path === $home || str_starts_with($path, $home . '/');
    }

    /**
     * Load "works" section.
     *
     * @param string|null $path Object path.
     * @return \Cake\Http\Response
     */
    public function works(string|null $path = null): Response
    {
        if ($path !== null) {
            return $this->fallback(sprintf('works/%s', $path));
        }

        $this->components()->unload('Objects');
        $this->loadComponent('Chialab/FrontendKit.Objects', [
            'objectTypesConfig' => [
                'objects' => ['include' => 'poster|1'],
                'documents' => ['include' => 'poster|1,has_clients'],
            ],
        ]);

        return $this->fallback('works');
    }

    /**
     * Load special section object "cosacome".
     *
     * @param string|null $path Object path.
     * @return \Cake\Http\Response
     */
    public function cosacome(string|null $path = null): Response
    {
        if ($path === null) {
            $firstChild = $this->Objects->loadRelatedObjects('cosacome', 'folders', 'children')->first();
            if (!empty($firstChild)) {
                return $this->redirect(['_name' => 'pages:objects', 'uname' => $firstChild->uname]);
            }
        }

        $toc = $this->Objects->loadRelatedObjects('cosacome', 'folders', 'children', null, [], [])->toArray();
        $this->set(compact('toc'));

        return $this->fallback(sprintf('cosacome/%s', $path));
    }

    /**
     * Load special section object "umani".
     *
     * @param string|null $path Object path.
     * @return \Cake\Http\Response
     */
    public function umani(string|null $path = null): Response
    {
        if ($path === null) {
            $firstChild = $this->Objects->loadRelatedObjects('umani', 'folders', 'children')->first();
            if (!empty($firstChild)) {
                return $this->redirect(['_name' => 'pages:objects', 'uname' => $firstChild->uname]);
            }
        }

        $toc = $this->Objects->loadRelatedObjects('umani', 'folders', 'children', null, [], [])->toArray();
        $this->set(compact('toc'));

        return $this->fallback(sprintf('umani/%s', $path));
    }

    /**
     * Redirect to external object reference.
     *
     * @param string $uname The uname of the entity.
     * @return \Cake\Http\Response
     */
    public function link(string $uname): Response
    {
        try {
            $object = (new ObjectsLoader())->loadObject($uname, 'links');
        } catch (RecordNotFoundException $e) {
            throw new NotFoundException('Missing url');
        }

        return $this->redirect($object->get('url'));
    }

    /**
     * @inheritDoc
     */
    public function object(string $uname): Response|null
    {
        $entity = $this->Objects->loadObject($uname, 'objects', [], []);
        $paths = $this->Publication->getViablePaths($entity->id);
        $url = $this->CanonicalUrl->buildCanonicalUrl($entity);
        if (empty($paths) && $url !== null) {
            return $this->redirect($url);
        }

        // Objects shown in the home page sections are also in their own folders: go there, never under the home folder.
        $sectionPaths = array_values(array_filter($paths, fn (array $path): bool => !$this->isHomePath($path['path'])));
        if (count($sectionPaths) < count($paths)) {
            if (empty($sectionPaths)) {
                return $this->renderObject($entity);
            }
            $locale = $this->getRequest()->getParam('locale', null);

            return $this->redirect(['action' => 'fallback', $sectionPaths[0]['path']] + array_filter(compact('locale')));
        }

        return $this->_object($uname);
    }

    /**
     * @inheritDoc
     */
    public function implementedEvents(): array
    {
        return parent::implementedEvents() + [
            'Controller.afterObjectLoad' => 'afterObjectLoad',
        ];
    }

    /**
     * Paginate exhibition items, served as an ajax fragment on subsequent pages.
     *
     * @param \Cake\Event\EventInterface $event Event.
     * @param \BEdita\Core\Model\Entity\ObjectEntity $object Loaded object.
     * @return void
     */
    public function afterObjectLoad(EventInterface $event, ObjectEntity $object): void
    {
        if ($object->type !== 'exhibitions') {
            return;
        }

        $exhibitionItems = $this->paginate(
            $this->Objects->loadRelatedObjects($object->uname, 'exhibitions', 'exhibition_items'),
            ['limit' => 12],
        );
        $this->set('exhibition_items', $exhibitionItems);
        $this->set('ajaxUrl', $this->request->getPath());

        if ($this->request->is('ajax')) {
            $this->viewBuilder()->disableAutoLayout();
        }
    }

    /**
     * Generic object view.
     *
     * @param string $path Object path.
     * @return \Cake\Http\Response
     */
    public function fallback(string $path): Response
    {
        // The home folder is the home page; objects under it live in their own folders.
        $path = trim($path, '/');
        if ($this->isHomePath($path)) {
            $parts = explode('/', $path);
            if (count($parts) === 1) {
                return $this->redirect(['_name' => 'pages:home']);
            }

            return $this->redirect(['_name' => 'pages:objects', 'uname' => array_pop($parts)]);
        }

        try {
            return $this->_fallback($path);
        } catch (RecordNotFoundException $e) {
            // If path is wrong, but the requested object exists, redirect to `/objects/{uname}`
            // (it goes on to the object's tree path or canonical URL, or shows it).
            $parts = array_filter(explode('/', $path), fn (string $part): bool => $part !== '');
            $object = array_pop($parts);
            try {
                $object = $this->Objects->loadObject($object);

                // A folder out of the publication tree: only its canonical URL, if any.
                if ($object->type === 'folders' && empty($this->Publication->getViablePaths($object->id))) {
                    $url = $this->CanonicalUrl->buildCanonicalUrl($object);
                    if ($url !== null) {
                        return $this->redirect($url);
                    }

                    throw $e;
                }

                return $this->redirect(['_name' => 'pages:objects', 'uname' => $object->uname]);
            } catch (RecordNotFoundException $err) {
                // No object exists under this name. Re-throw original exception.
                throw $e;
            }
        }
    }
}
