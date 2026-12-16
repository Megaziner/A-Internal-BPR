<?php
namespace Tests;
use Illuminate\Foundation\Testing\TestCase as FrameworkCase;
abstract class TestCase extends FrameworkCase {
    public function createApplication(): \Illuminate\Foundation\Application {
        $app=parent::createApplication();$config=$app->make('config');
        $driver=$config->get('database.default');
        $name=$config->get('database.connections.'.$driver.'.database');
        if(!(($driver==='sqlite' && $name===':memory:') || ($driver==='mysql' && $name==='monitoring_bpr_test'))){
            throw new \RuntimeException('Pengujian memerlukan SQLite :memory: atau database khusus monitoring_bpr_test.');
        }
        return $app;
    }
}
