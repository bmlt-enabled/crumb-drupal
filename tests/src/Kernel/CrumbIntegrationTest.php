<?php

declare(strict_types=1);

namespace Drupal\Tests\crumb\Kernel;

use Drupal\KernelTests\KernelTestBase;
use GuzzleHttp\Client;
use GuzzleHttp\Handler\MockHandler;
use GuzzleHttp\HandlerStack;
use GuzzleHttp\Middleware;
use GuzzleHttp\Psr7\Response;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;
use Symfony\Component\HttpFoundation\Request;

/**
 * Tests the parts of the module that depend on Drupal core.
 *
 * @group crumb
 */
#[Group('crumb')]
#[RunTestsInSeparateProcesses]
class CrumbIntegrationTest extends KernelTestBase {

  /**
   * {@inheritdoc}
   */
  protected static $modules = ['system', 'user', 'filter', 'path_alias', 'crumb'];

  /**
   * Requests sent to the mocked BMLT server.
   */
  protected array $requests = [];

  /**
   * {@inheritdoc}
   */
  protected function setUp(): void {
    parent::setUp();
    $this->installEntitySchema('path_alias');
    $this->installConfig(['crumb']);
  }

  /**
   * Runs text through the shortcode filter.
   */
  protected function filter(string $text) {
    return $this->container->get('plugin.manager.filter')->createInstance('crumb')->process($text, 'en');
  }

  /**
   * Queues BMLT responses.
   */
  protected function mockHttp(Response ...$responses): void {
    $stack = HandlerStack::create(new MockHandler($responses));
    $stack->push(Middleware::history($this->requests));
    $this->container->set('http_client', new Client(['handler' => $stack]));
  }

  public function testEmptyAttributeRemovesSavedFilter(): void {
    $this->assertStringContainsString('data-service-body="1047,1048"', $this->filter('[crumb]')->getProcessedText());
    $html = $this->filter('[crumb service_body="" view=\'both\' format_ids=17]')->getProcessedText();
    $this->assertStringNotContainsString('data-service-body', $html);
    $this->assertStringContainsString('data-view="both"', $html);
    $this->assertStringContainsString('data-format-ids="17"', $html);
  }

  public function testEncodedAmpersandsAreEscapedOnce(): void {
    foreach (['&amp;', '&'] as $separator) {
      $html = $this->filter('<p>[crumb query="a=1' . $separator . 'b=2"]</p>')->getProcessedText();
      $this->assertStringContainsString('data-query="a=1&amp;b=2"', $html);
    }
    $html = $this->filter('[crumb query="&quot;&gt;&lt;script&gt;"]')->getProcessedText();
    $this->assertStringNotContainsString('<script>', $html);
  }

  public function testMeetingUrlsResolveToBasePath(): void {
    $this->config('crumb.settings')->set('base_path', 'meetings')->save();
    $this->container->get('router.builder')->rebuild();
    $storage = $this->container->get('entity_type.manager')->getStorage('path_alias');
    $storage->create(['path' => '/user/login', 'alias' => '/meetings'])->save();
    $storage->create(['path' => '/user/password', 'alias' => '/meetings/archive'])->save();

    $process = fn(string $path) => $this->container->get('path_processor_manager')->processInbound($path, Request::create($path));
    $this->assertSame('/user/login', $process('/meetings'));
    $this->assertSame('/user/login', $process('/meetings/monday-night-42'));
    $this->assertSame('/user/password', $process('/meetings/archive'));
    $this->assertSame('/meetings-other/x', $process('/meetings-other/x'));

    // A base path that is a system path must not hide that path's own routes.
    $this->config('crumb.settings')->set('base_path', 'user')->save();
    $this->assertSame('/user/register', $process('/user/register'));
    $this->assertSame('/user', $process('/user/monday/night'));
  }

  public function testCounts(): void {
    $in_person = ['service_body_bigint' => '1', 'meeting_name' => 'A', 'venue_type' => '1', 'latitude' => '1.5', 'longitude' => '2'];
    $virtual = ['service_body_bigint' => '1', 'meeting_name' => 'A', 'venue_type' => '2', 'virtual_meeting_link' => 'https://x.test'];
    $this->mockHttp(new Response(200, [], json_encode([$in_person, $in_person, $virtual])), new Response(200, [], '[]'), new Response(500));

    $result = $this->filter('[meeting_count] in [group_count]');
    $this->assertSame('<span class="crumb-meeting-count">3</span> in <span class="crumb-group-count">2</span>', $result->getProcessedText());
    $this->assertSame(3600, $result->getCacheMaxAge());
    $this->assertCount(1, $this->requests, 'Both counts share one cached request.');
    $query = $this->requests[0]['request']->getUri()->getQuery();
    $this->assertStringContainsString('services%5B%5D=1047&services%5B%5D=1048&recursive=1', $query);

    // An empty filter removes the saved one; a true zero is shown.
    $this->assertStringContainsString('>0<', $this->filter('[meeting_count service_body="" server="https://evil.test"]')->getProcessedText());
    $uri = $this->requests[1]['request']->getUri();
    $this->assertSame('latest.aws.bmlt.app', $uri->getHost());
    $this->assertStringNotContainsString('services', $uri->getQuery());

    // Failures print nothing and are retried sooner.
    $result = $this->filter('[meeting_count format_ids="9"]');
    $this->assertSame('', $result->getProcessedText());
    $this->assertSame(60, $result->getCacheMaxAge());
  }

}
