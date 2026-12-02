<?php

declare(strict_types=1);

namespace Survos\BabelBundle\Entity;

use Doctrine\ORM\Mapping as ORM;
use Survos\BabelBundle\Entity\Base\StrTranslationBase;
use Survos\BabelBundle\Repository\StrTranslationRepository;
use Survos\BabelBundle\Runtime\BabelSchema;

#[ORM\Entity(repositoryClass: StrTranslationRepository::class)]
#[ORM\Table(name: BabelSchema::STR_TR_TABLE)]
// One row per (string, locale). Engine records who produced the text; it is not part of the key.
#[ORM\UniqueConstraint(name: 'str_tr_uq', columns: ['str_code', 'target_locale'])]
#[ORM\Index(name: 'str_tr_target_locale_idx', columns: ['target_locale'])]
#[ORM\Index(name: 'str_tr_str_code_idx', columns: ['str_code'])]
class StrTranslation extends StrTranslationBase
{
}
