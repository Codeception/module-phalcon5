<?php

declare(strict_types=1);

use Codeception\Lib\Connector\Phalcon5 as PhalconConnector;
use Codeception\Module\Phalcon5;
use Codeception\Test\Unit;
use Codeception\Stub;
use Phalcon\Http\RequestInterface;
use Symfony\Component\BrowserKit\Request;

final class Phalcon5ConnectorTest extends Unit
{
    protected function getPhalconModule(): Phalcon5
    {
        $container = Stub::make('Codeception\Lib\ModuleContainer');
        $module    = new Phalcon5($container);
        $module->_setConfig([
            'bootstrap'  => 'tests/_data/bootstrap.php',
            'cleanup'    => true,
            'savepoints' => true,
            'session'    => 'Codeception\Lib\Connector\Phalcon5\MemorySession'
        ]);
        $module->_initialize();
        return $module;
    }

    public function testConstruct(): void
    {
        $connector = new PhalconConnector();
        $this->assertInstanceOf(PhalconConnector::class, $connector);
    }

    public function testDoRequest(): void
    {
        $module = $this->getPhalconModule();
        $test   = new Codeception\Test\Unit('test');
        $module->_before($test);

        $connector = $module->client;

        // parameters for Request object
        $uri     = '/';
        $method  = 'GET';
        $params  = [
            'first'  => 'one',
            'second' => 'two'
        ];
        $files   = [
            'file' => [
                'name'     => 'SomeFile.ext',
                'type'     => 'text/plain',
                'size'     => 0,
                'tmp_name' => 'SomeFile.ext',
                'error'    => false
            ]
        ];
        $cookies = [
            'token' => 'asdev257'
        ];
        $server  = [
            'HTTP_HOST'   => 'localhost',
            'SERVER_NAME' => 'my pc',
            'SERVER_ADDR' => '127.0.0.1',
        ];
        $content = "this is request content";

        $request = new Request(
            $uri,
            $method,
            $params,
            $files,
            $cookies,
            $server,
            $content
        );

        // send request
        $response = $connector->doRequest($request);
        $this->assertSame(200, $response->getStatusCode());

        /** @var Phalcon\Http\Request $requestService */
        $requestService = $module->grabServiceFromContainer('request');

        // assert request uri
        $this->assertSame($uri, $requestService->getURI());

        // assert request method
        $this->assertSame($method, $requestService->getMethod());

        // assert reques paramters
        $this->assertSame($params['first'], $requestService->get('first'));
        $this->assertSame($params['second'], $requestService->get('second'));

        // assert uploaded file
        $this->assertTrue($requestService->hasFiles());
        /** @var Phalcon\Http\Request\File $uploadedFile */
        $uploadedFile = $requestService->getUploadedFiles()[0];
        $this->assertSame($files['file']['name'], $uploadedFile->getName());
        $this->assertSame($files['file']['tmp_name'], $uploadedFile->getTempName());
        $this->assertSame('ext', $uploadedFile->getExtension());

        // assert server parameter
        $this->assertSame($server['HTTP_HOST'], $requestService->getServer('HTTP_HOST'));

        // assert request body
        $this->assertSame($content, $requestService->getRawBody());

        $module->_after($test);
    }

    public function testDoRequestReplacesDoubleOfInterface(): void
    {
        $module = $this->getPhalconModule();
        $test   = new Codeception\Test\Unit('test');
        $module->_before($test);
        $module->di->setShared('request', Stub::makeEmpty(RequestInterface::class));

        $response = $module->client->doRequest(new Request('/', 'POST', [], [], [], [], 'content'));
        $this->assertSame(200, $response->getStatusCode());

        $requestService = $module->grabServiceFromContainer('request');
        $this->assertInstanceOf(Phalcon\Http\Request::class, $requestService);
        $this->assertSame('content', $requestService->getRawBody());

        $module->_after($test);
    }

    public function testDoRequestSendsCookies(): void
    {
        $module = $this->getPhalconModule();
        $test   = new Codeception\Test\Unit('test');
        $module->_before($test);
        $module->di->get('cookies')->set('token', 'asdev257');

        $response = $module->client->doRequest(new Request('/', 'GET'));

        $cookies = $response->getHeaders()['Set-Cookie'];
        $this->assertCount(1, $cookies);
        $this->assertStringStartsWith('token=asdev257;', $cookies[0]);

        $module->_after($test);
    }

    public function testDoRequestTwice(): void
    {
        $module = $this->getPhalconModule();
        $test   = new Codeception\Test\Unit('test');
        $module->_before($test);

        foreach (['first', 'second'] as $content) {
            $module->client->doRequest(new Request('/', 'POST', [], [], [], [], $content));
            $this->assertSame($content, $module->grabServiceFromContainer('request')->getRawBody());
        }

        $module->_after($test);
    }
}
