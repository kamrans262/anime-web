<?php
namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    public function createApplication()
    {
        // This executes before RefreshDatabase and before a configured DB is opened.
        if(is_file(dirname(__DIR__).'/bootstrap/cache/config.php'))throw new \RuntimeException('Clear configuration cache before testing.');
        $app=parent::createApplication();
        $driver=$app['config']->get('database.default');
        $config=$app['config']->get('database.connections.'.$driver);
        $sqlite=$driver==='sqlite' && ($config['database']??null)===':memory:';
        $mysql=$driver==='mysql' && getenv('DONGHUA_CI_MYSQL')==='1' && ($config['database']??null)==='donghua_test'
            && in_array($config['host']??null,['127.0.0.1','localhost'],true) && empty($config['url']);
        if(!$app->environment('testing') || (!$sqlite && !$mysql))throw new \RuntimeException('Unsafe test database; refusing to run.');
        return $app;
    }
}
