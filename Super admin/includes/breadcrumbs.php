<?php if (isset($breadcrumbs) && is_array($breadcrumbs)): ?>
<nav class="flex text-sm text-gray-500 mb-6" aria-label="Breadcrumb">
    <ol class="inline-flex items-center space-x-1 md:space-x-3">
        <li class="inline-flex items-center">
            <a href="/Shalahub/Super admin/dashboard.php" class="inline-flex items-center text-gray-500 hover:text-indigo-600 font-medium">
                <i class="fa-solid fa-house mr-2"></i> Dashboard
            </a>
        </li>
        <?php foreach ($breadcrumbs as $crumb): ?>
            <li>
                <div class="flex items-center">
                    <i class="fa-solid fa-chevron-right text-gray-400 text-xs mx-1"></i>
                    <?php if (isset($crumb['url']) && $crumb['url']): ?>
                        <a href="<?php echo $crumb['url']; ?>" class="ml-1 font-medium text-gray-500 hover:text-indigo-600 md:ml-2"><?php echo htmlspecialchars($crumb['name']); ?></a>
                    <?php else: ?>
                        <span class="ml-1 font-medium text-gray-800 md:ml-2"><?php echo htmlspecialchars($crumb['name']); ?></span>
                    <?php endif; ?>
                </div>
            </li>
        <?php endforeach; ?>
    </ol>
</nav>
<?php endif; ?>
