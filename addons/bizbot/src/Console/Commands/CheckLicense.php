<?php

namespace Addons\Bizbot\Console\Commands;

use Illuminate\Console\Command;
use Addons\Bizbot\Services\BizbotLicenseService;

class CheckLicense extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'bizbot:check-license';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Daily check of Bizbot license validity';

    protected $licenseService;

    /**
     * Create a new command instance.
     *
     * @return void
     */
    public function __construct(BizbotLicenseService $licenseService)
    {
        parent::__construct();
        $this->licenseService = $licenseService;
    }

    /**
     * Execute the console command.
     *
     * @return int
     */
    public function handle()
    {
        $this->info('Checking Bizbot License...');
        
        $this->licenseService->checkPeriodic();
        
        $this->info('License check completed.');
        return 0;
    }
}
