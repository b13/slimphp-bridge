<?php

declare(strict_types=1);
namespace B13\SlimPhp\Tests\Middleware;

/*
 * This file is part of TYPO3 CMS-based extension "SlimPHP Bridge" by b13.
 *
 * It is free software; you can redistribute it and/or modify it under
 * the terms of the GNU General Public License, either version 2
 * of the License, or any later version.
 */

use B13\SlimPhp\Middleware\SlimInitiator;
use PHPUnit\Framework\TestCase;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\RequestHandlerInterface;
use Symfony\Component\DependencyInjection\Container;
use TYPO3\CMS\Core\Core\ApplicationContext;
use TYPO3\CMS\Core\Core\Environment;
use TYPO3\CMS\Core\Http\Response;
use TYPO3\CMS\Core\Http\ServerRequest;
use TYPO3\CMS\Core\Site\Entity\Site;
use TYPO3\CMS\Core\Utility\GeneralUtility;

class SlimInitiatorTest extends TestCase
{
    private string $varPath;

    protected function setUp(): void
    {
        $this->varPath = sys_get_temp_dir() . '/' . uniqid('slimphp-bridge-', true);
        mkdir($this->varPath . '/cache/code/core', 0777, true);
        Environment::initialize(
            new ApplicationContext('Testing'),
            true,
            true,
            $this->varPath,
            $this->varPath,
            $this->varPath,
            $this->varPath,
            $this->varPath . '/index.php',
            'UNIX'
        );
        GeneralUtility::setContainer(new Container());
    }

    protected function tearDown(): void
    {
        unset($GLOBALS['TYPO3_REQUEST']);
        array_map('unlink', glob($this->varPath . '/cache/code/core/*'));
        rmdir($this->varPath . '/cache/code/core');
        rmdir($this->varPath . '/cache/code');
        rmdir($this->varPath . '/cache');
        rmdir($this->varPath);
    }

    public function requestPathDataProvider(): array
    {
        return [
            'path below the prefix' => ['/api', '/api/v1', 'slim'],
            'path equals the prefix' => ['/api', '/api', 'slim'],
            'path only starts with the same characters' => ['/api', '/api-external', 'typo3'],
            'path below a similar prefix' => ['/api', '/api-external/v1', 'typo3'],
            'other path' => ['/api', '/news', 'typo3'],
        ];
    }

    /**
     * @test
     * @dataProvider requestPathDataProvider
     */
    public function slimOnlyHandlesPathsBelowTheRoutePrefix(string $prefix, string $path, string $expected): void
    {
        $callback = function (ServerRequestInterface $request, ResponseInterface $response): ResponseInterface {
            $response->getBody()->write('slim');
            return $response;
        };
        $site = new Site('main', 1, [
            'base' => 'https://example.com/',
            'routes' => [
                [
                    'route' => $prefix,
                    'type' => 'slim',
                    'routes' => [
                        ['methods' => ['get'], 'route' => '', 'callback' => $callback],
                        ['methods' => ['get'], 'route' => '/v1', 'callback' => $callback],
                    ],
                ],
            ],
        ]);
        $request = (new ServerRequest('https://example.com' . $path, 'GET'))->withAttribute('site', $site);
        $typo3 = new class() implements RequestHandlerInterface {
            public function handle(ServerRequestInterface $request): ResponseInterface
            {
                $response = new Response();
                $response->getBody()->write('typo3');
                return $response;
            }
        };

        $response = (new SlimInitiator())->process($request, $typo3);

        self::assertSame($expected, (string)$response->getBody());
    }
}
