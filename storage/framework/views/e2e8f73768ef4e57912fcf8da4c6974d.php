<?php $__env->startSection('title', 'SyllabiHub · Signed in'); ?>

<?php $__env->startSection('content'); ?>
    <div class="sh-stack" style="max-width: 720px; margin: 0 auto;">
        <span class="sh-eyebrow">Signed in via FRRS</span>
        <h1 class="sh-title">Welcome to SyllabiHub.</h1>
        <p class="sh-lead">
            Your FRRS context has been verified and your SyllabiHub session is active.
            The full workspace arrives in Phase 4.
        </p>

        <section class="sh-card">
            <div class="sh-card-head">
                <h2 class="sh-title-sm">Session context</h2>
                <span class="sh-badge sh-badge-success">Active</span>
            </div>
            <div class="sh-card-body">
                <div class="sh-status-list">
                    <div class="sh-status-row">
                        <span class="sh-status-label">Role</span>
                        <span class="sh-status-value"><?php echo e(ucfirst($context->role_key ?? 'unknown')); ?></span>
                    </div>
                    <div class="sh-status-row">
                        <span class="sh-status-label">FRRS subject</span>
                        <span class="sh-status-value sh-mono"><?php echo e($identity->subject ?? '—'); ?></span>
                    </div>
                    <div class="sh-status-row">
                        <span class="sh-status-label">Issuer</span>
                        <span class="sh-status-value sh-mono"><?php echo e($identity->issuer ?? '—'); ?></span>
                    </div>
                    <div class="sh-status-row">
                        <span class="sh-status-label">Context</span>
                        <span class="sh-status-value sh-mono"><?php echo e($context->context_id ?? '—'); ?></span>
                    </div>
                </div>
            </div>
            <div class="sh-card-foot">
                <a class="sh-btn sh-btn-secondary sh-btn-sm" href="<?php echo e(route('frrs.back')); ?>">
                    Go back to FRRS
                </a>
            </div>
        </section>

        <div class="sh-notice sh-notice-info">
            <div>
                <div class="sh-notice-title">Phase 2 verification surface</div>
                <div>
                    This page proves the handoff and per-request FRRS context check.
                    Navigation, workspaces and the public catalogue are built in later phases.
                </div>
            </div>
        </div>
    </div>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.public', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH C:\Laravel-Projects\SyllabiHub\resources\views/auth/complete.blade.php ENDPATH**/ ?>