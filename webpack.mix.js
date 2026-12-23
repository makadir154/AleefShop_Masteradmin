const mix = require('laravel-mix');

/*
 |--------------------------------------------------------------------------
 | Mix Asset Management
 |--------------------------------------------------------------------------
 |
 | Mix provides a clean, fluent API for defining some Webpack build steps
 | for your Laravel applications. By default, we are compiling the CSS
 | file for the application as well as bundling up all the JS files.
 |
 */

mix.js('resources/js/app.js', 'public/js')
    .postCss('resources/css/app.css', 'public/css', [
        //
    ]);

// AleefShop Reward / Rank workspace styles (Tailwind prefix prevents theme collisions).
mix.postCss('resources/css/aleefshop-rewards.css', 'public/css', [
    require('tailwindcss')('./tailwind.reward.config.js'),
    require('autoprefixer'),
]);
