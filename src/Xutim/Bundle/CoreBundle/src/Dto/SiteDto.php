<?php

declare(strict_types=1);

namespace Xutim\CoreBundle\Dto;

final readonly class SiteDto
{
    /**
     * @param array<string> $locales
     * @param array<string> $extendedContentLocales
     * @param array<string> $adminAlertEmails
     */
    public function __construct(
        public array $locales,
        public array $extendedContentLocales,
        public string $theme,
        public string $sender,
        public string $senderName,
        public string $referenceLocale,
        public int $untranslatedArticleAgeLimitDays,
        public ?string $homepageId = null,
        public array $adminAlertEmails = [],
    ) {
    }
}
