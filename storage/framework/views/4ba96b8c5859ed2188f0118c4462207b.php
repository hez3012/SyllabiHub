<?php $__env->startSection('title', 'Permission history'); ?>
<?php $__env->startSection('heading', 'Permission history'); ?>

<?php $__env->startSection('content'); ?>
    <div class="sh-stack">
        <p class="sh-lead">
            Audit events for checklist changes, overrides and delegations.
            Metadata only; no secrets or document content.
        </p>

        <section class="sh-card">
            <div class="sh-card-head">
                <h2 class="sh-title-sm">Recent events</h2>
                <span class="sh-badge sh-badge-neutral"><?php echo e($events->count()); ?></span>
            </div>
            <div class="sh-card-body">
                <?php if($events->isEmpty()): ?>
                    <div class="sh-empty">
                        <div class="sh-empty-title">No permission events yet.</div>
                        <div>Changes will appear here after the first governance action.</div>
                    </div>
                <?php else: ?>
                    <div class="sh-table-wrap">
                        <table class="sh-table">
                            <thead>
                            <tr>
                                <th>When</th>
                                <th>Event</th>
                                <th>Actor</th>
                                <th>Action</th>
                                <th>Resource</th>
                                <th>Result</th>
                            </tr>
                            </thead>
                            <tbody>
                            <?php $__currentLoopData = $events; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $event): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                <tr>
                                    <td class="sh-mono" style="font-size: 12px;"><?php echo e($event->created_at?->format('Y-m-d H:i')); ?></td>
                                    <td class="sh-mono" style="font-size: 12px;"><?php echo e($event->event_key); ?></td>
                                    <td>
                                        <div class="sh-mono"><?php echo e($event->actor_subject ?? '—'); ?></div>
                                        <div class="sh-muted" style="font-size: 12px;"><?php echo e($event->actor_role_key ?? ''); ?></div>
                                    </td>
                                    <td><?php echo e($event->action); ?></td>
                                    <td class="sh-mono" style="font-size: 12px;"><?php echo e($event->resource_ref ?? '—'); ?></td>
                                    <td>
                                        <span class="sh-badge <?php echo e($event->result === 'success' ? 'sh-badge-success' : 'sh-badge-danger'); ?>">
                                            <?php echo e($event->result); ?>

                                        </span>
                                    </td>
                                </tr>
                            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </div>
        </section>
    </div>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.app', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH C:\Laravel-Projects\SyllabiHub\resources\views/rbac/history.blade.php ENDPATH**/ ?>