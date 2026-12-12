<?php

declare(strict_types=1);

namespace IndianOpinion\SseChatWidget\Tests\Unit;

use IndianOpinion\SseChatWidget\Http\RestController;
use PHPUnit\Framework\TestCase;

/**
 * Issue 24: a 405 must not advertise PUT, PATCH and DELETE in Allow.
 */
final class RestAllowHeaderTest extends TestCase
{
    protected function setUp(): void
    {
        \WpStub::reset();
        $GLOBALS['__stub_rest_routes'] = [];
    }

    public function testRegisterHooksTheAllowFilterAfterCore(): void
    {
        RestController::register();
        self::assertCount(3, $GLOBALS['__stub_rest_routes']);
        self::assertSame([[RestController::class, 'allowHeader'], 3], \WpStub::$filters['rest_post_dispatch'][11][0] ?? null);
    }

    /**
     * @return array<string, array{0: string}>
     */
    public static function methods(): array
    {
        return ['GET' => ['GET'], 'PUT' => ['PUT'], 'PATCH' => ['PATCH'], 'DELETE' => ['DELETE'], 'POST' => ['POST']];
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('methods')]
    public function testOurRoutesAdvertiseOnlyPost(string $method): void
    {
        RestController::register();
        foreach (['session', 'stream', 'forget'] as $route) {
            $response = new \WP_REST_Response(['code' => 'bad_request'], 405);
            // What core's rest_send_allow_header leaves at priority 10.
            $response->header('Allow', 'GET, POST, PUT, PATCH, DELETE');
            $out = apply_filters('rest_post_dispatch', $response, null, new \WP_REST_Request($method, '/sse-chat/v1/' . $route));
            self::assertInstanceOf(\WP_REST_Response::class, $out);
            self::assertSame('POST', $out->get_headers()['Allow'], $route);
        }
    }

    public function testOtherRoutesAreLeftAlone(): void
    {
        RestController::register();
        $response = new \WP_REST_Response([], 200);
        $response->header('Allow', 'GET, POST, PUT, PATCH, DELETE');
        foreach (['/wp/v2/posts', '/sse-chat/v10/session', '/sse-chat/v1'] as $route) {
            $out = apply_filters('rest_post_dispatch', $response, null, new \WP_REST_Request('GET', $route));
            self::assertSame('GET, POST, PUT, PATCH, DELETE', $out->get_headers()['Allow'], $route);
        }
    }

    public function testRegisteredMethodsStillIncludeEveryVerbSoWrongMethodsGet405(): void
    {
        RestController::register();
        foreach ($GLOBALS['__stub_rest_routes'] as [, , $args]) {
            self::assertSame(['GET', 'POST', 'PUT', 'PATCH', 'DELETE'], $args['methods']);
        }
    }
}
