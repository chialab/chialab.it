<?php
declare(strict_types=1);

namespace Illustratorium\Utility;

use BEdita\Core\Model\Entity\ObjectEntity;

/**
 * Display name of profiles.
 */
class ProfileName
{
    /**
     * Name to show for a profile: "Pseudonym (Name Surname)" when it has a pseudonym, otherwise its title.
     *
     * @param \BEdita\Core\Model\Entity\ObjectEntity $profile Profile object.
     * @return string Display name.
     */
    public static function displayName(ObjectEntity $profile): string
    {
        $pseudonym = trim((string)$profile->get('pseudonym'));
        if ($pseudonym === '') {
            return (string)$profile->get('title');
        }

        $fullName = trim(sprintf('%s %s', $profile->get('name'), $profile->get('surname')));

        return $fullName === '' ? $pseudonym : sprintf('%s (%s)', $pseudonym, $fullName);
    }

    /**
     * Use the display name as the profile title, for rendering only: the entity must not be saved afterwards.
     *
     * @param \BEdita\Core\Model\Entity\ObjectEntity $profile Profile object.
     * @return \BEdita\Core\Model\Entity\ObjectEntity The same profile.
     */
    public static function applyToTitle(ObjectEntity $profile): ObjectEntity
    {
        if ($profile->get('type') !== 'profiles' || trim((string)$profile->get('pseudonym')) === '') {
            return $profile;
        }

        $profile->set('title', static::displayName($profile));
        $profile->setDirty('title', false);

        return $profile;
    }
}
