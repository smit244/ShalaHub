<?php if (!empty($breadcrumbs)): ?>
<nav class="flex mb-4" aria-label="Breadcrumb">
  <ol class="inline-flex items-center space-x-1 md:space-x-3">
    <?php foreach ($breadcrumbs as $index => $crumb): ?>
        <li class="inline-flex items-center">
        <?php if ($index > 0): ?>
            <i class="fa-solid fa-chevron-right text-gray-400 text-xs mx-1"></i>
        <?php endif; ?>
        
        <?php if (!empty($crumb['url'])): ?>
            <a href="<?php echo htmlspecialchars($crumb['url']); ?>" class="inline-flex items-center text-sm font-medium text-gray-700 hover:text-blue-600 dark:text-gray-400 dark:hover:text-white">
            <?php echo htmlspecialchars($crumb['name']); ?>
            </a>
        <?php else: ?>
            <span class="inline-flex items-center text-sm font-medium text-gray-500 dark:text-gray-400">
            <?php echo htmlspecialchars($crumb['name']); ?>
            </span>
        <?php endif; ?>
        </li>
    <?php endforeach; ?>
  </ol>
</nav>
<?php endif; ?>
