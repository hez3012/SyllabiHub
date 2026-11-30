
<?php
    $actor = \App\Support\Http\ActorContext::fromRequest(request());
    $permissions = app(\App\Support\Rbac\PermissionEvaluator::class);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="<?php echo e(csrf_token()); ?>">
    <title><?php echo $__env->yieldContent('title', 'SyllabiHub'); ?></title>
    <?php echo app('Illuminate\Foundation\Vite')(['resources/css/app.css', 'resources/js/app.js']); ?>
</head>
<body>
    <div class="sh-shell">
        <aside class="sh-sidebar" aria-label="Primary navigation">
            <a class="sh-brand" href="<?php echo e(route('frrs.complete')); ?>">
                <span class="sh-brand-mark" aria-hidden="true">S</span>
                <span class="sh-brand-name">SyllabiHub</span>
            </a>

            <nav class="sh-nav" aria-label="Workspace sections">
                <a class="sh-nav-link" href="<?php echo e(route('frrs.complete')); ?>">Session</a>

                <?php if($actor && $permissions->allows($actor, 'rbac.profiles.view')): ?>
                    <a class="sh-nav-link" href="<?php echo e(route('rbac.checklists')); ?>">Permission checklists</a>
                <?php endif; ?>

                <?php if($actor && $permissions->allows($actor, 'rbac.overrides.view')): ?>
                    <a class="sh-nav-link" href="<?php echo e(route('rbac.overrides')); ?>">Account overrides</a>
                <?php endif; ?>

                <?php if($actor && $permissions->allows($actor, 'rbac.overrides.delegate')): ?>
                    <a class="sh-nav-link" href="<?php echo e(route('rbac.delegations')); ?>">Delegations</a>
                <?php endif; ?>

                <?php if($actor && $permissions->allows($actor, 'rbac.permissions.audit.view')): ?>
                    <a class="sh-nav-link" href="<?php echo e(route('rbac.history')); ?>">Permission history</a>
                <?php endif; ?>
            </nav>

            <div style="margin-top: auto;">
                <a class="sh-btn sh-btn-secondary sh-btn-sm" href="<?php echo e(route('frrs.back')); ?>">
                    Go back to FRRS
                </a>
            </div>
        </aside>

        <div>
            <header class="sh-topbar">
                <div class="sh-row">
                    <strong><?php echo $__env->yieldContent('heading', 'Workspace'); ?></strong>
                </div>
                <span class="sh-role-chip">
                    <?php echo e($actor ? ucfirst($actor['role_key']).' (via FRRS)' : 'Role context pending'); ?>

                </span>
            </header>

            <main class="sh-content">
                <?php if(session('status')): ?>
                    <div class="sh-notice sh-notice-success" style="margin-bottom: 16px;">
                        <div>
                            <div class="sh-notice-title">Saved</div>
                            <div><?php echo e(session('status')); ?></div>
                        </div>
                    </div>
                <?php endif; ?>

                <?php if($errors->any()): ?>
                    <div class="sh-notice sh-notice-danger" style="margin-bottom: 16px;">
                        <div>
                            <div class="sh-notice-title">Action not completed</div>
                            <div><?php echo e($errors->first()); ?></div>
                        </div>
                    </div>
                <?php endif; ?>

                <?php echo $__env->yieldContent('content'); ?>
            </main>
        </div>
    </div>
</body>
</html>
<?php /**PATH C:\Laravel-Projects\SyllabiHub\resources\views/layouts/app.blade.php ENDPATH**/ ?>