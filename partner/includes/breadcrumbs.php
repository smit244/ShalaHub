<?php if(!empty($breadcrumbs)): ?>
<nav class="flex mb-6" aria-label="Breadcrumb">
  <ol class="inline-flex items-center space-x-1 md:space-x-3">
    <?php foreach($breadcrumbs as $index => $crumb): ?>
        <li class="inline-flex items-center">
            <?php if($index > 0): ?>
                <i class="fa-solid fa-chevron-right text-slate-400 text-xs mx-2"></i>
            <?php endif; ?>
            
            <?php if($crumb['url']): ?>
                <a href="<?php echo htmlspecialchars($crumb['url']); ?>" class="inline-flex items-center text-sm font-medium text-slate-500 hover:text-sky-600 transition-colors">
                    <?php if($index == 0): ?><i class="fa-solid fa-house mr-2"></i><?php endif; ?>
                    <?php echo htmlspecialchars($crumb['name']); ?>
                </a>
            <?php else: ?>
                <span class="inline-flex items-center text-sm font-bold text-slate-800">
                    <?php if($index == 0): ?><i class="fa-solid fa-house mr-2"></i><?php endif; ?>
                    <?php echo htmlspecialchars($crumb['name']); ?>
                </span>
            <?php endif; ?>
        </li>
    <?php endforeach; ?>
  </ol>
</nav>
<?php endif; ?>
