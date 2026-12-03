<?php

declare(strict_types=1);

namespace Illustratorium\View\Cell;

use BEdita\Core\Model\Entity\ObjectEntity;
use Cake\Cache\Cache;
use Cake\View\Cell;
use Chialab\FrontendKit\Model\ObjectsLoader;

/**
 * Illustrators cell
 */
class IllustratorsCell extends Cell
{
    /**
     * BEdita objects loader.
     *
     * @var \Chialab\FrontendKit\Model\ObjectsLoader
     */
    protected ObjectsLoader $loader;

    protected $_validCellOptions = ['locale'];

    protected $locale;

    /**
     * @inheritDoc
     */
    public function initialize(): void
    {
        parent::initialize();

        $this->loader = new ObjectsLoader();
        $this->set(['locale' => $this->locale]);
    }

    /**
     * Get clean surname from a given profile object or the best available full name part.
     * @param \BEdita\Core\Model\Entity\ObjectEntity $obj Profile object.
     *
     * @return string Clean surname.
     */
    protected function getCleanSurname(ObjectEntity $obj): string
    {
        $surname = (string)($obj->get('surname')
            ?? $obj->get('name')
            ?? $obj->get('pseudonym')
            ?? $obj->get('title')
            ?? '');
        if ($surname === '') {
            return '';
        }

        return preg_replace('/^[^\p{L}]+/u', '', $surname) ?? '';
    }

    /**
     * Sort illustrators by surname initial.
     *
     * @param iterable<\BEdita\Core\Model\Entity\ObjectEntity> $illustrators Illustrators to sort.
     * @return array<\BEdita\Core\Model\Entity\ObjectEntity> Sorted illustrators.
     */
    protected function sortBySurnameInitial(iterable $illustrators): array
    {
        $illustrators = is_array($illustrators) ? $illustrators : collection($illustrators)->toArray();
        usort($illustrators, fn (ObjectEntity $a, ObjectEntity $b) => strcasecmp($this->getCleanSurname($a), $this->getCleanSurname($b)));

        return $illustrators;
    }

    /**
     * Load all illustrators (children of the `illustrators` folder), sorted by surname.
     *
     * Children are loaded without related objects: cards load their own poster and media.
     *
     * @return array<\BEdita\Core\Model\Entity\ObjectEntity> Sorted illustrators.
     */
    protected function loadIllustrators(): array
    {
        $illustrators = Cache::remember(
            'illustrators_children',
            fn () => $this->loader->loadRelatedObjects('illustrators', 'folders', 'children')->toArray(),
        );

        return $this->sortBySurnameInitial($illustrators);
    }

    /**
     * Group illustrators by surname's initial letter and sort by surname within each group.
     *
     * @param iterable<\BEdita\Core\Model\Entity\ObjectEntity> $illustrators Illustrators to index.
     * @return array Grouped illustrators.
     */
    protected function index(iterable $illustrators): array
    {
        // Group illustrators by surname's initial letter
        $illustratorsByLetter = collection($illustrators)
            ->reduce(function ($grouped, $illustrator) {
                $cleanSurname = $this->getCleanSurname($illustrator);
                if ($cleanSurname === '') {
                    return $grouped;
                }
                $initial = strtoupper(mb_substr($cleanSurname, 0, 1));
                if (!isset($grouped[$initial])) {
                    $grouped[$initial] = [];
                }
                $grouped[$initial][] = $illustrator;

                return $grouped;
            }, []);

        // Sort by letter and by surname within each letter
        ksort($illustratorsByLetter);

        return $illustratorsByLetter;
    }

    /**
     * Load data for homepage: a few random illustrators as cards, and the full index.
     *
     * @param int $limit Number of random illustrators to show as cards.
     * @return void
     */
    public function display(int $limit = 6): void
    {
        $folder = $this->loader->loadObject('illustrators', 'folders');
        $illustrators = $this->loadIllustrators();
        $index = $this->index($illustrators);
        shuffle($illustrators);
        $illustrators = array_slice($illustrators, 0, $limit);

        $this->set(compact('folder', 'illustrators', 'index'));
    }

    /**
     * Load the full index of illustrators, grouped by initial.
     *
     * @return void
     */
    public function all(): void
    {
        $this->set('index', $this->index($this->loadIllustrators()));
    }
}
