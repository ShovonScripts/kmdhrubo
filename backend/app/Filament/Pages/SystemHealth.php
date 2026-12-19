<?php

declare(strict_types=1);

namespace App\Filament\Pages;

use Filament\Pages\Page;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Throwable;

class SystemHealth extends Page
{
    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-heart';

    protected static string|\UnitEnum|null $navigationGroup = 'Configuration';

    protected static ?int $navigationSort = 3;

    protected static ?string $title = 'System Health';

    protected string $view = 'filament.pages.system-health';

    /** @var list<array{name: string, status: string, detail: string}> */
    public array $checks = [];

    public static function canAccess(): bool
    {
        return (bool) Auth::user()?->can('system.health');
    }

    public function mount(): void
    {
        $dbStatus = 'ok';
        $dbDetail = 'Connected';
        try {
            DB::select('SELECT 1');
        } catch (Throwable $e) {
            $dbStatus = 'failed';
            $dbDetail = $e->getMessage();
        }

        $storageWritable = is_writable(storage_path('app'));
        $failedJobs = DB::table('failed_jobs')->count();

        $this->checks = [
            [
                'name' => 'Database',
                'status' => $dbStatus,
                'detail' => $dbDetail.' ('.DB::getDriverName().')',
            ],
            [
                'name' => 'Storage Disk',
                'status' => $storageWritable ? 'ok' : 'failed',
                'detail' => $storageWritable ? 'Writable' : 'Not writable',
            ],
            [
                'name' => 'Failed Jobs',
                'status' => $failedJobs === 0 ? 'ok' : 'warning',
                'detail' => "{$failedJobs} failed job(s)",
            ],
            [
                'name' => 'Runtime',
                'status' => 'ok',
                'detail' => 'PHP '.PHP_VERSION.' · Laravel '.app()->version(),
            ],
        ];
    }
}
