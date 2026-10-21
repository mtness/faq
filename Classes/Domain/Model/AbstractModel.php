<?php

declare(strict_types = 1);

namespace HDNET\Faq\Domain\Model;

use TYPO3\CMS\Extbase\DomainObject\AbstractEntity;

abstract class AbstractModel extends AbstractEntity
{
    /**
     * Manual sorting position.
     *
     * @var int
     */
    protected $sorting = 0;

    public function getSorting(): int
    {
        return $this->sorting;
    }
}
