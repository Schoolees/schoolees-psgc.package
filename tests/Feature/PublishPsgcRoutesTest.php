<?php

namespace Schoolees\Psgc\Tests\Feature;

use Illuminate\Filesystem\Filesystem;
use Mockery;
use Schoolees\Psgc\Console\Commands\PublishPsgcRoutes;
use Schoolees\Psgc\Tests\TestCase;

class PublishPsgcRoutesTest extends TestCase
{
    public function test_failed_publish_leaves_web_routes_untouched(): void
    {
        config()->set('psgc.append_include_on_publish', true);

        $files = Mockery::mock(Filesystem::class);
        $files->shouldNotReceive('put', 'append');

        $command = new class ($files) extends PublishPsgcRoutes
        {
            public function option($key = null)
            {
                return false;
            }

            public function call($command, array $arguments = []): int
            {
                return self::FAILURE;
            }
        };

        $this->assertSame(1, $command->handle());
    }
}
