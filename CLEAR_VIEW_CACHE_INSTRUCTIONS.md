# Clear View Cache Instructions

## The Problem
Laravel caches compiled Blade views in `storage/framework/views/`. When you update a Blade file, the old cached version might still be used, causing syntax errors.

## Solution: Clear the View Cache

Run this command on your server:

```bash
php artisan view:clear
```

Or manually delete the cached file:

```bash
rm storage/framework/views/1bb46efe53b1e82fd40407ba50e57d43.php
```

Or delete all cached views:

```bash
rm storage/framework/views/*.php
```

## After Clearing Cache

1. Refresh your browser
2. The view will be recompiled with the new code
3. The syntax error should be gone

## What I Changed

I moved the `@php` block and changed:
- **Before:** `\App\Models\Country::active()` (with leading backslash)
- **After:** `App\Models\Country::active()` (without leading backslash)

The leading backslash in Blade templates can sometimes cause parsing issues in the compiled PHP file.

## If Error Persists

If you still get the error after clearing cache, the issue might be with the PHP version or Blade compiler. In that case, we can use a simpler approach by passing the countries data from the controller instead of querying in the view.
