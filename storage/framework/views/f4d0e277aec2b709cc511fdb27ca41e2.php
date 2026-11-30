<?php $__env->startSection('title', 'Account overrides'); ?>
<?php $__env->startSection('heading', 'Account overrides'); ?>

<?php $__env->startSection('content'); ?>
    <div class="sh-stack">
        <p class="sh-lead">
            Individual overrides are scoped to issuer + subject + selected FRRS role.
            Admin may manage the modules it administers; Super Admin governs globally.
            Protected keys and self-targeting are always refused.
        </p>

        <section class="sh-card">
            <div class="sh-card-head">
                <h2 class="sh-title-sm">Create override</h2>
                <span class="sh-badge sh-badge-brand">Scoped</span>
            </div>
            <div class="sh-card-body">
                <form method="POST" action="<?php echo e(route('rbac.overrides.store')); ?>" class="sh-stack">
                    <?php echo csrf_field(); ?>

                    <div class="row g-3">
                        <div class="col-md-4">
                            <label class="sh-label" for="target_issuer">FRRS issuer</label>
                            <input class="sh-input" id="target_issuer" name="target_issuer"
                                   value="<?php echo e(old('target_issuer', config('services.frrs.issuer'))); ?>" required>
                        </div>
                        <div class="col-md-4">
                            <label class="sh-label" for="target_subject">FRRS subject</label>
                            <input class="sh-input" id="target_subject" name="target_subject"
                                   value="<?php echo e(old('target_subject')); ?>" placeholder="e.g. 12" required>
                        </div>
                        <div class="col-md-4">
                            <label class="sh-label" for="target_role">Selected role</label>
                            <select class="sh-select" id="target_role" name="target_role">
                                <?php $__currentLoopData = $profiles; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $p): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                    <option value="<?php echo e($p); ?>" <?php if(old('target_role') === $p): echo 'selected'; endif; ?>><?php echo e(ucfirst($p)); ?></option>
                                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                            </select>
                        </div>
                    </div>

                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="sh-label" for="permission_key">Permission</label>
                            <select class="sh-select" id="permission_key" name="permission_key">
                                <?php $__currentLoopData = $categories; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $categoryKey => $categoryLabel): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                    <optgroup label="<?php echo e($categoryLabel); ?>">
                                        <?php $__currentLoopData = $keys; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $key => $definition): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                            <?php if($definition['category'] === $categoryKey && ! $definition['protected']): ?>
                                                <option value="<?php echo e($key); ?>" <?php if(old('permission_key') === $key): echo 'selected'; endif; ?>>
                                                    <?php echo e($definition['label']); ?> (<?php echo e($key); ?>)
                                                </option>
                                            <?php endif; ?>
                                        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                                    </optgroup>
                                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                            </select>
                        </div>
                        <div class="col-md-3">
                            <label class="sh-label" for="effect">Effect</label>
                            <select class="sh-select" id="effect" name="effect">
                                <option value="allow">Allow</option>
                                <option value="deny">Deny</option>
                            </select>
                        </div>
                        <div class="col-md-3">
                            <label class="sh-label" for="expires_at">Expires (optional)</label>
                            <input class="sh-input" id="expires_at" type="datetime-local" name="expires_at" value="<?php echo e(old('expires_at')); ?>">
                        </div>
                    </div>

                    <div>
                        <label class="sh-label" for="reason">Reason (optional)</label>
                        <input class="sh-input" id="reason" name="reason" value="<?php echo e(old('reason')); ?>" maxlength="200">
                    </div>

                    <div>
                        <button class="sh-btn sh-btn-primary" type="submit">Save override</button>
                    </div>
                </form>
            </div>
        </section>

        <section class="sh-card">
            <div class="sh-card-head">
                <h2 class="sh-title-sm">Recent overrides</h2>
                <span class="sh-badge sh-badge-neutral"><?php echo e($overrides->count()); ?></span>
            </div>
            <div class="sh-card-body">
                <?php if($overrides->isEmpty()): ?>
                    <div class="sh-empty">
                        <div class="sh-empty-title">No overrides yet.</div>
                        <div>Create one above when an account needs a scoped exception.</div>
                    </div>
                <?php else: ?>
                    <div class="sh-table-wrap">
                        <table class="sh-table">
                            <thead>
                            <tr>
                                <th>Target</th>
                                <th>Role</th>
                                <th>Permission</th>
                                <th>Effect</th>
                                <th>Status</th>
                                <th></th>
                            </tr>
                            </thead>
                            <tbody>
                            <?php $__currentLoopData = $overrides; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $override): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                <tr>
                                    <td>
                                        <div class="sh-mono"><?php echo e($override->subject); ?></div>
                                        <div class="sh-muted" style="font-size: 12px;"><?php echo e($override->issuer); ?></div>
                                    </td>
                                    <td><?php echo e(ucfirst($override->role_key)); ?></td>
                                    <td>
                                        <div><?php echo e($keys[$override->permission_key]['label'] ?? $override->permission_key); ?></div>
                                        <div class="sh-muted sh-mono" style="font-size: 12px;"><?php echo e($override->permission_key); ?></div>
                                    </td>
                                    <td>
                                        <span class="sh-badge <?php echo e($override->effect === 'allow' ? 'sh-badge-success' : 'sh-badge-danger'); ?>">
                                            <?php echo e($override->effect); ?>

                                        </span>
                                    </td>
                                    <td>
                                        <?php if($override->revoked_at): ?>
                                            <span class="sh-badge sh-badge-neutral">Revoked</span>
                                        <?php elseif($override->expires_at && $override->expires_at->isPast()): ?>
                                            <span class="sh-badge sh-badge-warning">Expired</span>
                                        <?php else: ?>
                                            <span class="sh-badge sh-badge-success">Active</span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <?php if(! $override->revoked_at): ?>
                                            <form method="POST" action="<?php echo e(route('rbac.overrides.revoke', $override)); ?>">
                                                <?php echo csrf_field(); ?>
                                                <button class="sh-btn sh-btn-secondary sh-btn-sm" type="submit">Revoke</button>
                                            </form>
                                        <?php endif; ?>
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

<?php echo $__env->make('layouts.app', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH C:\Laravel-Projects\SyllabiHub\resources\views/rbac/overrides.blade.php ENDPATH**/ ?>