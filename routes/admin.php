<?php
declare(strict_types=1);

/** @var App\Core\Router $router  Admin panel lives at /adminhiring */

$A = '/adminhiring';
$id = '{id:\d+}';

// Authentication
$router->get($A, 'Admin\AuthController@login');
$router->post($A . '/login', 'Admin\AuthController@doLogin');
$router->post($A . '/2fa', 'Admin\AuthController@twoFactor');
$router->post($A . '/2fa/cancel', 'Admin\AuthController@cancel2fa');
$router->post($A . '/logout', 'Admin\AuthController@logout');

$router->get($A . '/dashboard', 'Admin\DashboardController@index');

// Jobs
$router->get($A . '/jobs', 'Admin\JobsController@index');
$router->get($A . '/jobs/new', 'Admin\JobsController@create');
$router->get($A . "/jobs/{$id}/edit", 'Admin\JobsController@edit');
$router->post($A . '/jobs/save', 'Admin\JobsController@save');
$router->post($A . '/jobs/bulk', 'Admin\JobsController@bulk');
$router->post($A . "/jobs/{$id}/restore/{rev:\d+}", 'Admin\JobsController@restore');

// Opportunities
$router->get($A . '/opportunities', 'Admin\OpportunitiesController@index');
$router->get($A . '/opportunities/new', 'Admin\OpportunitiesController@create');
$router->get($A . "/opportunities/{$id}/edit", 'Admin\OpportunitiesController@edit');
$router->post($A . '/opportunities/save', 'Admin\OpportunitiesController@save');
$router->post($A . '/opportunities/bulk', 'Admin\OpportunitiesController@bulk');
$router->post($A . "/opportunities/{$id}/restore/{rev:\d+}", 'Admin\PostsController@restore');

// Blog & news
$router->get($A . '/posts', 'Admin\PostsController@index');
$router->get($A . '/posts/new', 'Admin\PostsController@create');
$router->get($A . "/posts/{$id}/edit", 'Admin\PostsController@edit');
$router->post($A . '/posts/save', 'Admin\PostsController@save');
$router->post($A . '/posts/bulk', 'Admin\PostsController@bulk');
$router->post($A . "/posts/{$id}/restore/{rev:\d+}", 'Admin\PostsController@restore');

// Pages, organisations, categories, media
$router->get($A . '/pages', 'Admin\SiteController@pages');
$router->get($A . '/pages/{id:\d+|new}/edit', 'Admin\SiteController@pageEdit');
$router->post($A . '/pages/save', 'Admin\SiteController@pageSave');
$router->post($A . '/pages/preview', 'Admin\SiteController@pagePreview');
$router->get($A . '/organisations', 'Admin\SiteController@orgs');
$router->get($A . '/organisations/{id:\d+|new}/edit', 'Admin\SiteController@orgEdit');
$router->post($A . '/organisations/save', 'Admin\SiteController@orgSave');
$router->post($A . '/organisations/merge', 'Admin\SiteController@orgMerge');
$router->post($A . '/organisations/find-logos', 'Admin\SiteController@orgFindLogos');
$router->get($A . '/logos', 'Admin\LogosController@index');
$router->post($A . '/logos/run', 'Admin\LogosController@run');
$router->post($A . '/logos/set', 'Admin\LogosController@set');
$router->post($A . "/organisations/{$id}/delete", 'Admin\SiteController@orgDelete');
$router->get($A . '/categories', 'Admin\SiteController@categories');
$router->post($A . '/categories/save', 'Admin\SiteController@categorySave');
$router->post($A . '/categories/reclassify', 'Admin\SiteController@reclassify');
$router->get($A . '/media', 'Admin\SiteController@media');
$router->post($A . '/media/upload', 'Admin\SiteController@mediaUpload');
$router->post($A . "/media/{$id}/delete", 'Admin\SiteController@mediaDelete');

// Scraper
$router->get($A . '/sources', 'Admin\ScraperController@sources');
$router->get($A . '/sources/{id:\d+|new}/edit', 'Admin\ScraperController@sourceEdit');
$router->post($A . '/sources/save', 'Admin\ScraperController@sourceSave');
$router->post($A . "/sources/{$id}/test", 'Admin\ScraperController@sourceTest');
$router->post($A . "/sources/{$id}/run", 'Admin\ScraperController@sourceRun');
$router->post($A . "/sources/{$id}/toggle", 'Admin\ScraperController@sourceToggle');
$router->post($A . "/sources/{$id}/delete", 'Admin\ScraperController@sourceDelete');
$router->post($A . "/source-requests/{$id}/approve", 'Admin\ScraperController@requestApprove');
$router->post($A . "/source-requests/{$id}/reject", 'Admin\ScraperController@requestReject');
$router->post($A . '/scraper/run', 'Admin\ScraperController@sourceRun');
$router->post($A . "/opportunity-sources/{$id}/run", 'Admin\ScraperController@oppSourceRun');
$router->post($A . "/opportunity-sources/{$id}/toggle", 'Admin\ScraperController@oppSourceToggle');
$router->post($A . '/scraper/expiry', 'Admin\ScraperController@expiry');
$router->get($A . '/runs', 'Admin\ScraperController@runs');
$router->get($A . "/runs/{$id}", 'Admin\ScraperController@run');
$router->get($A . '/logs', 'Admin\ScraperController@logs');
$router->get($A . '/raw', 'Admin\ScraperController@raw');
$router->get($A . "/raw/{$id}", 'Admin\ScraperController@rawShow');
$router->get($A . '/duplicates', 'Admin\ScraperController@duplicates');
$router->post($A . '/duplicates/merge-all', 'Admin\ScraperController@duplicatesMergeAll');
$router->post($A . "/duplicates/{$id}", 'Admin\ScraperController@duplicateDecide');

// Inbox, newsletter, alerts
$router->get($A . '/messages', 'Admin\InboxController@messages');
$router->post($A . '/messages/bulk', 'Admin\InboxController@messagesBulk');
$router->get($A . "/messages/{$id}", 'Admin\InboxController@message');
$router->post($A . "/messages/{$id}", 'Admin\InboxController@messageUpdate');
$router->get($A . '/reports', 'Admin\InboxController@reports');
$router->post($A . "/reports/{$id}", 'Admin\InboxController@reportUpdate');
$router->get($A . '/newsletter', 'Admin\InboxController@subscribers');
$router->post($A . '/newsletter', 'Admin\InboxController@subscribersAction');
$router->get($A . '/newsletter/campaigns', 'Admin\InboxController@campaigns');
$router->get($A . '/newsletter/campaigns/{id:\d+|new}', 'Admin\InboxController@campaignEdit');
$router->post($A . '/newsletter/campaigns/save', 'Admin\InboxController@campaignSave');
$router->post($A . '/newsletter/campaigns/preview', 'Admin\InboxController@campaignPreview');
$router->post($A . "/newsletter/campaigns/{$id}/action", 'Admin\InboxController@campaignAction');
$router->get($A . '/alerts', 'Admin\InboxController@alerts');
$router->post($A . '/alerts/bulk', 'Admin\InboxController@alertsBulk');
$router->get($A . '/alerts/design', 'Admin\InboxController@alertDesign');
$router->post($A . '/alerts/design', 'Admin\InboxController@alertDesignSave');
$router->get($A . '/alerts/design/preview', 'Admin\InboxController@alertPreview');
// Job seekers, Pro requests, promotions
$router->get($A . '/candidates', 'Admin\PeopleController@candidates');
$router->get($A . '/export/users.csv', 'Admin\PeopleController@exportUsers');
$router->get($A . '/candidates/{id:\d+}', 'Admin\PeopleController@candidate');
$router->post($A . '/candidates/{id:\d+}', 'Admin\PeopleController@candidateAction');
$router->get($A . '/candidates/{id:\d+}/cv', 'Admin\PeopleController@candidateCv');
$router->get($A . '/pro-requests', 'Admin\PeopleController@proRequests');
$router->post($A . '/pro-requests/{id:\d+}', 'Admin\PeopleController@proRequestAction');
$router->get($A . '/promotions', 'Admin\PeopleController@promotions');
$router->get($A . '/promotions/{id:\d+|new}', 'Admin\PeopleController@promotionEdit');
$router->post($A . '/promotions/save', 'Admin\PeopleController@promotionSave');
$router->post($A . '/promotions/{id:\d+}/action', 'Admin\PeopleController@promotionAction');
$router->get($A . "/alerts/{$id}", 'Admin\InboxController@alertEdit');
$router->post($A . "/alerts/{$id}", 'Admin\InboxController@alertAction');

// System
$router->get($A . '/ads', 'Admin\SystemController@ads');
$router->post($A . '/ads', 'Admin\SystemController@adsSave');
$router->get($A . '/users', 'Admin\SystemController@users');
$router->get($A . '/users/{id:\d+|new}/edit', 'Admin\SystemController@userEdit');
$router->post($A . '/users/save', 'Admin\SystemController@userSave');
$router->post($A . "/users/{$id}/action", 'Admin\SystemController@userAction');
$router->get($A . '/seo', 'Admin\SeoController@index');
$router->post($A . '/seo/run', 'Admin\SeoController@run');
$router->get($A . '/seo/edit', 'Admin\SeoController@edit');
$router->post($A . '/seo/edit', 'Admin\SeoController@save');
$router->post($A . '/seo/delete', 'Admin\SeoController@delete');
$router->post($A . '/seo/indexnow', 'Admin\SeoController@indexNow');
$router->get($A . '/settings', 'Admin\SystemController@settings');
$router->post($A . '/settings', 'Admin\SystemController@settingsSave');
$router->post($A . '/settings/test-email', 'Admin\SystemController@testEmail');
$router->post($A . '/settings/indexing-test', 'Admin\SystemController@indexingTest');
$router->post($A . '/settings/indexing-run', 'Admin\SystemController@indexingRun');
$router->get($A . '/audit', 'Admin\SystemController@audit');
$router->get($A . '/health', 'Admin\SystemController@health');
$router->get($A . '/profile', 'Admin\SystemController@profile');
$router->post($A . '/profile', 'Admin\SystemController@profileSave');
$router->post($A . '/tools', 'Admin\SystemController@tools');
