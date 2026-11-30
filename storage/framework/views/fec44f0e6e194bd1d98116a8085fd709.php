<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="<?php echo e(csrf_token()); ?>">
    <title><?php echo $__env->yieldContent('title', 'SyllabiHub'); ?></title>
    <?php echo app('Illuminate\Foundation\Vite')(['resources/css/app.css', 'resources/js/app.js']); ?>
</head>
<body class="sh-public">
    <a class="visually-hidden-focusable" href="#main">Skip to content</a>

    <header class="sh-public-header">
        <a class="sh-brand" href="<?php echo e(url('/')); ?>" aria-label="SyllabiHub home">
            <span class="sh-brand-mark" aria-hidden="true">S</span>
            <span class="sh-brand-name">SyllabiHub</span>
        </a>

        <span class="sh-badge sh-badge-neutral" title="Application environment">
            <?php echo e(app()->environment()); ?>

        </span>
    </header>

    <main id="main" class="sh-public-main">
        <?php echo $__env->yieldContent('content'); ?>
    </main>

    <footer class="sh-public-footer">
        <span>SyllabiHub · PUP-Taguig</span>
        <span class="sh-muted">Foundation build</span>
    </footer>
</body>
</html>
<?php /**PATH C:\Laravel-Projects\SyllabiHub\resources\views/layouts/public.blade.php ENDPATH**/ ?>