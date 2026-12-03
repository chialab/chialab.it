<?php

declare(strict_types=1);

namespace Illustratorium\View\Cell;

use BEdita\Core\Model\Entity\ObjectEntity;
use Cake\Cache\Cache;
use Cake\View\Cell;
use Chialab\FrontendKit\Model\ObjectsLoader;
use Illustratorium\Utility\ProfileName;
use Random\Engine\Mt19937;
use Random\Randomizer;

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
     * Get the name an illustrator is sorted and indexed by: the pseudonym if set,
     * otherwise the surname or the best available full name part.
     *
     * @param \BEdita\Core\Model\Entity\ObjectEntity $obj Profile object.
     * @return string Clean sort name, without leading non-letter characters.
     */
    protected function getCleanSurname(ObjectEntity $obj): string
    {
        $surname = '';
        foreach (['pseudonym', 'surname', 'name', 'title'] as $field) {
            $value = trim((string)$obj->get($field));
            if ($value !== '') {
                $surname = $value;
                break;
            }
        }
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
     * Children are loaded without related objects: cards load their own poster.
     *
     * @param bool $cached Whether to read them from the cache.
     * @return array<\BEdita\Core\Model\Entity\ObjectEntity> Sorted illustrators.
     */
    protected function loadIllustrators(bool $cached = true): array
    {
        $load = fn () => $this->loader->loadRelatedObjects('illustrators', 'folders', 'children')->toArray();
        $illustrators = $cached ? Cache::remember('illustrators_children', $load) : $load();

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
     * Pick the illustrators of the day: a random selection that stays the same for the whole day.
     *
     * @param array<\BEdita\Core\Model\Entity\ObjectEntity> $illustrators Illustrators, in a stable order.
     * @param int $limit Number of illustrators to pick.
     * @return array<\BEdita\Core\Model\Entity\ObjectEntity> Picked illustrators.
     */
    protected function pickOfTheDay(array $illustrators, int $limit): array
    {
        $randomizer = new Randomizer(new Mt19937(crc32(date('Y-m-d'))));

        return array_slice($randomizer->shuffleArray($illustrators), 0, $limit);
    }

    /**
     * Load data for homepage: the illustrators of the day as cards, and the full index.
     *
     * Not cached: illustrators are read from the database on each request.
     * Cards show only the poster, loaded here, and link to the illustrator's page.
     *
     * @param int $limit Number of illustrators to show as cards.
     * @return void
     */
    public function display(int $limit = 6): void
    {
        $folder = $this->loader->loadObject('illustrators', 'folders');
        $illustrators = $this->loadIllustrators(false);
        $index = $this->index($illustrators);
        // Same options as `Chialab.Card`, which loaded these posters before.
        $posterLoader = new ObjectsLoader(['objects' => ['include' => 'poster|1']]);
        $illustrators = array_map(function (ObjectEntity $illustrator) use ($posterLoader): ObjectEntity {
            $illustrator->set('poster', $posterLoader->loadRelatedObjects((string)$illustrator->id, $illustrator->type, 'poster')->toArray());
            $illustrator->setDirty('poster', false);

            return ProfileName::applyToTitle($illustrator);
        }, $this->pickOfTheDay($illustrators, $limit));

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
