<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;

class TestFirebaseConnection extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'firebase:test';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Test Firebase messaging service connectivity.';

    public function handle()
    {
        try {
            $messaging = app('firebase.messaging');
            $this->info('Koneksi Firebase berhasil!');
            $this->info('Class: ' . get_class($messaging));
        } catch (\Throwable $e) {
            $this->error('Koneksi Firebase GAGAL: ' . $e->getMessage());
            $this->error('File: ' . $e->getFile() . ':' . $e->getLine());
        }
    }
}
