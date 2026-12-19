<?php

declare(strict_types=1);

namespace App\Providers;

use App\Listeners\RecordLoginMetadata;
use App\Models\Achievement;
use App\Models\Album;
use App\Models\Category;
use App\Models\Education;
use App\Models\Experience;
use App\Models\Media;
use App\Models\Page;
use App\Models\Photo;
use App\Models\Post;
use App\Models\Profile;
use App\Models\Publication;
use App\Models\ResearchProject;
use App\Models\TalkShow;
use App\Models\User;
use App\Policies\RolePolicy;
use Illuminate\Auth\Events\Login;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Spatie\Permission\Models\Role;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        Model::shouldBeStrict(! app()->isProduction());

        Relation::enforceMorphMap([
            'user' => User::class,
            'profile' => Profile::class,
            'education' => Education::class,
            'experience' => Experience::class,
            'category' => Category::class,
            'media' => Media::class,
            'post' => Post::class,
            'page' => Page::class,
            'talk_show' => TalkShow::class,
            'publication' => Publication::class,
            'research_project' => ResearchProject::class,
            'album' => Album::class,
            'photo' => Photo::class,
            'achievement' => Achievement::class,
        ]);

        Gate::policy(Role::class, RolePolicy::class);

        Event::listen(Login::class, RecordLoginMetadata::class);

        RateLimiter::for('api-read', function (Request $request): Limit {
            return Limit::perMinute(120)->by($request->ip() ?? 'unknown');
        });

        RateLimiter::for('contact', function (Request $request): Limit {
            return Limit::perHour(5)->by($request->ip() ?? 'unknown');
        });
    }
}
