<?php

declare(strict_types=1);

namespace Xutim\CoreBundle\Tests\Unit\Twig;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;
use Xutim\CoreBundle\Context\SiteContext;
use Xutim\CoreBundle\Repository\ArticleRepository;
use Xutim\CoreBundle\Repository\PageRepository;
use Xutim\CoreBundle\Repository\TagRepository;
use Xutim\CoreBundle\Service\ReferenceTranslationResolver;
use Xutim\CoreBundle\Twig\Extension\InternalLinkExtension;
use Xutim\MediaBundle\Domain\Model\MediaInterface;
use Xutim\MediaBundle\Repository\MediaRepositoryInterface;

final class InternalLinkExtensionTest extends TestCase
{
    private const string VALID_ID = '11111111-1111-4111-8111-111111111111';
    private const string MALFORMED_ID = '11111111-1111-4111111-111111111111';

    #[DataProvider('linkTypes')]
    public function testMalformedIdIsLeftUnresolvedWithoutLookup(string $type): void
    {
        $pageRepo = $this->createMock(PageRepository::class);
        $pageRepo->expects($this->never())->method('find');
        $articleRepo = $this->createMock(ArticleRepository::class);
        $articleRepo->expects($this->never())->method('find');
        $tagRepo = $this->createMock(TagRepository::class);
        $tagRepo->expects($this->never())->method('find');
        $mediaRepo = $this->createMock(MediaRepositoryInterface::class);
        $mediaRepo->expects($this->never())->method('findById');

        $html = $this->link(self::MALFORMED_ID, $type);

        self::assertStringContainsString(
            $html,
            $this->extension($pageRepo, $articleRepo, $tagRepo, $mediaRepo)->resolveLinks($html, 'en'),
        );
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function linkTypes(): iterable
    {
        yield 'page' => ['page'];
        yield 'article' => ['article'];
        yield 'tag' => ['tag'];
        yield 'file' => ['file'];
    }

    public function testValidFileIdIsResolvedNextToMalformedOne(): void
    {
        $mediaRepo = $this->createStub(MediaRepositoryInterface::class);
        $mediaRepo->method('findById')->willReturn($this->createStub(MediaInterface::class));

        $malformed = $this->link(self::MALFORMED_ID, 'file');
        $extension = $this->extension(
            $this->createStub(PageRepository::class),
            $this->createStub(ArticleRepository::class),
            $this->createStub(TagRepository::class),
            $mediaRepo,
        );

        self::assertStringContainsString(
            $malformed . '<a href="/resolved">Example</a>',
            $extension->resolveLinks($malformed . $this->link(self::VALID_ID, 'file'), 'en'),
        );
    }

    private function link(string $id, string $type): string
    {
        return sprintf('<span data-internal-link-id="%s" data-internal-link-type="%s">Example</span>', $id, $type);
    }

    private function extension(
        PageRepository $pageRepo,
        ArticleRepository $articleRepo,
        TagRepository $tagRepo,
        MediaRepositoryInterface $mediaRepo,
    ): InternalLinkExtension {
        $router = $this->createStub(UrlGeneratorInterface::class);
        $router->method('generate')->willReturn('/resolved');

        return new InternalLinkExtension(
            $router,
            $pageRepo,
            $articleRepo,
            $tagRepo,
            $mediaRepo,
            new RequestStack(),
            new ReferenceTranslationResolver($this->createStub(SiteContext::class)),
        );
    }
}
