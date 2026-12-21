<?php

use App\Http\Controllers\Admin\AuthController;
use App\Http\Controllers\Admin\BlockController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\IdeaController;
use App\Http\Controllers\Admin\MembershipController;
use App\Http\Controllers\Admin\MenuController;
use App\Http\Controllers\Admin\NewsletterController;
use App\Http\Controllers\Admin\PageController;
use App\Http\Controllers\Admin\ResourceController;
use App\Http\Controllers\Admin\SettingsController;
use App\Http\Controllers\Admin\StatsController;
use App\Http\Controllers\Admin\UserController;
use Illuminate\Support\Facades\Route;

Route::redirect('/', '/admin');

Route::prefix('admin')->name('admin.')->group(function () {

    Route::middleware('guest')->group(function () {
        Route::get('connexion', [AuthController::class, 'showLogin'])->name('login');
        Route::post('connexion', [AuthController::class, 'login'])->middleware('throttle:login')->name('login.attempt');
    });

    Route::middleware(['auth', 'role:admin,communication,redacteur,point_focal,traducteur'])->group(function () {
        Route::post('deconnexion', [AuthController::class, 'logout'])->name('logout');
        Route::get('/', DashboardController::class)->name('dashboard');

        // Pages par blocs (accueil)
        Route::get('pages/{page:slug}', [BlockController::class, 'index'])->name('blocks.index');
        Route::get('blocs/{block}', [BlockController::class, 'edit'])->name('blocks.edit');
        Route::put('blocs/{block}', [BlockController::class, 'update'])->name('blocks.update');
        Route::post('blocs/{block}/deplacer/{direction}', [BlockController::class, 'move'])->whereIn('direction', ['up', 'down'])->name('blocks.move');
        Route::post('blocs/{block}/visibilite', [BlockController::class, 'toggle'])->name('blocks.toggle');
        Route::post('blocs/{block}/restaurer/{revision}', [BlockController::class, 'restore'])->name('blocks.restore');
        Route::post('pages/{page:slug}/blocs', [BlockController::class, 'store'])->name('blocks.store');
        Route::delete('blocs/{block}', [BlockController::class, 'destroy'])->name('blocks.destroy');
        Route::post('blocs/{block}/dupliquer', [BlockController::class, 'duplicate'])->name('blocks.duplicate');

        // Pages du site (bandeau, adresse, référencement)
        Route::get('pages-du-site', [PageController::class, 'index'])->name('pages.index');
        Route::get('pages-du-site/nouvelle', [PageController::class, 'create'])->name('pages.create');
        Route::post('pages-du-site', [PageController::class, 'store'])->name('pages.store');
        Route::get('pages-du-site/{page}', [PageController::class, 'edit'])->whereNumber('page')->name('pages.edit');
        Route::put('pages-du-site/{page}', [PageController::class, 'update'])->whereNumber('page')->name('pages.update');
        Route::post('pages-du-site/{page}/visibilite', [PageController::class, 'toggle'])->whereNumber('page')->name('pages.toggle');
        Route::delete('pages-du-site/{page}', [PageController::class, 'destroy'])->whereNumber('page')->name('pages.destroy');

        // Contenus (actualités, projets, domaines, régions, partenaires, publications)
        Route::get('contenus/{resource}', [ResourceController::class, 'index'])->name('resource.index');
        Route::get('contenus/{resource}/nouveau', [ResourceController::class, 'create'])->name('resource.create');
        Route::post('contenus/{resource}', [ResourceController::class, 'store'])->name('resource.store');
        Route::get('contenus/{resource}/{id}', [ResourceController::class, 'edit'])->whereNumber('id')->name('resource.edit');
        Route::put('contenus/{resource}/{id}', [ResourceController::class, 'update'])->whereNumber('id')->name('resource.update');
        Route::delete('contenus/{resource}/{id}', [ResourceController::class, 'destroy'])->whereNumber('id')->name('resource.destroy');
        Route::post('contenus/{resource}/{id}/deplacer/{direction}', [ResourceController::class, 'move'])->whereNumber('id')->whereIn('direction', ['up', 'down'])->name('resource.move');

        Route::middleware('role:admin,communication')->group(function () {
            Route::get('reglages', [SettingsController::class, 'edit'])->name('settings.edit');
            Route::put('reglages', [SettingsController::class, 'update'])->name('settings.update');

            Route::get('menu', [MenuController::class, 'index'])->name('menu.index');
            Route::post('menu', [MenuController::class, 'store'])->name('menu.store');
            Route::put('menu/{item}', [MenuController::class, 'update'])->name('menu.update');
            Route::delete('menu/{item}', [MenuController::class, 'destroy'])->name('menu.destroy');
            Route::post('menu/{item}/deplacer/{direction}', [MenuController::class, 'move'])->whereIn('direction', ['up', 'down'])->name('menu.move');

            Route::get('idees', [IdeaController::class, 'index'])->name('ideas.index');
            Route::get('idees/export', [IdeaController::class, 'export'])->name('ideas.export');
            Route::get('idees/{idea}', [IdeaController::class, 'show'])->name('ideas.show');
            Route::post('idees/{idea}/traitee', [IdeaController::class, 'toggle'])->name('ideas.toggle');
            Route::delete('idees/{idea}', [IdeaController::class, 'destroy'])->name('ideas.destroy');

            Route::get('statistiques', [StatsController::class, 'index'])->name('stats.index');
            Route::get('statistiques/export', [StatsController::class, 'export'])->name('stats.export');

            Route::get('candidatures', [MembershipController::class, 'index'])->name('memberships.index');
            Route::get('candidatures/export', [MembershipController::class, 'export'])->name('memberships.export');
            Route::get('candidatures/{membership}', [MembershipController::class, 'show'])->name('memberships.show');
            Route::post('candidatures/{membership}/traitee', [MembershipController::class, 'toggle'])->name('memberships.toggle');
            Route::delete('candidatures/{membership}', [MembershipController::class, 'destroy'])->name('memberships.destroy');

            Route::get('newsletter', [NewsletterController::class, 'index'])->name('newsletter.index');
            Route::get('newsletter/export', [NewsletterController::class, 'export'])->name('newsletter.export');
            Route::post('newsletter/{subscriber}/desinscrire', [NewsletterController::class, 'unsubscribe'])->name('newsletter.unsubscribe');
        });

        Route::middleware('role:admin')->group(function () {
            Route::resource('utilisateurs', UserController::class)->parameters(['utilisateurs' => 'user'])->except('show')->names('users');
        });
    });
});
