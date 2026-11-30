<?php $__env->startSection('title', 'SyllabiHub · Foundation'); ?>

<?php $__env->startSection('content'); ?>
    <div class="sh-stack" style="gap: var(--sh-space-10);">
        <section class="sh-stack" style="max-width: 760px;">
            <span class="sh-eyebrow">Rebuild · Phase 1</span>
            <h1 class="sh-title">Foundation is ready.</h1>
            <p class="sh-lead">
                The application has been rebuilt on a clean Laravel foundation with the approved
                design system, database isolation and document libraries. Authentication, RBAC,
                templates and authoring arrive in the next phases.
            </p>
        </section>

        <div class="row g-4">
            <div class="col-lg-7">
                <section class="sh-card h-100">
                    <div class="sh-card-head">
                        <div>
                            <h2 class="sh-title-sm">Environment</h2>
                            <p class="sh-muted" style="font-size: 13px;">Verified foundation values</p>
                        </div>
                        <span class="sh-badge sh-badge-success">Ready</span>
                    </div>
                    <div class="sh-card-body">
                        <div class="sh-status-list">
                            <div class="sh-status-row">
                                <span class="sh-status-label">Application</span>
                                <span class="sh-status-value">SyllabiHub</span>
                            </div>
                            <div class="sh-status-row">
                                <span class="sh-status-label">Laravel</span>
                                <span class="sh-status-value sh-mono"><?php echo e(app()->version()); ?></span>
                            </div>
                            <div class="sh-status-row">
                                <span class="sh-status-label">PHP</span>
                                <span class="sh-status-value sh-mono"><?php echo e(PHP_VERSION); ?></span>
                            </div>
                            <div class="sh-status-row">
                                <span class="sh-status-label">Database</span>
                                <span class="sh-status-value sh-mono"><?php echo e(config('database.connections.mysql.database')); ?></span>
                            </div>
                            <div class="sh-status-row">
                                <span class="sh-status-label">Frontend</span>
                                <span class="sh-status-value">Bootstrap 5.3 · Alpine.js · Lucide</span>
                            </div>
                            <div class="sh-status-row">
                                <span class="sh-status-label">Documents</span>
                                <span class="sh-status-value">PHPWord · mPDF</span>
                            </div>
                        </div>
                    </div>
                    <div class="sh-card-foot">
                        <a class="sh-btn sh-btn-secondary sh-btn-sm" href="<?php echo e(url('/up')); ?>">
                            System health
                        </a>
                    </div>
                </section>
            </div>

            <div class="col-lg-5">
                <section class="sh-card h-100">
                    <div class="sh-card-head">
                        <h2 class="sh-title-sm">Next phase</h2>
                        <span class="sh-badge sh-badge-brand">Phase 2</span>
                    </div>
                    <div class="sh-card-body sh-stack">
                        <p class="sh-lead" style="font-size: 14px;">
                            Authentication handoff between SyllabiHub and FRRS, including
                            session validity, revocation and CSRF isolation.
                        </p>

                        <div class="sh-notice sh-notice-info">
                            <div>
                                <div class="sh-notice-title">Foundation only</div>
                                <div>
                                    No login, workspace or public catalogue is exposed yet.
                                    Those surfaces are built in their approved phases.
                                </div>
                            </div>
                        </div>
                    </div>
                </section>
            </div>
        </div>
    </div>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.public', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH C:\Laravel-Projects\SyllabiHub\resources\views/home.blade.php ENDPATH**/ ?>