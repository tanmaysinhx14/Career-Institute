<div class="text-primary-emphasis bg-primary-subtle">
  <div class="container">
    <nav aria-label="breadcrumb">
      <ol class="breadcrumb">

        <?php if(isset($breadcrumb_url_1)): ?>
          <li class="breadcrumb-item">
            <a class="text-decoration-none"
                href="<?php echo escapeOutput(value: $breadcrumb_url_1); ?>">
              <?php echo escapeOutput(value: $breadcrumb_title_1 ?? null); ?>
            </a>
          </li>
        <?php endif; ?>

        <?php if(isset($breadcrumb_url_2)): ?>
          <li class="breadcrumb-item">
            <a class="text-decoration-none text-white"
                href="<?php echo escapeOutput(value: $breadcrumb_url_2); ?>">
              <?php echo escapeOutput(value: $breadcrumb_title_2 ?? null); ?>
            </a>
          </li>
        <?php endif; ?>

        <?php if(isset($breadcrumb_title_active)): ?>
          <li class="breadcrumb-item active" aria-current="page">
            <a class="text-decoration-none text-primary-subtle" 
               href="<?php echo escapeOutput(value: $breadcrumb_url_active ?? null); ?>">
              <span>
                <?php echo escapeOutput(value: $breadcrumb_title_active ?? null); ?>
              </span>
            </a>
          </li>
        <?php endif; ?>

      </ol>
    </nav>
  </div>
</div>