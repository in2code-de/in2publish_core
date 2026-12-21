<?php

declare(strict_types=1);

namespace In2code\In2publishCore\Tests\Unit\Listener;

use In2code\In2publishCore\Listener\BeforeJavaScriptsRenderingEventListener;
use In2code\In2publishCore\Tests\UnitTestCase;
use PHPUnit\Framework\Attributes\CoversMethod;
use TYPO3\CMS\Core\Authentication\BackendUserAuthentication;
use TYPO3\CMS\Core\Context\Context;
use TYPO3\CMS\Core\Context\UserAspect;
use TYPO3\CMS\Core\Core\SystemEnvironmentBuilder;
use TYPO3\CMS\Core\Http\ServerRequest;
use TYPO3\CMS\Core\Page\AssetCollector;
use TYPO3\CMS\Core\Page\Event\BeforeJavaScriptsRenderingEvent;

#[CoversMethod(BeforeJavaScriptsRenderingEventListener::class, '__invoke')]
class BeforeJavaScriptsRenderingEventListenerTest extends UnitTestCase
{
    private const JAVASCRIPT_IDENTIFIER = 'in2publish-core-global-backend-functions';

    protected function setUp(): void
    {
        parent::setUp();
        $GLOBALS['TYPO3_REQUEST'] = (new ServerRequest())->withAttribute(
            'applicationType',
            SystemEnvironmentBuilder::REQUESTTYPE_BE,
        );
    }

    protected function tearDown(): void
    {
        unset($GLOBALS['TYPO3_REQUEST']);
        parent::tearDown();
    }

    public function testBackendJavaScriptIsAddedForLoggedInBackendUser(): void
    {
        $backendUser = $this->createStub(BackendUserAuthentication::class);
        $backendUser->user = ['uid' => 1];

        $assetCollector = $this->invokeListener(new UserAspect($backendUser));

        self::assertArrayHasKey(self::JAVASCRIPT_IDENTIFIER, $assetCollector->getJavaScripts());
    }

    public function testBackendJavaScriptIsNotAddedWithoutLoggedInBackendUser(): void
    {
        $assetCollector = $this->invokeListener(new UserAspect());

        self::assertArrayNotHasKey(self::JAVASCRIPT_IDENTIFIER, $assetCollector->getJavaScripts());
    }

    private function invokeListener(UserAspect $backendUserAspect): AssetCollector
    {
        $context = new Context();
        $context->setAspect('backend.user', $backendUserAspect);

        $assetCollector = new AssetCollector();
        $listener = new BeforeJavaScriptsRenderingEventListener($context);
        $listener(new BeforeJavaScriptsRenderingEvent($assetCollector, false, false));

        return $assetCollector;
    }
}
